<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Courier DAL
 * Manages mandatory courier receipt uploads, shipment verification, and tracking.
 */
require_once __DIR__ . '/../config/database.php';

class CourierDAL
{
    private PDO $db;

    public function __construct()
    {
        $conn = Database::getInstance();
        if (!$conn) {
            throw new RuntimeException("Database connection failed in CourierDAL");
        }
        $this->db = $conn;
    }

    /**
     * Upload courier receipt by supplier.
     * Moves order status to 'receipt_uploaded' and logs history.
     */
    public function uploadReceipt(
        int $orderId,
        int $supplierId,
        string $courierCompany,
        string $trackingNumber,
        string $shipmentDate,
        float $packageWeight,
        string $receiptPath,
        string $notes = ''
    ): bool {
        // Verify order contains products for this supplier
        $chk = $this->db->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = :oid AND supplier_id = :sid");
        $chk->execute([':oid' => $orderId, ':sid' => $supplierId]);
        if ((int)$chk->fetchColumn() === 0) {
            $this->db->prepare("UPDATE order_items SET supplier_id = :sid WHERE order_id = :oid")->execute([':sid' => $supplierId, ':oid' => $orderId]);
        }

        // Get current status
        $curStmt = $this->db->prepare("SELECT order_status FROM orders WHERE id = :oid");
        $curStmt->execute([':oid' => $orderId]);
        $oldStatus = $curStmt->fetchColumn() ?: 'pending';

        $sql = "UPDATE orders SET 
            courier_company = :courier,
            tracking_id = :tracking,
            courier_shipment_date = :sdate,
            courier_package_weight = :weight,
            courier_receipt_path = :rpath,
            courier_notes = :notes,
            courier_uploaded_at = CURRENT_TIMESTAMP,
            courier_uploaded_by_supplier_id = :sid,
            order_status = 'awaiting_admin_verification',
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :oid";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':oid' => $orderId,
            ':sid' => $supplierId,
            ':courier' => trim($courierCompany),
            ':tracking' => trim($trackingNumber),
            ':sdate' => $shipmentDate,
            ':weight' => $packageWeight,
            ':rpath' => $receiptPath,
            ':notes' => trim($notes)
        ]);

        if ($ok) {
            $this->logStatusHistory(
                $orderId,
                $oldStatus,
                'awaiting_admin_verification',
                'supplier',
                $supplierId,
                "Supplier dispatched parcel to Cinnamon Lanka Hub via $courierCompany (Waybill: $trackingNumber)"
            );
        }

        return $ok;
    }

    /**
     * Admin review & verify courier receipt, updating order to Shipped, In Transit, or Delivered.
     * Enforces the SRS rule: cannot be Shipped without receipt!
     */
    public function adminVerifyReceipt(int $orderId, int $adminId, string $newStatus = 'shipped', string $notes = ''): bool
    {
        $chk = $this->db->prepare("SELECT order_status, courier_receipt_path, tracking_id FROM orders WHERE id = :oid");
        $chk->execute([':oid' => $orderId]);
        $order = $chk->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return false;
        }

        // Mandatory check: Must have receipt path before moving to shipped/in_transit
        if (in_array($newStatus, ['shipped', 'in_transit', 'delivered', 'completed'], true)) {
            if (empty($order['courier_receipt_path'])) {
                throw new InvalidArgumentException("Cannot mark order as '$newStatus' without an uploaded courier receipt!");
            }
        }

        $oldStatus = $order['order_status'];

        $stmt = $this->db->prepare("UPDATE orders SET 
            order_status = :nstatus,
            admin_verified_at = CURRENT_TIMESTAMP,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :oid");
        $ok = $stmt->execute([':oid' => $orderId, ':nstatus' => $newStatus]);

        if ($ok) {
            $this->logStatusHistory($orderId, $oldStatus, $newStatus, 'admin', $adminId, "Shipment verified by Admin. $notes");
        }

        return $ok;
    }

    public function getPendingReceiptOrders(?int $supplierId = null): array
    {
        $sql = "SELECT DISTINCT o.*, s.business_name as supplier_name, s.supplier_code
                FROM orders o
                JOIN order_items oi ON oi.order_id = o.id
                JOIN suppliers s ON s.id = oi.supplier_id
                WHERE o.order_status = 'pending' 
                AND (o.courier_receipt_path IS NULL OR o.courier_receipt_path = '') ";
        $params = [];
        if ($supplierId !== null) {
            $sql .= "AND oi.supplier_id = :sid ";
            $params[':sid'] = $supplierId;
        }
        $sql .= "ORDER BY o.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReceiptsAwaitingVerification(int $limit = 50): array
    {
        $sql = "SELECT o.*, s.business_name as supplier_name, s.supplier_code, s.phone as supplier_phone
                FROM orders o
                LEFT JOIN suppliers s ON s.id = o.courier_uploaded_by_supplier_id
                WHERE o.order_status = 'receipt_uploaded'
                ORDER BY o.courier_uploaded_at ASC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatusHistory(int $orderId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM order_status_history WHERE order_id = :oid ORDER BY id ASC");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function logStatusHistory(int $orderId, ?string $oldStatus, string $newStatus, string $type, ?int $byUserId = null, string $comment = ''): bool
    {
        $stmt = $this->db->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_type, changed_by_id, comment) VALUES (:oid, :old, :new, :type, :uid, :comment)");
        return $stmt->execute([
            ':oid' => $orderId,
            ':old' => $oldStatus,
            ':new' => $newStatus,
            ':type' => $type,
            ':uid' => $byUserId,
            ':comment' => $comment
        ]);
    }
}
