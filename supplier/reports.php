<?php
/**
 * Supplier Portal - Reports & Analytical Statements
 * Strictly scoped to the authenticated supplier's products, sales, and settlements.
 */
$pageTitle = 'Reports & Statements';
$currentPage = 'reports';

require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/ReportDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$reportDAL = new ReportDAL();
$categoryDAL = new CategoryDAL();
$settlementDAL = new SettlementDAL();
$commRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultCommissionRate());
$feeRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultPaymentProcessingFeeRate());

// Query Filters
$reportType = $_GET['report_type'] ?? 'orders';
if (!in_array($reportType, ['orders', 'inventory'])) {
    $reportType = 'orders';
}

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$orderStatus = $_GET['order_status'] ?? 'all';
$settlementStatus = $_GET['settlement_status'] ?? 'all';
$categoryId = $_GET['category_id'] ?? 'all';
$stockCondition = $_GET['stock_condition'] ?? 'all';

$filters = [
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'order_status' => $orderStatus,
    'settlement_status' => $settlementStatus,
    'category_id' => $categoryId,
    'stock_condition' => $stockCondition,
];

// Dropdown Categories
$categoriesList = $categoryDAL->getAll();

// Fetch Data
$reportData = [];
$summary = [];

if ($reportType === 'orders') {
    $res = $reportDAL->getSupplierOrdersReport($supplierId, $filters);
    $reportData = $res['rows'];
    $summary = $res['summary'];
} elseif ($reportType === 'inventory') {
    $res = $reportDAL->getSupplierInventoryReport($supplierId, $filters);
    $reportData = $res['rows'];
    $summary = $res['summary'];
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $timestamp = date('Y-m-d_His');
    if ($reportType === 'orders') {
        $filename = "supplier_sales_report_{$supplierCode}_{$timestamp}.csv";
        $headers = [
            'Order Number', 'Order Date', 'Customer Name', 'City', 'Country', 
            'Product Name', 'Quantity', 'Item Price (LKR)', 'Gross Total (LKR)', 
            "{$commRateLabel}% Marketplace Fee (LKR)", "{$feeRateLabel}% Payment Fee (LKR)", 'Net Payable (LKR)', 
            'Fulfillment Status', 'Payment Status', 'Settlement Status', 'Tracking'
        ];
        $rows = [];
        foreach ($reportData as $r) {
            $rows[] = [
                $r['order_number'] ?? '#ORD-'.$r['order_id'],
                $r['order_date'],
                $r['customer_name'] ?? 'Customer',
                $r['shipping_city'] ?? '',
                $r['shipping_country'] ?? 'LK',
                $r['product_name'] ?? 'Product',
                $r['quantity'] ?? 1,
                number_format((float)($r['price'] ?? 0), 2, '.', ''),
                number_format((float)($r['total'] ?? 0), 2, '.', ''),
                number_format((float)($r['commission_amount'] ?? 0), 2, '.', ''),
                number_format((float)($r['payment_fee_amount'] ?? 0), 2, '.', ''),
                number_format((float)($r['supplier_net_payable'] ?? 0), 2, '.', ''),
                strtoupper($r['order_status'] ?? $r['legacy_status'] ?? 'PENDING'),
                strtoupper($r['payment_status'] ?? 'PENDING'),
                strtoupper($r['settlement_status'] ?? 'PENDING'),
                $r['courier_tracking_number'] ?? $r['tracking_id'] ?? 'N/A'
            ];
        }
        ReportDAL::outputCsv($filename, $headers, $rows);
    } elseif ($reportType === 'inventory') {
        $filename = "supplier_inventory_report_{$supplierCode}_{$timestamp}.csv";
        $headers = [
            'SKU', 'Product Name', 'Category', 'Unit Price (LKR)', 
            'Current Stock', 'Stock Status', 'Total Sold Units', 
            'Lifetime Net Earnings (LKR)', 'Current Stock Valuation (LKR)', 'Approval Status'
        ];
        $rows = [];
        foreach ($reportData as $r) {
            $stock = (int)$r['stock'];
            $stText = $stock <= 0 ? 'Out of Stock' : ($stock <= 5 ? 'Low Stock' : 'In Stock');
            $rows[] = [
                $r['sku'] ?? 'N/A',
                $r['name'],
                $r['category_name'] ?? 'General',
                number_format((float)$r['price'], 2, '.', ''),
                $stock,
                $stText,
                (int)($r['total_units_sold'] ?? 0),
                number_format((float)($r['lifetime_net_earnings'] ?? 0), 2, '.', ''),
                number_format($stock * (float)$r['price'], 2, '.', ''),
                strtoupper($r['approval_status'] ?? 'APPROVED')
            ];
        }
        ReportDAL::outputCsv($filename, $headers, $rows);
    }
}
?>

<style>
/* Page Layout & Controls */
.supplier-report-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 12px;
}
.report-filter-box {
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    padding: 22px;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
}
.filter-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    align-items: flex-end;
}
.cl-filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.cl-filter-group label {
    font-size: 11.5px;
    font-weight: 600;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.cl-input {
    padding: 9px 12px;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Poppins', sans-serif;
    color: #1e293b;
    background: #f8fafc;
    outline: none;
    transition: all 0.2s;
}
.cl-input:focus {
    border-color: #B37812;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.12);
}
.date-presets-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px dashed #e2e8f0;
}
.btn-date-preset {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 500;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-date-preset:hover {
    background: #B37812;
    color: #ffffff;
    border-color: #B37812;
}
.filter-button-bar {
    display: flex;
    gap: 10px;
    margin-top: 18px;
    flex-wrap: wrap;
}
.btn-filter-apply {
    background: #B37812;
    color: #ffffff;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
    transition: all 0.2s;
}
.btn-filter-apply:hover {
    background: #8c5b08;
}
.btn-dl-csv {
    background: #10b981;
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    font-family: 'Poppins', sans-serif;
    transition: all 0.2s;
}
.btn-dl-csv:hover {
    background: #059669;
    color: #ffffff;
}
.btn-print-stmt {
    background: #1E1510;
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
    transition: all 0.2s;
}
.btn-print-stmt:hover {
    background: #382921;
}

/* Metric Cards */
.metrics-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.metric-box {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.02);
}
.metric-box .icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.metric-box.gold .icon { background: #fef7ed; color: #B37812; }
.metric-box.green .icon { background: #ecfdf5; color: #059669; }
.metric-box.blue .icon { background: #eff6ff; color: #2563eb; }
.metric-box.purple .icon { background: #faf5ff; color: #7c3aed; }
.metric-box.red .icon { background: #fef2f2; color: #dc2626; }

.metric-box .val h4 {
    font-size: 19px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 2px;
}
.metric-box .val p {
    font-size: 11.5px;
    color: #64748b;
    margin: 0;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Results Table Container */
.report-content-panel {
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    padding: 22px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
}

/* Printable Statement Header */
.statement-print-head {
    display: none;
}
@media print {
    body {
        background: #fff !important;
        color: #000 !important;
        font-size: 9pt;
    }
    .sidebar, .topbar, .report-filter-box, .filter-button-bar, .date-presets-strip, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dataTables_info, .site-footer, .supplier-report-header {
        display: none !important;
    }
    .admin-layout {
        display: block !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    .report-content-panel {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    .statement-print-head {
        display: block !important;
        margin-bottom: 20px;
        border-bottom: 2px solid #1E1510;
        padding-bottom: 12px;
    }
    .statement-print-head h1 {
        font-size: 16pt;
        color: #1E1510;
        margin: 0 0 4px;
    }
    .statement-print-head p {
        font-size: 9pt;
        color: #444;
        margin: 0;
    }
    table.dataTable {
        width: 100% !important;
        border-collapse: collapse !important;
    }
    table.dataTable th, table.dataTable td {
        border: 1px solid #ccc !important;
        padding: 5px 6px !important;
        font-size: 8pt !important;
    }
    .metrics-strip {
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 8px !important;
        margin-bottom: 14px !important;
    }
    .metric-box {
        border: 1px solid #ccc !important;
        box-shadow: none !important;
        padding: 6px 8px !important;
    }
    .metric-box .icon {
        display: none !important;
    }
    .metric-box .val h4 {
        font-size: 11pt !important;
    }
    .metric-box .val p {
        font-size: 7.5pt !important;
    }
}
</style>

<div class="dashboard-content">
    
    <!-- Print-Only Header -->
    <div class="statement-print-head">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <h1>CINNAMON LANKA EXPORT MARKETPLACE</h1>
                <p><strong>Official Supplier Statement & Performance Report</strong></p>
                <p><strong>Supplier:</strong> <?php echo htmlspecialchars($supplierName); ?> (<?php echo htmlspecialchars($supplierCode); ?>)</p>
                <p>Generated On: <?php echo date('Y-m-d H:i:s'); ?></p>
            </div>
            <div style="text-align:right;">
                <p><strong>Origin:</strong> Batapola, Sri Lanka</p>
                <p><strong>Report:</strong> <?php echo $reportType === 'orders' ? 'Sales, Orders & Net Settlements' : 'Stock & Inventory Performance'; ?></p>
                <p><strong>Conditions:</strong> <?php 
                    echo (!empty($dateFrom) || !empty($dateTo)) ? ($dateFrom ?: 'Any') . " to " . ($dateTo ?: 'Any') : "All Available Records"; 
                ?></p>
            </div>
        </div>
    </div>

    <!-- Header Section -->
    <div class="supplier-report-header">
        <div>
            <h3 style="font-size:20px; font-weight:700; color:#1E1510; margin:0 0 4px;">Supplier Reports & Financial Statements</h3>
            <p style="font-size:13px; color:#64748b; margin:0;">
                Detailed analytics for <strong><?php echo htmlspecialchars($supplierName); ?></strong> (<?php echo htmlspecialchars($supplierCode); ?>).
            </p>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="report-filter-box">
        <form method="GET" action="<?php echo BASE_URL; ?>supplier/reports.php" id="supplierReportForm">
            <div class="filter-form-grid">
                
                <!-- Report Type -->
                <div class="cl-filter-group">
                    <label><i class="fas fa-layer-group"></i> Report Focus</label>
                    <select name="report_type" class="cl-input" onchange="this.form.submit()">
                        <option value="orders" <?php echo $reportType === 'orders' ? 'selected' : ''; ?>>Sales, Orders & Settlements</option>
                        <option value="inventory" <?php echo $reportType === 'inventory' ? 'selected' : ''; ?>>My Product Stock & Valuation</option>
                    </select>
                </div>

                <!-- Date From -->
                <div class="cl-filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Date From</label>
                    <input type="date" name="date_from" id="dateFromInput" class="cl-input" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>

                <!-- Date To -->
                <div class="cl-filter-group">
                    <label><i class="fas fa-calendar-check"></i> Date To</label>
                    <input type="date" name="date_to" id="dateToInput" class="cl-input" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>

                <?php if ($reportType === 'orders'): ?>
                    <!-- Fulfillment Status -->
                    <div class="cl-filter-group">
                        <label><i class="fas fa-truck"></i> Fulfillment Status</label>
                        <select name="order_status" class="cl-input">
                            <option value="all" <?php echo $orderStatus === 'all' ? 'selected' : ''; ?>>All Fulfillment Statuses</option>
                            <option value="pending" <?php echo $orderStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $orderStatus === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="shipped" <?php echo $orderStatus === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo $orderStatus === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $orderStatus === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>

                    <!-- Settlement Status -->
                    <div class="cl-filter-group">
                        <label><i class="fas fa-file-invoice-dollar"></i> Settlement Status</label>
                        <select name="settlement_status" class="cl-input">
                            <option value="all" <?php echo $settlementStatus === 'all' ? 'selected' : ''; ?>>All Settlements</option>
                            <option value="settled" <?php echo $settlementStatus === 'settled' ? 'selected' : ''; ?>>Settled & Transferred</option>
                            <option value="pending" <?php echo $settlementStatus === 'pending' ? 'selected' : ''; ?>>Pending Payout</option>
                        </select>
                    </div>
                <?php elseif ($reportType === 'inventory'): ?>
                    <!-- Category -->
                    <div class="cl-filter-group">
                        <label><i class="fas fa-tags"></i> Category</label>
                        <select name="category_id" class="cl-input">
                            <option value="all">-- All Categories --</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo (string)$categoryId === (string)$cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Stock Condition -->
                    <div class="cl-filter-group">
                        <label><i class="fas fa-boxes"></i> Stock Status</label>
                        <select name="stock_condition" class="cl-input">
                            <option value="all" <?php echo $stockCondition === 'all' ? 'selected' : ''; ?>>All Stock</option>
                            <option value="out_of_stock" <?php echo $stockCondition === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock (0 units)</option>
                            <option value="low_stock" <?php echo $stockCondition === 'low_stock' ? 'selected' : ''; ?>>Low Stock (<= 5 units)</option>
                            <option value="in_stock" <?php echo $stockCondition === 'in_stock' ? 'selected' : ''; ?>>Healthy Stock (> 5 units)</option>
                        </select>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Quick Presets -->
            <div class="date-presets-strip">
                <span style="font-size:11px; font-weight:600; color:#64748b; margin-right:4px; display:inline-flex; align-items:center;">
                    <i class="fas fa-bolt" style="color:#B37812; margin-right:4px;"></i> Date Shortcuts:
                </span>
                <button type="button" class="btn-date-preset" onclick="setPreset('today')">Today</button>
                <button type="button" class="btn-date-preset" onclick="setPreset('last7')">Last 7 Days</button>
                <button type="button" class="btn-date-preset" onclick="setPreset('last30')">Last 30 Days</button>
                <button type="button" class="btn-date-preset" onclick="setPreset('this_month')">This Month</button>
                <button type="button" class="btn-date-preset" onclick="setPreset('clear')">Clear Dates</button>
            </div>

            <!-- Action Buttons -->
            <div class="filter-button-bar">
                <button type="submit" class="btn-filter-apply">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>

                <?php 
                $csvParams = $_GET;
                $csvParams['export'] = 'csv';
                $csvUrl = BASE_URL . 'supplier/reports.php?' . http_build_query($csvParams);
                ?>
                <a href="<?php echo $csvUrl; ?>" class="btn-dl-csv" title="Download Excel CSV Spreadsheet">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>

                <button type="button" class="btn-print-stmt" onclick="window.print()" title="Print or save as PDF">
                    <i class="fas fa-print"></i> Print Statement / PDF
                </button>

                <a href="<?php echo BASE_URL; ?>supplier/reports.php?report_type=<?php echo urlencode($reportType); ?>" class="table-filter-btn" style="text-decoration:none;">
                    <i class="fas fa-undo"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Summary Metrics -->
    <div class="metrics-strip">
        <?php if ($reportType === 'orders'): ?>
            <div class="metric-box gold">
                <div class="icon"><i class="fas fa-coins"></i></div>
                <div class="val">
                    <h4>LKR <?php echo number_format($summary['gross_sales'] ?? 0, 2); ?></h4>
                    <p>Gross Product Sales</p>
                </div>
            </div>
            <div class="metric-box blue">
                <div class="icon"><i class="fas fa-box"></i></div>
                <div class="val">
                    <h4><?php echo number_format($summary['total_items_sold'] ?? 0); ?></h4>
                    <p>Units Sold (Items)</p>
                </div>
            </div>
            <div class="metric-box purple">
                <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                <div class="val">
                    <h4>LKR <?php echo number_format($summary['net_payable'] ?? 0, 2); ?></h4>
                    <p>Net Earnings (96.5%)</p>
                </div>
            </div>
            <div class="metric-box green">
                <div class="icon"><i class="fas fa-check-double"></i></div>
                <div class="val">
                    <h4>LKR <?php echo number_format($summary['settled_amount'] ?? 0, 2); ?></h4>
                    <p>Disbursed to Bank</p>
                </div>
            </div>
            <div class="metric-box red">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <div class="val">
                    <h4>LKR <?php echo number_format($summary['pending_settlement'] ?? 0, 2); ?></h4>
                    <p>Pending Settlement</p>
                </div>
            </div>
        <?php elseif ($reportType === 'inventory'): ?>
            <div class="metric-box blue">
                <div class="icon"><i class="fas fa-box-open"></i></div>
                <div class="val">
                    <h4><?php echo number_format($summary['total_products'] ?? 0); ?></h4>
                    <p>Catalog Products</p>
                </div>
            </div>
            <div class="metric-box gold">
                <div class="icon"><i class="fas fa-warehouse"></i></div>
                <div class="val">
                    <h4>LKR <?php echo number_format($summary['stock_value'] ?? 0, 2); ?></h4>
                    <p>Inventory Valuation</p>
                </div>
            </div>
            <div class="metric-box red">
                <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
                <div class="val">
                    <h4><?php echo number_format($summary['out_of_stock'] ?? 0); ?></h4>
                    <p>Out of Stock</p>
                </div>
            </div>
            <div class="metric-box purple">
                <div class="icon"><i class="fas fa-battery-quarter"></i></div>
                <div class="val">
                    <h4><?php echo number_format($summary['low_stock'] ?? 0); ?></h4>
                    <p>Low Stock (<= 5)</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Data Table -->
    <div class="report-content-panel">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h4 style="font-size:16px; font-weight:700; color:#0f172a; margin:0;">
                <i class="fas fa-table" style="color:#B37812; margin-right:6px;"></i>
                <?php echo $reportType === 'orders' ? 'Sales & Order Items Statement' : 'Product Inventory & Stock Records'; ?>
                <span style="font-size:12px; font-weight:normal; color:#64748b;">(<?php echo count($reportData); ?> records)</span>
            </h4>
        </div>

        <div class="table-responsive">
            <?php if ($reportType === 'orders'): ?>
                <table id="supplierReportTable" class="display" style="width:100%">
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Gross Total</th>
                            <th><?php echo $commRateLabel; ?>% Fee</th>
                            <th><?php echo $feeRateLabel; ?>% Fee</th>
                            <th>Net Payable</th>
                            <th>Fulfillment</th>
                            <th>Settlement</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $row): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>supplier/order-detail.php?id=<?php echo $row['order_id']; ?>" style="font-weight:700; color:#2563eb; text-decoration:none;">
                                        <?php echo htmlspecialchars($row['order_number'] ?? '#ORD-'.$row['order_id']); ?>
                                    </a>
                                </td>
                                <td style="font-size:12px; white-space:nowrap;">
                                    <?php echo date('M d, Y', strtotime($row['order_date'])); ?><br>
                                    <span style="font-size:10.5px; color:#94a3b8;"><?php echo date('H:i', strtotime($row['order_date'])); ?></span>
                                </td>
                                <td>
                                    <div style="font-weight:600; color:#0f172a; font-size:12.5px;"><?php echo htmlspecialchars($row['product_name'] ?? 'Product'); ?></div>
                                    <div style="font-size:11px; color:#64748b;">Cust: <?php echo htmlspecialchars($row['customer_name'] ?? 'N/A'); ?></div>
                                </td>
                                <td style="text-align:center; font-weight:700;"><?php echo (int)$row['quantity']; ?></td>
                                <td style="font-size:12px;">LKR <?php echo number_format((float)$row['price'], 2); ?></td>
                                <td style="font-weight:700; color:#0f172a;">LKR <?php echo number_format((float)$row['total'], 2); ?></td>
                                <td style="font-size:11.5px; color:#d97706;">LKR <?php echo number_format((float)$row['commission_amount'], 2); ?></td>
                                <td style="font-size:11.5px; color:#64748b;">LKR <?php echo number_format((float)$row['payment_fee_amount'], 2); ?></td>
                                <td style="font-weight:700; color:#059669;">LKR <?php echo number_format((float)$row['supplier_net_payable'], 2); ?></td>
                                <td>
                                    <?php 
                                    $st = strtolower($row['order_status'] ?? $row['legacy_status'] ?? 'pending');
                                    $bClass = match($st) {
                                        'delivered' => 'badge-success',
                                        'shipped' => 'badge-info',
                                        'processing' => 'badge-primary',
                                        'cancelled' => 'badge-danger',
                                        default => 'badge-warning',
                                    };
                                    ?>
                                    <span class="badge <?php echo $bClass; ?>" style="text-transform:capitalize; font-size:10.5px; padding:3px 8px; border-radius:10px;">
                                        <?php echo $st; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $isSet = ($row['settlement_status'] ?? '') === 'settled';
                                    ?>
                                    <span class="badge <?php echo $isSet ? 'badge-success' : 'badge-warning'; ?>" style="font-size:10.5px; padding:3px 8px; border-radius:10px;">
                                        <?php echo $isSet ? 'Settled' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>supplier/order-detail.php?id=<?php echo $row['order_id']; ?>" class="btn btn-sm btn-outline-primary" style="padding:3px 8px; font-size:11px; border-radius:6px; text-decoration:none;">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif ($reportType === 'inventory'): ?>
                <table id="supplierReportTable" class="display" style="width:100%">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Unit Price</th>
                            <th>Current Stock</th>
                            <th>Stock Status</th>
                            <th>Total Sold</th>
                            <th>Lifetime Net</th>
                            <th>Stock Valuation</th>
                            <th>Approval</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $p): 
                            $stk = (int)$p['stock'];
                            $val = $stk * (float)$p['price'];
                        ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600; color:#0f172a; font-size:12.5px;"><?php echo htmlspecialchars($p['name']); ?></div>
                                    <div style="font-size:11px; color:#94a3b8;">SKU: <?php echo htmlspecialchars($p['sku'] ?? 'N/A'); ?></div>
                                </td>
                                <td style="font-size:12px; color:#475569;">
                                    <?php echo htmlspecialchars($p['category_name'] ?? 'General'); ?>
                                </td>
                                <td style="font-weight:600; color:#0f172a;">LKR <?php echo number_format((float)$p['price'], 2); ?></td>
                                <td style="text-align:center; font-weight:700; font-size:13px; <?php echo $stk <= 5 ? 'color:#dc2626;' : 'color:#059669;'; ?>">
                                    <?php echo $stk; ?>
                                </td>
                                <td>
                                    <?php if ($stk <= 0): ?>
                                        <span class="badge badge-danger" style="font-size:10.5px; padding:3px 8px; border-radius:10px;">Out of Stock</span>
                                    <?php elseif ($stk <= 5): ?>
                                        <span class="badge badge-warning" style="font-size:10.5px; padding:3px 8px; border-radius:10px;">Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-success" style="font-size:10.5px; padding:3px 8px; border-radius:10px;">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:center; font-weight:600;"><?php echo (int)($p['total_units_sold'] ?? 0); ?></td>
                                <td style="color:#059669; font-weight:600;">LKR <?php echo number_format((float)($p['lifetime_net_earnings'] ?? 0), 2); ?></td>
                                <td style="color:#B37812; font-weight:700;">LKR <?php echo number_format($val, 2); ?></td>
                                <td>
                                    <?php 
                                    $app = strtolower($p['approval_status'] ?? 'approved');
                                    $appBadge = match($app) {
                                        'approved' => 'badge-success',
                                        'rejected' => 'badge-danger',
                                        default => 'badge-warning',
                                    };
                                    ?>
                                    <span class="badge <?php echo $appBadge; ?>" style="text-transform:capitalize; font-size:10.5px; padding:3px 8px; border-radius:10px;">
                                        <?php echo $app; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- DataTables & Preset Scripts -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    $('#supplierReportTable').DataTable({
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search report data..."
        }
    });
});

function setPreset(preset) {
    var fromInput = document.getElementById('dateFromInput');
    var toInput = document.getElementById('dateToInput');
    var now = new Date();

    function formatDate(d) {
        var month = '' + (d.getMonth() + 1);
        var day = '' + d.getDate();
        var year = d.getFullYear();
        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;
        return [year, month, day].join('-');
    }

    if (preset === 'today') {
        var str = formatDate(now);
        fromInput.value = str;
        toInput.value = str;
    } else if (preset === 'last7') {
        var d7 = new Date();
        d7.setDate(now.getDate() - 6);
        fromInput.value = formatDate(d7);
        toInput.value = formatDate(now);
    } else if (preset === 'last30') {
        var d30 = new Date();
        d30.setDate(now.getDate() - 29);
        fromInput.value = formatDate(d30);
        toInput.value = formatDate(now);
    } else if (preset === 'this_month') {
        var firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
        fromInput.value = formatDate(firstDay);
        toInput.value = formatDate(now);
    } else if (preset === 'clear') {
        fromInput.value = '';
        toInput.value = '';
    }
}
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
