<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Settlement & Financial DAL
 * Implements SRS Section 9, 10 and Scope of Work Addendum Section 9.3
 * 
 * Formula:
 * Supplier Net Payable = Delivered Orders Gross - Marketplace Commission (1%) - Payment Processing Fee (2.5%) - Other Authorized Adjustments
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SiteSettingsDAL.php';
require_once __DIR__ . '/SupplierDAL.php';

class SettlementDAL
{
    private PDO $db;
    private SiteSettingsDAL $settingsDAL;

    public function __construct()
    {
        $conn = Database::getInstance();
        if (!$conn) {
            throw new RuntimeException("Database connection failed in SettlementDAL");
        }
        $this->db = $conn;
        $this->settingsDAL = new SiteSettingsDAL();
    }

    public function getDefaultCommissionRate(): float
    {
        $val = $this->settingsDAL->get('marketplace_commission_percent');
        return ($val !== null && is_numeric($val)) ? (float)$val : 1.00;
    }

    public function getDefaultPaymentProcessingFeeRate(): float
    {
        $val = $this->settingsDAL->get('payment_processing_fee_percent');
        return ($val !== null && is_numeric($val)) ? (float)$val : 2.50;
    }

    public function getDefaultPaymentProcessingFixedFee(): float
    {
        $val = $this->settingsDAL->get('payment_processing_fee_fixed');
        return ($val !== null && is_numeric($val)) ? (float)$val : 0.00;
    }

    public static function formatRateLabel(float $rate): string
    {
        $formatted = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
        return $formatted === '' ? '0' : $formatted;
    }

    /**
     * Compute financial deductions for an item or transaction.
     * 
     * @return array{gross: float, comm_rate: float, comm_amount: float, fee_rate: float, fee_amount: float, net: float}
     */
    public function calculateDeductions(float $grossAmount, ?float $customCommissionRate = null, ?float $customFeeRate = null, ?float $fixedFee = null): array
    {
        $commRate = $customCommissionRate ?? $this->getDefaultCommissionRate();
        $feeRate = $customFeeRate ?? $this->getDefaultPaymentProcessingFeeRate();
        $fixed = $fixedFee ?? $this->getDefaultPaymentProcessingFixedFee();

        $commAmount = round($grossAmount * ($commRate / 100.0), 2);
        $feeAmount = round(($grossAmount * ($feeRate / 100.0)) + $fixed, 2);
        $netPayable = max(0.00, round($grossAmount - $commAmount - $feeAmount, 2));

        return [
            'gross' => $grossAmount,
            'comm_rate' => $commRate,
            'comm_amount' => $commAmount,
            'fee_rate' => $feeRate,
            'fee_amount' => $feeAmount,
            'net' => $netPayable
        ];
    }

    /**
     * Get eligible items for settlement for a supplier.
     * Eligible orders: Delivered or Completed, with no active payout hold / dispute.
     */
    public function getEligibleItems(int $supplierId): array
    {
        $defaultCommRate = $this->getDefaultCommissionRate();
        $defaultFeeRate = $this->getDefaultPaymentProcessingFeeRate();
        $defaultFixedFee = $this->getDefaultPaymentProcessingFixedFee();

        $sql = "SELECT oi.*, o.order_number, o.created_at as order_date, o.order_status
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                WHERE oi.supplier_id = :sid
                AND (oi.settlement_status IN ('pending', 'eligible') OR oi.settlement_status IS NULL)
                AND o.order_status IN ('delivered', 'completed')
                AND NOT EXISTS (
                    SELECT 1 FROM complaints c 
                    WHERE c.order_id = o.id AND c.hold_supplier_payout = 1 AND c.status NOT IN ('resolved', 'closed', 'rejected')
                )
                ORDER BY o.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':sid' => $supplierId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ensure calculations are strictly populated according to SRS 9.3
        foreach ($items as &$item) {
            $gross = (float)$item['total'];
            $hasStoredComm = isset($item['commission_rate']) && $item['commission_rate'] !== null && (float)$item['commission_amount'] > 0;
            $hasStoredFee = isset($item['payment_fee_rate']) && $item['payment_fee_rate'] !== null && (float)$item['payment_fee_amount'] > 0;

            $commRate = $hasStoredComm ? (float)$item['commission_rate'] : $defaultCommRate;
            $feeRate = $hasStoredFee ? (float)$item['payment_fee_rate'] : $defaultFeeRate;

            $item['commission_rate'] = $commRate;
            $item['payment_fee_rate'] = $feeRate;

            $item['commission_amount'] = $hasStoredComm
                ? (float)$item['commission_amount']
                : round($gross * ($commRate / 100.0), 2);
            $item['payment_fee_amount'] = $hasStoredFee
                ? (float)$item['payment_fee_amount']
                : round(($gross * ($feeRate / 100.0)) + $defaultFixedFee, 2);
            $item['supplier_net_payable'] = max(0.00, round($gross - (float)$item['commission_amount'] - (float)$item['payment_fee_amount'], 2));
        }
        unset($item);

        return $items;
    }

    /**
     * Get summary of supplier pending, eligible, and paid balances.
     */
    public function getSupplierBalanceSummary(int $supplierId): array
    {
        $defaultCommRate = $this->getDefaultCommissionRate();
        $defaultFeeRate = $this->getDefaultPaymentProcessingFeeRate();

        // 1. Eligible items (ready for payout)
        $eligible = $this->getEligibleItems($supplierId);
        $eligibleGross = 0.00;
        $eligibleCommission = 0.00;
        $eligibleFees = 0.00;
        $eligibleNet = 0.00;
        foreach ($eligible as $item) {
            $eligibleGross += (float)$item['total'];
            $eligibleCommission += (float)$item['commission_amount'];
            $eligibleFees += (float)$item['payment_fee_amount'];
            $eligibleNet += (float)$item['supplier_net_payable'];
        }

        // 2. Adjustments (refunds, penalties, credits)
        $adjStmt = $this->db->prepare("SELECT 
            SUM(CASE WHEN type = 'fee_reversal' THEN -amount ELSE amount END) as total_adj 
            FROM supplier_adjustments WHERE supplier_id = :sid");
        $adjStmt->execute([':sid' => $supplierId]);
        $totalAdjustments = (float)($adjStmt->fetchColumn() ?? 0.00);

        // 3. Paid out historically
        $paidStmt = $this->db->prepare("SELECT SUM(net_payable_amount) FROM supplier_settlements WHERE supplier_id = :sid AND payment_status = 'paid'");
        $paidStmt->execute([':sid' => $supplierId]);
        $totalPaid = (float)($paidStmt->fetchColumn() ?? 0.00);

        // 4. Pending in transit (order placed, not yet delivered)
        $transitStmt = $this->db->prepare("SELECT 
            SUM(oi.total) as gross
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE oi.supplier_id = :sid
            AND o.order_status IN ('pending', 'receipt_uploaded', 'awaiting_admin_verification', 'processing', 'shipped', 'in_transit')");
        $transitStmt->execute([':sid' => $supplierId]);
        $inTransitGross = (float)($transitStmt->fetchColumn() ?? 0.00);
        $inTransitNet = max(0.00, round($inTransitGross - ($inTransitGross * ($defaultCommRate / 100)) - ($inTransitGross * ($defaultFeeRate / 100)), 2));

        $currentNetPayable = max(0.00, round($eligibleNet - $totalAdjustments, 2));

        return [
            'eligible_gross'      => round($eligibleGross, 2),
            'eligible_commission' => round($eligibleCommission, 2),
            'eligible_fees'       => round($eligibleFees, 2),
            'total_adjustments'   => round($totalAdjustments, 2),
            'current_net_payable' => round($currentNetPayable, 2),
            'in_transit_gross'    => round($inTransitGross, 2),
            'in_transit_net'      => round($inTransitNet, 2),
            'total_paid'          => round($totalPaid, 2),
            'eligible_item_count' => count($eligible)
        ];
    }

    /**
     * Create a settlement batch for a supplier.
     * Supports either an associative array or individual parameters.
     */
    public function createSettlement($supplierIdOrData, ?int $adminId = null, string $notes = ''): ?int
    {
        if (is_array($supplierIdOrData)) {
            $supplierId = (int)($supplierIdOrData['supplier_id'] ?? 0);
            $adminId = (int)($supplierIdOrData['created_by'] ?? $supplierIdOrData['admin_id'] ?? ($_SESSION['user_id'] ?? 1));
            $notes = (string)($supplierIdOrData['notes'] ?? '');
            $periodStart = !empty($supplierIdOrData['period_start']) ? $supplierIdOrData['period_start'] : date('Y-m-d', strtotime('-7 days'));
            $periodEnd = !empty($supplierIdOrData['period_end']) ? $supplierIdOrData['period_end'] : date('Y-m-d');
        } else {
            $supplierId = (int)$supplierIdOrData;
            $adminId = $adminId ?? (int)($_SESSION['user_id'] ?? 1);
            $periodStart = date('Y-m-d', strtotime('-7 days'));
            $periodEnd = date('Y-m-d');
        }

        $summary = $this->getSupplierBalanceSummary($supplierId);
        if ($summary['eligible_item_count'] === 0 || $summary['current_net_payable'] <= 0) {
            return null;
        }

        $settlementNumber = 'SETTLE-' . date('Ymd') . '-' . rand(1000, 9999);

        $sql = "INSERT INTO supplier_settlements (
            settlement_number, supplier_id, period_start, period_end,
            gross_sales_amount, marketplace_commission_amount, payment_processing_fee_amount,
            authorized_adjustments, net_payable_amount, payment_status, notes, admin_id
        ) VALUES (
            :num, :sid, :pstart, :pend,
            :gross, :comm, :fees, :adj, :net, 'eligible', :notes, :admin_id
        )";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':num' => $settlementNumber,
            ':sid' => $supplierId,
            ':pstart' => $periodStart,
            ':pend' => $periodEnd,
            ':gross' => $summary['eligible_gross'],
            ':comm' => $summary['eligible_commission'],
            ':fees' => $summary['eligible_fees'],
            ':adj' => $summary['total_adjustments'],
            ':net' => $summary['current_net_payable'],
            ':notes' => $notes,
            ':admin_id' => $adminId
        ]);

        if (!$ok) {
            return null;
        }

        $settlementId = (int)$this->db->lastInsertId();

        // Mark items as eligible / linked to this settlement
        $upd = $this->db->prepare("UPDATE order_items SET settlement_id = :set_id, settlement_status = 'eligible' 
            WHERE supplier_id = :sid AND (settlement_id IS NULL OR settlement_id = 0) AND order_id IN (
                SELECT id FROM orders WHERE order_status IN ('delivered', 'completed')
            )");
        $upd->execute([':set_id' => $settlementId, ':sid' => $supplierId]);

        return $settlementId;
    }

    /**
     * Admin mark settlement as paid with bank reference & receipt.
     */
    public function markAsPaid(int $settlementId, int $adminId, string $reference, ?string $receiptPath = null, string $notes = ''): bool
    {
        $stmt = $this->db->prepare("UPDATE supplier_settlements SET 
            payment_status = 'paid',
            payment_reference = :ref,
            payment_receipt_path = :rpath,
            paid_at = CURRENT_TIMESTAMP,
            admin_id = :aid,
            notes = CONCAT(IFNULL(notes, ''), '\n', :notes),
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id");

        $ok = $stmt->execute([
            ':id' => $settlementId,
            ':ref' => trim($reference),
            ':rpath' => $receiptPath,
            ':aid' => $adminId,
            ':notes' => trim($notes)
        ]);

        if ($ok) {
            $this->db->prepare("UPDATE order_items SET settlement_status = 'paid' WHERE settlement_id = :id")->execute([':id' => $settlementId]);
        }

        return $ok;
    }

    public function findByPaymentReference(string $reference, ?int $excludeSettlementId = null): ?array
    {
        $norm = strtoupper(trim($reference));
        if ($norm === '') {
            return null;
        }
        $sql = "SELECT id, settlement_number, supplier_id, payment_reference FROM supplier_settlements WHERE UPPER(TRIM(COALESCE(payment_reference, ''))) = :ref";
        $params = [':ref' => $norm];
        if ($excludeSettlementId !== null && $excludeSettlementId > 0) {
            $sql .= " AND id != :eid";
            $params[':eid'] = $excludeSettlementId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Alias for markAsPaid
     */
    /**
     * Record a direct supplier payment made by Cinnamon Lanka from Admin Portal.
     */
    public function createManualPayment(
        int $supplierId,
        float $amount,
        string $reference,
        int $adminId,
        string $paymentMethod = 'bank_transfer',
        ?string $receiptPath = null,
        string $paidDate = '',
        string $notes = ''
    ): ?int {
        $settlementNumber = 'PAY-' . date('Ymd') . '-' . rand(1000, 9999);
        $paidAt = ($paidDate !== '' && strtotime($paidDate)) ? date('Y-m-d H:i:s', strtotime($paidDate)) : date('Y-m-d H:i:s');
        $today = substr($paidAt, 0, 10);
        $fullNotes = trim("Payment by Cinnamon Lanka ({$paymentMethod}). " . $notes);

        $sql = "INSERT INTO supplier_settlements (
            settlement_number, supplier_id, period_start, period_end,
            gross_sales_amount, marketplace_commission_amount, payment_processing_fee_amount,
            authorized_adjustments, net_payable_amount, payment_status, payment_reference,
            payment_receipt_path, paid_at, notes, admin_id
        ) VALUES (
            :num, :sid, :pstart, :pend,
            :gross, 0.00, 0.00, 0.00, :net, 'paid', :ref,
            :rpath, :paid_at, :notes, :aid
        )";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':num'     => $settlementNumber,
            ':sid'     => $supplierId,
            ':pstart'  => $today,
            ':pend'    => $today,
            ':gross'   => $amount,
            ':net'     => $amount,
            ':ref'     => trim($reference),
            ':rpath'   => $receiptPath,
            ':paid_at' => $paidAt,
            ':notes'   => $fullNotes,
            ':aid'     => $adminId,
        ]);

        return $ok ? (int)$this->db->lastInsertId() : null;
    }

    public function updatePaymentRecord(
        int $settlementId,
        string $reference,
        int $adminId,
        ?string $receiptPath = null,
        string $paymentMethod = 'bank_transfer',
        string $notes = ''
    ): bool {
        $sql = "UPDATE supplier_settlements SET
                payment_reference = :ref,
                admin_id = :aid,
                notes = :notes,
                updated_at = CURRENT_TIMESTAMP";
        $params = [
            ':id'    => $settlementId,
            ':ref'   => trim($reference),
            ':aid'   => $adminId,
            ':notes' => trim("Updated payment ({$paymentMethod}). " . $notes),
        ];
        if ($receiptPath !== null && $receiptPath !== '') {
            $sql .= ", payment_receipt_path = :rpath";
            $params[':rpath'] = $receiptPath;
        }
        $sql .= " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Alias for markAsPaid
     */
    public function markPaid(int $settlementId, string $reference, ?string $receiptPath = null, ?int $adminId = null, string $paymentMethod = 'bank_transfer'): bool
    {
        $adminId = $adminId ?? (int)($_SESSION['user_id'] ?? 1);
        $notes = "Disbursed via " . htmlspecialchars($paymentMethod);
        return $this->markAsPaid($settlementId, $adminId, $reference, $receiptPath, $notes);
    }

    /**
     * Add Authorized Adjustment (Credit/Debit)
     * Supports either an associative array or individual parameters.
     */
    public function addAdjustment($supplierIdOrData, ?int $orderId = null, float $amount = 0.0, string $type = 'custom_adjustment', string $reason = '', ?int $adminId = null): bool
    {
        if (is_array($supplierIdOrData)) {
            $supplierId = (int)($supplierIdOrData['supplier_id'] ?? 0);
            $orderId = !empty($supplierIdOrData['order_id']) ? (int)$supplierIdOrData['order_id'] : null;
            $amount = (float)($supplierIdOrData['amount'] ?? 0.0);
            $type = (string)($supplierIdOrData['adjustment_type'] ?? $supplierIdOrData['type'] ?? 'custom_adjustment');
            $reason = (string)($supplierIdOrData['reason'] ?? '');
            $adminId = (int)($supplierIdOrData['created_by'] ?? $supplierIdOrData['authorized_by_admin_id'] ?? ($_SESSION['user_id'] ?? 1));
        } else {
            $supplierId = (int)$supplierIdOrData;
            $adminId = $adminId ?? (int)($_SESSION['user_id'] ?? 1);
        }

        // Validate type against ENUM
        $validTypes = ['refund_deduction', 'chargeback', 'fee_reversal', 'custom_adjustment', 'penalty'];
        if (!in_array($type, $validTypes, true)) {
            $type = ($type === 'credit') ? 'fee_reversal' : 'custom_adjustment';
        }

        $stmt = $this->db->prepare("INSERT INTO supplier_adjustments (supplier_id, order_id, amount, type, reason, authorized_by_admin_id) VALUES (:sid, :oid, :amt, :type, :reason, :aid)");
        return $stmt->execute([
            ':sid' => $supplierId,
            ':oid' => $orderId,
            ':amt' => $amount,
            ':type' => $type,
            ':reason' => trim($reason),
            ':aid' => $adminId
        ]);
    }

    /**
     * Get all settlements with aliased columns for backward/forward compatibility
     */
    public function getSettlements(?int $supplierId = null, int $limit = 50): array
    {
        $sql = "SELECT ss.*, 
                       ss.gross_sales_amount AS gross_amount,
                       ss.marketplace_commission_amount AS marketplace_commission,
                       ss.payment_processing_fee_amount AS payment_processing_fees,
                       ss.net_payable_amount AS net_payable,
                       ss.payment_status AS status,
                       s.business_name, s.full_name, s.supplier_code, s.bank_name, s.bank_branch, s.bank_account_number, s.bank_account_holder
                FROM supplier_settlements ss
                JOIN suppliers s ON s.id = ss.supplier_id ";
        $params = [];
        if ($supplierId !== null) {
            $sql .= "WHERE ss.supplier_id = :sid ";
            $params[':sid'] = $supplierId;
        }
        $sql .= "ORDER BY ss.id DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSettlementById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT ss.*, 
            ss.gross_sales_amount AS gross_amount,
            ss.marketplace_commission_amount AS marketplace_commission,
            ss.net_payable_amount AS net_payable,
            ss.payment_status AS status,
            s.business_name, s.full_name, s.email, s.phone, s.supplier_code, s.bank_name, s.bank_branch, s.bank_account_number, s.bank_account_holder
            FROM supplier_settlements ss
            JOIN suppliers s ON s.id = ss.supplier_id
            WHERE ss.id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Unsettled balance summary helper matching SRS section 9.3
     */
    public function getUnsettledSummary(int $supplierId): array
    {
        $b = $this->getSupplierBalanceSummary($supplierId);
        return [
            'gross_sales'             => $b['eligible_gross'],
            'marketplace_commission'  => $b['eligible_commission'],
            'payment_processing_fees' => $b['eligible_fees'],
            'authorized_adjustments'  => $b['total_adjustments'],
            'net_payable'             => $b['current_net_payable'],
            'order_count'             => $b['eligible_item_count'],
            'in_transit_gross'        => $b['in_transit_gross'],
            'in_transit_net'          => $b['in_transit_net']
        ];
    }

    public function getBySupplier(int $supplierId): array
    {
        return $this->getSettlements($supplierId);
    }

    public function getAll(): array
    {
        return $this->getSettlements(null);
    }

    /**
     * Unpaid settlement invoices/batches for a supplier (for Record Payment invoice picker).
     */
    public function getUnpaidBySupplier(int $supplierId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ss.*,
                    ss.gross_sales_amount AS gross_amount,
                    ss.net_payable_amount AS net_payable,
                    ss.payment_status AS status,
                    s.business_name, s.full_name, s.supplier_code
             FROM supplier_settlements ss
             JOIN suppliers s ON s.id = ss.supplier_id
             WHERE ss.supplier_id = :sid
               AND LOWER(TRIM(COALESCE(ss.payment_status, 'pending'))) NOT IN ('paid')
             ORDER BY ss.id DESC"
        );
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Map of supplier_id => unpaid settlement invoices (for JS invoice picker).
     */
    public function getUnpaidInvoicesGroupedBySupplier(): array
    {
        $stmt = $this->db->query(
            "SELECT ss.id, ss.settlement_number, ss.supplier_id, ss.period_start, ss.period_end,
                    ss.net_payable_amount AS net_payable, ss.payment_status AS status
             FROM supplier_settlements ss
             WHERE LOWER(TRIM(COALESCE(ss.payment_status, 'pending'))) NOT IN ('paid')
             ORDER BY ss.id DESC"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $grouped = [];
        foreach ($rows as $row) {
            $sid = (int)$row['supplier_id'];
            if (!isset($grouped[$sid])) {
                $grouped[$sid] = [];
            }
            $grouped[$sid][] = $row;
        }
        return $grouped;
    }

    public function getAdjustments(int $supplierId): array
    {
        $stmt = $this->db->prepare("SELECT *, type AS adjustment_type FROM supplier_adjustments WHERE supplier_id = :sid ORDER BY id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
