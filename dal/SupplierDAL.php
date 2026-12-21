<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Supplier DAL
 */
require_once __DIR__ . '/../config/database.php';

class SupplierDAL
{
    private PDO $db;

    public function __construct()
    {
        $conn = Database::getInstance();
        if (!$conn) {
            throw new RuntimeException("Database connection failed in SupplierDAL");
        }
        $this->db = $conn;
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $cols = [];
            foreach ($this->db->query("SHOW COLUMNS FROM suppliers")->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $cols[strtolower((string)$c['Field'])] = true;
            }
            $alterStatements = [
                'whatsapp_number' => "ALTER TABLE suppliers ADD COLUMN whatsapp_number VARCHAR(30) NULL AFTER phone",
                'whatsapp_verified' => "ALTER TABLE suppliers ADD COLUMN whatsapp_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER whatsapp_number",
                'whatsapp_verified_at' => "ALTER TABLE suppliers ADD COLUMN whatsapp_verified_at DATETIME NULL AFTER whatsapp_verified",
                'province' => "ALTER TABLE suppliers ADD COLUMN province VARCHAR(100) NULL AFTER district",
                'business_description' => "ALTER TABLE suppliers ADD COLUMN business_description TEXT NULL AFTER province",
                'email_verified' => "ALTER TABLE suppliers ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER email",
                'email_verified_at' => "ALTER TABLE suppliers ADD COLUMN email_verified_at DATETIME NULL AFTER email_verified",
                'bank_document_path' => "ALTER TABLE suppliers ADD COLUMN bank_document_path VARCHAR(255) NULL AFTER bank_account_number",
                'custom_commission_rate' => "ALTER TABLE suppliers ADD COLUMN custom_commission_rate DECIMAL(5,2) NULL AFTER export_license_path",
                'verified_at' => "ALTER TABLE suppliers ADD COLUMN verified_at DATETIME NULL AFTER admin_notes",
            ];
            foreach ($alterStatements as $col => $sql) {
                if (!isset($cols[$col])) {
                    try {
                        $this->db->exec($sql);
                    } catch (\Throwable $e) {
                        // Ignore if already exists or lacks privileges
                    }
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }
    }

    public function findByNicOrPassport(string $nicPassport): ?array
    {
        $norm = strtoupper(preg_replace('/[\s\-]+/', '', trim($nicPassport)));
        if ($norm === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM suppliers
             WHERE UPPER(REPLACE(REPLACE(TRIM(COALESCE(nic_passport, '')), ' ', ''), '-', '')) = :norm
             LIMIT 1"
        );
        $stmt->execute([':norm' => $norm]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByBrNumber(string $brNumber): ?array
    {
        $norm = strtoupper(preg_replace('/[\s\-\/]+/', '', trim($brNumber)));
        if ($norm === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM suppliers
             WHERE UPPER(REPLACE(REPLACE(REPLACE(TRIM(COALESCE(business_reg_no, '')), ' ', ''), '-', ''), '/', '')) = :norm
             LIMIT 1"
        );
        $stmt->execute([':norm' => $norm]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email)) LIMIT 1");
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE UPPER(TRIM(supplier_code)) = UPPER(TRIM(:code)) LIMIT 1");
        $stmt->execute([':code' => trim($code)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getAll(?string $status = null, int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT s.*, 
                (SELECT COUNT(*) FROM products p WHERE p.supplier_id = s.id) as product_count,
                (SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.supplier_id = s.id AND o.order_status = 'pending') as pending_orders_count
                FROM suppliers s ";
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'all') {
            $sql .= "WHERE s.status = :status ";
            $params[':status'] = $status;
        }
        $sql .= "ORDER BY s.id DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVerifiedSuppliers(int $limit = 20): array
    {
        $stmt = $this->db->prepare("SELECT id, supplier_code, business_name, full_name, district, logo, created_at,
                                    (SELECT COUNT(*) FROM products WHERE supplier_id = suppliers.id AND approval_status = 'approved' AND status = 'active') as active_products
                                    FROM suppliers 
                                    WHERE status = 'verified' 
                                    ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function generateSupplierCode(): string
    {
        $stmt = $this->db->query("SELECT MAX(id) as max_id FROM suppliers");
        $max = (int)($stmt->fetchColumn() ?? 1000);
        return 'SL-SUP-' . ($max + 1001);
    }

    public function register(array $data): int
    {
        $code = $this->generateSupplierCode();
        $sql = "INSERT INTO suppliers (
            supplier_code, type, full_name, business_name, email, email_verified, email_verified_at,
            phone, whatsapp_number, whatsapp_verified, whatsapp_verified_at, password,
            nic_passport, business_reg_no, tin_no, address, district, province, business_description, logo,
            bank_name, bank_branch, bank_account_holder, bank_account_number,
            bank_document_path, nic_doc_front, nic_doc_back, br_certificate_path, export_license_path,
            status
        ) VALUES (
            :code, :type, :full_name, :business_name, :email, :email_verified, :email_verified_at,
            :phone, :whatsapp_number, :whatsapp_verified, :whatsapp_verified_at, :password,
            :nic_passport, :business_reg_no, :tin_no, :address, :district, :province, :business_description, :logo,
            :bank_name, :bank_branch, :bank_account_holder, :bank_account_number,
            :bank_document_path, :nic_doc_front, :nic_doc_back, :br_certificate_path, :export_license_path,
            'pending_review'
        )";

        $isEmailVerified = !empty($data['email_verified']) ? 1 : 0;
        $isWhatsappVerified = !empty($data['whatsapp_verified']) ? 1 : 0;
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':code' => $code,
            ':type' => $data['type'] ?? 'business',
            ':full_name' => trim($data['full_name'] ?? ''),
            ':business_name' => trim($data['business_name'] ?? $data['full_name'] ?? ''),
            ':email' => trim($data['email'] ?? ''),
            ':email_verified' => $isEmailVerified,
            ':email_verified_at' => $isEmailVerified ? ($data['email_verified_at'] ?? date('Y-m-d H:i:s')) : null,
            ':phone' => trim($data['phone'] ?? ''),
            ':whatsapp_number' => trim($data['whatsapp_number'] ?? $data['phone'] ?? ''),
            ':whatsapp_verified' => $isWhatsappVerified,
            ':whatsapp_verified_at' => $isWhatsappVerified ? ($data['whatsapp_verified_at'] ?? date('Y-m-d H:i:s')) : null,
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':nic_passport' => trim($data['nic_passport'] ?? ''),
            ':business_reg_no' => trim($data['business_reg_no'] ?? ''),
            ':tin_no' => trim($data['tin_no'] ?? ''),
            ':address' => trim($data['address'] ?? ''),
            ':district' => trim($data['district'] ?? ''),
            ':province' => trim($data['province'] ?? ''),
            ':business_description' => trim($data['business_description'] ?? ''),
            ':logo' => $data['logo'] ?? null,
            ':bank_name' => trim($data['bank_name'] ?? ''),
            ':bank_branch' => trim($data['bank_branch'] ?? ''),
            ':bank_account_holder' => trim($data['bank_account_holder'] ?? ''),
            ':bank_account_number' => trim($data['bank_account_number'] ?? ''),
            ':bank_document_path' => $data['bank_document_path'] ?? null,
            ':nic_doc_front' => $data['nic_doc_front'] ?? null,
            ':nic_doc_back' => $data['nic_doc_back'] ?? null,
            ':br_certificate_path' => $data['br_certificate_path'] ?? null,
            ':export_license_path' => $data['export_license_path'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status, ?string $notes = null, ?float $commissionRate = null): bool
    {
        $sql = "UPDATE suppliers SET status = :status, admin_notes = :notes";
        $params = [
            ':id' => $id,
            ':status' => $status,
            ':notes' => $notes
        ];
        if ($commissionRate !== null) {
            $sql .= ", custom_commission_rate = :comm";
            $params[':comm'] = $commissionRate;
        }
        if ($status === 'verified') {
            $sql .= ", verified_at = CURRENT_TIMESTAMP";
        }
        $sql .= " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function updateCommissionRate(int $id, ?float $rate): bool
    {
        $stmt = $this->db->prepare("UPDATE suppliers SET custom_commission_rate = :rate WHERE id = :id");
        return $stmt->execute([':id' => $id, ':rate' => $rate]);
    }

    public function updateProfile(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];
        $allowed = ['full_name', 'business_name', 'phone', 'whatsapp_number', 'whatsapp_verified', 'whatsapp_verified_at', 'address', 'district', 'province', 'business_description', 'logo',
                    'bank_name', 'bank_branch', 'bank_account_holder', 'bank_account_number',
                    'nic_doc_front', 'br_certificate_path', 'bank_document_path', 'email_verified', 'email_verified_at'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "`$f` = :$f";
                $params[":$f"] = $data[$f];
            }
        }
        if (empty($fields)) {
            return false;
        }
        $sql = "UPDATE suppliers SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function updatePassword(int $id, string $hashedPassword): bool
    {
        $stmt = $this->db->prepare("UPDATE suppliers SET password = :password, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        return $stmt->execute([
            ':id' => $id,
            ':password' => $hashedPassword
        ]);
    }

    public function updatePasswordByEmail(string $email, string $hashedPassword): bool
    {
        $stmt = $this->db->prepare("UPDATE suppliers SET password = :password, updated_at = CURRENT_TIMESTAMP WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))");
        return $stmt->execute([
            ':email' => trim($email),
            ':password' => $hashedPassword
        ]);
    }

    public function getEffectiveCommissionRate(int $supplierId): float
    {
        $sup = $this->getById($supplierId);
        if ($sup && $sup['custom_commission_rate'] !== null && is_numeric($sup['custom_commission_rate'])) {
            return (float)$sup['custom_commission_rate'];
        }
        try {
            if (!class_exists('SiteSettingsDAL')) {
                require_once __DIR__ . '/SiteSettingsDAL.php';
            }
            $val = (new SiteSettingsDAL())->get('marketplace_commission_percent');
            if ($val !== null && is_numeric($val)) {
                return (float)$val;
            }
        } catch (Throwable $e) {}
        return 1.00; // Default 1%
    }

    public function getSupplierMetrics(int $supplierId): array
    {
        // Total products
        $stmt = $this->db->prepare("SELECT 
            COUNT(*) as total_products,
            SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved_products,
            SUM(CASE WHEN approval_status IN ('pending', 'pending_approval') THEN 1 ELSE 0 END) as pending_products
            FROM products WHERE supplier_id = :sid");
        $stmt->execute([':sid' => $supplierId]);
        $prodStats = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_products' => 0, 'approved_products' => 0, 'pending_products' => 0];

        // Orders & Financials
        $stmt = $this->db->prepare("SELECT 
            COUNT(DISTINCT o.id) as total_orders,
            SUM(CASE WHEN o.order_status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
            SUM(CASE WHEN o.order_status = 'pending' AND (o.courier_receipt_path IS NULL OR o.courier_receipt_path = '') THEN 1 ELSE 0 END) as awaiting_courier_orders,
            SUM(CASE WHEN o.order_status IN ('shipped','in_transit','delivered','completed') THEN oi.total ELSE 0 END) as gross_sales,
            SUM(CASE WHEN o.order_status IN ('shipped','in_transit','delivered','completed') THEN oi.commission_amount ELSE 0 END) as total_commission,
            SUM(CASE WHEN o.order_status IN ('shipped','in_transit','delivered','completed') THEN oi.payment_fee_amount ELSE 0 END) as total_payment_fees,
            SUM(CASE WHEN o.order_status IN ('shipped','in_transit','delivered','completed') THEN oi.supplier_net_payable ELSE 0 END) as net_earnings
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE oi.supplier_id = :sid");
        $stmt->execute([':sid' => $supplierId]);
        $orderStats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_orders' => 0, 'pending_orders' => 0, 'awaiting_courier_orders' => 0,
            'gross_sales' => 0, 'total_commission' => 0, 'total_payment_fees' => 0, 'net_earnings' => 0
        ];

        // Paid & Pending Payouts
        $stmt = $this->db->prepare("SELECT 
            SUM(CASE WHEN payment_status = 'paid' THEN net_payable_amount ELSE 0 END) as total_paid,
            SUM(CASE WHEN payment_status IN ('pending', 'eligible', 'processing') THEN net_payable_amount ELSE 0 END) as pending_settlement
            FROM supplier_settlements WHERE supplier_id = :sid");
        $stmt->execute([':sid' => $supplierId]);
        $payoutStats = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_paid' => 0, 'pending_settlement' => 0];

        return array_merge($prodStats, $orderStats, $payoutStats);
    }

    /**
     * Dashboard Metrics compatible with supplier/index.php
     */
    public function getMetrics(int $supplierId): array
    {
        $m = $this->getSupplierMetrics($supplierId);
        $m['total_sales'] = (float)($m['gross_sales'] ?? 0);
        $m['total_orders'] = (int)($m['total_orders'] ?? 0);
        $m['total_commission_deducted'] = (float)($m['total_commission'] ?? 0);
        $m['pending_courier_count'] = (int)($m['awaiting_courier_orders'] ?? 0);
        return $m;
    }
}
