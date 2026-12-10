<?php
/**
 * Admin Comprehensive Reports & Analytics
 * Condition-Wise Reporting Engine for Orders, Sales, Supplier Settlements, and Inventory.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ReportDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$reportDAL = new ReportDAL();
$supplierDAL = new SupplierDAL();
$categoryDAL = new CategoryDAL();
$settlementDAL = new SettlementDAL();
$commRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultCommissionRate());
$feeRateLabel = SettlementDAL::formatRateLabel($settlementDAL->getDefaultPaymentProcessingFeeRate());

$currentPage = 'reports';
$adminName = $_SESSION['user_name'] ?? 'Admin';

// Query parameters & conditions
$reportType = $_GET['report_type'] ?? 'orders';
if (!in_array($reportType, ['orders', 'suppliers', 'inventory'])) {
    $reportType = 'orders';
}

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$orderStatus = $_GET['order_status'] ?? 'all';
$paymentStatus = $_GET['payment_status'] ?? 'all';
$paymentMethod = $_GET['payment_method'] ?? 'all';
$supplierId = $_GET['supplier_id'] ?? 'all';
$categoryId = $_GET['category_id'] ?? 'all';
$stockCondition = $_GET['stock_condition'] ?? 'all';
$settlementStatus = $_GET['settlement_status'] ?? 'all';

$filters = [
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'order_status' => $orderStatus,
    'payment_status' => $paymentStatus,
    'payment_method' => $paymentMethod,
    'supplier_id' => $supplierId,
    'category_id' => $categoryId,
    'stock_condition' => $stockCondition,
    'settlement_status' => $settlementStatus,
];

// Fetch Filter Dropdown Data
$suppliersList = $supplierDAL->getAll();
$categoriesList = $categoryDAL->getAll();

// Fetch Report Data based on condition
$reportData = [];
$summary = [];

if ($reportType === 'orders') {
    $res = $reportDAL->getAdminOrdersReport($filters);
    $reportData = $res['rows'];
    $summary = $res['summary'];
} elseif ($reportType === 'suppliers') {
    $res = $reportDAL->getAdminSuppliersFinancialReport($filters);
    $reportData = $res['rows'];
    $summary = $res['summary'];
} elseif ($reportType === 'inventory') {
    $res = $reportDAL->getAdminInventoryReport($filters);
    $reportData = $res['rows'];
    $summary = $res['summary'];
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $timestamp = date('Y-m-d_His');
    if ($reportType === 'orders') {
        $filename = "orders_report_{$timestamp}.csv";
        $headers = ['Order ID', 'Order Number', 'Date', 'Customer Name', 'Phone', 'Country', 'District', 'Items Count', 'Gross Total (LKR)', 'Discount (LKR)', 'Delivery Fee (LKR)', 'Platform Comm (LKR)', 'Gateway Fee (LKR)', 'Net Payable (LKR)', 'Order Status', 'Payment Status', 'Payment Method'];
        $rows = [];
        foreach ($reportData as $r) {
            $rows[] = [
                $r['id'],
                $r['order_number'],
                $r['created_at'],
                $r['full_name'],
                $r['phone'],
                $r['shipping_country'] ?? 'LK',
                $r['district'] ?? '',
                $r['total_items_count'] ?? 1,
                number_format((float)($r['total'] ?? 0), 2, '.', ''),
                number_format((float)($r['discount'] ?? 0), 2, '.', ''),
                number_format((float)($r['delivery_fee'] ?? 0), 2, '.', ''),
                number_format((float)($r['total_commission'] ?? 0), 2, '.', ''),
                number_format((float)($r['total_gateway_fee'] ?? 0), 2, '.', ''),
                number_format((float)($r['total_net_payable'] ?? 0), 2, '.', ''),
                strtoupper($r['order_status'] ?? $r['status'] ?? 'PENDING'),
                strtoupper($r['payment_status'] ?? 'PENDING'),
                strtoupper($r['payment_method'] ?? 'COD')
            ];
        }
        ReportDAL::outputCsv($filename, $headers, $rows);
    } elseif ($reportType === 'suppliers') {
        $filename = "supplier_financial_report_{$timestamp}.csv";
        $headers = ['Supplier Code', 'Business Name', 'Contact Person', 'Phone', 'Total Orders', 'Units Sold', 'Gross Sales (LKR)', "{$commRateLabel}% Platform Commission (LKR)", "{$feeRateLabel}% Payment Fee (LKR)", 'Net Payable (LKR)', 'Settled (LKR)', 'Pending Settlement (LKR)'];
        $rows = [];
        foreach ($reportData as $r) {
            $rows[] = [
                $r['supplier_code'],
                $r['business_name'],
                $r['contact_person'],
                $r['contact_phone'],
                $r['total_orders'],
                $r['total_units_sold'],
                number_format((float)$r['total_gross_sales'], 2, '.', ''),
                number_format((float)$r['total_commission_fee'], 2, '.', ''),
                number_format((float)$r['total_gateway_fee'], 2, '.', ''),
                number_format((float)$r['total_net_payable'], 2, '.', ''),
                number_format((float)$r['settled_amount'], 2, '.', ''),
                number_format((float)$r['pending_settlement_amount'], 2, '.', '')
            ];
        }
        ReportDAL::outputCsv($filename, $headers, $rows);
    } elseif ($reportType === 'inventory') {
        $filename = "inventory_report_{$timestamp}.csv";
        $headers = ['Product ID', 'SKU', 'Product Name', 'Supplier', 'Category', 'Price (LKR)', 'Current Stock', 'Stock Status', 'Total Sold', 'Lifetime Sales (LKR)', 'Stock Value (LKR)', 'Approval Status'];
        $rows = [];
        foreach ($reportData as $r) {
            $stock = (int)$r['stock'];
            $stText = $stock <= 0 ? 'Out of Stock' : ($stock <= 5 ? 'Low Stock' : 'In Stock');
            $rows[] = [
                $r['id'],
                $r['sku'] ?? 'N/A',
                $r['name'],
                $r['supplier_name'] ?? 'Direct Platform',
                $r['category_name'] ?? 'Uncategorized',
                number_format((float)$r['price'], 2, '.', ''),
                $stock,
                $stText,
                $r['total_units_sold'] ?? 0,
                number_format((float)($r['lifetime_revenue'] ?? 0), 2, '.', ''),
                number_format($stock * (float)$r['price'], 2, '.', ''),
                strtoupper($r['approval_status'] ?? 'APPROVED')
            ];
        }
        ReportDAL::outputCsv($filename, $headers, $rows);
    }
}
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
    <title>Reports & Analytics - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <style>
        .report-filter-panel {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            align-items: flex-end;
        }
        .form-group-cl {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group-cl label {
            font-size: 11.5px;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-control-cl {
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
        .form-control-cl:focus {
            border-color: #B37812;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.12);
        }
        .filter-presets {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
        }
        .preset-btn {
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
        .preset-btn:hover {
            background: #B37812;
            color: #ffffff;
            border-color: #B37812;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
            flex-wrap: wrap;
        }
        .btn-generate {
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
        .btn-generate:hover {
            background: #8c5b08;
            transform: translateY(-1px);
        }
        .btn-export-csv {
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
        .btn-export-csv:hover {
            background: #059669;
            color: #ffffff;
        }
        .btn-print-report {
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
        .btn-print-report:hover {
            background: #382921;
        }
        .btn-reset {
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #cbd5e1;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-reset:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        /* Summary Stats Cards */
        .stats-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .summary-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: transform 0.2s;
        }
        .summary-card:hover {
            transform: translateY(-2px);
        }
        .summary-card .icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .summary-card.gold .icon-box { background: #fef7ed; color: #B37812; }
        .summary-card.green .icon-box { background: #ecfdf5; color: #059669; }
        .summary-card.blue .icon-box { background: #eff6ff; color: #2563eb; }
        .summary-card.purple .icon-box { background: #faf5ff; color: #7c3aed; }
        .summary-card.red .icon-box { background: #fef2f2; color: #dc2626; }

        .summary-card .info h4 {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 2px;
        }
        .summary-card .info p {
            font-size: 11.5px;
            color: #64748b;
            margin: 0;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Table container */
        .report-table-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }
        .table-header-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .table-header-title h3 {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        /* Print Specific Styles */
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 10pt;
            }
            .sidebar, .topbar, .report-filter-panel, .filter-actions, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dataTables_info, .site-footer {
                display: none !important;
            }
            .admin-layout {
                display: block !important;
            }
            .main-content {
                margin: 0 !important;
                padding: 0 !important;
            }
            .report-table-card {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
            }
            .print-only-header {
                display: block !important;
                margin-bottom: 20px;
                border-bottom: 2px solid #1E1510;
                padding-bottom: 10px;
            }
            .print-only-header h1 {
                font-size: 18pt;
                color: #1E1510;
                margin: 0 0 4px;
            }
            .print-only-header p {
                font-size: 9pt;
                color: #555;
                margin: 0;
            }
            table.dataTable {
                width: 100% !important;
                border-collapse: collapse !important;
            }
            table.dataTable th, table.dataTable td {
                border: 1px solid #ccc !important;
                padding: 6px 8px !important;
                font-size: 8.5pt !important;
            }
            .stats-summary-grid {
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 8px !important;
                margin-bottom: 16px !important;
            }
            .summary-card {
                border: 1px solid #ccc !important;
                box-shadow: none !important;
                padding: 8px 10px !important;
            }
            .summary-card .icon-box {
                display: none !important;
            }
            .summary-card .info h4 {
                font-size: 12pt !important;
            }
            .summary-card .info p {
                font-size: 7.5pt !important;
            }
        }
        .print-only-header {
            display: none;
        }

        /* Dark Theme Support */
        body.dark-theme .report-filter-panel,
        body.dark-theme .report-table-card,
        body.dark-theme .summary-card {
            background: #1c2033 !important;
            border-color: #282e48 !important;
            color: #cbd5e1 !important;
            box-shadow: 0 4px 18px rgba(0,0,0,0.25) !important;
        }
        body.dark-theme .summary-card .info h4,
        body.dark-theme .table-header-title h3,
        body.dark-theme .page-header-content h2 {
            color: #f8fafc !important;
        }
        body.dark-theme .form-group-cl label,
        body.dark-theme .summary-card .info p {
            color: #94a3b8 !important;
        }
        body.dark-theme .form-control-cl {
            background: #252b44 !important;
            border: 1.5px solid #363d5e !important;
            color: #f8fafc !important;
        }
        body.dark-theme .form-control-cl:focus {
            border-color: var(--admin-btn-color, #B37812) !important;
            background: #252b44 !important;
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.25) !important;
        }
        body.dark-theme .filter-presets {
            border-top-color: #282e48 !important;
        }
        body.dark-theme .preset-btn {
            background: #252b44 !important;
            border-color: #363d5e !important;
            color: #cbd5e1 !important;
        }
        body.dark-theme .preset-btn:hover {
            background: var(--admin-btn-color, #B37812) !important;
            color: #ffffff !important;
            border-color: var(--admin-btn-color, #B37812) !important;
        }
        body.dark-theme .btn-reset {
            background: #252b44 !important;
            border-color: #363d5e !important;
            color: #94a3b8 !important;
        }
        body.dark-theme .btn-reset:hover {
            background: #31395b !important;
            color: #ffffff !important;
        }
        body.dark-theme .summary-card.gold .icon-box { background: rgba(179, 120, 18, 0.22) !important; color: #f59e0b !important; }
        body.dark-theme .summary-card.green .icon-box { background: rgba(22, 163, 74, 0.22) !important; color: #4ade80 !important; }
        body.dark-theme .summary-card.blue .icon-box { background: rgba(37, 99, 235, 0.22) !important; color: #93c5fd !important; }
        body.dark-theme .summary-card.purple .icon-box { background: rgba(124, 58, 237, 0.22) !important; color: #c084fc !important; }
        body.dark-theme .summary-card.red .icon-box { background: rgba(239, 68, 68, 0.22) !important; color: #f87171 !important; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="content-wrapper" style="padding: 24px;">
                
                <!-- Print Document Header (Visible only on print/PDF) -->
                <div class="print-only-header">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <h1>CINNAMON LANKA EXPORT MARKETPLACE</h1>
                            <p><strong>Official Analytical Report:</strong> <?php 
                                echo $reportType === 'orders' ? 'Orders, Revenue & Settlements Report' : 
                                    ($reportType === 'suppliers' ? 'Supplier Financial Performance & Settlements' : 'Stock & Inventory Valuation Report'); 
                            ?></p>
                            <p>Generated On: <?php echo date('Y-m-d H:i:s'); ?> by <?php echo htmlspecialchars($adminName); ?></p>
                        </div>
                        <div style="text-align:right;">
                            <p><strong>Origin:</strong> Batapola, Sri Lanka</p>
                            <p><strong>Filter Conditions:</strong> <?php 
                                echo (!empty($dateFrom) || !empty($dateTo)) ? "Dates: " . ($dateFrom ?: 'Any') . " to " . ($dateTo ?: 'Any') : "All Dates"; 
                                if ($supplierId !== 'all') echo " | Supplier: #{$supplierId}";
                                if ($orderStatus !== 'all') echo " | Status: " . strtoupper($orderStatus);
                            ?></p>
                        </div>
                    </div>
                </div>

                <div class="page-header" style="margin-bottom: 20px;">
                    <div class="page-header-content">
                        <h2 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px;">Reports & Condition Analytics</h2>
                        <p style="font-size: 13px; color: #64748b; margin: 0;">Generate tailored analytical reports for sales, marketplace commissions, supplier settlements, and inventory.</p>
                    </div>
                </div>

                <!-- Filter Controls Card -->
                <div class="report-filter-panel">
                    <form method="GET" action="<?php echo BASE_URL; ?>admin/reports.php" id="reportFilterForm">
                        <div class="filter-grid">
                            
                            <!-- Report Type -->
                            <div class="form-group-cl">
                                <label><i class="fas fa-layer-group"></i> Report Domain</label>
                                <select name="report_type" id="reportTypeSelect" class="form-control-cl" onchange="this.form.submit()">
                                    <option value="orders" <?php echo $reportType === 'orders' ? 'selected' : ''; ?>>Orders & Financial Revenue</option>
                                    <option value="suppliers" <?php echo $reportType === 'suppliers' ? 'selected' : ''; ?>>Supplier Settlements & Performance</option>
                                    <option value="inventory" <?php echo $reportType === 'inventory' ? 'selected' : ''; ?>>Inventory & Stock Valuation</option>
                                </select>
                            </div>

                            <!-- Date From -->
                            <div class="form-group-cl">
                                <label><i class="fas fa-calendar-alt"></i> Date From</label>
                                <input type="date" name="date_from" id="dateFromInput" class="form-control-cl" value="<?php echo htmlspecialchars($dateFrom); ?>">
                            </div>

                            <!-- Date To -->
                            <div class="form-group-cl">
                                <label><i class="fas fa-calendar-check"></i> Date To</label>
                                <input type="date" name="date_to" id="dateToInput" class="form-control-cl" value="<?php echo htmlspecialchars($dateTo); ?>">
                            </div>

                            <!-- Supplier Filter -->
                            <div class="form-group-cl">
                                <label><i class="fas fa-handshake"></i> Export Supplier</label>
                                <select name="supplier_id" class="form-control-cl">
                                    <option value="all">-- All Suppliers (Global) --</option>
                                    <?php foreach ($suppliersList as $s): ?>
                                        <option value="<?php echo $s['id']; ?>" <?php echo (string)$supplierId === (string)$s['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?> (<?php echo $s['supplier_code'] ?? 'ID: '.$s['id']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php if ($reportType === 'orders'): ?>
                                <!-- Order Fulfillment Status -->
                                <div class="form-group-cl">
                                    <label><i class="fas fa-truck"></i> Fulfillment Status</label>
                                    <select name="order_status" class="form-control-cl">
                                        <option value="all" <?php echo $orderStatus === 'all' ? 'selected' : ''; ?>>All Fulfillment Statuses</option>
                                        <option value="pending" <?php echo $orderStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="processing" <?php echo $orderStatus === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo $orderStatus === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo $orderStatus === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo $orderStatus === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>

                                <!-- Payment Status -->
                                <div class="form-group-cl">
                                    <label><i class="fas fa-credit-card"></i> Payment Status</label>
                                    <select name="payment_status" class="form-control-cl">
                                        <option value="all" <?php echo $paymentStatus === 'all' ? 'selected' : ''; ?>>All Payment Statuses</option>
                                        <option value="paid" <?php echo $paymentStatus === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                        <option value="pending" <?php echo $paymentStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="failed" <?php echo $paymentStatus === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                    </select>
                                </div>

                                <!-- Payment Method -->
                                <div class="form-group-cl">
                                    <label><i class="fas fa-wallet"></i> Payment Method</label>
                                    <select name="payment_method" class="form-control-cl">
                                        <option value="all" <?php echo $paymentMethod === 'all' ? 'selected' : ''; ?>>All Methods</option>
                                        <option value="card" <?php echo $paymentMethod === 'card' ? 'selected' : ''; ?>>Online Card</option>
                                        <option value="cod" <?php echo $paymentMethod === 'cod' ? 'selected' : ''; ?>>Cash On Delivery (COD)</option>
                                        <option value="whatsapp" <?php echo $paymentMethod === 'whatsapp' ? 'selected' : ''; ?>>WhatsApp Order</option>
                                        <option value="bank" <?php echo $paymentMethod === 'bank' ? 'selected' : ''; ?>>Bank Transfer</option>
                                    </select>
                                </div>
                            <?php elseif ($reportType === 'suppliers'): ?>
                                <!-- Settlement Status -->
                                <div class="form-group-cl">
                                    <label><i class="fas fa-file-invoice-dollar"></i> Settlement Status</label>
                                    <select name="settlement_status" class="form-control-cl">
                                        <option value="all" <?php echo $settlementStatus === 'all' ? 'selected' : ''; ?>>All Settlement Records</option>
                                        <option value="settled" <?php echo $settlementStatus === 'settled' ? 'selected' : ''; ?>>Fully Settled & Paid</option>
                                        <option value="pending" <?php echo $settlementStatus === 'pending' ? 'selected' : ''; ?>>Pending Payout</option>
                                    </select>
                                </div>
                            <?php elseif ($reportType === 'inventory'): ?>
                                <!-- Category -->
                                <div class="form-group-cl">
                                    <label><i class="fas fa-tags"></i> Category</label>
                                    <select name="category_id" class="form-control-cl">
                                        <option value="all">-- All Categories --</option>
                                        <?php foreach ($categoriesList as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>" <?php echo (string)$categoryId === (string)$cat['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($cat['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Stock Condition -->
                                <div class="form-group-cl">
                                    <label><i class="fas fa-boxes"></i> Stock Condition</label>
                                    <select name="stock_condition" class="form-control-cl">
                                        <option value="all" <?php echo $stockCondition === 'all' ? 'selected' : ''; ?>>All Stock Conditions</option>
                                        <option value="out_of_stock" <?php echo $stockCondition === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock (0 units)</option>
                                        <option value="low_stock" <?php echo $stockCondition === 'low_stock' ? 'selected' : ''; ?>>Low Stock (<= 5 units)</option>
                                        <option value="in_stock" <?php echo $stockCondition === 'in_stock' ? 'selected' : ''; ?>>Healthy Stock (> 5 units)</option>
                                    </select>
                                </div>
                            <?php endif; ?>

                        </div>

                        <!-- Date Presets -->
                        <div class="filter-presets">
                            <span style="font-size:11px; font-weight:600; color:#64748b; margin-right:4px; display:inline-flex; align-items:center;">
                                <i class="fas fa-bolt" style="color:#B37812; margin-right:4px;"></i> Quick Date:
                            </span>
                            <button type="button" class="preset-btn" onclick="applyPreset('today')">Today</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('yesterday')">Yesterday</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('last7')">Last 7 Days</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('last30')">Last 30 Days</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('this_month')">This Month</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('ytd')">Year to Date (YTD)</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('clear')">Clear Dates</button>
                        </div>

                        <!-- Action Buttons -->
                        <div class="filter-actions">
                            <button type="submit" class="btn-generate">
                                <i class="fas fa-filter"></i> Apply Filters & Generate
                            </button>
                            
                            <?php 
                            // Build CSV export link preserving all query parameters
                            $csvParams = $_GET;
                            $csvParams['export'] = 'csv';
                            $csvUrl = BASE_URL . 'admin/reports.php?' . http_build_query($csvParams);
                            ?>
                            <a href="<?php echo $csvUrl; ?>" class="btn-export-csv" title="Download Excel CSV Spreadsheet">
                                <i class="fas fa-file-csv"></i> Export to CSV
                            </a>

                            <button type="button" class="btn-print-report" onclick="window.print()" title="Print or save as PDF">
                                <i class="fas fa-print"></i> Print Report / PDF
                            </button>

                            <a href="<?php echo BASE_URL; ?>admin/reports.php?report_type=<?php echo urlencode($reportType); ?>" class="btn-reset">
                                <i class="fas fa-undo"></i> Reset Filters
                            </a>
                        </div>
                    </form>
                </div>

                <!-- KPI Metric Cards Summary -->
                <div class="stats-summary-grid">
                    <?php if ($reportType === 'orders'): ?>
                        <div class="summary-card gold">
                            <div class="icon-box"><i class="fas fa-coins"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['gross_revenue'] ?? 0, 2); ?></h4>
                                <p>Gross Order Revenue</p>
                            </div>
                        </div>
                        <div class="summary-card blue">
                            <div class="icon-box"><i class="fas fa-shopping-bag"></i></div>
                            <div class="info">
                                <h4><?php echo number_format($summary['total_orders'] ?? 0); ?></h4>
                                <p>Total Orders Count</p>
                            </div>
                        </div>
                        <div class="summary-card purple">
                            <div class="icon-box"><i class="fas fa-percentage"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['total_comm'] ?? 0, 2); ?></h4>
                                <p>Platform Comm (1%)</p>
                            </div>
                        </div>
                        <div class="summary-card green">
                            <div class="icon-box"><i class="fas fa-hand-holding-usd"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['total_net'] ?? 0, 2); ?></h4>
                                <p>Suppliers Net Payable</p>
                            </div>
                        </div>
                    <?php elseif ($reportType === 'suppliers'): ?>
                        <div class="summary-card gold">
                            <div class="icon-box"><i class="fas fa-chart-line"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['total_gross'] ?? 0, 2); ?></h4>
                                <p>Gross Marketplace Sales</p>
                            </div>
                        </div>
                        <div class="summary-card purple">
                            <div class="icon-box"><i class="fas fa-file-invoice-dollar"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['total_net'] ?? 0, 2); ?></h4>
                                <p>Total Supplier Earnings</p>
                            </div>
                        </div>
                        <div class="summary-card green">
                            <div class="icon-box"><i class="fas fa-check-circle"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['total_settled'] ?? 0, 2); ?></h4>
                                <p>Total Settled & Disbursed</p>
                            </div>
                        </div>
                        <div class="summary-card red">
                            <div class="icon-box"><i class="fas fa-clock"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['total_pending'] ?? 0, 2); ?></h4>
                                <p>Pending Settlements</p>
                            </div>
                        </div>
                    <?php elseif ($reportType === 'inventory'): ?>
                        <div class="summary-card blue">
                            <div class="icon-box"><i class="fas fa-box-open"></i></div>
                            <div class="info">
                                <h4><?php echo number_format($summary['total_products'] ?? 0); ?></h4>
                                <p>Filtered Products</p>
                            </div>
                        </div>
                        <div class="summary-card gold">
                            <div class="icon-box"><i class="fas fa-warehouse"></i></div>
                            <div class="info">
                                <h4>LKR <?php echo number_format($summary['stock_value'] ?? 0, 2); ?></h4>
                                <p>Current Stock Valuation</p>
                            </div>
                        </div>
                        <div class="summary-card red">
                            <div class="icon-box"><i class="fas fa-exclamation-triangle"></i></div>
                            <div class="info">
                                <h4><?php echo number_format($summary['out_of_stock'] ?? 0); ?></h4>
                                <p>Out of Stock Items</p>
                            </div>
                        </div>
                        <div class="summary-card purple">
                            <div class="icon-box"><i class="fas fa-battery-quarter"></i></div>
                            <div class="info">
                                <h4><?php echo number_format($summary['low_stock'] ?? 0); ?></h4>
                                <p>Low Stock Items (<=5)</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Report Results Table -->
                <div class="report-table-card">
                    <div class="table-header-title">
                        <h3>
                            <i class="fas fa-table" style="color:#B37812; margin-right:6px;"></i>
                            <?php 
                                echo $reportType === 'orders' ? 'Orders Breakdown & Sales Records' : 
                                    ($reportType === 'suppliers' ? 'Supplier Financial Statements' : 'Product Inventory & Stock Records'); 
                            ?> 
                            <span style="font-size:12px; font-weight:normal; color:#64748b;">(<?php echo count($reportData); ?> results matching conditions)</span>
                        </h3>
                    </div>

                    <div class="table-responsive">
                        <?php if ($reportType === 'orders'): ?>
                            <table id="reportDataTable" class="display" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Date</th>
                                        <th>Customer</th>
                                        <th>Location</th>
                                        <th>Items</th>
                                        <th>Gross Total</th>
                                        <th><?php echo $commRateLabel; ?>% Comm</th>
                                        <th><?php echo $feeRateLabel; ?>% Fee</th>
                                        <th>Net Payable</th>
                                        <th>Fulfillment</th>
                                        <th>Payment</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData as $o): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo BASE_URL; ?>admin/order-detail.php?id=<?php echo $o['id']; ?>" style="font-weight:700; color:#2563eb; text-decoration:none;">
                                                    <?php echo htmlspecialchars($o['order_number'] ?? '#ORD-'.$o['id']); ?>
                                                </a>
                                            </td>
                                            <td style="font-size:12px; white-space:nowrap;">
                                                <?php echo date('M d, Y', strtotime($o['created_at'])); ?><br>
                                                <span style="color:#94a3b8; font-size:11px;"><?php echo date('H:i', strtotime($o['created_at'])); ?></span>
                                            </td>
                                            <td>
                                                <div style="font-weight:600; color:#0f172a; font-size:12.5px;"><?php echo htmlspecialchars($o['full_name'] ?? 'N/A'); ?></div>
                                                <div style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($o['phone'] ?? ''); ?></div>
                                            </td>
                                            <td style="font-size:12px;">
                                                <?php echo htmlspecialchars($o['district'] ?? ($o['shipping_city'] ?? '')); ?>
                                                <div style="font-size:10.5px; color:#94a3b8;"><?php echo htmlspecialchars($o['shipping_country'] ?? 'LK'); ?></div>
                                            </td>
                                            <td style="text-align:center; font-weight:600;"><?php echo (int)($o['total_items_count'] ?? 1); ?></td>
                                            <td style="font-weight:700; color:#0f172a;">LKR <?php echo number_format((float)$o['total'], 2); ?></td>
                                            <td style="font-size:12px; color:#d97706;">LKR <?php echo number_format((float)($o['total_commission'] ?? 0), 2); ?></td>
                                            <td style="font-size:12px; color:#64748b;">LKR <?php echo number_format((float)($o['total_gateway_fee'] ?? 0), 2); ?></td>
                                            <td style="font-weight:700; color:#059669;">LKR <?php echo number_format((float)($o['total_net_payable'] ?? 0), 2); ?></td>
                                            <td>
                                                <?php 
                                                $st = strtolower($o['order_status'] ?? $o['status'] ?? 'pending');
                                                $badgeClass = match($st) {
                                                    'delivered' => 'badge-success',
                                                    'shipped' => 'badge-info',
                                                    'processing' => 'badge-primary',
                                                    'cancelled' => 'badge-danger',
                                                    default => 'badge-warning',
                                                };
                                                ?>
                                                <span class="badge <?php echo $badgeClass; ?>" style="text-transform:capitalize; font-size:11px; padding:3px 8px; border-radius:12px;">
                                                    <?php echo $st; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                $pst = strtolower($o['payment_status'] ?? 'pending');
                                                $pBadge = match($pst) {
                                                    'paid' => 'badge-success',
                                                    'failed' => 'badge-danger',
                                                    default => 'badge-warning',
                                                };
                                                ?>
                                                <span class="badge <?php echo $pBadge; ?>" style="text-transform:capitalize; font-size:11px; padding:3px 8px; border-radius:12px;">
                                                    <?php echo $pst; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="<?php echo BASE_URL; ?>admin/order-detail.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-primary" style="padding:4px 8px; font-size:11.5px; border-radius:6px; text-decoration:none;">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php elseif ($reportType === 'suppliers'): ?>
                            <table id="reportDataTable" class="display" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Supplier Name</th>
                                        <th>Contact Person</th>
                                        <th>Total Orders</th>
                                        <th>Units Sold</th>
                                        <th>Gross Sales</th>
                                        <th><?php echo $commRateLabel; ?>% Comm</th>
                                        <th><?php echo $feeRateLabel; ?>% Fee</th>
                                        <th>Net Payable</th>
                                        <th>Disbursed</th>
                                        <th>Pending Payout</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData as $s): ?>
                                        <tr>
                                            <td style="font-weight:700; color:#B37812; font-size:12px;">
                                                <?php echo htmlspecialchars($s['supplier_code']); ?>
                                            </td>
                                            <td>
                                                <strong style="color:#0f172a; font-size:13px;"><?php echo htmlspecialchars($s['business_name']); ?></strong>
                                            </td>
                                            <td style="font-size:12px;">
                                                <?php echo htmlspecialchars($s['contact_person']); ?><br>
                                                <span style="color:#94a3b8; font-size:11px;"><?php echo htmlspecialchars($s['contact_phone']); ?></span>
                                            </td>
                                            <td style="text-align:center; font-weight:600;"><?php echo (int)$s['total_orders']; ?></td>
                                            <td style="text-align:center;"><?php echo (int)$s['total_units_sold']; ?></td>
                                            <td style="font-weight:700; color:#0f172a;">LKR <?php echo number_format((float)$s['total_gross_sales'], 2); ?></td>
                                            <td style="color:#d97706; font-size:12px;">LKR <?php echo number_format((float)$s['total_commission_fee'], 2); ?></td>
                                            <td style="color:#64748b; font-size:12px;">LKR <?php echo number_format((float)$s['total_gateway_fee'], 2); ?></td>
                                            <td style="font-weight:700; color:#059669;">LKR <?php echo number_format((float)$s['total_net_payable'], 2); ?></td>
                                            <td style="color:#059669; font-weight:600; font-size:12px;">LKR <?php echo number_format((float)$s['settled_amount'], 2); ?></td>
                                            <td style="color:#dc2626; font-weight:700; font-size:12px;">LKR <?php echo number_format((float)$s['pending_settlement_amount'], 2); ?></td>
                                            <td>
                                                <a href="<?php echo BASE_URL; ?>admin/settlements.php?supplier_id=<?php echo $s['supplier_id']; ?>" class="btn btn-sm btn-outline-warning" style="padding:4px 8px; font-size:11px; border-radius:6px; text-decoration:none;">
                                                    <i class="fas fa-file-invoice-dollar"></i> Settle
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php elseif ($reportType === 'inventory'): ?>
                            <table id="reportDataTable" class="display" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Supplier</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Stock Status</th>
                                        <th>Units Sold</th>
                                        <th>Lifetime Revenue</th>
                                        <th>Stock Value</th>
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
                                                <?php echo htmlspecialchars($p['supplier_name'] ?? 'Direct Platform'); ?>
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
                                            <td style="color:#059669; font-weight:600;">LKR <?php echo number_format((float)($p['lifetime_revenue'] ?? 0), 2); ?></td>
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
        </main>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#reportDataTable').DataTable({
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            order: [],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search report records..."
            }
        });
    });

    // Quick Date Preset Handler
    function applyPreset(preset) {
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
            var todayStr = formatDate(now);
            fromInput.value = todayStr;
            toInput.value = todayStr;
        } else if (preset === 'yesterday') {
            var y = new Date();
            y.setDate(now.getDate() - 1);
            var yStr = formatDate(y);
            fromInput.value = yStr;
            toInput.value = yStr;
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
        } else if (preset === 'ytd') {
            var firstDayYear = new Date(now.getFullYear(), 0, 1);
            fromInput.value = formatDate(firstDayYear);
            toInput.value = formatDate(now);
        } else if (preset === 'clear') {
            fromInput.value = '';
            toInput.value = '';
        }
    }
    </script>
</body>
</html>
