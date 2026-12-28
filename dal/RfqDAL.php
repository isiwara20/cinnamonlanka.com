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
            foreach ($this->db->query("SHOW COLUMNS FROM rfq_requests")->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $cols[strtolower((string)$c['Field'])] = true;
            }
            $alterStatements = [
                'unit'                   => "ALTER TABLE rfq_requests ADD COLUMN unit VARCHAR(40) NULL AFTER target_quantity",
                'target_price'           => "ALTER TABLE rfq_requests ADD COLUMN target_price DECIMAL(12,2) NULL AFTER unit",
                'currency'               => "ALTER TABLE rfq_requests ADD COLUMN currency VARCHAR(16) NOT NULL DEFAULT 'USD' AFTER target_price",
                'destination_port'       => "ALTER TABLE rfq_requests ADD COLUMN destination_port VARCHAR(255) NULL AFTER currency",
                'packaging_requirements' => "ALTER TABLE rfq_requests ADD COLUMN packaging_requirements TEXT NULL AFTER destination_port",
                'quotation_number'       => "ALTER TABLE rfq_requests ADD COLUMN quotation_number VARCHAR(50) NULL AFTER rfq_number",
                'quoted_currency'        => "ALTER TABLE rfq_requests ADD COLUMN quoted_currency VARCHAR(16) NULL AFTER quoted_price",
                'quoted_unit'            => "ALTER TABLE rfq_requests ADD COLUMN quoted_unit VARCHAR(40) NULL AFTER quoted_currency",
                'quoted_lead_time'       => "ALTER TABLE rfq_requests ADD COLUMN quoted_lead_time VARCHAR(120) NULL AFTER quoted_unit",
                'delivery_terms'         => "ALTER TABLE rfq_requests ADD COLUMN delivery_terms VARCHAR(120) NULL AFTER quoted_lead_time",
                'valid_until'            => "ALTER TABLE rfq_requests ADD COLUMN valid_until DATE NULL AFTER delivery_terms",
                'quoted_notes'           => "ALTER TABLE rfq_requests ADD COLUMN quoted_notes TEXT NULL AFTER valid_until",
                'admin_notes'            => "ALTER TABLE rfq_requests ADD COLUMN admin_notes TEXT NULL AFTER quoted_notes",
                'quoted_at'              => "ALTER TABLE rfq_requests ADD COLUMN quoted_at DATETIME NULL AFTER admin_notes",
            ];
            foreach ($alterStatements as $col => $sql) {
                if (!isset($cols[$col])) {
                    try {
                        $this->db->exec($sql);
                    } catch (\Throwable $e) {
                        // Ignore if already exists
                    }
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }
    }

    public function generateRfqNumber(): string
    {
        $year = date('Y');
        $rand = rand(1000, 9999);
        return "RFQ-$year-$rand";
    }

    public function generateQuotationNumber(): string
    {
        return 'QT-' . date('Y') . '-' . random_int(1000, 9999);
    }

    public function submitRfq(array $data): ?string
    {
        $rfqNum = $this->generateRfqNumber();
        $sql = "INSERT INTO rfq_requests (
            rfq_number, user_id, product_id, supplier_id,
            buyer_name, company_name, email, phone, country,
            product_name, target_quantity, unit, target_price, currency,
            destination_port, packaging_requirements, required_delivery_date, specifications, status
        ) VALUES (
            :num, :uid, :pid, :sid,
            :bname, :cname, :email, :phone, :country,
            :pname, :qty, :unit, :tprice, :curr,
            :port, :pkg, :rdate, :specs, 'submitted'
        )";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':num'    => $rfqNum,
            ':uid'    => $data['user_id'] ?? null,
            ':pid'    => $data['product_id'] ?? null,
            ':sid'    => $data['supplier_id'] ?? null,
            ':bname'  => trim($data['buyer_name'] ?? ''),
            ':cname'  => trim($data['company_name'] ?? ''),
            ':email'  => trim($data['email'] ?? ''),
            ':phone'  => trim($data['phone'] ?? ''),
            ':country'=> trim($data['country'] ?? 'Global'),
            ':pname'  => trim($data['product_name'] ?? ''),
            ':qty'    => trim($data['target_quantity'] ?? ''),
            ':unit'   => trim($data['unit'] ?? 'kg'),
            ':tprice' => isset($data['target_price']) && $data['target_price'] !== '' ? (float)$data['target_price'] : null,
            ':curr'   => trim($data['currency'] ?? 'USD'),
            ':port'   => trim($data['destination_port'] ?? ''),
            ':pkg'    => trim($data['packaging_requirements'] ?? ''),
            ':rdate'  => !empty($data['required_delivery_date']) ? $data['required_delivery_date'] : null,
            ':specs'  => trim($data['specifications'] ?? '')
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

    public function createQuotation(int $rfqId, array $quoteData): ?string
    {
        $existing = $this->getById($rfqId);
        if (!$existing) {
            return null;
        }
        $qtNumber = !empty($existing['quotation_number'])
            ? (string)$existing['quotation_number']
            : $this->generateQuotationNumber();

        $supplierId = isset($quoteData['supplier_id']) && (int)$quoteData['supplier_id'] > 0
            ? (int)$quoteData['supplier_id']
            : null;
        $quotedPrice = isset($quoteData['quoted_price']) ? round((float)$quoteData['quoted_price'], 2) : 0.0;
        $quotedCurrency = strtoupper(trim((string)($quoteData['quoted_currency'] ?? 'USD'))) ?: 'USD';
        $quotedUnit = trim((string)($quoteData['quoted_unit'] ?? ($existing['unit'] ?? 'kg'))) ?: 'kg';
        $leadTime = trim((string)($quoteData['quoted_lead_time'] ?? '10-14 business days'));
        $deliveryTerms = trim((string)($quoteData['delivery_terms'] ?? 'FOB Colombo'));
        $validUntil = !empty($quoteData['valid_until']) ? trim((string)$quoteData['valid_until']) : null;
        $notes = trim((string)($quoteData['admin_notes'] ?? ''));

        $sql = "UPDATE rfq_requests SET
                    quotation_number = :qt,
                    supplier_id = :sid,
                    quoted_price = :price,
                    quoted_currency = :qcurr,
                    quoted_unit = :qunit,
                    quoted_lead_time = :lead,
                    delivery_terms = :terms,
                    valid_until = :valid,
                    quoted_notes = :qnotes,
                    admin_notes = :anotes,
                    status = 'quoted',
                    quoted_at = COALESCE(quoted_at, CURRENT_TIMESTAMP),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':qt'     => $qtNumber,
            ':sid'    => $supplierId,
            ':price'  => $quotedPrice,
            ':qcurr'  => $quotedCurrency,
            ':qunit'  => $quotedUnit,
            ':lead'   => $leadTime,
            ':terms'  => $deliveryTerms,
            ':valid'  => $validUntil,
            ':qnotes' => $notes,
            ':anotes' => $notes,
            ':id'     => $rfqId,
        ]);

        return $ok ? $qtNumber : null;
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
            product_name, target_quantity, unit, target_price, currency,
            destination_port, packaging_requirements, specifications, status
        ) VALUES (
            :num, :uid, :pid, :sid,
            :bname, :cname, :email, :phone, :country,
            :pname, :qty, :unit, :tprice, :curr,
            :port, :pkg, :specs, 'submitted'
        )";

        $rawQty = trim((string)($data['estimated_quantity'] ?? $data['target_quantity'] ?? ''));
        $unit = trim((string)($data['unit'] ?? 'kg'));
        $targetPrice = (isset($data['target_price']) && $data['target_price'] !== '' && $data['target_price'] !== null)
            ? round((float)$data['target_price'], 2)
            : null;
        $currency = strtoupper(trim((string)($data['currency'] ?? 'USD'))) ?: 'USD';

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
            ':qty'     => $rawQty,
            ':unit'    => $unit,
            ':tprice'  => $targetPrice,
            ':curr'    => $currency,
            ':port'    => trim((string)($data['destination_port'] ?? '')),
            ':pkg'     => trim((string)($data['packaging_requirements'] ?? '')),
            ':specs'   => trim((string)($data['specifications'] ?? '')),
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

    /**
     * Fetch Wholesale RFQs belonging to a logged-in customer (matched by user_id or account email).
     */
    public function getByUser(int $userId, string $email = ''): array
    {
        $email = trim($email);
        $sql = "SELECT r.*,
                       r.buyer_name as full_name,
                       r.product_name as product_interest,
                       r.target_quantity as estimated_quantity,
                       p.name as catalog_product_name,
                       s.business_name as supplier_name,
                       s.supplier_code
                FROM rfq_requests r
                LEFT JOIN products p ON p.id = r.product_id
                LEFT JOIN suppliers s ON s.id = r.supplier_id
                WHERE ";
        $params = [];
        if ($email !== '') {
            $sql .= "(r.user_id = :uid OR (r.email IS NOT NULL AND r.email != '' AND LOWER(TRIM(r.email)) = LOWER(TRIM(:email)))) ";
            $params[':uid'] = $userId;
            $params[':email'] = $email;
        } else {
            $sql .= "r.user_id = :uid ";
            $params[':uid'] = $userId;
        }
        $sql .= "ORDER BY r.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch a single RFQ only if owned by the specified customer account.
     */
    public function getByIdForUser(int $rfqId, int $userId, string $email = ''): ?array
    {
        $email = trim($email);
        $sql = "SELECT r.*,
                       r.buyer_name as full_name,
                       r.product_name as product_interest,
                       r.target_quantity as estimated_quantity,
                       p.name as catalog_product_name,
                       s.business_name as supplier_name,
                       s.supplier_code
                FROM rfq_requests r
                LEFT JOIN products p ON p.id = r.product_id
                LEFT JOIN suppliers s ON s.id = r.supplier_id
                WHERE r.id = :id AND ";
        $params = [':id' => $rfqId, ':uid' => $userId];
        if ($email !== '') {
            $sql .= "(r.user_id = :uid OR (r.email IS NOT NULL AND r.email != '' AND LOWER(TRIM(r.email)) = LOWER(TRIM(:email)))) ";
            $params[':email'] = $email;
        } else {
            $sql .= "r.user_id = :uid ";
        }
        $sql .= "LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
