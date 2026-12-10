<?php
/**
 * Supplier Portal - Dashboard
 * Overview of sales, 1% commission, net earnings, pending courier uploads, products and payouts.
 */
$pageTitle = 'Supplier Dashboard';
$currentPage = 'dashboard';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$orderDAL = new OrderDAL();
$productDAL = new ProductDAL();
$settlementDAL = new SettlementDAL();
$commRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultCommissionRate());
$feeRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultPaymentProcessingFeeRate());
$fixedFeeVal = $settlementDAL->getDefaultPaymentProcessingFixedFee();
$fixedFeeSuffix = $fixedFeeVal > 0 ? ' + LKR ' . number_format($fixedFeeVal, 2) : '';

// Fetch supplier metrics
$metrics = $supplierDAL->getMetrics($supplierId);
$recentOrders = $orderDAL->getBySupplier($supplierId, 6);
$products = $productDAL->getBySupplier($supplierId);

$pendingApprovalCount = 0;
$approvedProductCount = 0;
foreach ($products as $p) {
    $st = strtolower($p['approval_status'] ?? '');
    if ($st === 'pending' || $st === 'pending_approval' || $st === 'in_review') {
        $pendingApprovalCount++;
    } elseif ($st === 'approved') {
        $approvedProductCount++;
    }
}

// Unsettled summary
$unsettled = $settlementDAL->getUnsettledSummary($supplierId);
?>

<!-- Stats Grid -->
<div class="supplier-stats-grid">
    <!-- Gross Sales -->
    <div class="stat-card" style="border-left:4px solid #3b82f6;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:center;">
            <div class="stat-card-content">
                <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Gross Sales</p>
                <h3 style="font-size:22px; font-weight:700; color:#1E1510; margin-top:4px;">
                    LKR <?php echo number_format($metrics['total_sales'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#64748b;"><?php echo (int)($metrics['total_orders'] ?? 0); ?> Total Orders</span>
            </div>
            <div class="stat-card-icon-box" style="width:44px; height:44px; border-radius:10px; background:#eff6ff; color:#3b82f6; display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>

    <!-- Marketplace Commission (1%) -->
    <div class="stat-card" style="border-left:4px solid var(--cl-gold);">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:center;">
            <div class="stat-card-content">
                <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Marketplace Fee (1%)</p>
                <h3 style="font-size:22px; font-weight:700; color:#B37812; margin-top:4px;">
                    LKR <?php echo number_format($metrics['total_commission_deducted'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#64748b;">Lowest export rate</span>
            </div>
            <div class="stat-card-icon-box" style="width:44px; height:44px; border-radius:10px; background:#fef3c7; color:var(--cl-gold); display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-percentage"></i>
            </div>
        </div>
    </div>

    <!-- Net Payable / Unsettled -->
    <div class="stat-card" style="border-left:4px solid #10b981;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:center;">
            <div class="stat-card-content">
                <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Unsettled Net Balance</p>
                <h3 style="font-size:22px; font-weight:700; color:#059669; margin-top:4px;">
                    LKR <?php echo number_format($unsettled['net_payable'] ?? 0, 2); ?>
                </h3>
                <span style="font-size:11.5px; color:#10b981; font-weight:500;">
                    <a href="finances.php" style="color:#059669; text-decoration:none;">View Payouts <i class="fas fa-arrow-right"></i></a>
                </span>
            </div>
            <div class="stat-card-icon-box" style="width:44px; height:44px; border-radius:10px; background:#ecfdf5; color:#10b981; display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-wallet"></i>
            </div>
        </div>
    </div>

    <!-- Pending Courier Uploads -->
    <div class="stat-card" style="border-left:4px solid #f59e0b;">
        <div class="stat-card-inner" style="display:flex; justify-content:space-between; align-items:center;">
            <div class="stat-card-content">
                <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Pending Courier Uploads</p>
                <h3 style="font-size:22px; font-weight:700; color:#d97706; margin-top:4px;">
                    <?php echo (int)($metrics['pending_courier_count'] ?? 0); ?>
                </h3>
                <span style="font-size:11.5px; color:#d97706; font-weight:500;">Action Required</span>
            </div>
            <div class="stat-card-icon-box" style="width:44px; height:44px; border-radius:10px; background:#fffbeb; color:#f59e0b; display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-receipt"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions & Highlights -->
<div class="supplier-dashboard-grid">
    <!-- Recent Orders needing attention -->
    <div class="supplier-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
            <h3 style="font-size:16px; font-weight:600; color:#1E1510; margin:0;">
                <i class="fas fa-box-open" style="color:var(--cl-gold); margin-right:8px;"></i> Recent Orders
            </h3>
            <a href="orders.php" style="font-size:13px; color:var(--cl-gold); text-decoration:none; font-weight:500;">View All Orders</a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <div style="text-align:center; padding:30px 10px; color:#94a3b8;">
                <i class="fas fa-inbox" style="font-size:36px; margin-bottom:10px;"></i>
                <p style="font-size:14px;">No customer orders placed yet for your products.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="cl-table">
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Items / Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <a href="order-detail.php?id=<?php echo $order['id']; ?>" style="font-weight:600; color:var(--cl-gold); text-decoration:none;">
                                        #<?php echo htmlspecialchars($order['order_number']); ?>
                                    </a>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($order['shipping_name'] ?? 'Customer'); ?></td>
                                <td>
                                    <span style="font-weight:600;"><?php echo htmlspecialchars($order['currency'] ?? 'LKR'); ?> <?php echo number_format($order['supplier_items_total'] ?? $order['total'], 2); ?></span>
                                    <div style="font-size:11px; color:#64748b;"><?php echo (int)($order['item_count'] ?? 1); ?> item(s)</div>
                                </td>
                                <td>
                                    <?php
                                    $st = $order['status'];
                                    $stClass = 'badge-secondary';
                                    if ($st === 'delivered') $stClass = 'badge-success';
                                    elseif ($st === 'shipped' || $st === 'in_transit') $stClass = 'badge-info';
                                    elseif ($st === 'pending') $stClass = 'badge-warning';
                                    elseif ($st === 'cancelled') $stClass = 'badge-danger';
                                    ?>
                                    <span class="supplier-badge <?php echo $stClass; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $st)); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (empty($order['courier_receipt_path']) && $order['status'] !== 'cancelled'): ?>
                                        <a href="order-detail.php?id=<?php echo $order['id']; ?>#courierUpload" class="btn-gold" style="font-size:11.5px; padding:5px 10px; background:#f59e0b;">
                                            <i class="fas fa-upload"></i> Upload Receipt
                                        </a>
                                    <?php else: ?>
                                        <a href="order-detail.php?id=<?php echo $order['id']; ?>" style="color:#64748b; font-size:13px; text-decoration:none;">
                                            <i class="fas fa-eye"></i> Details
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Product Summary & Compliance Card -->
    <div>
        <div class="supplier-card" style="margin-bottom:24px;">
            <h3 style="font-size:16px; font-weight:600; color:#1E1510; margin-bottom:16px;">
                <i class="fas fa-cube" style="color:var(--cl-gold); margin-right:8px;"></i> Catalog Status
            </h3>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f1f5f9; font-size:13.5px;">
                <span>Total Listed Products:</span>
                <span style="font-weight:700;"><?php echo count($products); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f1f5f9; font-size:13.5px;">
                <span>Approved & Active:</span>
                <span style="font-weight:700; color:#16a34a;"><?php echo $approvedProductCount; ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; font-size:13.5px;">
                <span>Pending Admin Approval:</span>
                <span style="font-weight:700; color:#d97706;"><?php echo $pendingApprovalCount; ?></span>
            </div>
            <div style="margin-top:18px;">
                <a href="add-product.php" class="btn-gold" style="width:100%; justify-content:center; box-sizing:border-box;">
                    <i class="fas fa-plus-circle"></i> Add New Export Product
                </a>
            </div>
        </div>

        <!-- Export Guidelines Card -->
        <div style="background:linear-gradient(135deg, #fdfbf7 0%, #fef3c7 100%); border:1px solid #fde68a; border-radius:12px; padding:20px;">
            <h4 style="font-size:14px; font-weight:700; color:#92400e; margin-bottom:8px;">
                <i class="fas fa-stamp" style="margin-right:6px;"></i> Cinnamon Lanka Export Rules
            </h4>
            <ul style="font-size:12.5px; color:#78350f; padding-left:18px; line-height:1.6; margin:0;">
                <li>Orders remain in <strong>Pending</strong> until courier waybill/receipt is uploaded.</li>
                <li>Net payout = Eligible Sales − <?php echo $commRateLabel; ?>% Commission − <?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?> Payment Fee.</li>
                <li>Payouts are released upon verified delivery without active customer disputes.</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
