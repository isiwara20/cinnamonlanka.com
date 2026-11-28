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

        // Handle receipt upload if provided
        $receiptPath = null;
        if (!empty($_FILES['payment_receipt']['name'])) {
            $uploadDir = __DIR__ . '/../assets/uploads/settlements/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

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
        } else {
            $_SESSION['admin_error'] = 'Failed to mark settlement as paid.';
        }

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
