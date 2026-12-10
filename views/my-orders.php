<?php
$pageTitle = "My Orders - Cinnamon Lanka";
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';

// Redirect if not logged in - BEFORE any output
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$orderDAL = new OrderDAL();

// Handle customer confirming receipt of their delivered/shipped product (Feature 24)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_received') {
    $confirmOrderId = (int)($_POST['order_id'] ?? 0);
    $res = $orderDAL->markReceivedByCustomer($confirmOrderId, (int)$userId);
    if (!empty($res['success'])) {
        try {
            require_once __DIR__ . '/../dal/CourierDAL.php';
            $courierDAL = new CourierDAL();
            $courierDAL->logStatusHistory($confirmOrderId, 'shipped', 'delivered', 'customer', (int)$userId, 'Customer confirmed product received.');
        } catch (\Throwable $e) {}
    }
    $_SESSION['myorders_flash'] = [
        'type' => !empty($res['success']) ? 'success' : 'error',
        'message' => $res['message'] ?? 'Order status updated.'
    ];
    header('Location: ' . BASE_URL . 'my-orders.php?id=' . $confirmOrderId);
    exit;
}

require_once __DIR__ . '/partials/header.php';

$myOrdersFlash = $_SESSION['myorders_flash'] ?? null;
unset($_SESSION['myorders_flash']);

$orders = $orderDAL->getByUser($userId);

// Get order items for detail view
$selectedOrder = null;
$selectedItems = [];
$reviewedProductIds = [];
if (isset($_GET['id'])) {
    $selectedOrder = $orderDAL->getById((int)$_GET['id']);
    if ($selectedOrder && $selectedOrder['user_id'] == $userId) {
        $selectedItems = $orderDAL->getOrderItems($selectedOrder['id']);
        try {
            require_once __DIR__ . '/../dal/ReviewDAL.php';
            $reviewDAL = new ReviewDAL();
            $reviewedProductIds = $reviewDAL->getReviewedProductIdsByUserOrder((int)$userId, (int)$selectedOrder['id']);
        } catch (\Throwable $e) {}
    } else {
        $selectedOrder = null;
    }
}
?>

<!-- Breadcrumb -->
<div class="breadcrumb-section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>">Home</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <a href="<?php echo BASE_URL; ?>profile.php">My Account</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">My Orders</span>
        </nav>
    </div>
</div>

<section class="myorders-section">
    <div class="container">
        <div class="profile-page-header" style="display:flex; align-items:center; justify-content:space-between;">
            <div>
                <h1>My Orders</h1>
                <p>Track and manage your orders</p>
            </div>
            <?php if ($selectedOrder): ?>
            <a href="<?php echo BASE_URL; ?>my-orders.php" class="myorders-back"><i class="fas fa-arrow-left"></i> Back to Orders</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($myOrdersFlash)): ?>
        <div style="margin-bottom:18px; padding:13px 18px; border-radius:10px; font-size:13.5px; <?php echo ($myOrdersFlash['type'] ?? '') === 'success' ? 'background:#ecfdf5; border:1px solid #bbf7d0; color:#166534;' : 'background:#fee2f2; border:1px solid #fecaca; color:#991b1b;'; ?>">
            <i class="fas fa-<?php echo ($myOrdersFlash['type'] ?? '') === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($myOrdersFlash['message'] ?? ''); ?>
        </div>
        <?php endif; ?>

        <div class="profile-layout">
            <!-- Left Sidebar -->
            <aside class="profile-sidebar">
                <div class="profile-sidebar-card">
                    <h3 class="profile-sidebar-title">My Account</h3>
                    <nav class="profile-nav">
                        <a href="<?php echo BASE_URL; ?>profile.php" class="profile-nav-item">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="<?php echo BASE_URL; ?>my-orders.php" class="profile-nav-item active">
                            <i class="fas fa-box"></i> My Orders
                        </a>
                        <a href="<?php echo BASE_URL; ?>my-complaints.php" class="profile-nav-item">
                            <i class="fas fa-shield-alt" style="color:#B37812;"></i> Dispute & Complaints
                        </a>
                        <a href="<?php echo BASE_URL; ?>wishlist.php" class="profile-nav-item">
                            <i class="far fa-heart"></i> Wishlist
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=address" class="profile-nav-item">
                            <i class="fas fa-map-marker-alt"></i> Address Book
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=payment" class="profile-nav-item">
                            <i class="fas fa-credit-card"></i> Payment Methods
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=password" class="profile-nav-item">
                            <i class="fas fa-lock"></i> Change Password
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=notifications" class="profile-nav-item">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                        <a href="#" onclick="showLogoutConfirm(event)" class="profile-nav-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>

                <div class="profile-sidebar-help">
                    <h4>Need Help?</h4>
                    <p>We're here to help you</p>
                    <a href="#" class="profile-support-btn" onclick="event.preventDefault(); toggleChatbot();">
                        <i class="fas fa-headset"></i> Contact Support
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="profile-main">

        <?php if ($selectedOrder): ?>
        <!-- Order Detail View -->
        <div class="myorders-detail">

            <div class="myorders-detail-header">
                <div>
                    <h2>Order #<?php echo htmlspecialchars($selectedOrder['order_number']); ?></h2>
                    <p>Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($selectedOrder['created_at'])); ?></p>
                </div>
                <span class="myorders-status-badge status-<?php echo $selectedOrder['order_status']; ?>">
                    <?php echo ucwords(str_replace('_', ' ', $selectedOrder['order_status'])); ?>
                </span>
            </div>

            <!-- Progress Tracker -->
            <?php
            $statusSteps = ['pending', 'processing', 'shipped', 'delivered'];
            $currentStep = array_search($selectedOrder['order_status'], $statusSteps);
            if ($selectedOrder['order_status'] === 'cancelled') $currentStep = -1;
            ?>
            <?php if ($selectedOrder['order_status'] !== 'cancelled'): ?>
            <div class="myorders-progress">
                <?php foreach ($statusSteps as $idx => $step): ?>
                <div class="progress-step <?php echo $idx <= $currentStep ? 'completed' : ''; ?> <?php echo $idx === $currentStep ? 'current' : ''; ?>">
                    <div class="progress-icon">
                        <?php if ($idx < $currentStep): ?>
                        <i class="fas fa-check"></i>
                        <?php else: ?>
                        <span><?php echo $idx + 1; ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="progress-label"><?php echo ucfirst($step); ?></span>
                </div>
                <?php if ($idx < count($statusSteps) - 1): ?>
                <div class="progress-line <?php echo $idx < $currentStep ? 'completed' : ''; ?>"></div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="myorders-cancelled-notice">
                <i class="fas fa-times-circle"></i> This order has been cancelled.
            </div>
            <?php endif; ?>

            <!-- Order Items -->
            <div class="myorders-items-card">
                <h3><i class="fas fa-box"></i> Items Ordered</h3>
                <div class="myorders-items-list">
                    <?php foreach ($selectedItems as $item): ?>
                    <div class="myorders-item">
                        <div class="myorders-item-info">
                            <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <span>Qty: <?php echo $item['quantity']; ?> &#215; <?php echo format_price($item['price']); ?></span>
                        </div>
                        <span class="myorders-item-total"><?php echo format_price($item['total']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="myorders-totals">
                    <div class="myorders-total-row"><span>Subtotal</span><strong><?php echo format_price($selectedOrder['subtotal']); ?></strong></div>
                    <?php if ($selectedOrder['discount'] > 0): ?>
                    <div class="myorders-total-row discount"><span>Discount</span><strong>- <?php echo format_price($selectedOrder['discount']); ?></strong></div>
                    <?php endif; ?>
                    <div class="myorders-total-row"><span>Delivery</span><strong><?php echo $selectedOrder['delivery_fee'] == 0 ? 'FREE' : format_price($selectedOrder['delivery_fee']); ?></strong></div>
                    <div class="myorders-total-row grand"><span>Total</span><strong><?php echo format_price($selectedOrder['total']); ?></strong></div>
                </div>
            </div>

            <!-- Delivery & Payment Info -->
            <div class="myorders-info-grid">
                <div class="myorders-info-card">
                    <h3><i class="fas fa-truck"></i> Delivery Details</h3>
                    <p><strong><?php echo htmlspecialchars($selectedOrder['full_name']); ?></strong></p>
                    <p><?php echo htmlspecialchars($selectedOrder['address_1']); ?></p>
                    <?php if ($selectedOrder['address_2']): ?><p><?php echo htmlspecialchars($selectedOrder['address_2']); ?></p><?php endif; ?>
                    <p><?php echo htmlspecialchars($selectedOrder['city']); ?>, <?php echo htmlspecialchars($selectedOrder['district']); ?> <?php echo htmlspecialchars($selectedOrder['postal_code']); ?></p>
                    <p><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($selectedOrder['phone']); ?></p>
                </div>
                <div class="myorders-info-card">
                    <h3><i class="fas fa-credit-card"></i> Payment Info</h3>
                    <p><strong>Method:</strong> <?php echo $selectedOrder['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card Payment'; ?></p>
                    <p><strong>Status:</strong> <span class="myorders-pay-badge pay-<?php echo $selectedOrder['payment_status']; ?>"><?php echo ucfirst($selectedOrder['payment_status']); ?></span></p>
                    <p><strong>Delivery:</strong> <?php echo ucfirst($selectedOrder['delivery_method']); ?></p>
                    <?php if ($selectedOrder['points_earned'] > 0): ?>
                    <p><strong>Points Earned:</strong> <?php echo $selectedOrder['points_earned']; ?> pts</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Courier Tracking & Dispute Assistance -->
            <div style="background:#fff; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-top:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                    <div>
                        <h4 style="font-size:14px; font-weight:700; color:#1E1510; margin:0 0 4px;">
                            <i class="fas fa-shipping-fast" style="color:var(--cl-gold);"></i> Shipment &amp; Real-Time Courier Tracking
                        </h4>
                        <?php $trkNum = trim((string)($selectedOrder['tracking_id'] ?? $selectedOrder['courier_tracking_number'] ?? '')); ?>
                        <?php if ($trkNum !== ''): ?>
                            <p style="font-size:13px; color:#475569; margin:0;">
                                Carrier: <strong><?php echo htmlspecialchars($selectedOrder['courier_company'] ?? 'Courier'); ?></strong> &bull;
                                Tracking No: <strong style="font-family:monospace; color:#3b82f6;"><?php echo htmlspecialchars($trkNum); ?></strong>
                            </p>
                        <?php else: ?>
                            <p style="font-size:13px; color:#64748b; margin:0;">
                                Your order is being prepared and inspected at the Cinnamon Lanka Hub prior to courier dispatch.
                            </p>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <button type="button" onclick="loadCustomerOrderLiveTracking(<?php echo (int)$selectedOrder['id']; ?>)" style="background:#1E1510; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-size:12.5px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-satellite-dish"></i> Track Shipment
                        </button>
                        <a href="<?php echo BASE_URL; ?>my-complaints.php?order_id=<?php echo $selectedOrder['id']; ?>" style="display:inline-flex; align-items:center; gap:6px; background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:8px 14px; border-radius:6px; font-size:12.5px; font-weight:600; text-decoration:none;">
                            <i class="fas fa-exclamation-triangle"></i> Report Issue / Dispute
                        </a>
                    </div>
                </div>
                <div id="customerOrderLiveTrackBox" style="display:none; margin-top:14px; padding-top:12px; border-top:1px dashed #e2e8f0; font-size:12.5px; color:#334155;"></div>
            </div>

            <?php
            $ordStatus = strtolower((string)($selectedOrder['order_status'] ?? 'pending'));
            $isReceived = !empty($selectedOrder['customer_received_at']) || in_array($ordStatus, ['delivered', 'completed'], true);
            $canConfirmReceived = in_array($ordStatus, ['shipped', 'in_transit', 'delivered'], true) && empty($selectedOrder['customer_received_at']);
            ?>

            <?php if ($canConfirmReceived): ?>
            <!-- Confirm Product Received CTA (Feature 24) -->
            <div style="background:linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%); border:1.5px solid #bbf7d0; border-radius:12px; padding:20px; margin-top:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                <div>
                    <h4 style="font-size:15px; font-weight:700; color:#166534; margin:0 0 4px;">
                        <i class="fas fa-box-open"></i> Have you received your products?
                    </h4>
                    <p style="font-size:13px; color:#15803d; margin:0;">Confirm receipt once your parcel arrives to complete your order and leave product reviews.</p>
                </div>
                <form method="POST" action="<?php echo BASE_URL; ?>my-orders.php" onsubmit="return confirm('Confirm that you have received all items in this order?');" style="margin:0;">
                    <input type="hidden" name="action" value="confirm_received">
                    <input type="hidden" name="order_id" value="<?php echo (int)$selectedOrder['id']; ?>">
                    <button type="submit" style="background:#16a34a; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                        <i class="fas fa-check-circle"></i> Confirm Product Received
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <?php if ($isReceived): ?>
            <!-- Product Reviews After Delivery Confirmation (Feature 24) -->
            <div style="background:#fff; border:1px solid #e8ecf1; border-radius:14px; padding:22px 24px; margin-top:20px;">
                <h4 style="font-size:15px; font-weight:700; color:#1E1510; margin:0 0 6px;">
                    <i class="fas fa-star" style="color:#B37812; margin-right:6px;"></i> Rate &amp; Review Your Received Products
                </h4>
                <p style="font-size:12.5px; color:#64748b; margin:0 0 18px;">
                    <?php echo !empty($selectedOrder['customer_received_at']) ? 'Receipt confirmed on ' . date('M j, Y', strtotime($selectedOrder['customer_received_at'])) . '.' : 'Your order is marked delivered.'; ?> Share your feedback to help fellow shoppers.
                </p>

                <?php foreach ($selectedItems as $item):
                    $pid = (int)($item['product_id'] ?? 0);
                    $alreadyReviewed = in_array($pid, $reviewedProductIds, true);
                ?>
                <div style="border:1px solid #f1f5f9; background:#fdfbf7; border-radius:10px; padding:16px; margin-bottom:14px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                        <strong style="font-size:13.5px; color:#1E1510;"><?php echo htmlspecialchars($item['product_name']); ?></strong>
                        <?php if ($alreadyReviewed): ?>
                            <span style="background:#ecfdf5; color:#166534; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:600;"><i class="fas fa-check"></i> Review Submitted</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!$alreadyReviewed && $pid > 0): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>controllers/ReviewController.php">
                        <input type="hidden" name="action" value="add_review">
                        <input type="hidden" name="redirect_to" value="my_orders">
                        <input type="hidden" name="order_id" value="<?php echo (int)$selectedOrder['id']; ?>">
                        <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                        <div style="display:grid; grid-template-columns:160px 1fr auto; gap:10px; align-items:start;">
                            <select name="rating" style="padding:9px 10px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; font-size:12.5px; font-weight:600;">
                                <option value="5">★★★★★ (5/5)</option>
                                <option value="4">★★★★☆ (4/5)</option>
                                <option value="3">★★★☆☆ (3/5)</option>
                                <option value="2">★★☆☆☆ (2/5)</option>
                                <option value="1">★☆☆☆☆ (1/5)</option>
                            </select>
                            <textarea name="comment" rows="2" required placeholder="Share how you liked this product..." style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; font-family:inherit; box-sizing:border-box;"></textarea>
                            <button type="submit" style="background:#B37812; color:#fff; border:none; padding:10px 16px; border-radius:8px; font-size:12.5px; font-weight:600; cursor:pointer; white-space:nowrap;">
                                <i class="fas fa-paper-plane"></i> Submit Review
                            </button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <script>
            function loadCustomerOrderLiveTracking(orderId) {
                var box = document.getElementById('customerOrderLiveTrackBox');
                if (!box) return;
                box.style.display = 'block';
                box.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading live carrier updates...';
                fetch('<?php echo BASE_URL; ?>controllers/CourierController.php?action=live_track&order_id=' + orderId)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (!data || !data.success) { box.textContent = 'Tracking details unavailable right now.'; return; }
                        var html = '<div><strong>Carrier:</strong> ' + String(data.carrier || '—').replace(/</g, '&lt;')
                            + ' &bull; <strong>Status:</strong> ' + String(data.status || 'Processing').replace(/</g, '&lt;')
                            + (data.location ? ' (' + String(data.location).replace(/</g, '&lt;') + ')' : '');
                        if (data.carrier_url && data.tracking_number) {
                            html += ' &bull; <a href="' + data.carrier_url + '" target="_blank" rel="noopener" style="color:#B37812;font-weight:600;">Carrier Portal &rarr;</a>';
                        }
                        html += '</div>';
                        var events = Array.isArray(data.events) ? data.events : [];
                        if (events.length) {
                            html += '<div style="margin-top:8px;">' + events.map(function(ev) {
                                return '<div style="padding:5px 0;border-top:1px solid #f1f5f9;">'
                                    + (ev.timestamp ? '<span style="color:#64748b;font-size:11px;">' + String(ev.timestamp).replace(/</g, '&lt;') + '</span> — ' : '')
                                    + '<strong>' + String(ev.status || '').replace(/</g, '&lt;') + '</strong>'
                                    + (ev.description ? ' <span style="color:#475569;">(' + String(ev.description).replace(/</g, '&lt;') + ')</span>' : '')
                                    + '</div>';
                            }).join('') + '</div>';
                        }
                        box.innerHTML = html;
                    })
                    .catch(function() { box.textContent = 'Unable to fetch carrier updates.'; });
            }
            </script>
        </div>

        <?php else: ?>
        <!-- Orders List View -->
        <?php if (empty($orders)): ?>
        <div class="myorders-empty">
            <div class="myorders-empty-icon"><i class="fas fa-shopping-bag"></i></div>
            <h3>No orders yet</h3>
            <p>When you place an order, it will appear here.</p>
            <a href="<?php echo BASE_URL; ?>shop.php" class="myorders-shop-btn"><i class="fas fa-store"></i> Start Shopping</a>
        </div>
        <?php else: ?>
        <div class="myorders-list">
            <?php foreach ($orders as $order): ?>
            <a href="<?php echo BASE_URL; ?>my-orders.php?id=<?php echo $order['id']; ?>" class="myorders-card">
                <div class="myorders-card-top">
                    <div class="myorders-card-order">
                        <span class="myorders-card-number">#<?php echo htmlspecialchars($order['order_number']); ?></span>
                        <span class="myorders-card-date"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
                    </div>
                    <span class="myorders-status-badge status-<?php echo $order['order_status']; ?>">
                        <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                    </span>
                </div>
                <div class="myorders-card-body">
                    <div class="myorders-card-items">
                        <span><?php 
                        $itemCount = 0;
                        try { $items = $orderDAL->getOrderItems($order['id']); $itemCount = count($items); } catch(Exception $e) {}
                        echo $itemCount . ' item' . ($itemCount !== 1 ? 's' : '');
                        ?></span>
                        <span class="myorders-card-method">
                            <i class="fas fa-<?php echo $order['payment_method'] === 'cod' ? 'money-bill-wave' : 'credit-card'; ?>"></i>
                            <?php echo $order['payment_method'] === 'cod' ? 'COD' : 'Card'; ?>
                        </span>
                    </div>
                    <span class="myorders-card-total"><?php echo format_price($order['total']); ?></span>
                </div>
                <div class="myorders-card-footer">
                    <span class="myorders-card-view">View Details <i class="fas fa-chevron-right"></i></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
            </main>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
