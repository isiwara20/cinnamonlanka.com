<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/schema_guard.php';

class ReviewDAL {
    private $conn;
    private $table = "reviews";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        ezymart_schema_once('review_schema_v2', function () {
            $this->conn->exec("CREATE TABLE IF NOT EXISTS reviews (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                user_id INT NOT NULL,
                user_name VARCHAR(100) NOT NULL,
                rating INT NOT NULL DEFAULT 5,
                comment TEXT NOT NULL,
                status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $this->ensureSchema();
        });
    }

    private function ensureSchema(): void {
        try {
            $this->conn->exec(
                "ALTER TABLE {$this->table}
                 ADD COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved'"
            );
        } catch (\Exception $e) {
            // Column already exists
        }
        try {
            $this->conn->exec(
                "ALTER TABLE {$this->table} ADD COLUMN order_id INT NULL AFTER user_id"
            );
        } catch (\Exception $e) {
            // Column already exists
        }
        try {
            // Backfill-approve verified completed-order reviews so customer ratings appear under products immediately
            $this->conn->exec(
                "UPDATE {$this->table} r
                 JOIN orders o ON o.id = r.order_id
                 SET r.status = 'approved'
                 WHERE r.status = 'pending'
                   AND r.user_id = o.user_id
                   AND (o.order_status IN ('delivered', 'completed') OR o.customer_received_at IS NOT NULL)"
            );
        } catch (\Exception $e) {
            // Ignore when orders table or columns not yet ready
        }
    }

    public function getByProduct($productId) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE product_id = :product_id AND status = 'approved'
             ORDER BY created_at DESC"
        );
        $stmt->execute([':product_id' => $productId]);
        return $stmt->fetchAll();
    }

    public function getAll(?string $status = null) {
        $sql = "SELECT r.*, p.name AS product_name
                FROM {$this->table} r
                LEFT JOIN products p ON r.product_id = p.id";
        $params = [];

        if ($status !== null && $status !== '') {
            $sql .= " WHERE r.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY r.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAverageRating($productId) {
        $stmt = $this->conn->prepare(
            "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total
             FROM {$this->table}
             WHERE product_id = :product_id AND status = 'approved'"
        );
        $stmt->execute([':product_id' => $productId]);
        return $stmt->fetch();
    }

    /**
     * @param int[] $productIds
     * @return array<int, array{avg_rating: float|null, total: int}>
     */
    public function getAverageRatingsByProductIds(array $productIds): array
    {
        $productIds = array_values(array_filter(array_map('intval', $productIds)));
        if (empty($productIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sql = "SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS total
                FROM {$this->table}
                WHERE product_id IN ($placeholders) AND status = 'approved'
                GROUP BY product_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($productIds);

        $ratings = [];
        foreach ($stmt->fetchAll() as $row) {
            $ratings[(int)$row['product_id']] = [
                'avg_rating' => $row['avg_rating'] !== null ? (float)$row['avg_rating'] : 0,
                'total' => (int)$row['total'],
            ];
        }
        return $ratings;
    }

    public function isVerifiedCompletedPurchase(int $userId, int $productId, ?int $orderId = null): bool
    {
        if ($userId <= 0 || $productId <= 0) {
            return false;
        }
        $sql = "SELECT 1
                FROM orders o
                JOIN order_items oi ON oi.order_id = o.id
                WHERE o.user_id = :uid
                  AND oi.product_id = :pid
                  AND (o.order_status IN ('delivered', 'completed') OR o.customer_received_at IS NOT NULL)";
        $params = [':uid' => $userId, ':pid' => $productId];
        if ($orderId !== null && $orderId > 0) {
            $sql .= " AND o.id = :oid";
            $params[':oid'] = $orderId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    public function create($productId, $userId, $userName, $rating, $comment, ?int $orderId = null, string $status = 'pending') {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $status = 'pending';
        }
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (product_id, user_id, order_id, user_name, rating, comment, status)
             VALUES (:product_id, :user_id, :order_id, :user_name, :rating, :comment, :status)"
        );
        return $stmt->execute([
            ':product_id' => $productId,
            ':user_id' => $userId,
            ':order_id' => $orderId,
            ':user_name' => $userName,
            ':rating' => $rating,
            ':comment' => $comment,
            ':status' => $status,
        ]);
    }

    /**
     * Return product IDs already reviewed by a user (for a specific order when order_id is stored, or any review by user for those products).
     *
     * @return int[]
     */
    public function getReviewedProductIdsByUserOrder(int $userId, int $orderId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT DISTINCT product_id FROM {$this->table} WHERE user_id = :uid AND status != 'rejected' AND (order_id = :oid OR order_id IS NULL)"
        );
        $stmt->execute([':uid' => $userId, ':oid' => $orderId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function updateStatus(int $id, string $status): bool {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "UPDATE {$this->table} SET status = :status WHERE id = :id"
        );
        return $stmt->execute([
            ':status' => $status,
            ':id' => $id,
        ]);
    }

    public function approve(int $id): bool {
        return $this->updateStatus($id, 'approved');
    }

    public function reject(int $id): bool {
        return $this->updateStatus($id, 'rejected');
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function getPendingCount(): int {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS count FROM {$this->table} WHERE status = 'pending'"
        );
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)($result['count'] ?? 0);
    }

    public function getRecentCount() {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS count
             FROM {$this->table}
             WHERE status = 'approved' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'];
    }
}
