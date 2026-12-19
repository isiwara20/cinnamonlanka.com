<?php
/**
 * SettlementController - Marketplace Financial Settlements and Adjustments
 * Follows SRS Section 9.3 formula:
 * Net Payable = Eligible Orders Gross - Marketplace Commission (1%) - Payment Processing Fee (2.5%) - Adjustments
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

class SettlementController {
    private $settlementDAL;
    private $supplierDAL;

    public function __construct() {
        $this->settlementDAL = new SettlementDAL();
        $this->supplierDAL = new SupplierDAL();
    }

    /**
     * Admin generates a settlement payout batch for a supplier
     */
    public function generateSettlement() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $supplierId = intval($_POST['supplier_id'] ?? 0);
        $startDate = !empty($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-01', strtotime('-1 month'));
        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : date('Y-m-d');
        $currency = trim($_POST['currency'] ?? 'LKR');
        $notes = trim($_POST['notes'] ?? '');

        if ($supplierId <= 0) {
            $_SESSION['admin_error'] = 'Please select a valid supplier.';
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        // Get supplier calculation
        $summary = $this->settlementDAL->getUnsettledSummary($supplierId);

        if ($summary['gross_sales'] <= 0 && $summary['order_count'] == 0) {
            $_SESSION['admin_error'] = 'No eligible delivered orders to settle for this supplier at this time.';
            header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
            exit;
        }

        $data = [
            'supplier_id'             => $supplierId,
            'period_start'            => $startDate,
            'period_end'              => $endDate,
            'gross_amount'            => $summary['gross_sales'],
            'marketplace_commission'  => $summary['marketplace_commission'],
            'payment_processing_fees' => $summary['payment_processing_fees'],
            'authorized_adjustments'  => $summary['authorized_adjustments'],
            'net_payable'             => $summary['net_payable'],
            'currency'                => $currency,
            'notes'                   => $notes,
            'created_by'              => $_SESSION['user_id'] ?? null
        ];

        $settlementId = $this->settlementDAL->createSettlement($data);

        if ($settlementId) {
            $_SESSION['admin_success'] = "Settlement batch created successfully! (Net Payable: {$currency} " . number_format($summary['net_payable'], 2) . ")";
        } else {
            $_SESSION['admin_error'] = 'Failed to generate settlement batch.';
        }

        header('Location: ' . BASE_URL . 'admin/settlements.php');
        exit;
    }

    /**
     * Admin marks a settlement as paid, attaches payment reference and optional receipt slip
     */
    public function markAsPaid() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $settlementId = intval($_POST['settlement_id'] ?? 0);
        $paymentReference = trim($_POST['payment_reference'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'bank_transfer');

        if ($settlementId <= 0 || empty($paymentReference)) {
            $_SESSION['admin_error'] = 'Missing settlement ID or payment reference.';
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        // Check for duplicate Bank Transaction / EFT Reference across existing settlements
        $dupRef = $this->settlementDAL->findByPaymentReference($paymentReference, $settlementId);
        if ($dupRef) {
            $_SESSION['admin_error'] = "Duplicate Bank Transaction Reference! '{$paymentReference}' is already used on Settlement #" . ($dupRef['settlement_number'] ?? $dupRef['id']) . ".";
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        // Handle receipt upload if provided
        $receiptPath = null;
        if (!empty($_FILES['payment_receipt']['name'])) {
            $uploadDir = __DIR__ . '/../assets/uploads/settlements/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
        $receiptPath = $this->handleSlipUpload('SETTLE_' . $settlementId);

            $ext = strtolower(pathinfo($_FILES['payment_receipt']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $filename = 'SETTLE_' . $settlementId . '_' . time() . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($_FILES['payment_receipt']['tmp_name'], $dest)) {
                    $receiptPath = 'assets/uploads/settlements/' . $filename;
                }
            }
        }

        $updated = $this->settlementDAL->markPaid(
            $settlementId,
            $paymentReference,
            $receiptPath,
            $_SESSION['user_id'] ?? null,
            $paymentMethod
        );

        if ($updated) {
            $_SESSION['admin_success'] = "Settlement #{$settlementId} marked as PAID. Supplier statement updated.";
            $_SESSION['admin_success'] = "Settlement #{$settlementId} marked as PAID (Ref: {$paymentReference}). Supplier statement updated.";
        } else {
            $_SESSION['admin_error'] = 'Failed to mark settlement as paid.';
        }

        header('Location: ' . BASE_URL . 'admin/settlements.php');
        exit;
    }

    private function handleSlipUpload(string $prefix): ?string
    {
        if (empty($_FILES['payment_receipt']['name']) || empty($_FILES['payment_receipt']['tmp_name'])) {
            return null;
        }
        $uploadDir = __DIR__ . '/../assets/uploads/settlements/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $ext = strtolower(pathinfo($_FILES['payment_receipt']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }
        $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest = $uploadDir . $filename;
        if (move_uploaded_file($_FILES['payment_receipt']['tmp_name'], $dest)) {
            return 'assets/uploads/settlements/' . $filename;
        }
        return null;
    }

    /**
     * Admin adds a manual authorized adjustment (deduction or credit)
     */
    /**
     * Admin records a direct supplier payout made by Cinnamon Lanka.
     */
    public function recordManualPayment() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $supplierId = intval($_POST['supplier_id'] ?? 0);
        $settlementId = intval($_POST['settlement_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        $paymentReference = trim($_POST['payment_reference'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'bank_transfer');
        $paidDate = trim($_POST['paid_date'] ?? date('Y-m-d'));
        $notes = trim($_POST['notes'] ?? '');

        if ($supplierId <= 0 || $paymentReference === '') {
            $_SESSION['admin_error'] = 'Please select supplier and enter the Bank Transaction Reference.';
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $dupRef = $this->settlementDAL->findByPaymentReference($paymentReference, $settlementId > 0 ? $settlementId : null);
        if ($dupRef) {
            $_SESSION['admin_error'] = "Duplicate Bank Transaction Reference! '{$paymentReference}' is already used on Settlement #" . ($dupRef['settlement_number'] ?? $dupRef['id']) . ".";
            header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
            exit;
        }

        $receiptPath = $this->handleSlipUpload('PAY_' . $supplierId);
        $adminId = (int)($_SESSION['user_id'] ?? 1);

        // Pay against a specific supplier invoice / settlement batch when selected
        if ($settlementId > 0) {
            $invoice = $this->settlementDAL->getSettlementById($settlementId);
            if (!$invoice || (int)$invoice['supplier_id'] !== $supplierId) {
                $_SESSION['admin_error'] = 'Selected supplier invoice does not belong to this supplier.';
                header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
                exit;
            }
            if (strtolower((string)($invoice['payment_status'] ?? $invoice['status'] ?? '')) === 'paid') {
                $_SESSION['admin_error'] = 'Selected supplier invoice is already marked as paid.';
                header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
                exit;
            }

            $payNotes = trim("Paid via Record Supplier Payment ({$paymentMethod}). " . $notes);
            $ok = $this->settlementDAL->markPaid($settlementId, $paymentReference, $receiptPath, $adminId, $paymentMethod);
            if ($ok && $notes !== '') {
                $this->settlementDAL->updatePaymentRecord($settlementId, $paymentReference, $adminId, $receiptPath, $paymentMethod, $payNotes);
            }

            $invoiceLabel = $invoice['settlement_number'] ?? ('SETTLE-' . str_pad((string)$settlementId, 5, '0', STR_PAD_LEFT));
            $netAmt = (float)($invoice['net_payable'] ?? $invoice['net_payable_amount'] ?? 0);
            $_SESSION[$ok ? 'admin_success' : 'admin_error'] = $ok
                ? "Payment recorded against invoice {$invoiceLabel} (LKR " . number_format($netAmt, 2) . ", Ref: {$paymentReference})."
                : 'Failed to record payment against the selected invoice.';

            header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
            exit;
        }

        if ($amount <= 0) {
            $_SESSION['admin_error'] = 'Please select a supplier invoice, or enter a positive payout amount for a direct payment.';
            header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
            exit;
        }

        $id = $this->settlementDAL->createManualPayment(
            $supplierId,
            $amount,
            $paymentReference,
            $adminId,
            $paymentMethod,
            $receiptPath,
            $paidDate,
            $notes
        );

        if ($id) {
            $_SESSION['admin_success'] = "Supplier payment of LKR " . number_format($amount, 2) . " recorded (Ref: {$paymentReference}). Visible in Supplier Earnings & Payouts.";
        } else {
            $_SESSION['admin_error'] = 'Failed to record supplier payment.';
        }

        header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
        exit;
    }

    /**
     * Admin updates an existing paid settlement reference/notes/slip.
     */
    public function updatePayment() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $settlementId = intval($_POST['settlement_id'] ?? 0);
        $paymentReference = trim($_POST['payment_reference'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'bank_transfer');
        $notes = trim($_POST['notes'] ?? '');

        if ($settlementId <= 0 || $paymentReference === '') {
            $_SESSION['admin_error'] = 'Missing settlement ID or Bank Transaction Reference.';
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $dupRef = $this->settlementDAL->findByPaymentReference($paymentReference, $settlementId);
        if ($dupRef) {
            $_SESSION['admin_error'] = "Duplicate Bank Transaction Reference! '{$paymentReference}' is already used on Settlement #" . ($dupRef['settlement_number'] ?? $dupRef['id']) . ".";
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $receiptPath = $this->handleSlipUpload('UPD_' . $settlementId);
        $ok = $this->settlementDAL->updatePaymentRecord(
            $settlementId,
            $paymentReference,
            (int)($_SESSION['user_id'] ?? 1),
            $receiptPath,
            $paymentMethod,
            $notes
        );

        $_SESSION[$ok ? 'admin_success' : 'admin_error'] = $ok
            ? "Supplier payment #{$settlementId} updated (Ref: {$paymentReference})."
            : 'Failed to update payment record.';

        header('Location: ' . BASE_URL . 'admin/settlements.php');
        exit;
    }

    /**
     * Admin adds a manual authorized adjustment (deduction or credit)
     */
    public function addAdjustment() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $supplierId = intval($_POST['supplier_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        $type = trim($_POST['adjustment_type'] ?? 'deduction'); // deduction or credit
        $reason = trim($_POST['reason'] ?? '');
        $orderId = !empty($_POST['order_id']) ? intval($_POST['order_id']) : null;

        if ($supplierId <= 0 || $amount <= 0 || empty($reason)) {
            $_SESSION['admin_error'] = 'Please enter valid supplier, amount, and reason for the adjustment.';
            header('Location: ' . BASE_URL . 'admin/settlements.php');
            exit;
        }

        $adjustmentId = $this->settlementDAL->addAdjustment([
            'supplier_id'     => $supplierId,
            'order_id'        => $orderId,
            'adjustment_type' => $type,
            'amount'          => $amount,
            'reason'          => $reason,
            'created_by'      => $_SESSION['user_id'] ?? null
        ]);

        if ($adjustmentId) {
            $_SESSION['admin_success'] = "Adjustment of LKR " . number_format($amount, 2) . " ({$type}) recorded.";
        } else {
            $_SESSION['admin_error'] = 'Failed to record adjustment.';
        }

        header('Location: ' . BASE_URL . 'admin/settlements.php?supplier_id=' . $supplierId);
        exit;
    }
}
