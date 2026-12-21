<?php
/**
 * Admin Orders Management
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../helpers/order_notifications.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$orderDAL = new OrderDAL();
$flash = admin_flash_consume();
$message = $flash['message'];
$messageType = $flash['type'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = (string)($_POST['new_status'] ?? '');
        $result = lumak_apply_order_status_change(
            $orderDAL,
            $orderId,
            $newStatus,
            $_POST['tracking_id'] ?? null,
            $_POST['courier_company'] ?? null,
            true
        );

        if (lumak_admin_wants_json_response()) {
            lumak_admin_finish_json_request($result);
        }

        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'update_payment') {
        $orderId = (int)$_POST['order_id'];
        $newStatus = $_POST['payment_status'] ?? '';
        $transactionRef = trim((string)($_POST['payment_transaction_ref'] ?? ''));
        if ($orderId > 0 && in_array($newStatus, ['pending', 'paid', 'failed'], true)) {
            $order = $orderDAL->getById($orderId);
            if ($newStatus === 'paid' && $transactionRef === '') {
                $message = 'Please enter the bank transaction reference when confirming payment.';
                $messageType = 'error';
            } elseif ($order) {
                $res = $orderDAL->updatePaymentStatusWithReference($orderId, $newStatus, $transactionRef);
                $message = $res['message'];
                $messageType = $res['success'] ? 'success' : 'error';
                if ($res['success'] && ($order['payment_status'] ?? '') !== $newStatus) {
                    lumak_send_payment_status_notification($orderId, $newStatus);
                }
            }
        }

        if (lumak_admin_wants_json_response()) {
            lumak_admin_json_response([
                'success' => $messageType === 'success',
                'message' => $message ?: 'Payment status updated!',
            ]);
        }
    }

    if (!lumak_admin_wants_json_response()) {
        admin_redirect_after_post('admin/orders.php', $messageType ?: 'success', $message ?: 'Done.');
    }
}

// Fetch all orders (excluding WhatsApp orders)
$rawOrders = array_filter($orderDAL->getAll(), fn($o) => $o['payment_method'] !== 'whatsapp');
$rawOrders = array_values($rawOrders);
$adminName = $_SESSION['user_name'] ?? 'Admin';

$allOrderStatuses = lumak_order_statuses();
$statusFilter = trim($_GET['status'] ?? '');

// Compute counts for all 12 SRS 8.5 order statuses
$statusCounts = [];
foreach ($allOrderStatuses as $stKey => $stMeta) {
    $statusCounts[$stKey] = 0;
}
foreach ($rawOrders as $o) {
    $st = $o['order_status'] ?? 'pending';
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    }
}

$totalOrdersCount = count($rawOrders);

// Apply filter if selected
if ($statusFilter !== '' && isset($allOrderStatuses[$statusFilter])) {
    $orders = array_values(array_filter($rawOrders, fn($o) => ($o['order_status'] ?? '') === $statusFilter));
} else {
    $orders = $rawOrders;
    $statusFilter = '';
}

// Summary Metrics
$totalOrders = count($orders);
$pendingOrders = $statusCounts['pending'] ?? 0;
$processingOrders = $statusCounts['processing'] ?? 0;
$deliveredOrders = $statusCounts['delivered'] ?? 0;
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
    <title>Orders - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <style>
        .dataTables_wrapper .dataTables_filter input { border: 1.5px solid #e4e8f0; border-radius: 8px; padding: 8px 14px; font-size: 13px; outline: none; font-family: 'Poppins', sans-serif; }
        .dataTables_wrapper .dataTables_filter input:focus { border-color: #2563eb; }
        .dataTables_wrapper .dataTables_length select { border: 1.5px solid #e4e8f0; border-radius: 8px; padding: 6px 10px; font-size: 13px; font-family: 'Poppins', sans-serif; }
        .dataTables_wrapper .dataTables_info { font-size: 12px; color: #6b7099; padding-top: 12px; }
        .dataTables_wrapper .dataTables_paginate .paginate_button { border-radius: 8px !important; font-size: 12px; padding: 6px 12px !important; margin: 0 2px; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #2563eb !important; color: #fff !important; border-color: #2563eb !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover { background: #f0f2f8 !important; color: #0d1137 !important; }
        .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_length { margin-bottom: 16px; font-size: 13px; }
        .dataTables_wrapper { padding: 20px; }
        
        .order-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .order-stat-card { background: #fff; border-radius: 12px; padding: 18px; border: 1px solid #eee; text-align: center; }
        .order-stat-card h4 { font-size: 24px; font-weight: 700; color: #0d1137; }
        .order-stat-card p { font-size: 11px; color: #6b7099; margin-top: 4px; }
        .order-stat-card.pending h4 { color: #ea580c; }
        .order-stat-card.processing h4 { color: #2563eb; }
        .order-stat-card.delivered h4 { color: #16a34a; }

        .order-number { font-weight: 700; color: #2563eb; font-size: 12px; }
        .order-status-select, .payment-status-select { padding: 5px 10px; border: 1px solid #e0e0e0; border-radius: 6px; font-size: 11px; font-family: 'Poppins', sans-serif; cursor: pointer; }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 600; display: inline-block; }
        .status-badge.pending { background: #fff7ed; color: #ea580c; }
        .status-badge.processing { background: #eff6ff; color: #2563eb; }
        .status-badge.shipped { background: #f0fdf4; color: #16a34a; }
        .status-badge.delivered { background: #ecfdf5; color: #059669; }
        .status-badge.cancelled { background: #fef2f2; color: #ef4444; }
        .status-badge.receipt_uploaded { background: #f0f9ff; color: #0284c7; }
        .status-badge.awaiting_admin_verification { background: #eef2ff; color: #4f46e5; }
        .status-badge.in_transit { background: #f5f3ff; color: #7c3aed; }
        .status-badge.completed { background: #ecfdf5; color: #059669; }
        .status-badge.refund_requested { background: #fffbeb; color: #d97706; }
        .status-badge.refunded { background: #f0fdfa; color: #0d9488; }
        .status-badge.disputed { background: #fef2f2; color: #dc2626; }
        .status-badge.paid { background: #ecfdf5; color: #16a34a; }
        .status-badge.failed { background: #fef2f2; color: #ef4444; }

        .btn-print-label { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; background: #f0f2f8; color: #0d1137; border: none; border-radius: 6px; font-size: 11px; font-weight: 500; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.2s; }
        .btn-print-label:hover { background: #0d1137; color: #fff; }
        .btn-view-order { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; background: #eff6ff; color: #2563eb; border: none; border-radius: 6px; font-size: 11px; font-weight: 500; cursor: pointer; font-family: 'Poppins', sans-serif; text-decoration: none; transition: all 0.2s; }
        .btn-view-order:hover { background: #2563eb; color: #fff; }

        /* Print Label Styles */
        @media print {
            body * { visibility: hidden; }
            .print-label, .print-label * { visibility: visible; }
            .print-label { position: absolute; left: 0; top: 0; width: 100%; }
        }

        @media (max-width: 768px) { .order-stats { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'orders'; include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Orders</h1>
                        <p class="page-subtitle">Manage customer orders</p>
                    </div>
                </div>

                <?php if ($message): ?>
                <script>
                (function() {
                    var toast = document.createElement('div');
                    toast.style.cssText = 'position:fixed; bottom:30px; right:30px; z-index:9999; background:#fff; color:<?php echo $messageType === "success" ? "#16a34a" : "#dc2626"; ?>; padding:14px 20px; border-radius:12px; font-size:13px; display:flex; align-items:center; gap:10px; box-shadow:0 8px 30px rgba(0,0,0,0.12); border-left:4px solid <?php echo $messageType === "success" ? "#16a34a" : "#dc2626"; ?>; animation:slideInRight 0.4s ease, fadeOutRight 0.5s ease 4s forwards; font-family:Poppins,sans-serif;';
                    toast.innerHTML = '<i class="fas fa-<?php echo $messageType === "success" ? "check-circle" : "exclamation-circle"; ?>"></i> <?php echo htmlspecialchars($message); ?>';
                    document.body.appendChild(toast);
                })();
                </script>
                <style>
                @keyframes slideInRight { from { opacity:0; transform:translateX(100%); } to { opacity:1; transform:translateX(0); } }
                @keyframes fadeOutRight { from { opacity:1; transform:translateX(0); } to { opacity:0; transform:translateX(100%); } }
                </style>
                <?php endif; ?>

                <!-- Order Stats -->
                <div class="order-stats">
                    <div class="order-stat-card">
                        <h4><?php echo $totalOrdersCount; ?></h4>
                        <p>Total Orders</p>
                    </div>
                    <div class="order-stat-card pending">
                        <h4><?php echo $statusCounts['pending'] ?? 0; ?></h4>
                        <p>Pending</p>
                    </div>
                    <div class="order-stat-card processing">
                        <h4><?php echo $statusCounts['processing'] ?? 0; ?></h4>
                        <p>Processing</p>
                    </div>
                    <div class="order-stat-card delivered">
                        <h4><?php echo $statusCounts['delivered'] ?? 0; ?></h4>
                        <p>Delivered</p>
                    </div>
                </div>

                <!-- 12 SRS 8.5 Order Status Filter Pills -->
                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 20px; margin-bottom:20px; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
                        <span style="font-size:12px; font-weight:700; color:#0d1137; text-transform:uppercase; letter-spacing:0.5px;">
                            <i class="fas fa-filter" style="color:#B37812; margin-right:4px;"></i> Filter by SRS 8.5 Order Status (12 Canonical Statuses)
                        </span>
                        <?php if ($statusFilter !== ''): ?>
                        <a href="orders.php" style="font-size:12px; color:#ef4444; font-weight:600; text-decoration:none;">
                            <i class="fas fa-times-circle"></i> Clear Status Filter
                        </a>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                        <a href="orders.php" style="padding:6px 12px; border-radius:8px; font-size:11.5px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px; transition:all 0.15s; <?php echo $statusFilter === '' ? 'background:#0d1137; color:#fff;' : 'background:#f1f5f9; color:#475569;'; ?>">
                            <span>All Orders</span>
                            <span style="padding:1px 6px; border-radius:10px; font-size:10px; <?php echo $statusFilter === '' ? 'background:rgba(255,255,255,0.25); color:#fff;' : 'background:#e2e8f0; color:#334155;'; ?>"><?php echo $totalOrdersCount; ?></span>
                        </a>
                        <?php foreach ($allOrderStatuses as $stKey => $stMeta): ?>
                        <?php $isActiveTab = ($statusFilter === $stKey); ?>
                        <a href="orders.php?status=<?php echo urlencode($stKey); ?>" style="padding:6px 12px; border-radius:8px; font-size:11.5px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px; transition:all 0.15s; border:1px solid <?php echo $isActiveTab ? $stMeta['color'] : '#e2e8f0'; ?>; <?php echo $isActiveTab ? 'background:' . $stMeta['color'] . '; color:#fff;' : 'background:' . $stMeta['badge_bg'] . '; color:' . $stMeta['badge_color'] . ';'; ?>">
                            <span><?php echo htmlspecialchars($stMeta['label']); ?></span>
                            <span style="padding:1px 6px; border-radius:10px; font-size:10px; <?php echo $isActiveTab ? 'background:rgba(255,255,255,0.3); color:#fff;' : 'background:rgba(0,0,0,0.06); color:' . $stMeta['badge_color'] . ';'; ?>"><?php echo $statusCounts[$stKey]; ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="table-card">
                    <table class="data-table" id="ordersTable">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $order): 
                                $items = $orderDAL->getOrderItems($order['id']);
                                $itemCount = array_sum(array_column($items, 'quantity'));
                                $shipCountry = strtoupper(trim((string)($order['shipping_country'] ?? 'LK')));
                                $isIntlOrder = ($shipCountry !== '' && $shipCountry !== 'LK');
                                $payStatus = strtolower((string)($order['payment_status'] ?? 'pending'));
                                $payBg = $payStatus === 'paid' ? '#ecfdf5' : ($payStatus === 'failed' ? '#fef2f2' : '#fff7ed');
                                $payClr = $payStatus === 'paid' ? '#059669' : ($payStatus === 'failed' ? '#dc2626' : '#ea580c');
                                $ordMeta = lumak_get_order_status_info((string)($order['order_status'] ?? 'pending'));
                            ?>
                            <tr>
                                <td>
                                    <span class="order-number">#<?php echo htmlspecialchars($order['order_number']); ?></span>
                                    <?php if ($isIntlOrder): ?>
                                        <div style="font-size:10px; font-weight:700; color:#4f46e5; background:#eef2ff; display:inline-block; padding:2px 7px; border-radius:999px; margin-top:3px;">
                                            <i class="fas fa-globe"></i> <?php echo htmlspecialchars($shipCountry); ?> &bull; Admin
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="font-size:12px; display:block;"><?php echo htmlspecialchars($order['full_name']); ?></strong>
                                    <small style="color:#888;"><?php echo htmlspecialchars($order['phone']); ?></small>
                                </td>
                                <td><span class="badge-count"><?php echo $itemCount; ?></span></td>
                                <td><strong style="font-size:13px;">LKR <?php echo number_format($order['total'], 0); ?></strong></td>
                                <td>
                                    <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:<?php echo $payBg; ?>; color:<?php echo $payClr; ?>;">
                                        <?php echo ucfirst($payStatus); ?>
                                    </span>
                                    <?php if (!empty($order['payment_transaction_ref'])): ?>
                                        <div style="font-size:10.5px; color:#059669; font-family:monospace; margin-top:2px;">Ref: <?php echo htmlspecialchars($order['payment_transaction_ref']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:<?php echo $ordMeta['badge_bg']; ?>; color:<?php echo $ordMeta['badge_color']; ?>;">
                                        <?php echo htmlspecialchars($ordMeta['label']); ?>
                                    </span>
                                </td>
                                <td><small style="color:#888;"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small></td>
                                <td style="white-space:nowrap;">
                                    <a href="<?php echo BASE_URL; ?>admin/order-detail.php?id=<?php echo $order['id']; ?>" class="btn-view-order"><i class="fas fa-eye"></i> View</a>
                                    <button class="btn-print-label" onclick="printPackingSlip(<?php echo $order['id']; ?>)" title="Print Packing Slip"><i class="fas fa-file-invoice"></i> Slip</button>
                                    <button class="btn-print-label" onclick="printLabel(<?php echo $order['id']; ?>)" title="Print Shipping Label"><i class="fas fa-print"></i> Label</button>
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

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#ordersTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            order: [[6, 'desc']],
            columnDefs: [{ orderable: false, targets: [7] }],
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ orders",
                paginate: { previous: "‹", next: "›" },
                emptyTable: "No orders yet."
            }
        });
    });

    function printLabel(orderId) {
        window.open('<?php echo BASE_URL; ?>admin/print-label.php?id=' + orderId, '_blank', 'width=520,height=760');
    }

    function printPackingSlip(orderId) {
        window.open('<?php echo BASE_URL; ?>admin/print-packing-slip.php?id=' + orderId, '_blank', 'width=840,height=920');
    }

    var activePaymentSelect = null;
    var activePaymentOrderId = 0;

    function showOrdersToast(msg, ok) {
        var toast = document.createElement('div');
        var clr = ok ? '#16a34a' : '#dc2626';
        toast.style.cssText = 'position:fixed; bottom:30px; right:30px; z-index:9999; background:#fff; color:' + clr + '; padding:14px 20px; border-radius:12px; font-size:13px; display:flex; align-items:center; gap:10px; box-shadow:0 8px 30px rgba(0,0,0,0.12); border-left:4px solid ' + clr + '; font-family:Poppins,sans-serif;';
        toast.innerHTML = '<i class="fas fa-' + (ok ? 'check-circle' : 'exclamation-circle') + '"></i> ' + String(msg).replace(/</g, '&lt;');
        document.body.appendChild(toast);
        setTimeout(function() { toast.remove(); }, 4500);
    }

    function handleAdminPaymentStatusChange(selectEl, orderId, orderNumber) {
        var newVal = selectEl.value;
        if (newVal === 'paid') {
            activePaymentSelect = selectEl;
            activePaymentOrderId = orderId;
            document.getElementById('confirmPaymentOrderLabel').textContent = 'Order #' + orderNumber;
            document.getElementById('confirmPaymentRefInput').value = selectEl.getAttribute('data-tx-ref') || '';
            document.getElementById('confirmOrderPaymentModal').style.display = 'flex';
            return;
        }
        updatePaymentStatus(orderId, newVal, '', selectEl);
    }

    function cancelConfirmOrderPayment() {
        document.getElementById('confirmOrderPaymentModal').style.display = 'none';
        if (activePaymentSelect) {
            activePaymentSelect.value = activePaymentSelect.getAttribute('data-prev-payment') || 'pending';
        }
        activePaymentSelect = null;
    }

    function submitConfirmOrderPayment(e) {
        e.preventDefault();
        var refInput = document.getElementById('confirmPaymentRefInput');
        var txRef = (refInput.value || '').trim();
        if (!txRef) {
            alert('Please enter a Bank Transaction Reference.');
            refInput.focus();
            return;
        }
        updatePaymentStatus(activePaymentOrderId, 'paid', txRef, activePaymentSelect);
    }

    function updatePaymentStatus(orderId, value, txRef, selectEl) {
        var formData = new FormData();
        formData.append('action', 'update_payment');
        formData.append('order_id', orderId);
        formData.append('payment_status', value);
        if (txRef) formData.append('payment_transaction_ref', txRef);

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json().catch(function() { return { success: true }; }); })
        .then(function(result) {
            if (result && result.success) {
                document.getElementById('confirmOrderPaymentModal').style.display = 'none';
                if (selectEl) {
                    selectEl.setAttribute('data-prev-payment', value);
                    if (txRef) selectEl.setAttribute('data-tx-ref', txRef);
                }
                showOrdersToast(result.message || 'Payment status updated!', true);
                if (txRef) setTimeout(function() { window.location.reload(); }, 900);
            } else {
                if (selectEl) {
                    selectEl.value = selectEl.getAttribute('data-prev-payment') || 'pending';
                }
                showOrdersToast((result && result.message) || 'Payment confirmation failed.', false);
            }
        });
    }

    window.submitAdminOrderStatus = function(orderId, value, shipping) {
        var formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('order_id', orderId);
        formData.append('new_status', value);
        if (shipping) {
            formData.append('tracking_id', shipping.tracking_id);
            formData.append('courier_company', shipping.courier_company);
        }

        return fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json(); });
    };

    function updateStatus(type, orderId, value) {
        if (type === 'payment') {
            updatePaymentStatus(orderId, value);
        }
    }
    </script>
    <?php include __DIR__ . '/partials/shipping-overlay.php'; ?>
    <!-- CONFIRM PAYMENT & BANK REFERENCE MODAL -->
    <div id="confirmOrderPaymentModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:9999; align-items:center; justify-content:center; padding:20px;">
        <div style="background:#fff; border-radius:14px; max-width:440px; width:100%; padding:24px; box-shadow:0 20px 45px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="margin:0; font-size:16px; font-weight:700; color:#1E1510;"><i class="fas fa-university" style="color:#B37812; margin-right:6px;"></i> Confirm Payment (<span id="confirmPaymentOrderLabel"></span>)</h3>
                <button type="button" onclick="cancelConfirmOrderPayment()" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>
            <form onsubmit="submitConfirmOrderPayment(event)">
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:6px;">Bank Transaction Reference <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="confirmPaymentRefInput" required placeholder="e.g. TXN-2026-9981234" style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:13px; box-sizing:border-box;">
                    <p style="font-size:11px; color:#64748b; margin-top:6px;">Validated automatically against existing orders to prevent duplicate references.</p>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="cancelConfirmOrderPayment()" style="padding:9px 14px; border:1px solid #cbd5e1; background:#fff; border-radius:8px; cursor:pointer; font-size:13px;">Cancel</button>
                    <button type="submit" style="padding:9px 18px; border:none; background:#059669; color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px;">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
