<?php
/**
 * Track Order Page
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/dal/OrderDAL.php';

$pageTitle = "Track Order - " . SITE_NAME;
$order = null;
$items = [];
$searched = false;

if (isset($_GET['order_number']) && !empty($_GET['order_number'])) {
    $searched = true;
    $orderNumber = trim($_GET['order_number']);
    try {
        $orderDAL = new OrderDAL();
        $order = $orderDAL->getByOrderNumber($orderNumber);
        if ($order) {
            $items = $orderDAL->getOrderItems($order['id']);
        }
    } catch (Exception $e) {}
}

require_once __DIR__ . '/views/partials/header.php';
?>

<style>
/* ===== Track Order — Cinnamon Lanka Theme ===== */
.track-hero {
    position: relative;
    padding: clamp(40px, 6vw, 56px) 0 clamp(48px, 7vw, 64px);
    background: #1E1510;
    overflow: hidden;
    text-align: center;
    color: #fff;
    border-bottom: 1px solid rgba(212, 175, 55, 0.25);
}
.track-hero-media,
.track-hero-overlay {
    position: absolute;
    inset: 0;
}
.track-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.track-hero-overlay {
    background:
        linear-gradient(120deg, rgba(30, 21, 16, 0.88) 0%, rgba(56, 32, 16, 0.78) 45%, rgba(179, 120, 18, 0.55) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.25) 0%, rgba(0, 0, 0, 0.55) 100%);
}
.track-hero::before,
.track-hero::after {
    content: '';
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
}
.track-hero::before {
    width: min(400px, 80vw);
    height: min(400px, 80vw);
    top: -160px;
    right: -100px;
    background: radial-gradient(circle, rgba(212,175,55,0.15) 0%, transparent 70%);
}
.track-hero::after {
    width: min(300px, 60vw);
    height: min(300px, 60vw);
    bottom: -120px;
    left: -60px;
    background: radial-gradient(circle, rgba(179,120,18,0.15) 0%, transparent 70%);
}
.track-hero-inner { position: relative; z-index: 1; max-width: 560px; margin: 0 auto; }
.track-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.22);
    backdrop-filter: blur(8px);
    padding: 7px 16px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 14px;
}
.track-hero h1 {
    font-size: clamp(1.5rem, 2.5vw, 2.1rem);
    font-weight: 800;
    line-height: 1.2;
    margin-bottom: 10px;
    letter-spacing: -0.02em;
    color: #FFF8EE;
}
.track-hero p {
    font-size: clamp(13px, 1.1vw, 14.5px);
    color: rgba(255,245,235,0.88);
    line-height: 1.65;
    margin: 0;
}

.track-section {
    padding: 0 0 60px;
    margin-top: -28px;
    position: relative;
    z-index: 2;
}
.track-container { max-width: 760px; margin: 0 auto; }

/* Search Form */
.track-search {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 16px;
    padding: 28px 30px;
    margin-bottom: 24px;
    box-shadow: 0 10px 30px rgba(179, 120, 18, 0.08);
}
.track-search-form { display: flex; gap: 12px; }
.track-search-form input {
    flex: 1;
    padding: 15px 20px;
    border: 1.5px solid #F1E2CE;
    border-radius: 12px;
    font-size: 14px;
    font-family: 'Poppins', sans-serif;
    outline: none;
    text-transform: uppercase;
    transition: all 0.3s;
    background: #FFFAF5;
}
.track-search-form input:focus {
    border-color: #B37812;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.15);
}
.track-search-form input::placeholder { text-transform: none; color: #aaa; }
.track-search-form button {
    padding: 15px 32px;
    background: linear-gradient(135deg, #B37812, #8C5B09);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    box-shadow: 0 4px 16px rgba(179, 120, 18, 0.28);
    white-space: nowrap;
}
.track-search-form button:hover {
    background: linear-gradient(135deg, #8C5B09, #B37812);
    box-shadow: 0 6px 22px rgba(179, 120, 18, 0.35);
    transform: translateY(-1px);
}

/* Cards */
.track-result {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 8px 24px rgba(179, 120, 18, 0.06);
}
.track-order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    padding-bottom: 18px;
    border-bottom: 1px solid #FFE7D9;
}
.track-order-header h2 { font-size: 17px; font-weight: 700; color: #1E1510; }
.track-order-header .order-date {
    font-size: 12px;
    color: #B37812;
    background: #FFF9F3;
    border: 1px solid #F1E2CE;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 600;
}

/* Status Timeline */
.status-timeline {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 40px 0 50px;
    padding: 0 10px;
}
.status-timeline::before {
    content: '';
    position: absolute;
    top: 24px;
    left: 50px;
    right: 50px;
    height: 4px;
    background: #FAF0E4;
    z-index: 1;
    border-radius: 4px;
}
.status-timeline::after {
    content: '';
    position: absolute;
    top: 24px;
    left: 50px;
    height: 4px;
    background: linear-gradient(90deg, #B37812, #D4AF37);
    z-index: 2;
    border-radius: 4px;
    animation: progressGrow 1.2s ease-out forwards;
}
.status-timeline.step-1::after { width: 0%; }
.status-timeline.step-2::after { width: 33%; }
.status-timeline.step-3::after { width: 66%; }
.status-timeline.step-4::after { width: calc(100% - 100px); }
.status-timeline.cancelled::after {
    background: linear-gradient(90deg, #ef4444, #f87171);
    width: calc(100% - 100px);
}

@keyframes progressGrow { from { width: 0%; } }

.timeline-step { text-align: center; position: relative; z-index: 3; flex: 1; }
.timeline-dot {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #FFFAF5;
    border: 3px solid #F1E2CE;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
    font-size: 16px;
    color: #B37812;
    transition: all 0.4s ease;
    box-shadow: 0 2px 8px rgba(179, 120, 18, 0.08);
}
.timeline-step.active .timeline-dot {
    background: linear-gradient(135deg, #B37812, #D4AF37);
    border-color: #B37812;
    color: #fff;
    box-shadow: 0 4px 16px rgba(179, 120, 18, 0.35);
    animation: dotPulse 0.6s ease-out;
}
.timeline-step.active .timeline-label { color: #B37812; font-weight: 600; }
.timeline-step.cancelled .timeline-dot {
    background: #ef4444;
    border-color: #ef4444;
    color: #fff;
    box-shadow: 0 4px 16px rgba(239, 68, 68, 0.3);
}
.timeline-label { font-size: 12px; color: #999; font-weight: 500; }

@keyframes dotPulse {
    0% { transform: scale(0.5); opacity: 0; }
    50% { transform: scale(1.2); }
    100% { transform: scale(1); opacity: 1; }
}

.timeline-step:nth-child(1).active .timeline-dot { animation-delay: 0s; }
.timeline-step:nth-child(2).active .timeline-dot { animation-delay: 0.2s; }
.timeline-step:nth-child(3).active .timeline-dot { animation-delay: 0.4s; }
.timeline-step:nth-child(4).active .timeline-dot { animation-delay: 0.6s; }

/* Order Details */
.track-details { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 28px; }
.track-detail-card {
    background: linear-gradient(135deg, #FFFDF9, #FFF8F2);
    border-radius: 12px;
    padding: 20px;
    border: 1px solid #FFE7D9;
}
.track-detail-card h4 {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #B37812;
    margin-bottom: 12px;
    font-weight: 700;
}
.track-detail-card p { font-size: 13px; color: #444; line-height: 1.7; }
.track-detail-card p strong { color: #1E1510; }

/* Order Items */
.track-items h3 {
    font-size: 14px;
    font-weight: 700;
    color: #1E1510;
    margin-bottom: 14px;
    padding-top: 16px;
    border-top: 1px solid #FFE7D9;
}
.track-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px;
    border: 1px solid #FFE7D9;
    border-radius: 10px;
    margin-bottom: 10px;
    background: #fff;
    transition: border-color 0.2s, background 0.2s;
}
.track-item:hover { border-color: #F1D4A7; background: #FFFDF9; }
.track-item-img {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    object-fit: cover;
    border: 1px solid #FFE7D9;
    background: #FFF9F3;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #B37812;
    font-size: 18px;
    flex-shrink: 0;
}
.track-item-info { flex: 1; }
.track-item-info h4 { font-size: 13px; font-weight: 600; color: #1E1510; margin-bottom: 2px; }
.track-item-info span { font-size: 11px; color: #888; }
.track-item-price { font-size: 14px; font-weight: 700; color: #B37812; white-space: nowrap; }

/* Empty / Info State */
.track-info-state { text-align: center; padding: 40px 28px; }
.track-info-icon {
    width: 72px;
    height: 72px;
    background: linear-gradient(135deg, #FFF9F3, #FAF0E2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    border: 2px solid #F1E2CE;
}
.track-info-icon i { font-size: 28px; color: #B37812; }
.track-info-state h3 { font-size: 16px; font-weight: 700; color: #1E1510; margin-bottom: 8px; }
.track-info-state > p {
    font-size: 13px;
    color: #777;
    max-width: 440px;
    margin: 0 auto 28px;
    line-height: 1.7;
}
.track-info-steps { display: flex; justify-content: center; gap: 24px; flex-wrap: wrap; }
.track-info-step { text-align: center; }
.track-info-step-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px;
    font-size: 18px;
}
.track-info-step-icon.purple { background: #FFF9F3; color: #B37812; border: 1px solid #F1E2CE; }
.track-info-step-icon.violet { background: #FAF0E2; color: #8C5B09; border: 1px solid #F1E2CE; }
.track-info-step-icon.lavender { background: #FFFDF9; color: #B37812; border: 1px solid #FFE7D9; }
.track-info-step-icon.done { background: #ecfdf5; color: #16a34a; }
.track-info-step span { font-size: 11px; color: #666; font-weight: 500; }

.track-help-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 24px;
    font-size: 12px;
    font-weight: 600;
    color: #B37812;
    text-decoration: none;
}
.track-help-link:hover { color: #8C5B09; }

/* Testimonial */
.track-testimonial { margin-top: 20px; }
.track-testimonial h3 {
    font-size: 15px;
    font-weight: 700;
    color: #1E1510;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.track-testimonial h3 i { color: #B37812; }
.track-testimonial > p { font-size: 12px; color: #888; margin-bottom: 18px; }
.track-testimonial textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid #F1E2CE;
    border-radius: 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    outline: none;
    resize: vertical;
    background: #FFFAF5;
    transition: all 0.3s;
}
.track-testimonial textarea:focus {
    border-color: #B37812;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.15);
}
.track-testimonial label { font-size: 12px; font-weight: 600; color: #333; display: block; margin-bottom: 6px; }
.btn-track-submit {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 24px;
    background: linear-gradient(135deg, #B37812, #8C5B09);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 4px 14px rgba(179, 120, 18, 0.28);
}
.btn-track-submit:hover {
    background: linear-gradient(135deg, #8C5B09, #B37812);
    box-shadow: 0 6px 20px rgba(179, 120, 18, 0.35);
    transform: translateY(-1px);
}
.track-success-msg {
    background: #ecfdf5;
    color: #16a34a;
    padding: 14px 18px;
    border-radius: 10px;
    font-size: 13px;
    text-align: center;
}

/* Testimonial Stars */
.testimonial-stars { display: flex; flex-direction: row-reverse; gap: 3px; justify-content: flex-end; }
.testimonial-stars input { display: none; }
.testimonial-stars label { cursor: pointer; font-size: 1.4rem; color: #ddd; transition: color 0.15s; }
.testimonial-stars input:checked ~ label,
.testimonial-stars label:hover,
.testimonial-stars label:hover ~ label { color: #D4AF37; }

/* Not Found */
.track-not-found { text-align: center; padding: 40px; }
.track-not-found i { font-size: 3rem; color: #D4AF37; margin-bottom: 14px; }
.track-not-found h3 { font-size: 16px; color: #1E1510; margin-bottom: 6px; }
.track-not-found p { font-size: 13px; color: #888; }

@media (max-width: 768px) {
    .track-hero {
        padding: 36px 0 42px !important;
    }
    .track-hero-badge {
        font-size: 10px !important;
        padding: 5px 12px !important;
        margin-bottom: 10px !important;
    }
    .track-hero h1 {
        font-size: 1.35rem !important;
        line-height: 1.25 !important;
    }
    .track-hero p {
        font-size: 12.5px !important;
        line-height: 1.5 !important;
    }
    .track-search-form { flex-direction: column; }
    .track-search-form input {
        font-size: 13px !important;
        padding: 12px 14px !important;
    }
    .track-search-form button {
        font-size: 13px !important;
        padding: 12px 18px !important;
    }
    .track-details { grid-template-columns: 1fr; }
    .track-order-header { flex-direction: column; align-items: flex-start; gap: 6px; }
    .track-order-header h2 { font-size: 15px !important; }
    .track-order-header .order-date { font-size: 11px !important; }
    .track-result { padding: 20px 16px; }
    .track-search { padding: 20px 16px; }
    .track-item { padding: 10px; }
    .track-item-info h4 { font-size: 12px !important; }
    .track-item-price { font-size: 13px !important; }
    .status-timeline { margin: 24px 0 30px; padding: 0; }
    .status-timeline::before { top: 20px; left: 30px; right: 30px; }
    .status-timeline::after { top: 20px; left: 30px; }
    .timeline-dot { width: 38px; height: 38px; font-size: 12px; }
    .timeline-label { font-size: 9.5px; }
    .track-info-steps { gap: 14px; }
    .track-info-state h3 { font-size: 14.5px !important; }
    .track-info-state > p { font-size: 12px !important; }
}

@media (max-width: 480px) {
    .track-hero {
        padding: 26px 0 32px !important;
    }
    .track-hero h1 {
        font-size: 1.2rem !important;
    }
    .track-hero p {
        font-size: 11.5px !important;
    }
    .track-section { padding-bottom: 36px; }
    .track-search-form button {
        width: 100%;
        justify-content: center;
        padding: 12px;
    }
    .track-search-form { align-items: stretch; }
    .timeline-dot { width: 32px; height: 32px; font-size: 10px; }
    .timeline-label { font-size: 8.5px; }
    .status-timeline::before { top: 15px; left: 16px; right: 16px; }
    .status-timeline::after { top: 15px; left: 16px; }
}
</style>

<!-- Breadcrumb -->
<div class="product-page-breadcrumb">
    <div class="container">
        <a href="<?php echo BASE_URL; ?>">Home</a>
        <span class="separator"><i class="fas fa-chevron-right"></i></span>
        <span>Track Order</span>
    </div>
</div>

<!-- Hero -->
<header class="track-hero has-banner">
    <div class="track-hero-media" aria-hidden="true">
        <img src="<?php echo BASE_URL; ?>assets/images/cinnamon-export-b2b.png" alt="">
    </div>
    <div class="track-hero-overlay" aria-hidden="true"></div>
    <div class="container">
        <div class="track-hero-inner">
            <span class="track-hero-badge"><i class="fas fa-shipping-fast"></i> Order Tracking</span>
            <h1>Track Your Order</h1>
            <p>Enter your order number to check delivery status in real-time</p>
        </div>
    </div>
</header>

<section class="track-section">
    <div class="container">
        <div class="track-container">
            <!-- Search -->
            <div class="track-search">
                <form method="GET" class="track-search-form">
                    <input type="text" name="order_number" placeholder="Enter Order Number (e.g. AB250612XXXX)" value="<?php echo htmlspecialchars($_GET['order_number'] ?? ''); ?>" required>
                    <button type="submit"><i class="fas fa-search"></i> Track</button>
                </form>
            </div>

            <?php if (!$searched): ?>
            <!-- Default Info Before Search -->
            <div class="track-result track-info-state">
                <div class="track-info-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h3>Where's my order?</h3>
                <p>Enter your order number above to track your delivery status in real-time. You can find your order number in the confirmation email or your account orders page.</p>
                <div class="track-info-steps">
                    <div class="track-info-step">
                        <div class="track-info-step-icon purple"><i class="fas fa-box"></i></div>
                        <span>Order Placed</span>
                    </div>
                    <div class="track-info-step">
                        <div class="track-info-step-icon violet"><i class="fas fa-cog"></i></div>
                        <span>Processing</span>
                    </div>
                    <div class="track-info-step">
                        <div class="track-info-step-icon lavender"><i class="fas fa-shipping-fast"></i></div>
                        <span>Shipped</span>
                    </div>
                    <div class="track-info-step">
                        <div class="track-info-step-icon done"><i class="fas fa-check-circle"></i></div>
                        <span>Delivered</span>
                    </div>
                </div>
                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                <a href="<?php echo BASE_URL; ?>my-orders.php" class="track-help-link">
                    <i class="fas fa-list-alt"></i> View all orders in My Account
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($searched && $order): ?>
            <!-- Order Found -->
            <div class="track-result">
                <div class="track-order-header">
                    <h2>Order #<?php echo htmlspecialchars($order['order_number']); ?></h2>
                    <span class="order-date">Placed on <?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                </div>

                <!-- Status Timeline -->
                <?php
                $statusSteps = ['pending' => 1, 'receipt_uploaded' => 1, 'awaiting_admin_verification' => 1, 'processing' => 2, 'shipped' => 3, 'in_transit' => 3, 'delivered' => 4, 'completed' => 4, 'cancelled' => 0, 'refund_requested' => 0, 'refunded' => 0, 'disputed' => 0];
                $currentStep = $statusSteps[$order['order_status']] ?? 1;
                $isCancelled = $order['order_status'] === 'cancelled';
                $stepClass = $isCancelled ? 'cancelled' : 'step-' . $currentStep;
                ?>
                <div class="status-timeline <?php echo $stepClass; ?>">
                    <div class="timeline-step <?php echo $currentStep >= 1 && !$isCancelled ? 'active' : ''; ?> <?php echo $isCancelled ? 'cancelled' : ''; ?>">
                        <div class="timeline-dot"><i class="fas fa-clipboard-check"></i></div>
                        <span class="timeline-label">Order Placed</span>
                    </div>
                    <div class="timeline-step <?php echo $currentStep >= 2 && !$isCancelled ? 'active' : ''; ?>">
                        <div class="timeline-dot"><i class="fas fa-cog"></i></div>
                        <span class="timeline-label">Processing</span>
                    </div>
                    <div class="timeline-step <?php echo $currentStep >= 3 && !$isCancelled ? 'active' : ''; ?>">
                        <div class="timeline-dot"><i class="fas fa-truck"></i></div>
                        <span class="timeline-label">Shipped</span>
                    </div>
                    <div class="timeline-step <?php echo $currentStep >= 4 && !$isCancelled ? 'active' : ''; ?>">
                        <div class="timeline-dot"><i class="fas fa-check-circle"></i></div>
                        <span class="timeline-label">Delivered</span>
                    </div>
                </div>

                <?php if ($isCancelled): ?>
                <div style="text-align:center; background:#fef2f2; padding:14px; border-radius:10px; margin-bottom:20px;">
                    <p style="color:#ef4444; font-size:13px; font-weight:600;"><i class="fas fa-times-circle"></i> This order has been cancelled.</p>
                </div>
                <?php endif; ?>

                <!-- Details -->
                <div class="track-details">
                    <div class="track-detail-card">
                        <h4>Delivery Address</h4>
                        <p>
                            <strong><?php echo htmlspecialchars($order['full_name']); ?></strong><br>
                            <?php echo htmlspecialchars($order['address_1']); ?><br>
                            <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['district']); ?>
                        </p>
                    </div>
                    <div class="track-detail-card">
                        <h4>Order Info</h4>
                        <p>
                            <strong>Payment:</strong> <?php echo $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card Payment'; ?><br>
                            <strong>Status:</strong> <?php echo ucfirst($order['payment_status']); ?><br>
                            <strong>Total:</strong> LKR <?php echo number_format($order['total'], 0); ?>
                            <strong>Total:</strong> LKR <?php echo number_format($order['total'], 0); ?><br>
                            <?php if (!empty($order['courier_company']) || !empty($order['tracking_id'])): ?>
                            <strong>Courier:</strong> <?php echo htmlspecialchars($order['courier_company'] ?? 'Courier'); ?><br>
                            <strong>Tracking No:</strong> <code><?php echo htmlspecialchars($order['tracking_id'] ?? $order['courier_tracking_number'] ?? ''); ?></code>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- Live Courier API Tracking Panel -->
                <div id="liveCourierTrackingBox" style="background:#FFFDF9; border:1px solid #FFE7D9; border-radius:12px; padding:18px 20px; margin-bottom:20px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                        <div>
                            <h4 style="font-size:13px; font-weight:700; color:#B37812; margin:0; text-transform:uppercase; letter-spacing:0.5px;">
                                <i class="fas fa-satellite-dish"></i> Live Courier Shipment Tracking
                            </h4>
                            <span id="liveTrackSummary" style="font-size:12px; color:#64748b;">Checking live carrier status...</span>
                        </div>
                        <button type="button" onclick="loadLiveTracking()" style="background:#1E1510; color:#fff; border:none; padding:7px 14px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-sync-alt"></i> Refresh Tracking
                        </button>
                    </div>
                    <div id="liveTrackEvents" style="font-size:12.5px; color:#334155;"></div>
                </div>
                <script>
                function loadLiveTracking() {
                    var sumEl = document.getElementById('liveTrackSummary');
                    var evEl = document.getElementById('liveTrackEvents');
                    if (sumEl) sumEl.textContent = 'Querying real-time tracking updates...';
                    fetch('<?php echo BASE_URL; ?>controllers/CourierController.php?action=live_track&order_number=' + encodeURIComponent(<?php echo json_encode((string)$order['order_number']); ?>))
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (!data || !data.success) {
                                if (sumEl) sumEl.textContent = 'Unable to fetch carrier updates right now.';
                                return;
                            }
                            var meta = (data.carrier || 'Carrier') + ' — Status: ' + (data.status || 'Processing');
                            if (data.location) meta += ' (' + data.location + ')';
                            if (data.estimated_delivery) meta += ' • ETA: ' + data.estimated_delivery;
                            if (sumEl) {
                                sumEl.innerHTML = '<strong>' + meta.replace(/</g, '&lt;') + '</strong>'
                                    + (data.carrier_url && data.tracking_number ? ' &nbsp;<a href="' + data.carrier_url + '" target="_blank" rel="noopener" style="color:#B37812;font-weight:600;">Track on Carrier Site &rarr;</a>' : '');
                            }
                            if (evEl) {
                                var events = Array.isArray(data.events) ? data.events : [];
                                if (!events.length) {
                                    evEl.innerHTML = '<div style="color:#64748b;">Awaiting first carrier scan event.</div>';
                                } else {
                                    evEl.innerHTML = events.map(function(ev) {
                                        var ts = ev.timestamp ? '<span style="color:#64748b;font-size:11px;">' + String(ev.timestamp).replace(/</g, '&lt;') + '</span> &bull; ' : '';
                                        var loc = ev.location ? ' <span style="color:#96600A;">(' + String(ev.location).replace(/</g, '&lt;') + ')</span>' : '';
                                        var desc = ev.description ? '<div style="color:#475569;font-size:12px;">' + String(ev.description).replace(/</g, '&lt;') + '</div>' : '';
                                        return '<div style="padding:8px 0;border-top:1px dashed #EAD7B7;">'
                                            + ts + '<strong>' + String(ev.status || 'Update').replace(/</g, '&lt;') + '</strong>' + loc + desc
                                            + '</div>';
                                    }).join('');
                                }
                            }
                        })
                        .catch(function() {
                            if (sumEl) sumEl.textContent = 'Live carrier tracking unavailable.';
                        });
                }
                document.addEventListener('DOMContentLoaded', loadLiveTracking);
                </script>

                <!-- Items -->
                <div class="track-items">
                    <h3>Order Items</h3>
                    <?php foreach ($items as $item): ?>
                    <div class="track-item">
                        <div class="track-item-img"><i class="fas fa-box-open"></i></div>
                        <div class="track-item-info">
                            <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <span>Qty: <?php echo $item['quantity']; ?></span>
                        </div>
                        <span class="track-item-price">LKR <?php echo number_format($item['total'], 0); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Testimonial / Service Review -->
            <?php
            $testimonialSuccess = false;
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['testimonial_action']) && $_POST['testimonial_action'] === 'submit') {
                require_once __DIR__ . '/dal/TestimonialDAL.php';
                $tRating = (int)($_POST['t_rating'] ?? 5);
                $tMessage = trim($_POST['t_message'] ?? '');
                $tName = htmlspecialchars($order['full_name']);
                $tEmail = $order['email'] ?? '';
                $tUserId = $order['user_id'];
                $tOrderNum = $order['order_number'];
                
                if (!empty($tMessage)) {
                    $testimonialDAL = new TestimonialDAL();
                    $testimonialDAL->create($tUserId, $tName, $tEmail, $tRating, $tMessage, $tOrderNum);
                    $testimonialSuccess = true;
                }
            }
            ?>
            <div class="track-result track-testimonial">
                <h3><i class="fas fa-comment-dots"></i> Share Your Experience</h3>
                <p>How was your experience with <?php echo SITE_NAME; ?>? Your feedback helps us improve!</p>
                
                <?php if ($testimonialSuccess): ?>
                <div class="track-success-msg">
                    <i class="fas fa-check-circle"></i> Thank you! Your testimonial has been submitted and is pending approval.
                </div>
                <?php else: ?>
                <form method="POST" action="<?php echo BASE_URL; ?>track-order.php?order_number=<?php echo htmlspecialchars($order['order_number']); ?>">
                    <input type="hidden" name="testimonial_action" value="submit">
                    
                    <div style="margin-bottom:14px;">
                        <label>Your Rating</label>
                        <div class="testimonial-stars">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="t_rating" value="<?php echo $i; ?>" id="tstar<?php echo $i; ?>" <?php echo $i === 5 ? 'checked' : ''; ?>>
                            <label for="tstar<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div style="margin-bottom:14px;">
                        <label>Your Message</label>
                        <textarea name="t_message" rows="3" required placeholder="Tell us about your experience..."></textarea>
                    </div>

                    <button type="submit" class="btn-track-submit">
                        <i class="fas fa-paper-plane"></i> Submit Testimonial
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <?php elseif ($searched && !$order): ?>
            <!-- Not Found -->
            <div class="track-result">
                <div class="track-not-found">
                    <i class="fas fa-search"></i>
                    <h3>Order Not Found</h3>
                    <p>We couldn't find an order with that number. Please check and try again.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
