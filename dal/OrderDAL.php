<?php
require_once __DIR__ . '/../config/database.php';

class OrderDAL {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        $this->conn->exec("CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_number VARCHAR(50) NOT NULL UNIQUE,
            user_id INT NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NULL,
            phone VARCHAR(20) NOT NULL,
            district VARCHAR(50) NOT NULL,
            city VARCHAR(100) NOT NULL,
            postal_code VARCHAR(10) NULL,
            address_1 VARCHAR(255) NOT NULL,
            address_2 VARCHAR(255) NULL,
            notes TEXT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            discount DECIMAL(10,2) DEFAULT 0,
            delivery_fee DECIMAL(10,2) DEFAULT 0,
            total DECIMAL(10,2) NOT NULL,
            coupon_code VARCHAR(50) NULL,
            delivery_method VARCHAR(20) DEFAULT 'standard',
            payment_method VARCHAR(20) DEFAULT 'cod',
            payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
            order_status ENUM('pending', 'receipt_uploaded', 'awaiting_admin_verification', 'processing', 'shipped', 'in_transit', 'delivered', 'completed', 'cancelled', 'refund_requested', 'refunded', 'disputed') DEFAULT 'pending',
            points_earned INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            product_name VARCHAR(255) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->ensureSchema();
    }

    /**
     * Add missing columns on existing installs (CREATE TABLE IF NOT EXISTS does not alter).
     */
    private function ensureSchema() {
        $migrations = [
            "ALTER TABLE orders ADD COLUMN delivery_fee DECIMAL(10,2) DEFAULT 0 AFTER discount",
            "ALTER TABLE orders ADD COLUMN coupon_code VARCHAR(50) NULL AFTER total",
            "ALTER TABLE orders ADD COLUMN delivery_method VARCHAR(20) DEFAULT 'standard' AFTER coupon_code",
            "ALTER TABLE orders ADD COLUMN payment_method VARCHAR(20) DEFAULT 'cod' AFTER delivery_method",
            "ALTER TABLE orders ADD COLUMN payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending' AFTER payment_method",
            "ALTER TABLE orders ADD COLUMN order_status ENUM('pending', 'receipt_uploaded', 'awaiting_admin_verification', 'processing', 'shipped', 'in_transit', 'delivered', 'completed', 'cancelled', 'refund_requested', 'refunded', 'disputed') DEFAULT 'pending' AFTER payment_status",
            "ALTER TABLE orders MODIFY COLUMN order_status ENUM('pending', 'receipt_uploaded', 'awaiting_admin_verification', 'processing', 'shipped', 'in_transit', 'delivered', 'completed', 'cancelled', 'refund_requested', 'refunded', 'disputed') NOT NULL DEFAULT 'pending'",
            "ALTER TABLE orders ADD COLUMN points_earned INT DEFAULT 0 AFTER order_status",
            "ALTER TABLE order_items ADD COLUMN variation_id INT NULL",
            "ALTER TABLE order_items ADD COLUMN variation_label VARCHAR(255) NULL",
            "ALTER TABLE orders ADD COLUMN shipping_country VARCHAR(5) DEFAULT 'LK' AFTER phone",
            "ALTER TABLE orders ADD COLUMN tracking_id VARCHAR(120) NULL AFTER order_status",
            "ALTER TABLE orders ADD COLUMN courier_company VARCHAR(120) NULL AFTER tracking_id",
            "ALTER TABLE orders ADD COLUMN payment_gateway VARCHAR(30) NULL AFTER payment_method",
            "ALTER TABLE orders ADD COLUMN payment_surcharge DECIMAL(10,2) DEFAULT 0 AFTER payment_gateway",
            "ALTER TABLE orders MODIFY COLUMN payment_method VARCHAR(30) DEFAULT 'cod'",
            "ALTER TABLE orders ADD COLUMN payment_transaction_ref VARCHAR(120) NULL AFTER payment_status",
            "ALTER TABLE orders ADD COLUMN customer_received_at DATETIME NULL AFTER order_status",
        ];

        foreach ($migrations as $sql) {
            try {
                $this->conn->exec($sql);
            } catch (\Exception $e) {
                // Column already exists
            }
        }
    }

    public function createOrder($data) {
        $stmt = $this->conn->prepare("INSERT INTO orders (order_number, user_id, full_name, email, phone, shipping_country, district, city, postal_code, address_1, address_2, notes, subtotal, discount, delivery_fee, total, coupon_code, delivery_method, payment_method, payment_status, order_status, points_earned) VALUES (:order_number, :user_id, :full_name, :email, :phone, :shipping_country, :district, :city, :postal_code, :address_1, :address_2, :notes, :subtotal, :discount, :delivery_fee, :total, :coupon_code, :delivery_method, :payment_method, :payment_status, :order_status, :points_earned)");
        $stmt->execute($data);
        return $this->conn->lastInsertId();
    }

    public function addOrderItem($orderId, $productId, $productName, $price, $quantity, $variationId = null, $variationLabel = null) {
        $total = $price * $quantity;

        // Lookup supplier and compute deductions
        $supplierId = 1;
        try {
            $pStmt = $this->conn->prepare("SELECT supplier_id FROM products WHERE id = :pid");
            $pStmt->execute([':pid' => $productId]);
            $supplierId = (int)($pStmt->fetchColumn() ?: 1);
        } catch (\Throwable $e) {}

        require_once __DIR__ . '/SettlementDAL.php';
        $settleDAL = new SettlementDAL();
        $ded = $settleDAL->calculateDeductions((float)$total);

        $stmt = $this->conn->prepare("INSERT INTO order_items (
            order_id, product_id, product_name, price, quantity, total,
            variation_id, variation_label, supplier_id,
            commission_rate, commission_amount, payment_fee_rate, payment_fee_amount,
            supplier_net_payable, settlement_status
        ) VALUES (
            :order_id, :product_id, :product_name, :price, :quantity, :total,
            :variation_id, :variation_label, :supplier_id,
            :comm_rate, :comm_amount, :fee_rate, :fee_amount,
            :net_payable, 'pending'
        )");

        return $stmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $productId,
            ':product_name' => $productName,
            ':price' => $price,
            ':quantity' => $quantity,
            ':total' => $total,
            ':variation_id' => $variationId ?: null,
            ':variation_label' => $variationLabel ?: null,
            ':supplier_id' => $supplierId,
            ':comm_rate' => $ded['comm_rate'],
            ':comm_amount' => $ded['comm_amount'],
            ':fee_rate' => $ded['fee_rate'],
            ':fee_amount' => $ded['fee_amount'],
            ':net_payable' => $ded['net'],
        ]);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM orders WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getByOrderNumber($orderNumber) {
        $stmt = $this->conn->prepare("SELECT * FROM orders WHERE order_number = :order_number");
        $stmt->execute([':order_number' => $orderNumber]);
        return $stmt->fetch();
    }

    public function getOrderItems($orderId) {
        $stmt = $this->conn->prepare("SELECT oi.*, s.business_name as supplier_name, s.supplier_code 
            FROM order_items oi 
            LEFT JOIN suppliers s ON s.id = oi.supplier_id 
            WHERE oi.order_id = :order_id");
        $stmt->execute([':order_id' => $orderId]);
        return $stmt->fetchAll();
    }

    public function getItems($orderId) {
        return $this->getOrderItems($orderId);
    }

    public function updatePaymentStatus($orderId, $status) {
        $stmt = $this->conn->prepare("UPDATE orders SET payment_status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $orderId]);
    }

    public function findOrderByPaymentReference(string $reference, ?int $excludeOrderId = null): ?array
    {
        $norm = strtoupper(trim($reference));
        if ($norm === '') {
            return null;
        }
        $sql = "SELECT id, order_number, payment_transaction_ref FROM orders WHERE UPPER(TRIM(COALESCE(payment_transaction_ref, ''))) = :ref";
        $params = [':ref' => $norm];
        if ($excludeOrderId !== null && $excludeOrderId > 0) {
            $sql .= " AND id != :eid";
            $params[':eid'] = $excludeOrderId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updatePaymentStatusWithReference(int $orderId, string $status, ?string $transactionRef = null): array
    {
        $ref = trim((string)$transactionRef);
        if ($status === 'paid' && $ref !== '') {
            $dup = $this->findOrderByPaymentReference($ref, $orderId);
            if ($dup) {
                return [
                    'success' => false,
                    'message' => 'Duplicate bank transaction reference! Reference "' . $ref . '" is already recorded for Order #' . ($dup['order_number'] ?? $dup['id']) . '.'
                ];
            }
        }

        if ($ref !== '') {
            $stmt = $this->conn->prepare("UPDATE orders SET payment_status = :status, payment_transaction_ref = :ref, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
            $ok = $stmt->execute([':status' => $status, ':ref' => $ref, ':id' => $orderId]);
        } else {
            $stmt = $this->conn->prepare("UPDATE orders SET payment_status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
            $ok = $stmt->execute([':status' => $status, ':id' => $orderId]);
        }

        return [
            'success' => $ok,
            'message' => $ok ? 'Payment status updated successfully.' : 'Failed to update payment status.'
        ];
    }

    public function markReceivedByCustomer(int $orderId, int $userId): array
    {
        $stmt = $this->conn->prepare("SELECT id, order_status, courier_receipt_path, customer_received_at FROM orders WHERE id = :id AND user_id = :uid LIMIT 1");
        $stmt->execute([':id' => $orderId, ':uid' => $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }
        $cur = strtolower((string)($order['order_status'] ?? ''));
        if (!in_array($cur, ['shipped', 'in_transit', 'delivered', 'completed'], true)) {
            return ['success' => false, 'message' => 'Order receipt confirmation is available once your order has been shipped.'];
        }

        $nextStatus = ($cur === 'completed') ? 'completed' : 'delivered';
        $upd = $this->conn->prepare("UPDATE orders SET order_status = :st, customer_received_at = COALESCE(customer_received_at, CURRENT_TIMESTAMP), updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :uid");
        $ok = $upd->execute([':st' => $nextStatus, ':id' => $orderId, ':uid' => $userId]);

        return [
            'success' => $ok,
            'message' => $ok ? 'Thank you! You have confirmed receipt of this order. You can now review your products below.' : 'Could not update order confirmation.'
        ];
    }

    public function updateOrderStatus($orderId, $status) {
        // Enforce Mandatory Pending Order Rule from SRS Section 8.2:
        // Order must remain Pending until courier receipt is uploaded.
        if (in_array($status, ['shipped', 'in_transit', 'delivered', 'completed'], true)) {
            $chk = $this->conn->prepare("SELECT courier_receipt_path FROM orders WHERE id = :id");
            $chk->execute([':id' => $orderId]);
            $rpath = $chk->fetchColumn();
            if (empty($rpath)) {
                throw new InvalidArgumentException("Cannot move order to '$status' without an uploaded courier receipt!");
            }
        }

        $stmt = $this->conn->prepare("UPDATE orders SET order_status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $orderId]);
    }

    /**
     * Supplier portal orders: Sri Lanka deliveries only.
     * International checkout orders are routed to the Admin Portal.
     */
    public function getBySupplier(int $supplierId, int $limit = 50) {
        $stmt = $this->conn->prepare("SELECT DISTINCT o.*, u.name as user_name,
            (SELECT SUM(total) FROM order_items WHERE order_id = o.id AND supplier_id = :sid) as supplier_subtotal,
            (SELECT SUM(total) FROM order_items WHERE order_id = o.id AND supplier_id = :sid_sub) as supplier_items_total,
            (SELECT SUM(supplier_net_payable) FROM order_items WHERE order_id = o.id AND supplier_id = :sid2) as supplier_net_total,
            (SELECT SUM(supplier_net_payable) FROM order_items WHERE order_id = o.id AND supplier_id = :sid_net) as supplier_net_payable,
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND supplier_id = :sid_cnt) as item_count
            FROM orders o
            JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN users u ON o.user_id = u.id
            WHERE oi.supplier_id = :sid3
              AND (
                    o.shipping_country IS NULL
                    OR TRIM(o.shipping_country) = ''
                    OR UPPER(TRIM(o.shipping_country)) IN ('LK', 'SRI LANKA')
              )
            ORDER BY o.created_at DESC
            LIMIT " . (int)$limit);
        $stmt->execute([
            ':sid' => $supplierId,
            ':sid_sub' => $supplierId,
            ':sid2' => $supplierId,
            ':sid_net' => $supplierId,
            ':sid_cnt' => $supplierId,
            ':sid3' => $supplierId
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Admin portal orders: international (non–Sri Lanka) deliveries only.
     */
    public function getInternationalOrders() {
        $stmt = $this->conn->prepare(
            "SELECT o.*, u.name as user_name
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.id
             WHERE o.shipping_country IS NOT NULL
               AND TRIM(o.shipping_country) <> ''
               AND UPPER(TRIM(o.shipping_country)) NOT IN ('LK', 'SRI LANKA')
             ORDER BY o.created_at DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function applyPaymentGatewaySurcharge(int $orderId, ?string $gateway, float $surcharge, float $newTotal): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE orders SET payment_gateway = :gateway, payment_surcharge = :surcharge, total = :total WHERE id = :id"
        );
        return $stmt->execute([
            ':gateway' => ($gateway !== null && $gateway !== '') ? $gateway : null,
            ':surcharge' => $surcharge,
            ':total' => $newTotal,
            ':id' => $orderId,
        ]);
    }

    public function updateShippingTracking(int $orderId, string $trackingId, string $courierCompany): bool {
        $stmt = $this->conn->prepare(
            "UPDATE orders
             SET tracking_id = :tracking_id, courier_company = :courier_company
             WHERE id = :id"
        );
        return $stmt->execute([
            ':tracking_id' => $trackingId,
            ':courier_company' => $courierCompany,
            ':id' => $orderId,
        ]);
    }

    public function getByUser($userId) {
        $stmt = $this->conn->prepare("SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT o.*, u.name as user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getByPaymentMethod($method) {
        $stmt = $this->conn->prepare("SELECT o.*, u.name as user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.payment_method = :method ORDER BY o.created_at DESC");
        $stmt->execute([':method' => $method]);
        return $stmt->fetchAll();
    }
}
