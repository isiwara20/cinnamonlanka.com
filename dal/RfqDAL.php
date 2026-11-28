<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — B2B Wholesale & RFQ DAL
 * Implements SRS Section 19 (B2B Wholesale Marketplace & RFQ)
 */
require_once __DIR__ . '/../config/database.php';

class RfqDAL
{
    private PDO $db;

    public function __construct()
    {
        $conn = Database::getInstance();
        if (!$conn) {
            throw new RuntimeException("Database connection failed in RfqDAL");
        }
        $this->db = $conn;
    }

    public function generateRfqNumber(): string
    {
        $year = date('Y');
        $rand = rand(1000, 9999);
        return "RFQ-$year-$rand";
    }

    public function submitRfq(array $data): ?string
    {
        $rfqNum = $this->generateRfqNumber();
        $sql = "INSERT INTO rfq_requests (
            rfq_number, user_id, product_id, supplier_id,
            buyer_name, company_name, email, phone, country,
            product_name, target_quantity, required_delivery_date, specifications, status
        ) VALUES (
            :num, :uid, :pid, :sid,
            :bname, :cname, :email, :phone, :country,
            :pname, :qty, :rdate, :specs, 'submitted'
        )";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':num' => $rfqNum,
            ':uid' => $data['user_id'] ?? null,
            ':pid' => $data['product_id'] ?? null,
            ':sid' => $data['supplier_id'] ?? null,
            ':bname' => trim($data['buyer_name'] ?? ''),
            ':cname' => trim($data['company_name'] ?? ''),
            ':email' => trim($data['email'] ?? ''),
            ':phone' => trim($data['phone'] ?? ''),
            ':country' => trim($data['country'] ?? 'Global'),
            ':pname' => trim($data['product_name'] ?? ''),
            ':qty' => trim($data['target_quantity'] ?? ''),
            ':rdate' => !empty($data['required_delivery_date']) ? $data['required_delivery_date'] : null,
            ':specs' => trim($data['specifications'] ?? '')
        ]);

        return $ok ? $rfqNum : null;
    }

    public function getAll(?string $status = null, int $limit = 50): array
    {
        $sql = "SELECT r.*,
                       r.buyer_name as full_name,
                       r.product_name as product_interest,
                       r.target_quantity as estimated_quantity,
                       p.name as catalog_product_name,
                       s.business_name as supplier_name,
                       s.supplier_code
                FROM rfq_requests r
                LEFT JOIN products p ON p.id = r.product_id
                LEFT JOIN suppliers s ON s.id = r.supplier_id ";
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'all') {
            $sql .= "WHERE r.status = :status ";
            $params[':status'] = $status;
        }
        $sql .= "ORDER BY r.id DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBySupplierId(int $supplierId): array
    {
        $stmt = $this->db->prepare("SELECT r.*,
            r.buyer_name as full_name,
            r.product_name as product_interest,
            r.target_quantity as estimated_quantity,
            p.name as catalog_product_name,
            s.business_name as supplier_name,
            s.supplier_code
            FROM rfq_requests r
            LEFT JOIN products p ON p.id = r.product_id
            LEFT JOIN suppliers s ON s.id = r.supplier_id
            WHERE r.supplier_id = :sid OR r.supplier_id IS NULL
            ORDER BY r.id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUserId(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT r.*,
            r.buyer_name as full_name,
            r.product_name as product_interest,
            r.target_quantity as estimated_quantity,
            p.name as catalog_product_name,
            s.business_name as supplier_name,
            s.supplier_code
            FROM rfq_requests r
            LEFT JOIN products p ON p.id = r.product_id
            LEFT JOIN suppliers s ON s.id = r.supplier_id
            WHERE r.user_id = :uid
            ORDER BY r.id DESC");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function submitQuote(int $rfqId, float|array $quoteData, string $notes = '', ?int $supplierId = null): bool
    {
        if (is_array($quoteData)) {
            $price = floatval($quoteData['quoted_price'] ?? 0);
            $lead = !empty($quoteData['quoted_lead_time']) ? ' (Lead: ' . $quoteData['quoted_lead_time'] . ')' : '';
            $notes = trim(($quoteData['quoted_notes'] ?? $quoteData['supplier_notes'] ?? '') . $lead);
            $supplierId = !empty($quoteData['supplier_id']) ? intval($quoteData['supplier_id']) : $supplierId;
        } else {
            $price = $quoteData;
        }

        $sql = "UPDATE rfq_requests SET 
            quoted_price = :price,
            quoted_notes = :notes,
            status = 'quoted',
            updated_at = CURRENT_TIMESTAMP";
        $params = [
            ':id' => $rfqId,
            ':price' => $price,
            ':notes' => trim($notes)
        ];
        if ($supplierId !== null) {
            $sql .= ", supplier_id = :sid";
            $params[':sid'] = $supplierId > 0 ? $supplierId : null;
        }
        $sql .= " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function updateStatus(int $rfqId, string $status, ?string $adminNotes = null, ?int $supplierId = null, ?float $quotedPrice = null): bool
    {
        $sql = "UPDATE rfq_requests SET status = :status";
        $params = [
            ':id' => $rfqId,
            ':status' => $status
        ];
        if ($adminNotes !== null && $adminNotes !== '') {
            $sql .= ", quoted_notes = :notes";
            $params[':notes'] = trim($adminNotes);
        }
        if ($supplierId !== null) {
            $sql .= ", supplier_id = :sid";
            $params[':sid'] = $supplierId > 0 ? $supplierId : null;
        }
        if ($quotedPrice !== null && $quotedPrice > 0) {
            $sql .= ", quoted_price = :price";
            $params[':price'] = $quotedPrice;
        }
        $sql .= ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Create alias supporting both customer RFQ field naming schemes
     */
    public function create(array $data): ?int
    {
        $rfqNum = $this->generateRfqNumber();
        $sql = "INSERT INTO rfq_requests (
            rfq_number, user_id, product_id, supplier_id,
            buyer_name, company_name, email, phone, country,
            product_name, target_quantity, specifications, status
        ) VALUES (
            :num, :uid, :pid, :sid,
            :bname, :cname, :email, :phone, :country,
            :pname, :qty, :specs, 'pending'
        )";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':num'     => $rfqNum,
            ':uid'     => $data['customer_id'] ?? $data['user_id'] ?? null,
            ':pid'     => $data['product_id'] ?? null,
            ':sid'     => $data['supplier_id'] ?? null,
            ':bname'   => trim($data['full_name'] ?? $data['buyer_name'] ?? ''),
            ':cname'   => trim($data['company_name'] ?? ''),
            ':email'   => trim($data['email'] ?? ''),
            ':phone'   => trim($data['phone'] ?? ''),
            ':country' => trim($data['country'] ?? 'Global'),
            ':pname'   => trim($data['product_interest'] ?? $data['product_name'] ?? ''),
            ':qty'     => trim(($data['estimated_quantity'] ?? $data['target_quantity'] ?? '') . ' ' . ($data['unit'] ?? '')),
            ':specs'   => trim($data['specifications'] ?? '')
        ]);

        return $ok ? (int)$this->db->lastInsertId() : null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT r.*, 
            r.buyer_name as full_name,
            r.product_name as product_interest,
            r.target_quantity as estimated_quantity,
            p.name as catalog_product_name, s.business_name as supplier_name, s.supplier_code 
            FROM rfq_requests r 
            LEFT JOIN products p ON p.id = r.product_id 
            LEFT JOIN suppliers s ON s.id = r.supplier_id 
            WHERE r.id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getBySupplier(int $supplierId): array
    {
        $stmt = $this->db->prepare("SELECT r.*, 
            r.buyer_name as full_name,
            r.product_name as product_interest,
            r.target_quantity as estimated_quantity,
            p.name as catalog_product_name 
            FROM rfq_requests r 
            LEFT JOIN products p ON p.id = r.product_id 
            WHERE r.supplier_id = :sid OR r.supplier_id IS NULL 
            ORDER BY r.id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
