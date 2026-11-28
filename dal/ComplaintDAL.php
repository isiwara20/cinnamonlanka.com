<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Complaint DAL
 * Implements SRS Section 11 (Complaint Management System)
 */
require_once __DIR__ . '/../config/database.php';

class ComplaintDAL
{
    private PDO $db;

    public function __construct()
    {
        $conn = Database::getInstance();
        if (!$conn) {
            throw new RuntimeException("Database connection failed in ComplaintDAL");
        }
        $this->db = $conn;
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        try {
            $this->db->exec("ALTER TABLE complaints MODIFY COLUMN status ENUM('new','under_review','waiting_supplier','waiting_customer','investigation','refund_processing','resolved','rejected','closed') NOT NULL DEFAULT 'new'");
            $this->db->exec("ALTER TABLE complaints MODIFY COLUMN category ENUM('product_not_received','damaged_product','wrong_product','quality_issue','delivery_delay','supplier_unresponsive','refund_request','other') NOT NULL DEFAULT 'other'");
        } catch (\Throwable $e) {}
    }

    public function generateComplaintId(): string
    {
        $year = date('Y');
        $rand = rand(1000, 9999);
        return "CLM-$year-$rand";
    }

    public function submitComplaint(
        int $orderId,
        int $userId,
        string $category,
        string $subject,
        string $description,
        ?string $proof1 = null,
        ?string $proof2 = null
    ): ?string {
        // Find supplier_id from order_items
        $sStmt = $this->db->prepare("SELECT supplier_id FROM order_items WHERE order_id = :oid LIMIT 1");
        $sStmt->execute([':oid' => $orderId]);
        $supplierId = $sStmt->fetchColumn() ?: null;

        $complaintId = $this->generateComplaintId();

        $sql = "INSERT INTO complaints (
            complaint_id, order_id, user_id, supplier_id, category, subject, description,
            proof_image_1, proof_image_2, status, hold_supplier_payout
        ) VALUES (
            :cid, :oid, :uid, :sid, :cat, :sub, :desc, :p1, :p2, 'new', 1
        )";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':cid' => $complaintId,
            ':oid' => $orderId,
            ':uid' => $userId,
            ':sid' => $supplierId,
            ':cat' => $category,
            ':sub' => trim($subject),
            ':desc' => trim($description),
            ':p1' => $proof1,
            ':p2' => $proof2
        ]);

        return $ok ? $complaintId : null;
    }

    public function getByUserId(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT c.*, o.order_number, s.business_name as supplier_name
            FROM complaints c
            JOIN orders o ON o.id = c.order_id
            LEFT JOIN suppliers s ON s.id = c.supplier_id
            WHERE c.user_id = :uid
            ORDER BY c.id DESC");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBySupplierId(int $supplierId): array
    {
        $stmt = $this->db->prepare("SELECT c.*, o.order_number, u.name as customer_name
            FROM complaints c
            JOIN orders o ON o.id = c.order_id
            JOIN users u ON u.id = c.user_id
            WHERE c.supplier_id = :sid
            ORDER BY c.id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAll(?string $status = null, int $limit = 50): array
    {
        $sql = "SELECT c.*, o.order_number, u.name as customer_name, u.email as customer_email,
                s.business_name as supplier_name, s.supplier_code
                FROM complaints c
                JOIN orders o ON o.id = c.order_id
                JOIN users u ON u.id = c.user_id
                LEFT JOIN suppliers s ON s.id = c.supplier_id ";
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'all') {
            $sql .= "WHERE c.status = :status ";
            $params[':status'] = $status;
        }
        $sql .= "ORDER BY c.id DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id): ?array
    {
        $where = is_numeric($id) ? "c.id = :id" : "c.complaint_id = :id";
        $stmt = $this->db->prepare("SELECT c.*, o.order_number, o.created_at as order_date, o.total as order_total,
            u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
            s.business_name as supplier_name, s.supplier_code, s.phone as supplier_phone
            FROM complaints c
            JOIN orders o ON o.id = c.order_id
            JOIN users u ON u.id = c.user_id
            LEFT JOIN suppliers s ON s.id = c.supplier_id
            WHERE $where");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateStatus($id, string $status, ?string $adminNotes = null, ?int $holdPayout = null): bool
    {
        $isNum = is_numeric($id);
        $sql = "UPDATE complaints SET status = :status";
        $params = [':id' => $id, ':status' => $status];
        if ($adminNotes !== null) {
            $sql .= ", admin_notes = :notes";
            $params[':notes'] = $adminNotes;
        }
        if ($holdPayout !== null) {
            $sql .= ", hold_supplier_payout = :hold";
            $params[':hold'] = $holdPayout;
        }
        $sql .= ", updated_at = CURRENT_TIMESTAMP WHERE " . ($isNum ? "id = :id" : "complaint_id = :id");
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function getByCustomer(int $userId): array
    {
        return $this->getByUserId($userId);
    }

    public function getBySupplier(int $supplierId): array
    {
        return $this->getBySupplierId($supplierId);
    }

    public function supplierResponse(int $id, int $supplierId, string $response): bool
    {
        $stmt = $this->db->prepare("UPDATE complaints SET 
            supplier_response = :resp,
            status = 'investigation',
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND supplier_id = :sid");
        return $stmt->execute([':id' => $id, ':sid' => $supplierId, ':resp' => trim($response)]);
    }
}
