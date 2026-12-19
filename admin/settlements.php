<?php
/**
 * Admin Settlements & Payouts Management
 * Strictly implements SRS Addendum Section 9.3:
 * Supplier Net Payable = Eligible Transaction Amount - Marketplace Commission (1%) - Payment Processing Fee (2.5%) - Other Authorized Adjustments
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$settlementDAL = new SettlementDAL();
$supplierDAL = new SupplierDAL();
$currentPage = 'settlements';
$adminName = $_SESSION['user_name'] ?? 'Admin';

$message = '';
$messageType = '';
if (function_exists('admin_flash_consume')) {
    $flash = admin_flash_consume();
    if ($flash['message'] !== '') {
        $message = $flash['message'];
        $messageType = $flash['type'];
    }
}

// Handle payout batch generation, mark as paid, and adjustments
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../controllers/SettlementController.php';
    $controller = new SettlementController();

    $action = $_POST['action'] ?? '';
    if ($action === 'generate_batch') {
        $controller->generateSettlement();
    } elseif ($action === 'mark_paid') {
        $controller->markAsPaid();
    } elseif ($action === 'record_payment') {
        $controller->recordManualPayment();
    } elseif ($action === 'update_payment') {
        $controller->updatePayment();
    } elseif ($action === 'add_adjustment') {
        $controller->addAdjustment();
    }
}

$suppliers = $supplierDAL->getAll('verified');
$allSettlements = $settlementDAL->getAll();
$unpaidInvoicesBySupplier = $settlementDAL->getUnpaidInvoicesGroupedBySupplier();

$commRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultCommissionRate());
$feeRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultPaymentProcessingFeeRate());
$fixedFeeVal = $settlementDAL->getDefaultPaymentProcessingFixedFee();
$fixedFeeSuffix = $fixedFeeVal > 0 ? ' + LKR ' . number_format($fixedFeeVal, 2) : '';

// Get summary for selected supplier or first supplier
$selectedSupplierId = isset($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : ($suppliers[0]['id'] ?? 1);
$unsettled = $settlementDAL->getUnsettledSummary($selectedSupplierId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Settlements & Payouts - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .cl-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-paid { background: #dcfce7; color: #15803d; }
        .badge-pending { background: #fef3c7; color: #b45309; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php require_once __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content" style="padding: 24px;">
                <?php if (isset($_SESSION['admin_success'])): ?>
                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 18px; border-radius:8px; margin-bottom:20px;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_success']); unset($_SESSION['admin_success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['admin_error'])): ?>
                    <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:12px 18px; border-radius:8px; margin-bottom:20px;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_error']); unset($_SESSION['admin_error']); ?>
                    </div>
                <?php endif; ?>

                <div class="page-header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                    <div>
                        <h2 style="font-size:22px; font-weight:700; color:#1E1510; margin:0;">Supplier Settlements & Export Payouts</h2>
                        <p style="font-size:13px; color:#64748b; margin-top:2px;">Audited <?php echo $commRateLabel; ?>% commission &amp; <?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?> payment processing reconciliation</p>
                    </div>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <a href="<?php echo BASE_URL; ?>admin/payment-methods.php" style="background:#fff; color:#1E1510; border:1px solid #cbd5e1; padding:10px 14px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-percentage" style="color:#B37812;"></i> Edit Fee Rates
                        </a>
                        <button onclick="document.getElementById('recordPaymentModal').style.display='flex'" style="background:#059669; color:#fff; border:none; padding:10px 16px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-money-check-alt"></i> Record Supplier Payment
                        </button>
                        <button onclick="document.getElementById('adjustmentModal').style.display='flex'" style="background:#64748b; color:#fff; border:none; padding:10px 16px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-sliders-h"></i> Add Adjustment (Credit/Debit)
                        </button>
                    </div>
                </div>

                <!-- FORMULA BANNER -->
                <div class="formula-banner" style="background:#1E1510; color:#fff; border-radius:12px; padding:20px; margin-bottom:24px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <span style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#D6C8B4; font-weight:600;">SRS 9.3 Financial Algorithm</span>
                        <div style="font-size:15px; font-weight:700; color:#fff; font-family:monospace; margin-top:4px;">
                            Supplier Net = Delivered Orders Gross − <?php echo $commRateLabel; ?>% Marketplace Fee − <?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?> Payment Fee − Adjustments
                        </div>
                    </div>
                    <form method="GET" action="settlements.php" class="formula-select-form" style="display:flex; gap:8px;">
                        <select name="supplier_id" onchange="this.form.submit()" style="padding:8px 12px; border-radius:6px; border:none; font-size:13px; background:#fff; color:#1E1510; font-weight:600;">
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?php echo $sup['id']; ?>" <?php echo $selectedSupplierId == $sup['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sup['business_name'] ?: $sup['full_name']); ?> (<?php echo htmlspecialchars($sup['supplier_code']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <!-- UNSETTLED CARDS FOR SELECTED SUPPLIER -->
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:20px;">
                    <div style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:600;">Unsettled Gross Sales</p>
                        <h3 style="font-size:22px; font-weight:700; color:#1E1510; margin-top:4px;">
                            LKR <?php echo number_format($unsettled['gross_sales'] ?? 0, 2); ?>
                        </h3>
                        <span style="font-size:11.5px; color:#64748b;"><?php echo (int)($unsettled['order_count'] ?? 0); ?> Delivered Order(s)</span>
                    </div>

                    <div style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:600;">Marketplace Fee (<?php echo $commRateLabel; ?>%)</p>
                        <h3 style="font-size:22px; font-weight:700; color:var(--admin-btn-color, #B37812); margin-top:4px;">
                            -LKR <?php echo number_format($unsettled['marketplace_commission'] ?? 0, 2); ?>
                        </h3>
                        <span style="font-size:11.5px; color:#64748b;">Configurable in Admin Settings</span>
                    </div>

                    <div style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:600;">Payment Processing (<?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?>)</p>
                        <h3 style="font-size:22px; font-weight:700; color:#64748b; margin-top:4px;">
                            -LKR <?php echo number_format($unsettled['payment_processing_fees'] ?? 0, 2); ?>
                        </h3>
                        <span style="font-size:11.5px; color:#64748b;">Processing deduction</span>
                    </div>

                    <div style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06); border-left:4px solid #10b981;">
                        <p style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:600;">Net Payable to Supplier</p>
                        <h3 style="font-size:22px; font-weight:700; color:#059669; margin-top:4px;">
                            LKR <?php echo number_format($unsettled['net_payable'] ?? 0, 2); ?>
                        </h3>
                        <?php if (($unsettled['net_payable'] ?? 0) > 0): ?>
                            <form method="POST" action="settlements.php" style="margin-top:8px;">
                                <input type="hidden" name="action" value="generate_batch">
                                <input type="hidden" name="supplier_id" value="<?php echo $selectedSupplierId; ?>">
                                <button type="submit" style="background:#059669; color:#fff; border:none; padding:4px 10px; border-radius:4px; font-size:11.5px; font-weight:600; cursor:pointer;">
                                    <i class="fas fa-file-invoice"></i> Create Payout Batch
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($unsettled['in_transit_count']) && $unsettled['in_transit_count'] > 0): ?>
                    <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:12px 18px; margin-bottom:24px; display:flex; align-items:center; gap:12px; font-size:13px; color:#1e40af;">
                        <i class="fas fa-truck-loading" style="font-size:18px; color:#3b82f6;"></i>
                        <div>
                            <strong>Pending Delivery:</strong> This supplier currently has <strong>LKR <?php echo number_format($unsettled['in_transit_gross'] ?? 0, 2); ?></strong> in <strong><?php echo (int)$unsettled['in_transit_count']; ?> Processing/In-Transit order(s)</strong>. Per SRS 9.3, funds become eligible for payout once orders reach <em>Delivered</em> or <em>Completed</em> status.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- ALL SETTLEMENT BATCHES TABLE -->
                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                    <div style="padding:18px 24px; border-bottom:1px solid #f1f5f9;">
                        <h3 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;">All Supplier Settlement Batches</h3>
                    </div>
                    <table id="settlementsTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">Batch ID</th>
                                    <th style="padding:14px 18px;">Supplier</th>
                                    <th style="padding:14px 18px;">Period</th>
                                    <th style="padding:14px 18px;">Gross Sales</th>
                                    <th style="padding:14px 18px;">1% Comm.</th>
                                    <th style="padding:14px 18px;">Net Payable</th>
                                    <th style="padding:14px 18px;">Status</th>
                                    <th style="padding:14px 18px; text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($allSettlements)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align:center; padding:40px; color:#94a3b8;">
                                            <i class="fas fa-file-invoice-dollar" style="font-size:36px; margin-bottom:10px;"></i>
                                            <p>No settlement payout batches generated yet.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($allSettlements as $st): ?>
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <strong>#SETTLE-<?php echo str_pad($st['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                                <?php if (!empty($st['payment_reference'])): ?>
                                                    <div style="font-size:11px; color:#64748b;">Ref: <?php echo htmlspecialchars($st['payment_reference']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($st['business_name'] ?: $st['full_name']); ?></div>
                                                <span style="font-size:11px; color:var(--admin-btn-color, #B37812); font-family:monospace;"><?php echo htmlspecialchars($st['supplier_code']); ?></span>
                                            </td>
                                            <td style="padding:14px 18px; font-size:12.5px;">
                                                <?php echo date('M d, Y', strtotime($st['period_start'])); ?> — <?php echo date('M d, Y', strtotime($st['period_end'])); ?>
                                            </td>
                                            <td style="padding:14px 18px;">LKR <?php echo number_format($st['gross_sales_amount'] ?? $st['gross_amount'] ?? 0, 2); ?></td>
                                            <td style="padding:14px 18px; color:var(--admin-btn-color, #B37812);">-LKR <?php echo number_format($st['marketplace_commission_amount'] ?? $st['marketplace_commission'] ?? 0, 2); ?></td>
                                            <td style="padding:14px 18px;">
                                                <strong style="color:#059669; font-size:14px;">LKR <?php echo number_format($st['net_payable_amount'] ?? $st['net_payable'] ?? 0, 2); ?></strong>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php $statusVal = strtolower($st['payment_status'] ?? $st['status'] ?? 'pending'); ?>
                                                <span class="cl-badge <?php echo $statusVal === 'paid' ? 'badge-paid' : 'badge-pending'; ?>">
                                                    <?php echo strtoupper($statusVal); ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                            <td style="padding:14px 18px; text-align:right; white-space:nowrap;">
                                                <?php if ($statusVal !== 'paid'): ?>
                                                    <button onclick="openMarkPaidModal(<?php echo htmlspecialchars(json_encode($st)); ?>)" style="background:#059669; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:600;">
                                                        <i class="fas fa-check"></i> Mark as Paid
                                                    </button>
                                                <?php else: ?>
                                                    <?php if (!empty($st['payment_receipt_path'])): ?>
                                                        <a href="<?php echo BASE_URL . $st['payment_receipt_path']; ?>" target="_blank" style="color:var(--admin-btn-color, #B37812); font-size:12.5px; text-decoration:none; font-weight:600;">
                                                            <i class="fas fa-file-pdf"></i> Bank Slip
                                                        <a href="<?php echo BASE_URL . $st['payment_receipt_path']; ?>" target="_blank" style="color:var(--admin-btn-color, #B37812); font-size:12px; text-decoration:none; font-weight:600; margin-right:8px;">
                                                            <i class="fas fa-file-pdf"></i> Slip
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="color:#16a34a; font-size:12px; font-weight:600;">✓ Disbursed</span>
                                                    <?php endif; ?>
                                                    <button onclick="openEditPaymentModal(<?php echo htmlspecialchars(json_encode($st)); ?>)" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:5px 10px; border-radius:6px; font-size:11.5px; cursor:pointer; font-weight:600;">
                                                        <i class="fas fa-edit"></i> Update
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <!-- MARK AS PAID MODAL -->
    <div id="markPaidModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:500px; width:100%; padding:24px; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="markPaidTitle">Disburse Supplier Payout</h3>
                <button onclick="document.getElementById('markPaidModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <form method="POST" action="settlements.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="mark_paid">
                <input type="hidden" name="settlement_id" id="paidSettlementId">

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Bank Transaction / EFT Reference <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="payment_reference" required placeholder="e.g. BOC-EFT-99281928" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payment Method</label>
                    <select name="payment_method" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                        <option value="bank_transfer">Sri Lankan Bank Transfer (SLIPS / CEFTS)</option>
                        <option value="wire_transfer">International Wire / SWIFT</option>
                        <option value="cheque">Company Cheque</option>
                    </select>
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Upload Bank Transfer Receipt Slip (PDF/JPG/PNG)</label>
                    <input type="file" name="payment_receipt" accept=".pdf,.jpg,.jpeg,.png" style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('markPaidModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:#059669; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Confirm Bank Transfer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADJUSTMENT MODAL -->
    <div id="adjustmentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:500px; width:100%; padding:24px; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;">Add Authorized Adjustment</h3>
                <button onclick="document.getElementById('adjustmentModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <form method="POST" action="settlements.php">
                <input type="hidden" name="action" value="add_adjustment">

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Supplier</label>
                    <select name="supplier_id" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?> (<?php echo htmlspecialchars($s['supplier_code']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Type</label>
                        <select name="adjustment_type" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                            <option value="refund_deduction">Refund Deduction (-)</option>
                            <option value="chargeback">Chargeback / Dispute Hold (-)</option>
                            <option value="penalty">Quality / Compliance Penalty (-)</option>
                            <option value="custom_adjustment">Custom Debit Adjustment (-)</option>
                            <option value="fee_reversal">Fee Reversal / Credit (+)</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Amount (LKR) <span style="color:#ef4444;">*</span></label>
                        <input type="number" step="0.01" name="amount" required placeholder="500.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Audit Reason / Authorization Note <span style="color:#ef4444;">*</span></label>
                    <textarea name="reason" rows="3" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;" placeholder="e.g. Return shipping deduction for Order #1002 or promotional export bonus"></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('adjustmentModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Record Adjustment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- RECORD DIRECT SUPPLIER PAYMENT MODAL -->
    <div id="recordPaymentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:520px; width:100%; padding:24px; box-shadow:0 20px 40px rgba(0,0,0,0.2); max-height:90vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;"><i class="fas fa-money-check-alt" style="color:#059669; margin-right:6px;"></i> Record Supplier Payment by Cinnamon Lanka</h3>
                <button onclick="document.getElementById('recordPaymentModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>
            <form method="POST" action="settlements.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="record_payment">
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Supplier <span style="color:#ef4444;">*</span></label>
                    <select name="supplier_id" id="recordPaymentSupplier" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;" onchange="refreshRecordPaymentInvoices()">
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $selectedSupplierId == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?> (<?php echo htmlspecialchars($s['supplier_code']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Supplier Invoice / Settlement Batch <span style="color:#ef4444;">*</span></label>
                    <select name="settlement_id" id="recordPaymentInvoice" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;" onchange="onRecordPaymentInvoiceChange()">
                        <option value="">— Select unpaid invoice —</option>
                        <option value="0">Direct payment (no invoice)</option>
                    </select>
                    <p style="margin:6px 0 0; font-size:11.5px; color:#64748b;">Select the specific unpaid settlement invoice to clear, or choose Direct payment for an ad-hoc payout.</p>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Amount Paid (LKR)</label>
                        <input type="number" step="0.01" min="0" name="amount" id="recordPaymentAmount" placeholder="Auto-filled from invoice" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payment Date</label>
                        <input type="date" name="paid_date" value="<?php echo date('Y-m-d'); ?>" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Bank Transaction / EFT Reference <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="payment_reference" required placeholder="e.g. COM-CEFTS-2026-88123" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payment Method</label>
                    <select name="payment_method" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                        <option value="bank_transfer">Sri Lankan Bank Transfer (SLIPS / CEFTS)</option>
                        <option value="wire_transfer">International Wire / SWIFT</option>
                        <option value="cheque">Company Cheque</option>
                    </select>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payment Notes (Optional)</label>
                    <input type="text" name="notes" placeholder="e.g. Payout for November spice dispatch batch" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Bank Transfer Receipt Slip (PDF/JPG/PNG)</label>
                    <input type="file" name="payment_receipt" accept=".pdf,.jpg,.jpeg,.png" style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('recordPaymentModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:#059669; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Save Supplier Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT SUPPLIER PAYMENT MODAL -->
    <div id="editPaymentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:480px; width:100%; padding:24px; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="editPaymentTitle">Update Supplier Payment</h3>
                <button onclick="document.getElementById('editPaymentModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>
            <form method="POST" action="settlements.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" name="settlement_id" id="editPaymentSettlementId">
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Bank Transaction / EFT Reference <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="payment_reference" id="editPaymentRefInput" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payment Method</label>
                    <select name="payment_method" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                        <option value="bank_transfer">Sri Lankan Bank Transfer (SLIPS / CEFTS)</option>
                        <option value="wire_transfer">International Wire / SWIFT</option>
                        <option value="cheque">Company Cheque</option>
                    </select>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payment Notes</label>
                    <input type="text" name="notes" id="editPaymentNotesInput" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Replace Bank Transfer Receipt Slip (Optional)</label>
                    <input type="file" name="payment_receipt" accept=".pdf,.jpg,.jpeg,.png" style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('editPaymentModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:#2563eb; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Update Payment Record</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        if ($('#settlementsTable tbody tr').length > 1 || ($('#settlementsTable tbody tr').length === 1 && !$('#settlementsTable tbody tr td').hasClass('text-center') && $('#settlementsTable tbody tr td').attr('colspan') === undefined)) {
            $('#settlementsTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                ordering: true,
                scrollX: true,
                columnDefs: [
                    { orderable: false, targets: [7] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search batches...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ batches",
                    infoEmpty: "Showing 0 to 0 of 0 batches",
                    infoFiltered: "(filtered from _MAX_ total batches)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });

    function openMarkPaidModal(settle) {
        document.getElementById('paidSettlementId').value = settle.id;
        document.getElementById('markPaidTitle').innerText = 'Disburse Settlement #SETTLE-' + String(settle.id).padStart(5, '0') + ' (LKR ' + Number(settle.net_payable).toLocaleString() + ')';
        document.getElementById('markPaidModal').style.display = 'flex';
    }

    function openEditPaymentModal(settle) {
        document.getElementById('editPaymentSettlementId').value = settle.id;
        document.getElementById('editPaymentTitle').innerText = 'Update Payment #SETTLE-' + String(settle.id).padStart(5, '0');
        document.getElementById('editPaymentRefInput').value = settle.payment_reference || '';
        document.getElementById('editPaymentNotesInput').value = settle.notes || '';
        document.getElementById('editPaymentModal').style.display = 'flex';
    }

    var unpaidInvoicesBySupplier = <?php echo json_encode($unpaidInvoicesBySupplier, JSON_UNESCAPED_UNICODE); ?>;

    function refreshRecordPaymentInvoices() {
        var supplierSelect = document.getElementById('recordPaymentSupplier');
        var invoiceSelect = document.getElementById('recordPaymentInvoice');
        var amountInput = document.getElementById('recordPaymentAmount');
        if (!supplierSelect || !invoiceSelect) return;

        var sid = String(supplierSelect.value || '');
        var invoices = unpaidInvoicesBySupplier[sid] || unpaidInvoicesBySupplier[parseInt(sid, 10)] || [];

        invoiceSelect.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '— Select unpaid invoice —';
        invoiceSelect.appendChild(placeholder);

        invoices.forEach(function(inv) {
            var opt = document.createElement('option');
            opt.value = String(inv.id);
            var num = inv.settlement_number || ('SETTLE-' + String(inv.id).padStart(5, '0'));
            var net = Number(inv.net_payable || 0);
            var period = '';
            if (inv.period_start && inv.period_end) {
                period = ' · ' + inv.period_start + ' → ' + inv.period_end;
            }
            opt.textContent = num + ' — LKR ' + net.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + period;
            opt.setAttribute('data-amount', String(net));
            invoiceSelect.appendChild(opt);
        });

        var direct = document.createElement('option');
        direct.value = '0';
        direct.textContent = 'Direct payment (no invoice)';
        invoiceSelect.appendChild(direct);

        if (amountInput) {
            amountInput.value = '';
            amountInput.readOnly = false;
        }
    }

    function onRecordPaymentInvoiceChange() {
        var invoiceSelect = document.getElementById('recordPaymentInvoice');
        var amountInput = document.getElementById('recordPaymentAmount');
        if (!invoiceSelect || !amountInput) return;
        var selected = invoiceSelect.options[invoiceSelect.selectedIndex];
        var sid = invoiceSelect.value;
        if (sid && sid !== '0' && selected) {
            var amt = selected.getAttribute('data-amount') || '';
            amountInput.value = amt;
            amountInput.readOnly = true;
        } else {
            amountInput.readOnly = false;
            if (sid === '0') amountInput.focus();
        }
    }

    // Prefill invoice list when opening the modal
    (function() {
        var openBtn = document.querySelector('[onclick*="recordPaymentModal"]');
        if (openBtn) {
            openBtn.addEventListener('click', function() {
                setTimeout(refreshRecordPaymentInvoices, 0);
            });
        }
        refreshRecordPaymentInvoices();
    })();
    </script>
</body>
</html>
