<?php
/**
 * Admin Order Detail
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../helpers/order_notifications.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$orderDAL = new OrderDAL();
$orderId = (int)($_GET['id'] ?? 0);
$from = $_GET['from'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newOrderStatus = (string)($_POST['order_status'] ?? '');
    $newPaymentStatus = $_POST['payment_status'] ?? '';
    $fromParam = $_POST['from'] ?? '';

    if (!empty($newOrderStatus)) {
        $result = lumak_apply_order_status_change(
            $orderDAL,
            $orderId,
            $newOrderStatus,
            $_POST['tracking_id'] ?? null,
            $_POST['courier_company'] ?? null,
            true
        );

        if (lumak_admin_wants_json_response()) {
            lumak_admin_finish_json_request($result);
        }
    }

    $orderBefore = $orderDAL->getById($orderId);
    if ($orderBefore && !empty($newPaymentStatus)) {
        $txRef = trim((string)($_POST['payment_transaction_ref'] ?? ''));
        if ($newPaymentStatus === 'paid' && $txRef === '' && ($orderBefore['payment_status'] ?? '') !== 'paid') {
            $_SESSION['admin_order_error'] = 'Please enter a valid bank transaction reference before confirming payment.';
        } else {
            $res = $orderDAL->updatePaymentStatusWithReference($orderId, $newPaymentStatus, $txRef);
            if (empty($res['success'])) {
                $_SESSION['admin_order_error'] = $res['message'];
            } else {
                $_SESSION['admin_order_success'] = $res['message'];
                if ($newPaymentStatus !== ($orderBefore['payment_status'] ?? '')) {
                    lumak_send_payment_status_notification($orderId, $newPaymentStatus);
                }
            }
        }
    }

    header('Location: ' . BASE_URL . 'admin/order-detail.php?id=' . $orderId . ($fromParam ? '&from=' . urlencode($fromParam) : ''));
    exit;
}

$order = $orderDAL->getById($orderId);

if (!$order) {
    header('Location: ' . BASE_URL . 'admin/orders.php');
    exit;
}

$items = $orderDAL->getOrderItems($orderId);
$adminName = $_SESSION['user_name'] ?? 'Admin';
$adminOrderErr = $_SESSION['admin_order_error'] ?? '';
$adminOrderSucc = $_SESSION['admin_order_success'] ?? '';
unset($_SESSION['admin_order_error'], $_SESSION['admin_order_success']);

// Set sidebar active state based on where we came from or order type
if ($from === 'whatsapp' || $order['payment_method'] === 'whatsapp') {
    $currentPage = 'whatsapp-orders';
    $backUrl = BASE_URL . 'admin/whatsapp-orders.php';
    $backLabel = 'Back to WhatsApp Orders';
} else {
    $currentPage = 'orders';
    $backUrl = BASE_URL . 'admin/orders.php';
    $backLabel = 'Back to Orders';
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
    <title>Order #<?php echo htmlspecialchars($order['order_number']); ?> - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .order-detail-grid { display: grid; grid-template-columns: 1fr 360px; gap: 24px; }
        .order-card { background: #fff; border: 1px solid #eee; border-radius: 14px; padding: 24px; margin-bottom: 20px; }
        .order-card h3 { font-size: 14px; font-weight: 600; color: #0d1137; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; display: flex; align-items: center; gap: 8px; }
        .order-card h3 i { color: #B37812; font-size: 14px; }
        .order-info-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 13px; border-bottom: 1px solid #f8f8f8; }
        .order-info-row:last-child { border-bottom: none; }
        .order-info-row span { color: #666; }
        .order-info-row strong { color: #0d1137; }
        .order-items-table { width: 100%; border-collapse: collapse; }
        .order-items-table th { background: #f8f9fc; padding: 10px 12px; font-size: 11px; font-weight: 600; color: #6b7099; text-align: left; text-transform: uppercase; }
        .order-items-table td { padding: 12px; font-size: 13px; border-bottom: 1px solid #f5f5f5; }
        .order-items-table tr:last-child td { border-bottom: none; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-badge.pending { background: #fff7ed; color: #ea580c; }
        .status-badge.processing { background: #eff6ff; color: #2563eb; }
        .status-badge.shipped { background: #f0fdf4; color: #16a34a; }
        .status-badge.delivered { background: #ecfdf5; color: #059669; }
        .status-badge.cancelled { background: #fef2f2; color: #ef4444; }
        .btn-invoice { display:inline-flex; align-items:center; gap:6px; padding:10px 16px; background:linear-gradient(135deg,#96600A,#B37812); color:#fff; border:none; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif; text-decoration:none; }
        .btn-invoice.secondary { background:#FAF6EE; color:#96600A; }
        .btn-invoice:hover { opacity:.92; }
        .status-badge.paid { background: #ecfdf5; color: #16a34a; }
        .status-badge.failed { background: #fef2f2; color: #ef4444; }
        .order-total-section { margin-top: 16px; padding-top: 16px; border-top: 1.5px solid #0d1137; }
        .total-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13px; }
        .total-row span { color: #666; }
        .total-row strong { color: #0d1137; }
        .total-row.grand { font-size: 16px; padding-top: 10px; }
        .total-row.grand strong { font-size: 20px; font-weight: 800; }
        .btn-print { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: #0d1137; color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; }
        .btn-print:hover { background: #1a1f4e; }
        @media (max-width: 992px) { .order-detail-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">
                            Order #<?php echo htmlspecialchars($order['order_number']); ?>
                            <?php $admCountry = strtoupper(trim((string)($order['shipping_country'] ?? 'LK'))); ?>
                            <?php if ($admCountry !== '' && $admCountry !== 'LK'): ?>
                                <span style="font-size:11.5px; font-weight:700; color:#4f46e5; background:#eef2ff; padding:4px 10px; border-radius:999px; vertical-align:middle; margin-left:8px;">
                                    <i class="fas fa-globe"></i> International (<?php echo htmlspecialchars($admCountry); ?>) &mdash; Admin Fulfilled
                                </span>
                            <?php endif; ?>
                        </h1>
                        <p class="page-subtitle">Placed on <?php echo date('F d, Y \a\t h:i A', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <?php if (!empty($order['email'])): ?>
                        <button type="button" class="btn-invoice" onclick="sendInvoice(<?php echo $order['id']; ?>)"><i class="fas fa-paper-plane"></i> Email<?php echo (!empty($order['phone']) && ezymart_sms_is_configured()) ? ' + SMS' : ''; ?> Invoice</button>
                        <?php endif; ?>
                        <a href="<?php echo BASE_URL; ?>admin/invoice-download.php?order_id=<?php echo $order['id']; ?>" class="btn-invoice secondary" target="_blank"><i class="fas fa-file-pdf"></i> Download PDF</a>
                        <a href="<?php echo BASE_URL; ?>admin/invoice-preview.php?order_id=<?php echo $order['id']; ?>" class="btn-invoice secondary" target="_blank"><i class="fas fa-eye"></i> Preview</a>
                        <button type="button" class="btn-print" style="background:#B37812;" onclick="printPackingSlip(<?php echo $order['id']; ?>)"><i class="fas fa-file-invoice"></i> Print Packing Slip</button>
                        <button class="btn-print" onclick="printLabel(<?php echo $order['id']; ?>)"><i class="fas fa-print"></i> Print Label</button>
                        <a href="<?php echo $backUrl; ?>" class="btn-secondary"><i class="fas fa-arrow-left"></i> <?php echo $backLabel; ?></a>
                    </div>
                </div>

                <?php if ($adminOrderErr): ?>
                    <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($adminOrderErr); ?>
                    </div>
                <?php endif; ?>
                <?php if ($adminOrderSucc): ?>
                    <div style="background:#dcfce7; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($adminOrderSucc); ?>
                    </div>
                <?php endif; ?>

                <div class="order-detail-grid">
                    <!-- Left -->
                    <div>
                        <!-- Order Items -->
                        <div class="order-card">
                            <h3><i class="fas fa-box"></i> Order Items</h3>
                            <div style="overflow-x:auto; -webkit-overflow-scrolling:touch;">
                                <table class="order-items-table">
                                    <thead>
                                        <tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                                            <td>LKR <?php echo number_format($item['price'], 0); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td><strong>LKR <?php echo number_format($item['total'], 0); ?></strong></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="order-total-section">
                                <div class="total-row"><span>Subtotal</span><strong>LKR <?php echo number_format($order['subtotal'], 0); ?></strong></div>
                                <?php if ($order['discount'] > 0): ?>
                                <div class="total-row"><span>Discount<?php echo $order['coupon_code'] ? ' (' . $order['coupon_code'] . ')' : ''; ?></span><strong style="color:#16a34a;">- LKR <?php echo number_format($order['discount'], 0); ?></strong></div>
                                <?php endif; ?>
                                <div class="total-row"><span>Delivery Fee</span><strong><?php echo $order['delivery_fee'] == 0 ? 'FREE' : 'LKR ' . number_format($order['delivery_fee'], 0); ?></strong></div>
                                <div class="total-row grand"><span>Total</span><strong>LKR <?php echo number_format($order['total'], 0); ?></strong></div>
                            </div>
                        </div>

                        <!-- Delivery Address -->
                        <div class="order-card">
                            <h3><i class="fas fa-map-marker-alt"></i> Delivery Address</h3>
                            <p style="font-size:13px; color:#333; line-height:1.8;">
                                <strong><?php echo htmlspecialchars($order['full_name']); ?></strong><br>
                                <?php echo htmlspecialchars($order['address_1']); ?><br>
                                <?php if ($order['address_2']): echo htmlspecialchars($order['address_2']) . '<br>'; endif; ?>
                                <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['district']); ?>
                                <?php if ($order['postal_code']): ?> - <?php echo htmlspecialchars($order['postal_code']); ?><?php endif; ?><br>
                                <i class="fas fa-phone" style="color:#888;"></i> <?php echo htmlspecialchars($order['phone']); ?><br>
                                <i class="fas fa-envelope" style="color:#888;"></i> <?php echo htmlspecialchars($order['email']); ?>
                            </p>
                            <?php if ($order['notes']): ?>
                            <div style="margin-top:12px; padding:12px; background:#f8f9fc; border-radius:8px;">
                                <strong style="font-size:11px; color:#666;">Order Notes:</strong>
                                <p style="font-size:12px; color:#333; margin-top:4px;"><?php echo htmlspecialchars($order['notes']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right -->
                    <div>
                        <!-- Status -->
                        <div class="order-card">
                            <h3><i class="fas fa-info-circle"></i> Order Status</h3>
                            <form method="POST" action="<?php echo BASE_URL; ?>admin/order-detail.php?id=<?php echo $order['id']; ?>" id="orderStatusForm">
                                <input type="hidden" name="update_status" value="1">
                                <input type="hidden" name="from" value="<?php echo htmlspecialchars($from); ?>">
                                <div class="order-info-row" style="align-items:center;">
                                    <span>Order Status</span>
                                    <select name="order_status" id="orderStatusSelect" data-prev-status="<?php echo htmlspecialchars($order['order_status']); ?>" onchange="handleAdminOrderStatusChange(this, <?php echo (int)$order['id']; ?>)" style="padding:6px 12px; border:1.5px solid #e4e8f0; border-radius:8px; font-family:'Poppins',sans-serif; font-size:12px; font-weight:600; cursor:pointer; color:#0d1137; background:#f8f9fc;">
                                        <option value="pending" <?php echo $order['order_status']==='pending'?'selected':''; ?>>Pending</option>
                                        <option value="processing" <?php echo $order['order_status']==='processing'?'selected':''; ?>>Processing</option>
                                        <option value="shipped" <?php echo $order['order_status']==='shipped'?'selected':''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo $order['order_status']==='delivered'?'selected':''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo $order['order_status']==='cancelled'?'selected':''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="order-info-row" style="align-items:center;">
                                    <span>Payment Status</span>
                                    <select name="payment_status" id="adminDetailPaymentStatus" style="padding:6px 12px; border:1.5px solid #e4e8f0; border-radius:8px; font-family:'Poppins',sans-serif; font-size:12px; font-weight:600; cursor:pointer; color:#0d1137; background:#f8f9fc;">
                                        <option value="pending" <?php echo $order['payment_status']==='pending'?'selected':''; ?>>Pending</option>
                                        <option value="paid" <?php echo $order['payment_status']==='paid'?'selected':''; ?>>Paid</option>
                                        <option value="failed" <?php echo $order['payment_status']==='failed'?'selected':''; ?>>Failed</option>
                                    </select>
                                </div>
                                <div style="margin:10px 0 8px;">
                                    <label style="display:block; font-size:11.5px; font-weight:600; color:#475569; margin-bottom:4px;">Bank Transaction Reference (required to mark Paid)</label>
                                    <div style="display:flex; gap:6px;">
                                        <input type="text" name="payment_transaction_ref" value="<?php echo htmlspecialchars($order['payment_transaction_ref'] ?? ''); ?>" placeholder="e.g. TXN-2026-99102" style="flex:1; padding:7px 10px; border:1.5px solid #e4e8f0; border-radius:8px; font-size:12px;">
                                        <button type="submit" style="background:#059669; color:#fff; border:none; padding:7px 12px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">Save</button>
                                    </div>
                                </div>
                            </form>
                            <?php if (!empty($order['payment_transaction_ref'])): ?>
                            <div class="order-info-row"><span>Transaction Ref</span><strong style="font-family:monospace; color:#059669;"><?php echo htmlspecialchars($order['payment_transaction_ref']); ?></strong></div>
                            <?php endif; ?>
                            <div class="order-info-row">
                                <span>Payment Method</span>
                                <strong><?php echo $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card Payment'; ?></strong>
                            </div>
                            <div class="order-info-row">
                                <span>Delivery Method</span>
                                <strong><?php echo ucfirst($order['delivery_method']); ?></strong>
                            </div>
                            <div class="order-info-row">
                                <span>Points Earned</span>
                                <strong><?php echo $order['points_earned']; ?> pts</strong>
                            </div>
                            <?php if (!empty($order['courier_company']) || !empty($order['tracking_id'])): ?>
                            <div class="order-info-row"><span>Courier</span><strong><?php echo htmlspecialchars($order['courier_company'] ?? '—'); ?></strong></div>
                            <div class="order-info-row"><span>Tracking ID</span><strong><?php echo htmlspecialchars($order['tracking_id'] ?? '—'); ?></strong></div>
                            <div style="margin-top:10px;">
                                <button type="button" onclick="loadAdminLiveTracking()" style="width:100%; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:8px 12px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">
                                    <i class="fas fa-satellite-dish"></i> Check Live Courier Tracking Status
                                </button>
                                <div id="adminLiveTrackResult" style="margin-top:8px; font-size:12px; color:#334155;"></div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Customer Info -->
                        <div class="order-card">
                            <h3><i class="fas fa-user"></i> Customer</h3>
                            <div class="order-info-row"><span>Name</span><strong><?php echo htmlspecialchars($order['full_name']); ?></strong></div>
                            <div class="order-info-row"><span>Phone</span><strong><?php echo htmlspecialchars($order['phone']); ?></strong></div>
                            <div class="order-info-row"><span>Email</span><strong><?php echo htmlspecialchars($order['email']); ?></strong></div>
                            <div class="order-info-row"><span>Country</span><strong><?php
                                require_once __DIR__ . '/../dal/ShippingRatesDAL.php';
                                $shippingLabel = new ShippingRatesDAL();
                                echo htmlspecialchars($shippingLabel->getCountryLabel($order['shipping_country'] ?? 'LK'));
                            ?></strong></div>
                            <div class="order-info-row"><span><?php echo (($order['shipping_country'] ?? 'LK') === 'LK') ? 'District' : 'State / Province'; ?></span><strong><?php echo htmlspecialchars($order['district']); ?></strong></div>
                        </div>
                    </div>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <script>
    function printLabel(id) {
        window.open('<?php echo BASE_URL; ?>admin/print-label.php?id=' + id, '_blank', 'width=520,height=760');
    }

    function printPackingSlip(id) {
        window.open('<?php echo BASE_URL; ?>admin/print-packing-slip.php?id=' + id, '_blank', 'width=840,height=920');
    }

    function loadAdminLiveTracking() {
        var box = document.getElementById('adminLiveTrackResult');
        if (!box) return;
        box.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Querying carrier API...';
        fetch('<?php echo BASE_URL; ?>controllers/CourierController.php?action=live_track&order_id=<?php echo (int)$order['id']; ?>')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data || !data.success) { box.textContent = 'Tracking lookup unavailable.'; return; }
                var out = '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;">'
                    + '<strong>' + String(data.status || 'Processing').replace(/</g, '&lt;') + '</strong>'
                    + (data.location ? ' (' + String(data.location).replace(/</g, '&lt;') + ')' : '');
                if (data.carrier_url && data.tracking_number) {
                    out += ' &bull; <a href="' + data.carrier_url + '" target="_blank" rel="noopener" style="color:#B37812;font-weight:600;">Carrier Site &rarr;</a>';
                }
                if (Array.isArray(data.events) && data.events.length) {
                    out += '<ul style="margin:6px 0 0 16px;padding:0;">' + data.events.slice(0, 5).map(function(ev) {
                        return '<li>' + String(ev.status || '').replace(/</g, '&lt;') + (ev.timestamp ? ' (' + String(ev.timestamp).replace(/</g, '&lt;') + ')' : '') + '</li>';
                    }).join('') + '</ul>';
                }
                out += '</div>';
                box.innerHTML = out;
            })
            .catch(function() { box.textContent = 'Tracking request failed.'; });
    }

    window.submitAdminOrderStatus = function(orderId, value, shipping) {
        var formData = new FormData();
        formData.append('update_status', '1');
        formData.append('order_status', value);
        formData.append('from', <?php echo json_encode($from); ?>);
        if (shipping) {
            formData.append('tracking_id', shipping.tracking_id);
            formData.append('courier_company', shipping.courier_company);
        }

        return fetch('<?php echo BASE_URL; ?>admin/order-detail.php?id=' + orderId, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json(); })
        .then(function(result) {
            if (result && result.success) {
                window.location.reload();
            }
            return result;
        });
    };
    function sendInvoice(orderId) {
        if (!confirm('Send invoice PDF to <?php echo htmlspecialchars($order['email'] ?? 'customer'); ?><?php echo (!empty($order['phone']) && ezymart_sms_is_configured()) ? ' and SMS link to ' . htmlspecialchars($order['phone']) : ''; ?>?')) return;
        var fd = new FormData();
        fd.append('order_id', orderId);
        fetch('<?php echo BASE_URL; ?>admin/send-invoice.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                alert(data.message || data.error || 'Done');
            })
            .catch(function() { alert('Failed to send invoice'); });
    }
    </script>
    <?php include __DIR__ . '/partials/shipping-overlay.php'; ?>
</body>
</html>
