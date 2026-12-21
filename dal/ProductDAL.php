<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/schema_guard.php';

class ProductDAL {
    private $conn;
    private $table = "products";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        ezymart_schema_once('product_schema_v3', function () {
            try {
                $this->conn->exec("ALTER TABLE products ADD COLUMN sort_order INT DEFAULT 0 AFTER featured");
            } catch (\Exception $e) {}
            try {
                $this->conn->exec("ALTER TABLE products ADD COLUMN cost_price DECIMAL(10,2) NULL AFTER original_price");
            } catch (\Exception $e) {}

            require_once __DIR__ . '/../helpers/catalog_sync.php';
            ezymart_ensure_sample_products_v2($this->conn);
        });
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getActive() {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, 
            s.business_name as supplier_name, s.supplier_code, s.district as supplier_district,
            s.status as supplier_verification_status
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getBySlug($slug) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
            s.business_name as supplier_name, s.supplier_code, s.district as supplier_district,
            s.status as supplier_verification_status
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.slug = :slug");
        $stmt->execute([':slug' => $slug]);
        return $stmt->fetch();
    }

    public function getByCategory($categoryId) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = :category_id AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute([':category_id' => $categoryId]);
        return $stmt->fetchAll();
    }

    public function getBySubcategory($subcategoryId) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.subcategory_id = :subcategory_id AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute([':subcategory_id' => $subcategoryId]);
        return $stmt->fetchAll();
    }

    public function getFeatured($limit = 6) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getLatest($limit = 8) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get top-selling active products from the past 30 days for Homepage "Popular Picks".
     * Falls back seamlessly to recent/featured active products when past-month sales have fewer than $limit items.
     */
    public function getTopSellingLastMonth(int $limit = 8): array {
        $sql = "SELECT p.*, c.name AS category_name, COALESCE(sales.qty_30d, 0) AS qty_30d
                FROM " . $this->table . " p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN (
                    SELECT oi.product_id, SUM(oi.quantity) AS qty_30d
                    FROM order_items oi
                    JOIN orders o ON o.id = oi.order_id
                    WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                      AND o.order_status NOT IN ('cancelled', 'refunded')
                    GROUP BY oi.product_id
                ) sales ON sales.product_id = p.id
                WHERE p.status = 'active'
                  AND (p.approval_status IS NULL OR p.approval_status IN ('approved', 'active', ''))
                ORDER BY (sales.qty_30d > 0) DESC, sales.qty_30d DESC, p.featured DESC, p.sort_order ASC, p.created_at DESC
                LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRelated($categoryId, $excludeId, $limit = 6) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = :category_id AND p.id != :exclude_id AND p.status = 'active' ORDER BY RAND() LIMIT :limit");
        $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindParam(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("INSERT INTO " . $this->table . " (category_id, name, slug, description, details, price, original_price, cost_price, stock, image, images, author, status, featured) VALUES (:category_id, :name, :slug, :description, :details, :price, :original_price, :cost_price, :stock, :image, :images, :author, :status, :featured)");
        return $stmt->execute([
            ':category_id' => $data['category_id'],
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':details' => $data['details'],
            ':price' => $data['price'],
            ':original_price' => $data['original_price'],
            ':cost_price' => $data['cost_price'] ?? null,
            ':stock' => $data['stock'],
            ':image' => $data['image'],
            ':images' => $data['images'],
            ':author' => $data['author'],
            ':status' => $data['status'],
            ':featured' => $data['featured']
        ]);
    }

    public function update($id, $data) {
        $fields = "category_id=:category_id, name=:name, slug=:slug, description=:description, details=:details, price=:price, original_price=:original_price, cost_price=:cost_price, stock=:stock, author=:author, status=:status, featured=:featured";
        $params = [
            ':id' => $id,
            ':category_id' => $data['category_id'],
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':details' => $data['details'],
            ':price' => $data['price'],
            ':original_price' => $data['original_price'],
            ':cost_price' => $data['cost_price'] ?? null,
            ':stock' => $data['stock'],
            ':author' => $data['author'],
            ':status' => $data['status'],
            ':featured' => $data['featured']
        ];

        if (!empty($data['image'])) {
            $fields .= ", image=:image";
            $params[':image'] = $data['image'];
        }
        if (!empty($data['images'])) {
            $fields .= ", images=:images";
            $params[':images'] = $data['images'];
        }

        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET $fields WHERE id=:id");
        return $stmt->execute($params);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM " . $this->table . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function search($query) {
        $searchTerm = '%' . $query . '%';
        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE (p.name LIKE :search OR p.description LIKE :search2 OR p.author LIKE :search3) AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':search2', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':search3', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function decrementStock($productId, $quantity) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET stock = stock - :qty WHERE id = :id AND stock >= :qty");
        return $stmt->execute([':qty' => (int)$quantity, ':id' => (int)$productId]);
    }

    /**
     * @param int[] $productIds
     * @return array<int, int>
     */
    public function getSoldCountsByProductIds(array $productIds): array
    {
        $productIds = array_values(array_filter(array_map('intval', $productIds)));
        if (empty($productIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sql = "SELECT product_id, COALESCE(SUM(quantity), 0) AS total_sold
                FROM order_items
                WHERE product_id IN ($placeholders)
                GROUP BY product_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($productIds);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int)$row['product_id']] = (int)$row['total_sold'];
        }
        return $counts;
    }

    public function updateSortOrder($id, $sortOrder) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET sort_order = :sort_order WHERE id = :id");
        return $stmt->execute([':sort_order' => (int)$sortOrder, ':id' => (int)$id]);
    }

    public function getBySupplier(int $supplierId): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name 
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.supplier_id = :sid 
            ORDER BY p.id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingApprovals(): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, s.business_name as supplier_name, s.supplier_code
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.approval_status IN ('pending', 'pending_approval') 
            ORDER BY p.id DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateApprovalStatus(int $id, string $status, ?string $notes = null): bool
    {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET 
            approval_status = :status,
            approval_notes = :notes,
            status = CASE WHEN :status = 'approved' THEN 'active' ELSE 'inactive' END,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id");
        return $stmt->execute([
            ':id' => $id,
            ':status' => $status,
            ':notes' => $notes
        ]);
    }

    public function getExportReadyProducts(int $limit = 12): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, s.business_name as supplier_name 
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.export_ready = 1 AND p.approval_status = 'approved' AND p.status = 'active'
            ORDER BY p.sort_order ASC, p.id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveSupplierProduct(array $data, ?int $productId = null): int|bool
    {
        if ($productId) {
            $sql = "UPDATE " . $this->table . " SET 
                category_id = :cid, subcategory_id = :scid, name = :name, slug = :slug,
                description = :desc, details = :details, price = :price, original_price = :oprice,
                stock = :stock, image = :image, images = :images,
                made_in_sri_lanka = :misl, verified_supplier_badge = :vsb, export_ready = :exr, quality_verified = :qv,
                hs_code = :hsc, weight_kg = :wkg, package_dimensions = :pdim, origin_district = :odist,
                ingredients = :ingr, certifications = :certs, min_order_qty = :moq,
                wholesale_price = :wprice, wholesale_moq = :wmoq,
                approval_status = 'pending_approval',
                updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND supplier_id = :sid";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':id' => $productId,
                ':sid' => $data['supplier_id'],
                ':cid' => $data['category_id'],
                ':scid' => !empty($data['subcategory_id']) ? $data['subcategory_id'] : null,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':desc' => $data['description'],
                ':details' => $data['details'] ?? '',
                ':price' => $data['price'],
                ':oprice' => !empty($data['original_price']) ? $data['original_price'] : null,
                ':stock' => $data['stock'],
                ':image' => $data['image'],
                ':images' => $data['images'] ?? '',
                ':misl' => !empty($data['made_in_sri_lanka']) ? 1 : 0,
                ':vsb' => !empty($data['verified_supplier_badge']) ? 1 : 0,
                ':exr' => !empty($data['export_ready']) ? 1 : 0,
                ':qv' => !empty($data['quality_verified']) ? 1 : 0,
                ':hsc' => trim($data['hs_code'] ?? ''),
                ':wkg' => !empty($data['weight_kg']) ? (float)$data['weight_kg'] : null,
                ':pdim' => trim($data['package_dimensions'] ?? ''),
                ':odist' => trim($data['origin_district'] ?? 'Galle'),
                ':ingr' => trim($data['ingredients'] ?? ''),
                ':certs' => trim($data['certifications'] ?? ''),
                ':moq' => !empty($data['min_order_qty']) ? (int)$data['min_order_qty'] : 1,
                ':wprice' => !empty($data['wholesale_price']) ? (float)$data['wholesale_price'] : null,
                ':wmoq' => !empty($data['wholesale_moq']) ? (int)$data['wholesale_moq'] : null,
            ]);
            return $ok ? $productId : false;
        } else {
            $sql = "INSERT INTO " . $this->table . " (
                supplier_id, category_id, subcategory_id, name, slug, description, details,
                price, original_price, stock, image, images, author, status, approval_status,
                made_in_sri_lanka, verified_supplier_badge, export_ready, quality_verified,
                hs_code, weight_kg, package_dimensions, origin_district, ingredients, certifications,
                min_order_qty, wholesale_price, wholesale_moq
            ) VALUES (
                :sid, :cid, :scid, :name, :slug, :desc, :details,
                :price, :oprice, :stock, :image, :images, :author, 'inactive', 'pending_approval',
                :misl, :vsb, :exr, :qv,
                :hsc, :wkg, :pdim, :odist, :ingr, :certs,
                :moq, :wprice, :wmoq
            )";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':sid' => $data['supplier_id'],
                ':cid' => $data['category_id'],
                ':scid' => !empty($data['subcategory_id']) ? $data['subcategory_id'] : null,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':desc' => $data['description'],
                ':details' => $data['details'] ?? '',
                ':price' => $data['price'],
                ':oprice' => !empty($data['original_price']) ? $data['original_price'] : null,
                ':stock' => $data['stock'],
                ':image' => $data['image'],
                ':images' => $data['images'] ?? '',
                ':author' => $data['author'] ?? 'Cinnamon Lanka',
                ':misl' => !empty($data['made_in_sri_lanka']) ? 1 : 0,
                ':vsb' => !empty($data['verified_supplier_badge']) ? 1 : 0,
                ':exr' => !empty($data['export_ready']) ? 1 : 0,
                ':qv' => !empty($data['quality_verified']) ? 1 : 0,
                ':hsc' => trim($data['hs_code'] ?? ''),
                ':wkg' => !empty($data['weight_kg']) ? (float)$data['weight_kg'] : null,
                ':pdim' => trim($data['package_dimensions'] ?? ''),
                ':odist' => trim($data['origin_district'] ?? 'Galle'),
                ':ingr' => trim($data['ingredients'] ?? ''),
                ':certs' => trim($data['certifications'] ?? ''),
                ':moq' => !empty($data['min_order_qty']) ? (int)$data['min_order_qty'] : 1,
                ':wprice' => !empty($data['wholesale_price']) ? (float)$data['wholesale_price'] : null,
                ':wmoq' => !empty($data['wholesale_moq']) ? (int)$data['wholesale_moq'] : null,
            ]);
            return $ok ? (int)$this->conn->lastInsertId() : false;
        }
    }
}
