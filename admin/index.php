<?php
/**
 * Admin Dashboard - Dynamic Data & Export Marketplace Analytics
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';
require_once __DIR__ . '/../dal/ComplaintDAL.php';
require_once __DIR__ . '/../dal/RfqDAL.php';
require_once __DIR__ . '/../helpers/order_notifications.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';
$currentPage = 'dashboard';

// Fetch Core Data
$orderDAL = new OrderDAL();
$productDAL = new ProductDAL();
$categoryDAL = new CategoryDAL();
$supplierDAL = new SupplierDAL();
$settlementDAL = new SettlementDAL();
$complaintDAL = new ComplaintDAL();
$rfqDAL = new RfqDAL();

// Date range filter processing
$selectedRange = $_GET['range'] ?? null;
$rawFrom = $_GET['date_from'] ?? null;
$rawTo = $_GET['date_to'] ?? null;

$startDate = null;
$endDate = null;
$today = date('Y-m-d');
$rangeLabel = '';

if ($selectedRange === 'today') {
    $startDate = $today;
    $endDate = $today;
    $rangeLabel = 'Today (' . date('M d, Y') . ')';
} elseif ($selectedRange === 'yesterday') {
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $startDate = $yesterday;
    $endDate = $yesterday;
    $rangeLabel = 'Yesterday (' . date('M d, Y', strtotime('-1 day')) . ')';
} elseif ($selectedRange === '7days') {
    $startDate = date('Y-m-d', strtotime('-6 days'));
    $endDate = $today;
    $rangeLabel = 'Last 7 Days (' . date('M d', strtotime('-6 days')) . ' - ' . date('M d, Y') . ')';
} elseif ($selectedRange === '30days') {
    $startDate = date('Y-m-d', strtotime('-29 days'));
    $endDate = $today;
    $rangeLabel = date('M d, Y', strtotime('-29 days')) . ' - ' . date('M d, Y');
} elseif ($selectedRange === 'this_month') {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-t');
    $rangeLabel = 'This Month (' . date('M Y') . ')';
} elseif ($selectedRange === 'all') {
    $startDate = null;
    $endDate = null;
    $rangeLabel = 'All Time';
} elseif (!empty($rawFrom) || !empty($rawTo)) {
    if (!empty($rawFrom) && strtotime($rawFrom)) {
        $startDate = date('Y-m-d', strtotime($rawFrom));
    }
    if (!empty($rawTo) && strtotime($rawTo)) {
        $endDate = date('Y-m-d', strtotime($rawTo));
    }
    if ($startDate && $endDate) {
        $rangeLabel = date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate));
    } elseif ($startDate) {
        $rangeLabel = 'From ' . date('M d, Y', strtotime($startDate));
    } elseif ($endDate) {
        $rangeLabel = 'Up to ' . date('M d, Y', strtotime($endDate));
    }
    $selectedRange = 'custom';
} else {
    // Default view: Last 30 Days view (e.g. Oct 26, 2026 - Nov 25, 2026)
    $startDate = date('Y-m-d', strtotime('-29 days'));
    $endDate = $today;
    $rangeLabel = date('M d, Y', strtotime('-29 days')) . ' - ' . date('M d, Y');
    $selectedRange = '30days';
}

$allOrders = $orderDAL->getAll();
$totalOrdersAllTime = count($allOrders);

// Filter orders based on selected date range
$filteredOrders = array_filter($allOrders, function($o) use ($startDate, $endDate) {
    if (empty($o['created_at'])) return false;
    $time = strtotime($o['created_at']);
    if ($startDate && $time < strtotime($startDate . ' 00:00:00')) return false;
    if ($endDate && $time > strtotime($endDate . ' 23:59:59')) return false;
    return true;
});

// Fallback: If no orders match default 30-day window but all-time orders exist and no explicit filter was supplied,
// show all orders so dashboard is not empty on initial fresh visit
if (empty($filteredOrders) && empty($_GET['range']) && empty($_GET['date_from']) && !empty($allOrders)) {
    $filteredOrders = $allOrders;
    $startDate = null;
    $endDate = null;
    $rangeLabel = 'All Time';
    $selectedRange = 'all';
}

$totalOrders = count($filteredOrders);

$totalRevenue = 0;
foreach ($filteredOrders as $o) {
    if (($o['payment_status'] ?? '') === 'paid' || ($o['payment_method'] ?? '') === 'cod') {
        $totalRevenue += (float)($o['total'] ?? 0);
    }
}

$db = new Database();
$conn = $db->getConnection();
$totalCustomers = 0;
$periodCustomers = 0;
try {
    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM users");
    $totalCustomers = (int)$stmt->fetch()['cnt'];

    if ($startDate || $endDate) {
        $userSql = "SELECT COUNT(*) as cnt FROM users WHERE 1=1";
        $userParams = [];
        if ($startDate) {
            $userSql .= " AND created_at >= :start_date";
            $userParams[':start_date'] = $startDate . ' 00:00:00';
        }
        if ($endDate) {
            $userSql .= " AND created_at <= :end_date";
            $userParams[':end_date'] = $endDate . ' 23:59:59';
        }
        $uStmt = $conn->prepare($userSql);
        $uStmt->execute($userParams);
        $periodCustomers = (int)$uStmt->fetch()['cnt'];
    } else {
        $periodCustomers = $totalCustomers;
    }
} catch (Exception $e) {}

$allProducts = $productDAL->getAll();
$totalProducts = count($allProducts);
$allCategories = $categoryDAL->getAll();
$totalCategories = count($allCategories);

// Marketplace metrics
$totalSuppliers = 0;
$pendingProductApprovals = 0;
$pendingCourierReceipts = 0;
$activeDisputes = 0;
$activeRfqs = 0;
try {
    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM suppliers WHERE status = 'verified'");
    $totalSuppliers = (int)$stmt->fetch()['cnt'];

    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM products WHERE approval_status IN ('pending', 'pending_approval')");
    $pendingProductApprovals = (int)$stmt->fetch()['cnt'];

    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE (courier_receipt_path IS NULL OR courier_receipt_path = '') AND order_status = 'pending'");
    $pendingCourierReceipts = (int)$stmt->fetch()['cnt'];

    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM complaints WHERE status NOT IN ('resolved', 'rejected', 'closed')");
    $activeDisputes = (int)$stmt->fetch()['cnt'];

    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM rfq_requests WHERE status IN ('pending', 'assigned', 'submitted', 'under_review')");
    $activeRfqs = (int)$stmt->fetch()['cnt'];
} catch (Exception $e) {}

// Recent orders from filtered results (up to 10)
$recentOrders = array_slice(array_values($filteredOrders), 0, 10);

// Calculate counts for all 12 SRS 8.5 order statuses for dashboard overview (SRS 15.1)
$allOrderStatuses = lumak_order_statuses();
$dashboardOrderStatusCounts = [];
foreach ($allOrderStatuses as $stKey => $stMeta) {
    $dashboardOrderStatusCounts[$stKey] = 0;
}
foreach ($filteredOrders as $o) {
    $st = $o['order_status'] ?? 'pending';
    if (isset($dashboardOrderStatusCounts[$st])) {
        $dashboardOrderStatusCounts[$st]++;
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
    <title>Admin Dashboard - Cinnamon Lanka Export Marketplace</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .cl-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
        .badge-danger { background: #fee2e2; color: #b91c1c; }

        /* Dashboard Date Filter Dropdown Styles */
        .date-filter-wrapper { position: relative; display: inline-block; }
        .date-filter-btn {
            background: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            border: 1.5px solid #e2e8f0;
            font-size: 13px;
            color: #334155;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
            font-family: 'Poppins', sans-serif;
        }
        .date-filter-btn:hover {
            border-color: var(--admin-btn-color, #B37812);
            box-shadow: 0 3px 8px rgba(0,0,0,0.08);
        }
        .date-filter-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            background: #fff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 15px 35px -5px rgba(0,0,0,0.15), 0 5px 15px rgba(0,0,0,0.06);
            width: 320px;
            max-width: calc(100vw - 30px);
            z-index: 1000;
            padding: 16px;
            font-family: 'Poppins', sans-serif;
        }
        .date-filter-dropdown.show {
            display: block;
            animation: ddFadeIn 0.2s ease;
        }
        @keyframes ddFadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .date-preset-pill {
            display: block;
            text-align: center;
            padding: 7px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 500;
            text-decoration: none;
            color: #475569;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.15s ease;
        }
        .date-preset-pill:hover {
            background: #f1f5f9;
            color: #1e293b;
            border-color: #cbd5e1;
        }
        .date-preset-pill.active {
            background: var(--admin-btn-color, #B37812) !important;
            color: #ffffff !important;
            border-color: var(--admin-btn-color, #B37812) !important;
            font-weight: 600;
        }
        .flatpickr-calendar {
            box-shadow: 0 15px 30px rgba(0,0,0,0.15) !important;
            border-radius: 12px !important;
            font-family: 'Poppins', sans-serif !important;
            border: 1px solid #e2e8f0 !important;
            z-index: 10000 !important;
        }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange {
            background: var(--admin-btn-color, #B37812) !important;
            border-color: var(--admin-btn-color, #B37812) !important;
        }
        @media (max-width: 768px) {
            .date-filter-dropdown {
                left: 0 !important;
                right: auto !important;
                width: 300px !important;
                max-width: calc(100vw - 40px) !important;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php require_once __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content" style="padding: 24px;">
                <!-- Welcome Section -->
                <div class="welcome-section" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                    <div>
                        <p class="welcome-text" style="font-size:13px; color:#64748b; margin:0;">Welcome back,</p>
                        <h1 class="welcome-name" style="font-size:24px; font-weight:700; color:#1E1510; margin:4px 0 0;">
                            <?php echo htmlspecialchars($adminName); ?> <span class="admin-badge" style="font-size:11px; background:var(--admin-btn-color, #B37812); color:#fff; padding:3px 8px; border-radius:12px;">Admin</span>
                        </h1>
                    </div>
                    <div class="date-filter-wrapper">
                        <button type="button" id="dateFilterDropdownBtn" class="date-filter-btn" onclick="toggleDashboardDateDropdown(event)" title="Click to filter by date range">
                            <i class="far fa-calendar-alt" style="color:var(--admin-btn-color, #B37812); font-size:14px;"></i>
                            <span id="dateFilterCurrentText"><?php echo htmlspecialchars($rangeLabel); ?></span>
                            <i class="fas fa-chevron-down" style="font-size:10px; color:#94a3b8; margin-left:4px; transition:transform 0.2s;" id="dateFilterCaret"></i>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="dashboardDateDropdown" class="date-filter-dropdown">
                            <!-- Header -->
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                                <span style="font-size:12px; font-weight:700; color:#1e293b; text-transform:uppercase; letter-spacing:0.5px;">
                                    <i class="fas fa-calendar-check" style="color:var(--admin-btn-color, #B37812); margin-right:5px;"></i> Filter by Date
                                </span>
                                <?php if ($selectedRange !== 'all'): ?>
                                    <a href="index.php?range=all" style="font-size:11px; color:#ef4444; text-decoration:none; font-weight:600;"><i class="fas fa-undo"></i> Show All Time</a>
                                <?php endif; ?>
                            </div>

                            <!-- Preset Pills -->
                            <div style="display:grid; grid-template-columns:repeat(2, 1fr); gap:6px; margin-bottom:14px;">
                                <a href="index.php?range=today" class="date-preset-pill <?php echo $selectedRange === 'today' ? 'active' : ''; ?>">Today</a>
                                <a href="index.php?range=yesterday" class="date-preset-pill <?php echo $selectedRange === 'yesterday' ? 'active' : ''; ?>">Yesterday</a>
                                <a href="index.php?range=7days" class="date-preset-pill <?php echo $selectedRange === '7days' ? 'active' : ''; ?>">Last 7 Days</a>
                                <a href="index.php?range=30days" class="date-preset-pill <?php echo $selectedRange === '30days' ? 'active' : ''; ?>">Last 30 Days</a>
                                <a href="index.php?range=this_month" class="date-preset-pill <?php echo $selectedRange === 'this_month' ? 'active' : ''; ?>">This Month</a>
                                <a href="index.php?range=all" class="date-preset-pill <?php echo $selectedRange === 'all' ? 'active' : ''; ?>">All Time</a>
                            </div>

                            <!-- Custom Date Range Form -->
                            <form method="GET" action="index.php" style="margin:0; padding-top:10px; border-top:1px dashed #e2e8f0;">
                                <div style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.4px;">Custom Date Range</div>
                                <div style="margin-bottom:10px;">
                                    <label style="display:block; font-size:11px; color:#475569; margin-bottom:4px; font-weight:500;">From Date:</label>
                                    <input type="text" name="date_from" id="dashDateFrom" placeholder="YYYY-MM-DD" value="<?php echo htmlspecialchars($startDate ?? ''); ?>" required style="width:100%; padding:8px 10px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:12.5px; color:#1e293b; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box; background:#fff;">
                                </div>
                                <div style="margin-bottom:14px;">
                                    <label style="display:block; font-size:11px; color:#475569; margin-bottom:4px; font-weight:500;">To Date:</label>
                                    <input type="text" name="date_to" id="dashDateTo" placeholder="YYYY-MM-DD" value="<?php echo htmlspecialchars($endDate ?? ''); ?>" required style="width:100%; padding:8px 10px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:12.5px; color:#1e293b; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box; background:#fff;">
                                </div>
                                <div style="display:flex; gap:8px;">
                                    <button type="submit" style="flex:1; background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:8px 12px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif; display:flex; align-items:center; justify-content:center; gap:6px; transition:opacity 0.2s;">
                                        <i class="fas fa-check"></i> Apply Range
                                    </button>
                                    <button type="button" onclick="closeDashboardDateDropdown()" style="background:#f1f5f9; color:#475569; border:none; padding:8px 12px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif;">
                                        Close
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Export Marketplace Overview Strip -->
                <div class="export-strip" style="margin-bottom:24px; padding:20px 24px; background:linear-gradient(135deg,#1E1510,#2D1E16); border-radius:14px; border:1px solid #3E291F; display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap; color:#fff;">
                    <div>
                        <span style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#D6C8B4; font-weight:600;"><i class="fas fa-globe-americas" style="color:var(--admin-btn-color, #B37812);"></i> Multi-Vendor Export Marketplace</span>
                        <h4 style="font-size:16px; font-weight:700; margin:4px 0 0; color:#fff;">Export Compliance & Operations Desk</h4>
                    </div>
                    <div class="export-strip-links" style="display:flex; gap:24px; align-items:center; flex-wrap:wrap;">
                        <a href="suppliers.php" style="text-decoration:none; color:#fff; display:flex; align-items:center; gap:8px;">
                            <span style="font-size:20px; font-weight:700; color:var(--admin-btn-color, #B37812);"><?php echo $totalSuppliers; ?></span>
                            <span style="font-size:12px; color:#D6C8B4;">Verified Suppliers</span>
                        </a>
                        <span class="export-strip-divider" style="color:rgba(255,255,255,0.2);">|</span>
                        <a href="product-approvals.php" style="text-decoration:none; color:#fff; display:flex; align-items:center; gap:8px;">
                            <span style="font-size:20px; font-weight:700; color:<?php echo $pendingProductApprovals > 0 ? '#f59e0b' : '#10b981'; ?>;"><?php echo $pendingProductApprovals; ?></span>
                            <span style="font-size:12px; color:#D6C8B4;">Pending Products</span>
                        </a>
                        <span class="export-strip-divider" style="color:rgba(255,255,255,0.2);">|</span>
                        <a href="courier-receipts.php" style="text-decoration:none; color:#fff; display:flex; align-items:center; gap:8px;">
                            <span style="font-size:20px; font-weight:700; color:<?php echo $pendingCourierReceipts > 0 ? '#ef4444' : '#10b981'; ?>;"><?php echo $pendingCourierReceipts; ?></span>
                            <span style="font-size:12px; color:#D6C8B4;">Receipts Missing</span>
                        </a>
                        <span class="export-strip-divider" style="color:rgba(255,255,255,0.2);">|</span>
                        <a href="complaints.php" style="text-decoration:none; color:#fff; display:flex; align-items:center; gap:8px;">
                            <span style="font-size:20px; font-weight:700; color:<?php echo $activeDisputes > 0 ? '#ef4444' : '#10b981'; ?>;"><?php echo $activeDisputes; ?></span>
                            <span style="font-size:12px; color:#D6C8B4;">Active Disputes</span>
                        </a>
                        <span class="export-strip-divider" style="color:rgba(255,255,255,0.2);">|</span>
                        <a href="rfq.php" style="text-decoration:none; color:#fff; display:flex; align-items:center; gap:8px;">
                            <span style="font-size:20px; font-weight:700; color:#3b82f6;"><?php echo $activeRfqs; ?></span>
                            <span style="font-size:12px; color:#D6C8B4;">Wholesale RFQs</span>
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:18px; margin-bottom:28px;">
                    <div class="stat-card" style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Orders (<?php echo ($selectedRange === 'all') ? 'All Time' : 'Filtered'; ?>)</p>
                        <h3 style="font-size:24px; font-weight:700; color:#1E1510; margin-top:4px;"><?php echo number_format($totalOrders); ?></h3>
                        <?php if ($selectedRange !== 'all'): ?>
                            <div style="font-size:11px; color:#94a3b8; margin-top:4px;">All time total: <?php echo number_format($totalOrdersAllTime); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="stat-card" style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Gross Revenue (<?php echo ($selectedRange === 'all') ? 'All Time' : 'Filtered'; ?>)</p>
                        <h3 style="font-size:24px; font-weight:700; color:#059669; margin-top:4px;">LKR <?php echo number_format($totalRevenue, 2); ?></h3>
                    </div>
                    <div class="stat-card" style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Total Customers</p>
                        <h3 style="font-size:24px; font-weight:700; color:#1E1510; margin-top:4px;"><?php echo number_format($totalCustomers); ?></h3>
                        <?php if ($startDate || $endDate): ?>
                            <div style="font-size:11px; color:#10b981; margin-top:4px; font-weight:500;">+<?php echo number_format($periodCustomers); ?> in this period</div>
                        <?php endif; ?>
                    </div>
                    <div class="stat-card" style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                        <p style="font-size:12px; color:#64748b; font-weight:500; text-transform:uppercase;">Live Products</p>
                        <h3 style="font-size:24px; font-weight:700; color:var(--admin-btn-color, #B37812); margin-top:4px;"><?php echo number_format($totalProducts); ?></h3>
                    </div>
                </div>

                <!-- Order Statuses Breakdown (SRS 8.5 & 15.1 - 12 Statuses) -->
                <div class="content-card" style="background:#fff; border-radius:14px; border:1px solid #e2e8f0; padding:22px 24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
                        <div>
                            <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-tasks" style="color:var(--admin-btn-color, #B37812);"></i> 
                                Order Status Overview (SRS 8.5 - All 12 Canonical Statuses)
                            </h3>
                            <p style="font-size:12px; color:#64748b; margin:2px 0 0;">Real-time breakdown of all customer orders in the selected period (<?php echo htmlspecialchars($rangeLabel); ?>)</p>
                        </div>
                        <a href="orders.php" style="font-size:12.5px; font-weight:600; color:var(--admin-btn-color, #B37812); text-decoration:none;">
                            View Orders Desk &rarr;
                        </a>
                    </div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px;">
                        <?php foreach ($allOrderStatuses as $stKey => $stMeta): ?>
                        <a href="orders.php?status=<?php echo urlencode($stKey); ?>" style="text-decoration:none; padding:12px 14px; border-radius:10px; background:<?php echo $stMeta['badge_bg']; ?>; border:1px solid rgba(0,0,0,0.06); display:flex; align-items:center; justify-content:space-between; transition:transform 0.15s, box-shadow 0.15s;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.06)';" onmouseout="this.style.transform='none'; this.style.boxShadow='none';">
                            <div>
                                <span style="font-size:11px; font-weight:600; color:<?php echo $stMeta['badge_color']; ?>; display:block; line-height:1.2;">
                                    <?php echo htmlspecialchars($stMeta['label']); ?>
                                </span>
                                <span style="font-size:18px; font-weight:800; color:#0d1137; display:block; margin-top:4px;">
                                    <?php echo $dashboardOrderStatusCounts[$stKey] ?? 0; ?>
                                </span>
                            </div>
                            <div style="width:28px; height:28px; border-radius:50%; background:#fff; display:flex; align-items:center; justify-content:center; color:<?php echo $stMeta['color']; ?>; font-size:11px; box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Orders Table -->
                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06); overflow:hidden; margin-bottom:28px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:12px;">
                        <h3 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;">
                            <i class="fas fa-shopping-bag" style="color:var(--admin-btn-color, #B37812); margin-right:8px;"></i> Orders (<?php echo htmlspecialchars($rangeLabel); ?>)
                        </h3>
                        <div style="display:flex; align-items:center; gap:16px;">
                            <?php if ($selectedRange !== 'all'): ?>
                                <a href="index.php?range=all" style="color:#64748b; font-size:12.5px; text-decoration:none; font-weight:500;"><i class="fas fa-list"></i> Show All Time</a>
                            <?php endif; ?>
                            <a href="orders.php" style="color:var(--admin-btn-color, #B37812); font-size:13px; text-decoration:none; font-weight:600;">Manage All Orders &rarr;</a>
                        </div>
                    </div>
                    <div style="overflow-x:auto;">
                        <table id="dashboardRecentOrdersTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">Order No</th>
                                    <th style="padding:14px 18px;">Date</th>
                                    <th style="padding:14px 18px;">Customer</th>
                                    <th style="padding:14px 18px;">Total</th>
                                    <th style="padding:14px 18px;">Courier Receipt</th>
                                    <th style="padding:14px 18px;">Status</th>
                                    <th style="padding:14px 18px; text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentOrders)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center; padding:35px 20px; color:#94a3b8;">
                                            <i class="far fa-calendar-times" style="font-size:30px; color:#cbd5e1; display:block; margin-bottom:8px;"></i>
                                            No customer orders found for the selected period (<strong><?php echo htmlspecialchars($rangeLabel); ?></strong>).<br>
                                            <a href="index.php?range=all" style="color:var(--admin-btn-color, #B37812); font-weight:600; text-decoration:none; display:inline-block; margin-top:8px;">Show All Time Orders &rarr;</a>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentOrders as $o): ?>
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <a href="order-detail.php?id=<?php echo $o['id']; ?>" style="font-weight:700; color:var(--admin-btn-color, #B37812); text-decoration:none;">
                                                    #<?php echo htmlspecialchars($o['order_number']); ?>
                                                </a>
                                            </td>
                                            <td style="padding:14px 18px;"><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
                                            <td style="padding:14px 18px;"><?php echo htmlspecialchars($o['shipping_name'] ?? 'Buyer'); ?></td>
                                            <td style="padding:14px 18px; font-weight:600;">LKR <?php echo number_format($o['total'], 2); ?></td>
                                            <td style="padding:14px 18px;">
                                                <?php if (!empty($o['courier_receipt_path'])): ?>
                                                    <span class="cl-badge badge-success"><i class="fas fa-check"></i> Uploaded</span>
                                                <?php else: ?>
                                                    <span class="cl-badge badge-warning"><i class="fas fa-clock"></i> Missing</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php
                                                $st = $o['order_status'] ?? $o['status'] ?? 'pending';
                                                $stMeta = $allOrderStatuses[$st] ?? [
                                                    'label' => ucfirst(str_replace('_', ' ', $st)),
                                                    'badge_bg' => '#f1f5f9',
                                                    'badge_color' => '#475569'
                                                ];
                                                ?>
                                                <span class="cl-badge" style="background:<?php echo $stMeta['badge_bg']; ?>; color:<?php echo $stMeta['badge_color']; ?>; border:1px solid rgba(0,0,0,0.08); font-weight:600; padding:4px 10px; border-radius:12px; font-size:11px;">
                                                    <?php echo htmlspecialchars($stMeta['label']); ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                                <a href="order-detail.php?id=<?php echo $o['id']; ?>" style="color:var(--admin-btn-color, #B37812); font-size:12.5px; text-decoration:none; font-weight:600;">
                                                    Inspect &rarr;
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
    function toggleDashboardDateDropdown(e) {
        if (e) {
            e.stopPropagation();
            e.preventDefault();
        }
        var dd = document.getElementById('dashboardDateDropdown');
        var caret = document.getElementById('dateFilterCaret');
        if (!dd) return;
        if (dd.classList.contains('show')) {
            dd.classList.remove('show');
            if (caret) caret.style.transform = 'rotate(0deg)';
        } else {
            dd.classList.add('show');
            if (caret) caret.style.transform = 'rotate(180deg)';
        }
    }

    function closeDashboardDateDropdown() {
        var dd = document.getElementById('dashboardDateDropdown');
        var caret = document.getElementById('dateFilterCaret');
        if (dd) dd.classList.remove('show');
        if (caret) caret.style.transform = 'rotate(0deg)';
    }

    document.addEventListener('click', function(e) {
        var wrap = document.querySelector('.date-filter-wrapper');
        var fp = document.querySelector('.flatpickr-calendar');
        if (wrap && !wrap.contains(e.target) && (!fp || !fp.contains(e.target))) {
            closeDashboardDateDropdown();
        }
    });

    $(document).ready(function() {
        // Initialize Flatpickr if loaded
        if (typeof flatpickr !== 'undefined') {
            flatpickr("#dashDateFrom", {
                dateFormat: "Y-m-d",
                maxDate: "today",
                altInput: true,
                altFormat: "M j, Y",
                allowInput: true
            });
            flatpickr("#dashDateTo", {
                dateFormat: "Y-m-d",
                maxDate: "today",
                altInput: true,
                altFormat: "M j, Y",
                allowInput: true
            });
        }

        if ($('#dashboardRecentOrdersTable tbody tr').length > 1 || ($('#dashboardRecentOrdersTable tbody tr').length === 1 && !$('#dashboardRecentOrdersTable tbody tr td').hasClass('text-center') && $('#dashboardRecentOrdersTable tbody tr td').attr('colspan') === undefined)) {
            $('#dashboardRecentOrdersTable').DataTable({
                pageLength: 5,
                lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                ordering: true,
                scrollX: true,
                order: [[1, 'desc']],
                columnDefs: [
                    { orderable: false, targets: [4, 6] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search recent orders...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ orders",
                    infoEmpty: "Showing 0 to 0 of 0 orders",
                    infoFiltered: "(filtered from _MAX_ total orders)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });
    </script>

    <!-- Clean temporary helper -->
    <?php if (file_exists(__DIR__ . '/index_clean.php')) @unlink(__DIR__ . '/index_clean.php'); ?>
</body>
</html>
