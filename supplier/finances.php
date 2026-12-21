<?php
/**
 * Supplier Portal - Finances & Payout Statements
 * Strictly implements SRS Addendum Section 9.3:
 * Supplier Net Payable = Eligible Transaction Amount - Marketplace Commission (1%) - Payment Processing Fee (2.5%) - Other Authorized Adjustments
 */
$pageTitle = 'Earnings & Payouts';
$currentPage = 'finances';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$settlementDAL = new SettlementDAL();

$unsettled = $settlementDAL->getUnsettledSummary($supplierId);
$settlements = $settlementDAL->getBySupplier($supplierId);
$adjustments = $settlementDAL->getAdjustments($supplierId);
$totalPaidByHub = 0.0;
foreach ($settlements as $stRow) {
    if (strtolower((string)($stRow['status'] ?? $stRow['payment_status'] ?? '')) === 'paid') {
        $totalPaidByHub += (float)($stRow['net_payable'] ?? $stRow['net_payable_amount'] ?? 0);
    }
}
$commRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultCommissionRate());
$feeRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultPaymentProcessingFeeRate());
$fixedFeeVal = $settlementDAL->getDefaultPaymentProcessingFixedFee();
$fixedFeeSuffix = $fixedFeeVal > 0 ? ' + LKR ' . number_format($fixedFeeVal, 2) : '';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">Financial Statements & Export Payouts</h3>
        <p style="font-size:13px; color:#64748b; margin-top:2px;">Automated <?php echo $commRateLabel; ?>% commission deduction, <?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?> payment processing fees and verified bank settlements</p>
    </div>
</div>

<!-- FINANCIAL FORMULA BANNER -->
<div class="financial-formula-banner" style="background:linear-gradient(135deg, #1E1510 0%, #2A1D16 100%); color:#fff; border-radius:12px; padding:20px 22px; margin-bottom:24px; box-sizing:border-box;">
    <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#D6C8B4; font-weight:600; margin-bottom:6px;">
        Marketplace Payout Calculation Rule (SRS Addendum Section 9.3)
    </div>
    <div style="font-size:clamp(13px, 2.5vw, 16px); font-weight:600; color:#ffffff; font-family:monospace; margin-bottom:14px; word-break:break-word; line-height:1.4;">
        Net Payable = Eligible Gross − Marketplace Fee (<?php echo $commRateLabel; ?>%) − Gateway Fee (<?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?>) − Adjustments
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; font-size:12.5px; color:#D6C8B4; border-top:1px solid rgba(255,255,255,0.12); padding-top:14px;">
        <div>
            <strong style="color:#fff;">Eligible Gross:</strong> Delivered customer orders without open disputes.
        </div>
        <div>
            <strong style="color:var(--cl-gold);">Marketplace Fee:</strong> <?php echo $commRateLabel; ?>% platform fee.
        </div>
        <div>
            <strong style="color:#a78bfa;">Payment Fee:</strong> <?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?> payment processing fee.
        </div>
        <div>
            <strong style="color:#34d399;">Disbursement:</strong> Direct bank transfer to verified Sri Lankan account.
        </div>
    </div>
</div>

<!-- CURRENT UNSETTLED BALANCE SUMMARY -->
<div class="supplier-stats-grid">
    <!-- Eligible Delivered Gross -->
    <div class="stat-card" style="border-left:4px solid #3b82f6;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
            <div class="stat-card-content" style="min-width:0; flex:1;">
                <p style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; margin:0 0 6px 0;">Eligible Delivered Gross</p>
                <h3 style="font-size:clamp(20px, 4vw, 24px); font-weight:700; color:#1E1510; margin:0 0 6px 0; word-break:break-word;">
                    LKR <?php echo number_format($unsettled['gross_sales'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#64748b; display:block; line-height:1.3;"><?php echo (int)($unsettled['order_count'] ?? 0); ?> order(s) awaiting settlement</span>
            </div>
            <div class="stat-card-icon-box" style="width:40px; height:40px; min-width:40px; border-radius:10px; background:#eff6ff; color:#3b82f6; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
    </div>

    <!-- Marketplace Fee (1%) -->
    <div class="stat-card" style="border-left:4px solid var(--cl-gold, #B37812);">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
            <div class="stat-card-content" style="min-width:0; flex:1;">
                <p style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; margin:0 0 6px 0;">Marketplace Fee (<?php echo $commRateLabel; ?>%)</p>
                <h3 style="font-size:clamp(20px, 4vw, 24px); font-weight:700; color:var(--cl-gold, #B37812); margin:0 0 6px 0; word-break:break-word;">
                    -LKR <?php echo number_format($unsettled['marketplace_commission'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#64748b; display:block; line-height:1.3;">Platform facilitation fee</span>
            </div>
            <div class="stat-card-icon-box" style="width:40px; height:40px; min-width:40px; border-radius:10px; background:#fef3c7; color:var(--cl-gold, #B37812); display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                <i class="fas fa-percentage"></i>
            </div>
        </div>
    </div>

    <!-- Payment Gateway Fee (2.5%) -->
    <div class="stat-card" style="border-left:4px solid #8b5cf6;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
            <div class="stat-card-content" style="min-width:0; flex:1;">
                <p style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; margin:0 0 6px 0;">Payment Processing Fee (<?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?>)</p>
                <h3 style="font-size:clamp(20px, 4vw, 24px); font-weight:700; color:#7c3aed; margin:0 0 6px 0; word-break:break-word;">
                    -LKR <?php echo number_format($unsettled['payment_processing_fees'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#64748b; display:block; line-height:1.3;">Merchant interchange fee</span>
            </div>
            <div class="stat-card-icon-box" style="width:40px; height:40px; min-width:40px; border-radius:10px; background:#f5f3ff; color:#8b5cf6; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                <i class="fas fa-credit-card"></i>
            </div>
        </div>
    </div>

    <!-- Current Net Payable -->
    <div class="stat-card" style="border-left:4px solid #10b981;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
            <div class="stat-card-content" style="min-width:0; flex:1;">
                <p style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; margin:0 0 6px 0;">Current Net Payable</p>
                <h3 style="font-size:clamp(20px, 4vw, 24px); font-weight:700; color:#059669; margin:0 0 6px 0; word-break:break-word;">
                    LKR <?php echo number_format($unsettled['net_payable'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#10b981; font-weight:600; display:block; line-height:1.3;">Eligible for upcoming payout batch</span>
            </div>
            <div class="stat-card-icon-box" style="width:40px; height:40px; min-width:40px; border-radius:10px; background:#ecfdf5; color:#10b981; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                <i class="fas fa-wallet"></i>
            </div>
        </div>
    </div>

    <!-- Total Paid by Cinnamon Lanka -->
    <div class="stat-card" style="border-left:4px solid #0ea5e9;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
            <div class="stat-card-content" style="min-width:0; flex:1;">
                <p style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; margin:0 0 6px 0;">Paid by Cinnamon Lanka</p>
                <h3 style="font-size:clamp(20px, 4vw, 24px); font-weight:700; color:#0369a1; margin:0 0 6px 0; word-break:break-word;">
                    LKR <?php echo number_format($totalPaidByHub, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#64748b; display:block; line-height:1.3;">Total verified bank transfers received</span>
            </div>
            <div class="stat-card-icon-box" style="width:40px; height:40px; min-width:40px; border-radius:10px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                <i class="fas fa-university"></i>
            </div>
        </div>
    </div>
</div>

<!-- PAYMENTS RECEIVED FROM CINNAMON LANKA -->
<div class="supplier-card" style="margin-bottom:28px;">
    <h4 style="font-size:16px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
        <i class="fas fa-history" style="color:var(--cl-gold); margin-right:8px;"></i> Cinnamon Lanka Payments &amp; Payout Statements
    </h4>

    <div class="supplier-filter-bar">
        <button type="button" class="table-filter-btn active" data-filter=""><i class="fas fa-list"></i> All Batches</button>
        <button type="button" class="table-filter-btn" data-filter="Paid"><i class="fas fa-check-circle" style="color:#10b981;"></i> Paid / Transferred</button>
        <button type="button" class="table-filter-btn" data-filter="Approved"><i class="fas fa-clock" style="color:#3b82f6;"></i> Approved</button>
        <button type="button" class="table-filter-btn" data-filter="Pending"><i class="fas fa-hourglass-start" style="color:#f59e0b;"></i> Pending</button>
    </div>

    <div class="table-responsive">
        <table class="cl-table">
            <thead>
                <tr>
                    <th>Batch Reference</th>
                    <th>Period Covered</th>
                    <th>Gross Amount</th>
                    <th><?php echo $commRateLabel; ?>% Comm</th>
                    <th><?php echo $feeRateLabel; ?>% Fee</th>
                    <th>Net Transferred</th>
                    <th>Status</th>
                    <th>Payment Slip</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($settlements)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:30px; color:#94a3b8;">
                            <i class="fas fa-file-invoice-dollar" style="font-size:32px; margin-bottom:10px;"></i>
                            <p>No historical settlement payout batches recorded yet.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($settlements as $s): ?>
                        <tr>
                            <td>
                                <strong>#SETTLE-<?php echo str_pad($s['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                <?php if (!empty($s['invoice_number'])): ?>
                                    <div style="font-size:11px; font-weight:600; color:#96600A;"><i class="fas fa-file-invoice"></i> <?php echo htmlspecialchars($s['invoice_number']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($s['payment_reference'])): ?>
                                    <div style="font-size:11px; color:#64748b;">Ref: <?php echo htmlspecialchars($s['payment_reference']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:12.5px;">
                                <?php echo date('M d, Y', strtotime($s['period_start'])); ?> — <?php echo date('M d, Y', strtotime($s['period_end'])); ?>
                            </td>
                            <td>LKR <?php echo number_format($s['gross_amount'], 2); ?></td>
                            <td style="color:var(--cl-gold);">-LKR <?php echo number_format($s['marketplace_commission'], 2); ?></td>
                            <td style="color:#64748b;">-LKR <?php echo number_format($s['payment_processing_fees'], 2); ?></td>
                            <td>
                                <strong style="color:#059669; font-size:14px;">
                                    LKR <?php echo number_format($s['net_payable'], 2); ?>
                                </strong>
                            </td>
                            <td>
                                <?php if ($s['status'] === 'paid'): ?>
                                    <span class="supplier-badge badge-success"><i class="fas fa-check-circle"></i> Paid / Transferred</span>
                                <?php elseif ($s['status'] === 'approved'): ?>
                                    <span class="supplier-badge badge-info"><i class="fas fa-clock"></i> Approved for Payout</span>
                                <?php else: ?>
                                    <span class="supplier-badge badge-warning"><i class="fas fa-hourglass-start"></i> Pending Approval</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($s['payment_receipt_path'])): ?>
                                    <a href="<?php echo BASE_URL . $s['payment_receipt_path']; ?>" target="_blank" class="btn-gold" style="font-size:11px; padding:4px 8px;">
                                        <i class="fas fa-download"></i> Bank Slip
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:12px; color:#94a3b8;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- AUTHORIZED ADJUSTMENTS (CREDITS / DEBITS) -->
<?php if (!empty($adjustments)): ?>
    <div class="supplier-card">
        <h4 style="font-size:16px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-sliders-h" style="color:var(--cl-gold); margin-right:8px;"></i> Authorized Balance Adjustments
        </h4>
        <div class="supplier-filter-bar">
            <button type="button" class="table-filter-btn active" data-filter=""><i class="fas fa-list"></i> All Adjustments</button>
            <button type="button" class="table-filter-btn" data-filter="CREDIT"><i class="fas fa-arrow-down" style="color:#10b981;"></i> Credits</button>
            <button type="button" class="table-filter-btn" data-filter="DEBIT"><i class="fas fa-arrow-up" style="color:#ef4444;"></i> Debits</button>
        </div>

    <div class="table-responsive">
            <table class="cl-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Reason / Authorization</th>
                        <th>Related Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($adjustments as $adj): ?>
                        <?php 
                            $adjType = (string)($adj['adjustment_type'] ?? $adj['type'] ?? 'custom_adjustment');
                            $isCredit = ($adjType === 'credit' || $adjType === 'fee_reversal');
                            $label = strtoupper(str_replace('_', ' ', $adjType));
                        ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($adj['created_at'])); ?></td>
                            <td>
                                <span class="supplier-badge <?php echo $isCredit ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo htmlspecialchars($label); ?>
                                </span>
                            </td>
                            <td>
                                <strong style="color:<?php echo $isCredit ? '#16a34a' : '#dc2626'; ?>;">
                                    <?php echo $isCredit ? '+' : '-'; ?> LKR <?php echo number_format($adj['amount'] ?? 0, 2); ?>
                                </strong>
                            </td>
                            <td><?php echo htmlspecialchars($adj['reason'] ?? ''); ?></td>
                            <td><?php echo !empty($adj['order_id']) ? '#' . $adj['order_id'] : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
