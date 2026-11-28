<?php
/**
 * Order Success Page — Cinnamon Lanka
 * Branded order confirmation with live timeline, invoice download, items breakdown, and tracking.
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/dal/OrderDAL.php';
require_once __DIR__ . '/helpers/currency.php';
require_once __DIR__ . '/helpers/invoice.php';

$orderDAL = new OrderDAL();

// Resolve order number / id from session or query parameter
$sessionOrderNum = trim((string)($_SESSION['last_order_number'] ?? ''));
$sessionOrderId = (int)($_SESSION['last_order_id'] ?? 0);
$successToken = trim((string)($_SESSION['order_success_token'] ?? ''));
$queryOrderNum = trim((string)($_GET['order'] ?? ($_GET['order_number'] ?? '')));

$orderNumber = $sessionOrderNum !== '' ? $sessionOrderNum : $queryOrderNum;
$orderId = $sessionOrderId;

$order = null;
if ($orderId > 0) {
    $order = $orderDAL->getById($orderId);
}
if (!$order && $orderNumber !== '') {
    $order = $orderDAL->getByOrderNumber($orderNumber);
}

// Security: If no order is found and no recent success session, redirect to catalog
if (!$order && $orderNumber === '' && $successToken === '') {
    header('Location: ' . BASE_URL . 'shop.php');
    exit;
}

if ($order) {
    $orderId = (int)$order['id'];
    $orderNumber = (string)$order['order_number'];
    $items = $orderDAL->getOrderItems($orderId);
    
    // Refresh session so page refreshes don't lose the order summary
    $_SESSION['last_order_number'] = $orderNumber;
    $_SESSION['last_order_id'] = $orderId;
} else {
    $items = [];
}

// Generate secure invoice PDF download link
$invoiceUrl = '';
if ($order && function_exists('lumak_invoice_customer_token')) {
    $invToken = lumak_invoice_customer_token((int)$order['id'], (string)$order['order_number']);
    $invoiceUrl = BASE_URL . 'invoice.php?order_id=' . (int)$order['id'] . '&token=' . rawurlencode($invToken);
}

// Payment method display
$paymentMethodKey = strtolower((string)($order['payment_method'] ?? 'cod'));
$paymentLabels = [
    'cod'       => 'Cash on Delivery (COD)',
    'card'      => 'Online Card Payment',
    'bank'      => 'Bank Transfer / Deposit',
    'whatsapp'  => 'WhatsApp Order Confirmation',
];
$paymentMethodLabel = $paymentLabels[$paymentMethodKey] ?? ucwords(str_replace('_', ' ', $paymentMethodKey));

// Payment status badge
$paymentStatus = strtolower((string)($order['payment_status'] ?? 'pending'));
$paymentStatusLabels = [
    'paid'      => ['label' => 'Payment Completed', 'class' => 'status-badge-paid', 'icon' => 'fa-check-circle'],
    'pending'   => ['label' => 'Payment Pending', 'class' => 'status-badge-pending', 'icon' => 'fa-clock'],
    'failed'    => ['label' => 'Payment Failed', 'class' => 'status-badge-failed', 'icon' => 'fa-times-circle'],
];
$paymentStatusInfo = $paymentStatusLabels[$paymentStatus] ?? ['label' => ucfirst($paymentStatus), 'class' => 'status-badge-pending', 'icon' => 'fa-info-circle'];

// Delivery method label
$deliveryMethod = strtolower((string)($order['delivery_method'] ?? 'standard'));
$deliveryLabels = [
    'standard' => 'Standard Islandwide Courier (2 - 4 Business Days)',
    'express'  => 'Priority Express Courier (1 - 2 Business Days)',
    'export'   => 'International Air Freight Express (5 - 8 Days)',
];
$deliveryLabel = $deliveryLabels[$deliveryMethod] ?? ucwords(str_replace('_', ' ', $deliveryMethod));

$pageTitle = 'Order Confirmed #' . ($orderNumber ?: '') . ' - ' . ADMIN_BRAND;
require_once __DIR__ . '/views/partials/header.php';
?>

<style>
/* ===== CINNAMON LANKA ORDER CONFIRMATION PAGE ===== */
:root {
    --cl-gold: #B37812;
    --cl-gold-hover: #96600A;
    --cl-gold-light: #FBF4E8;
    --cl-gold-border: #E8D5B8;
    --cl-dark: #1E1510;
    --cl-dark-light: #2A1D16;
    --cl-cream-bg: #FDFBF7;
    --cl-surface: #FFFFFF;
    --cl-border: #EADBCE;
    --cl-text-primary: #1E1510;
    --cl-text-muted: #6B584C;
}

body {
    background-color: var(--cl-cream-bg);
}

.order-success-section {
    padding: 44px 16px 80px;
    min-height: 80vh;
}

.order-success-container {
    max-width: 940px;
    margin: 0 auto;
}

/* Confetti Canvas */
#clConfettiCanvas {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    pointer-events: none;
    z-index: 99999;
}

/* Header & Celebration Badge */
.order-success-hero {
    text-align: center;
    margin-bottom: 34px;
}

.success-badge-wrapper {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 86px;
    height: 86px;
    margin-bottom: 22px;
}

.success-badge-pulse {
    position: absolute;
    inset: -6px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.25) 0%, rgba(179, 120, 18, 0.05) 70%, transparent 100%);
    animation: successPulse 2.4s infinite ease-out;
}

.success-badge-circle {
    width: 84px;
    height: 84px;
    border-radius: 50%;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    box-shadow: 0 10px 28px rgba(16, 185, 129, 0.35), 0 0 0 4px #ffffff, 0 0 0 6px var(--cl-gold-border);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 38px;
    z-index: 1;
    animation: successBounce 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes successPulse {
    0% { transform: scale(0.9); opacity: 0.9; }
    50% { transform: scale(1.22); opacity: 0.3; }
    100% { transform: scale(0.9); opacity: 0.9; }
}

@keyframes successBounce {
    0% { transform: scale(0.3); opacity: 0; }
    70% { transform: scale(1.1); }
    100% { transform: scale(1); opacity: 1; }
}

.order-success-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 32px;
    font-weight: 700;
    color: var(--cl-dark);
    margin: 0 0 10px;
    letter-spacing: -0.5px;
}

.order-success-subtitle {
    font-size: 14.5px;
    color: var(--cl-text-muted);
    line-height: 1.6;
    max-width: 600px;
    margin: 0 auto;
}

/* Order Meta Highlight Bar */
.order-meta-card {
    background: var(--cl-surface);
    border: 1.5px solid var(--cl-border);
    border-radius: 18px;
    padding: 22px 26px;
    margin-bottom: 26px;
    box-shadow: 0 8px 24px rgba(30, 21, 16, 0.04);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.order-meta-info {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.order-number-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: #FFF8EE;
    border: 1.5px solid var(--cl-gold-border);
    padding: 8px 16px;
    border-radius: 12px;
}

.order-number-label {
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    color: var(--cl-gold);
}

.order-number-val {
    font-family: 'Courier New', Courier, monospace;
    font-size: 17px;
    font-weight: 700;
    color: var(--cl-dark);
    letter-spacing: 0.5px;
}

.order-copy-btn {
    background: none;
    border: none;
    color: var(--cl-gold);
    cursor: pointer;
    font-size: 13px;
    padding: 2px 4px;
    transition: transform 0.15s;
}
.order-copy-btn:hover {
    transform: scale(1.15);
    color: var(--cl-gold-hover);
}

.order-date-text {
    font-size: 13px;
    color: var(--cl-text-muted);
    display: flex;
    align-items: center;
    gap: 6px;
}

.order-badges-group {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 20px;
}
.status-badge-paid {
    background: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.status-badge-pending {
    background: #fffbeb;
    color: #92400e;
    border: 1px solid #fde68a;
}
.status-badge-failed {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

/* Interactive Timeline Card */
.order-timeline-card {
    background: var(--cl-surface);
    border: 1.5px solid var(--cl-border);
    border-radius: 18px;
    padding: 28px 24px;
    margin-bottom: 28px;
    box-shadow: 0 8px 24px rgba(30, 21, 16, 0.04);
}

.timeline-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 10px;
}

.timeline-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--cl-dark);
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

.timeline-est-delivery {
    font-size: 12.5px;
    background: var(--cl-gold-light);
    color: var(--cl-gold-hover);
    padding: 4px 12px;
    border-radius: 12px;
    font-weight: 600;
    border: 1px solid var(--cl-gold-border);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.timeline-steps {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    position: relative;
    gap: 12px;
}

.timeline-track-line {
    position: absolute;
    top: 20px;
    left: 12%;
    right: 12%;
    height: 3px;
    background: #e2e8f0;
    z-index: 1;
}

.timeline-track-progress {
    height: 100%;
    width: 25%;
    background: linear-gradient(90deg, #10b981 0%, var(--cl-gold) 100%);
    border-radius: 3px;
    transition: width 0.4s ease;
}

.timeline-step {
    position: relative;
    z-index: 2;
    text-align: center;
}

.timeline-step-icon {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    margin: 0 auto 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    background: #ffffff;
    border: 2.5px solid #cbd5e1;
    color: #94a3b8;
    box-shadow: 0 4px 8px rgba(0,0,0,0.04);
    transition: all 0.3s;
}

.timeline-step.completed .timeline-step-icon {
    background: #10b981;
    border-color: #10b981;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.timeline-step.active .timeline-step-icon {
    background: var(--cl-gold);
    border-color: var(--cl-gold);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(179, 120, 18, 0.35);
    animation: activeStepPulse 1.8s infinite;
}

@keyframes activeStepPulse {
    0% { box-shadow: 0 0 0 0 rgba(179, 120, 18, 0.4); }
    70% { box-shadow: 0 0 0 8px rgba(179, 120, 18, 0); }
    100% { box-shadow: 0 0 0 0 rgba(179, 120, 18, 0); }
}

.timeline-step-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--cl-dark);
    margin: 0 0 4px;
}

.timeline-step-desc {
    font-size: 11px;
    color: var(--cl-text-muted);
    margin: 0;
    line-height: 1.35;
}

/* WhatsApp Pending Notice Banner */
.wa-pending-banner {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
    border: 1.5px solid #86efac;
    border-radius: 16px;
    padding: 20px 24px;
    margin-bottom: 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
    box-shadow: 0 6px 18px rgba(34, 197, 94, 0.12);
}

.wa-pending-text {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    flex: 1 1 300px;
}

.wa-pending-icon {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #25d366;
    color: #ffffff;
    font-size: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 10px rgba(37, 211, 102, 0.3);
}

.wa-pending-h {
    font-size: 15px;
    font-weight: 700;
    color: #14532d;
    margin: 0 0 4px;
}

.wa-pending-p {
    font-size: 12.5px;
    color: #166534;
    margin: 0;
    line-height: 1.5;
}

.btn-wa-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 22px;
    background: #25d366;
    color: #ffffff !important;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 4px 14px rgba(37, 211, 102, 0.35);
    transition: all 0.2s;
    white-space: nowrap;
}
.btn-wa-action:hover {
    background: #1da851;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(37, 211, 102, 0.45);
}

/* Two-column Order Details Grid */
.order-details-grid {
    display: grid;
    grid-template-columns: 1.35fr 1fr;
    gap: 24px;
    margin-bottom: 30px;
}

.order-box {
    background: var(--cl-surface);
    border: 1.5px solid var(--cl-border);
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 8px 24px rgba(30, 21, 16, 0.04);
}

.order-box-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--cl-dark);
    margin: 0 0 18px;
    padding-bottom: 12px;
    border-bottom: 1.5px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Items List */
.order-items-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-bottom: 20px;
}

.order-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding-bottom: 14px;
    border-bottom: 1px solid #f1f5f9;
}

.order-item-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.order-item-left {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1 1 auto;
}

.order-item-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: var(--cl-gold-light);
    color: var(--cl-gold);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
    border: 1px solid var(--cl-gold-border);
}

.order-item-name {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--cl-dark);
    margin: 0 0 3px;
    line-height: 1.35;
}

.order-item-meta {
    font-size: 11.5px;
    color: var(--cl-text-muted);
}

.order-item-price {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--cl-dark);
    white-space: nowrap;
    text-align: right;
}

/* Price Breakdown Summary */
.price-summary-table {
    border-top: 1.5px dashed var(--cl-gold-border);
    padding-top: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.price-summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    color: var(--cl-text-muted);
}

.price-summary-row.total-row {
    border-top: 1.5px solid #e2e8f0;
    padding-top: 12px;
    margin-top: 4px;
    font-size: 16px;
    font-weight: 700;
    color: var(--cl-dark);
}

.price-total-val {
    font-size: 18px;
    font-weight: 800;
    color: var(--cl-gold);
}

.points-earned-tag {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #FFFBEB;
    border: 1px solid #FCD34D;
    color: #92400E;
    font-size: 12px;
    font-weight: 600;
    padding: 8px 12px;
    border-radius: 10px;
    margin-top: 14px;
}

/* Delivery & Customer Info Card */
.info-section-group {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.info-block {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.info-block-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #f8fafc;
    color: var(--cl-gold);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
}

.info-block-body {
    flex: 1 1 auto;
}

.info-block-label {
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 0.5px;
    color: #94a3b8;
    margin: 0 0 3px;
}

.info-block-val {
    font-size: 13px;
    font-weight: 600;
    color: var(--cl-dark);
    line-height: 1.45;
    margin: 0;
}

.info-block-sub {
    font-size: 12px;
    color: var(--cl-text-muted);
    margin-top: 2px;
}

/* Actions Hub Toolbar */
.order-actions-bar {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 34px;
}

.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 24px;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    box-sizing: border-box;
}

.btn-primary-cl {
    background: var(--cl-gold);
    color: #ffffff !important;
    border: 1.5px solid var(--cl-gold);
    box-shadow: 0 4px 14px rgba(179, 120, 18, 0.3);
}
.btn-primary-cl:hover {
    background: var(--cl-gold-hover);
    border-color: var(--cl-gold-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(179, 120, 18, 0.4);
}

.btn-secondary-cl {
    background: #ffffff;
    color: var(--cl-dark) !important;
    border: 1.5px solid var(--cl-border);
}
.btn-secondary-cl:hover {
    background: #fdfaf6;
    border-color: var(--cl-gold);
    color: var(--cl-gold) !important;
    transform: translateY(-2px);
}

.btn-dark-cl {
    background: var(--cl-dark);
    color: #D6C8B4 !important;
    border: 1.5px solid var(--cl-dark-light);
}
.btn-dark-cl:hover {
    background: #2A1D16;
    color: #ffffff !important;
    transform: translateY(-2px);
}

/* Trust Pillars Banner */
.trust-pillars-card {
    background: #FFFFFF;
    border: 1.5px solid var(--cl-border);
    border-radius: 18px;
    padding: 24px 28px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    text-align: center;
}

.pillar-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.pillar-icon {
    font-size: 22px;
    color: var(--cl-gold);
}

.pillar-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--cl-dark);
    margin: 0;
}

.pillar-desc {
    font-size: 11.5px;
    color: var(--cl-text-muted);
    margin: 0;
    line-height: 1.4;
}

/* Toast for copy confirmation */
.cl-copy-toast {
    position: fixed;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%) translateY(40px);
    background: #1e293b;
    color: #ffffff;
    padding: 10px 20px;
    border-radius: 24px;
    font-size: 12.5px;
    font-weight: 600;
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    z-index: 100000;
    box-shadow: 0 10px 25px rgba(0,0,0,0.25);
    display: flex;
    align-items: center;
    gap: 8px;
}
.cl-copy-toast.show {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}

/* Mobile & Print Responsiveness */
@media (max-width: 820px) {
    .order-details-grid {
        grid-template-columns: 1fr;
    }
    .timeline-steps {
        grid-template-columns: 1fr 1fr;
        row-gap: 20px;
    }
    .timeline-track-line {
        display: none;
    }
    .trust-pillars-card {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .order-meta-card {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media print {
    body {
        background: #ffffff !important;
    }
    header, footer, .category-nav, .top-bar, .order-actions-bar, .trust-pillars-card, .btn-wa-action, #clConfettiCanvas {
        display: none !important;
    }
    .order-success-section {
        padding: 0 !important;
    }
    .order-box, .order-meta-card, .order-timeline-card {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
    }
}
</style>

<!-- Canvas for celebratory confetti -->
<canvas id="clConfettiCanvas"></canvas>

<section class="order-success-section">
    <div class="order-success-container">

        <!-- 1. Hero Celebration Badge -->
        <div class="order-success-hero">
            <div class="success-badge-wrapper">
                <div class="success-badge-pulse"></div>
                <div class="success-badge-circle">
                    <i class="fas fa-check"></i>
                </div>
            </div>
            <h1 class="order-success-title">Order Placed Successfully!</h1>
            <p class="order-success-subtitle" id="successMessage">
                Thank you for choosing <strong><?php echo htmlspecialchars(ADMIN_BRAND); ?></strong>. Your order has been registered and is being prepared with our verified Ceylon agricultural standards.
            </p>
        </div>

        <!-- 2. WhatsApp Pending Alert (Visible if placed via WhatsApp) -->
        <div class="wa-pending-banner" id="waPendingBanner" style="<?php echo ($paymentMethodKey === 'whatsapp') ? 'display:flex;' : 'display:none;'; ?>">
            <div class="wa-pending-text">
                <div class="wa-pending-icon">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <div>
                    <h3 class="wa-pending-h">WhatsApp Order Confirmation Required</h3>
                    <p class="wa-pending-p" id="waBannerMsg">
                        Tap below to open WhatsApp with your order details pre-filled. Sending the message ensures priority packing and immediate courier booking.
                    </p>
                </div>
            </div>
            <a href="#" class="btn-wa-action" id="waActionButton" data-turbo="false">
                <i class="fab fa-whatsapp"></i> Open WhatsApp App
            </a>
        </div>

        <!-- 3. Order Reference & Meta Bar -->
        <div class="order-meta-card">
            <div class="order-meta-info">
                <?php if ($orderNumber): ?>
                <div class="order-number-pill">
                    <span class="order-number-label">Order Reference</span>
                    <span class="order-number-val" id="orderNumberVal"><?php echo htmlspecialchars($orderNumber); ?></span>
                    <button type="button" class="order-copy-btn" title="Copy Order Number" onclick="copyOrderNumber()">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
                <?php endif; ?>

                <?php if (!empty($order['created_at'])): ?>
                <div class="order-date-text">
                    <i class="fas fa-calendar-alt" style="color:var(--cl-gold);"></i>
                    <span><?php echo date('M d, Y • h:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <?php endif; ?>
            </div>

            <div class="order-badges-group">
                <span class="status-badge <?php echo $paymentStatusInfo['class']; ?>">
                    <i class="fas <?php echo $paymentStatusInfo['icon']; ?>"></i>
                    <span><?php echo htmlspecialchars($paymentStatusInfo['label']); ?></span>
                </span>
                <span class="status-badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;">
                    <i class="fas fa-money-bill-wave" style="color:var(--cl-gold);"></i>
                    <span><?php echo htmlspecialchars($paymentMethodLabel); ?></span>
                </span>
            </div>
        </div>

        <!-- 4. Order Tracking Progress Timeline -->
        <div class="order-timeline-card">
            <div class="timeline-header">
                <h3 class="timeline-title">
                    <i class="fas fa-route" style="color:var(--cl-gold);"></i> Fulfillment Timeline
                </h3>
                <span class="timeline-est-delivery">
                    <i class="fas fa-shipping-fast"></i> Delivery: <?php echo htmlspecialchars($deliveryLabel); ?>
                </span>
            </div>

            <div class="timeline-steps">
                <div class="timeline-track-line">
                    <div class="timeline-track-progress"></div>
                </div>

                <div class="timeline-step completed">
                    <div class="timeline-step-icon"><i class="fas fa-check"></i></div>
                    <h4 class="timeline-step-title">Order Placed</h4>
                    <p class="timeline-step-desc">Received &amp; Verified</p>
                </div>

                <div class="timeline-step active">
                    <div class="timeline-step-icon"><i class="fas fa-boxes-packing"></i></div>
                    <h4 class="timeline-step-title">Processing</h4>
                    <p class="timeline-step-desc">Harvest &amp; Grade Check</p>
                </div>

                <div class="timeline-step">
                    <div class="timeline-step-icon"><i class="fas fa-truck"></i></div>
                    <h4 class="timeline-step-title">In Transit</h4>
                    <p class="timeline-step-desc">Handed to Express Courier</p>
                </div>

                <div class="timeline-step">
                    <div class="timeline-step-icon"><i class="fas fa-house-chimney"></i></div>
                    <h4 class="timeline-step-title">Delivered</h4>
                    <p class="timeline-step-desc">Direct to your Address</p>
                </div>
            </div>
        </div>

        <!-- 5. Order Details Grid (Items & Delivery Info) -->
        <?php if ($order): ?>
        <div class="order-details-grid">
            <!-- Left: Purchased Items & Financial Breakdown -->
            <div class="order-box">
                <h3 class="order-box-title">
                    <span><i class="fas fa-shopping-bag" style="color:var(--cl-gold); margin-right:8px;"></i> Items Ordered</span>
                    <span style="font-size:12px; color:var(--cl-text-muted); font-weight:500;">
                        <?php echo count($items); ?> item<?php echo count($items) === 1 ? '' : 's'; ?>
                    </span>
                </h3>

                <div class="order-items-list">
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $item): ?>
                        <div class="order-item-row">
                            <div class="order-item-left">
                                <div class="order-item-icon">
                                    <i class="fas fa-leaf"></i>
                                </div>
                                <div>
                                    <h4 class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                    <div class="order-item-meta">
                                        <?php if (!empty($item['variation_label'])): ?>
                                            <span><strong>Variant:</strong> <?php echo htmlspecialchars($item['variation_label']); ?></span> &bull;
                                        <?php endif; ?>
                                        <span>Qty: <?php echo (int)$item['quantity']; ?> &times; <?php echo format_price($item['price']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="order-item-price">
                                <?php echo format_price($item['total']); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="font-size:13px; color:var(--cl-text-muted);">Order item details will be sent to your registered email.</p>
                    <?php endif; ?>
                </div>

                <!-- Price Summary -->
                <div class="price-summary-table">
                    <div class="price-summary-row">
                        <span>Items Subtotal</span>
                        <span><?php echo format_price($order['subtotal']); ?></span>
                    </div>

                    <?php if ((float)($order['discount'] ?? 0) > 0): ?>
                    <div class="price-summary-row" style="color:#16a34a;">
                        <span>Promotional Discount <?php echo !empty($order['coupon_code']) ? '(' . htmlspecialchars($order['coupon_code']) . ')' : ''; ?></span>
                        <span>-<?php echo format_price($order['discount']); ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="price-summary-row">
                        <span>Shipping &amp; Delivery Fee</span>
                        <span>
                            <?php 
                            $fee = (float)($order['delivery_fee'] ?? 0);
                            echo $fee > 0 ? format_price($fee) : '<strong style="color:#16a34a;">FREE</strong>';
                            ?>
                        </span>
                    </div>

                    <div class="price-summary-row total-row">
                        <span>Grand Total Payable</span>
                        <span class="price-total-val"><?php echo format_price($order['total']); ?></span>
                    </div>
                </div>

                <?php if (!empty($order['points_earned']) && (int)$order['points_earned'] > 0): ?>
                <div class="points-earned-tag">
                    <i class="fas fa-award" style="font-size:16px;"></i>
                    <span>You earned <strong>+<?php echo (int)$order['points_earned']; ?> Loyalty Reward Points</strong> on this order!</span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right: Delivery & Recipient Details -->
            <div class="order-box">
                <h3 class="order-box-title">
                    <span><i class="fas fa-location-dot" style="color:var(--cl-gold); margin-right:8px;"></i> Delivery Details</span>
                </h3>

                <div class="info-section-group">
                    <div class="info-block">
                        <div class="info-block-icon"><i class="fas fa-user"></i></div>
                        <div class="info-block-body">
                            <div class="info-block-label">Recipient Name</div>
                            <div class="info-block-val"><?php echo htmlspecialchars($order['full_name'] ?? 'Valued Customer'); ?></div>
                        </div>
                    </div>

                    <div class="info-block">
                        <div class="info-block-icon"><i class="fas fa-phone"></i></div>
                        <div class="info-block-body">
                            <div class="info-block-label">Contact Phone</div>
                            <div class="info-block-val">
                                <?php if (!empty($order['phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($order['phone']); ?>" style="color:inherit; text-decoration:none;">
                                        <?php echo htmlspecialchars($order['phone']); ?>
                                    </a>
                                <?php else: ?>
                                    <em>Not provided</em>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="info-block">
                        <div class="info-block-icon"><i class="fas fa-envelope"></i></div>
                        <div class="info-block-body">
                            <div class="info-block-label">Email Address</div>
                            <div class="info-block-val">
                                <?php if (!empty($order['email'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($order['email']); ?>" style="color:inherit; text-decoration:none;">
                                        <?php echo htmlspecialchars($order['email']); ?>
                                    </a>
                                <?php else: ?>
                                    <em>Not provided</em>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="info-block">
                        <div class="info-block-icon"><i class="fas fa-map-pin"></i></div>
                        <div class="info-block-body">
                            <div class="info-block-label">Shipping Address</div>
                            <div class="info-block-val">
                                <?php
                                $addrParts = array_filter([
                                    $order['address_1'] ?? '',
                                    $order['address_2'] ?? '',
                                    $order['city'] ?? '',
                                    $order['district'] ?? '',
                                    $order['postal_code'] ?? '',
                                    $order['shipping_country'] ?? 'Sri Lanka',
                                ]);
                                echo htmlspecialchars(implode(', ', $addrParts));
                                ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($order['notes'])): ?>
                    <div class="info-block">
                        <div class="info-block-icon"><i class="fas fa-sticky-note"></i></div>
                        <div class="info-block-body">
                            <div class="info-block-label">Special Delivery Notes</div>
                            <div class="info-block-val" style="font-weight:400; font-style:italic; color:#475569;">
                                &ldquo;<?php echo htmlspecialchars($order['notes']); ?>&rdquo;
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 6. Action Buttons Hub -->
        <div class="order-actions-bar" id="successActions">
            <?php if (!empty($invoiceUrl)): ?>
            <a href="<?php echo $invoiceUrl; ?>" target="_blank" class="action-btn btn-primary-cl" data-turbo="false">
                <i class="fas fa-file-invoice"></i> Download Invoice (PDF)
            </a>
            <?php endif; ?>

            <?php if ($orderNumber): ?>
            <a href="<?php echo BASE_URL; ?>track-order.php?order_number=<?php echo urlencode($orderNumber); ?>" class="action-btn btn-secondary-cl" data-turbo="false">
                <i class="fas fa-truck-fast"></i> Track Order Live
            </a>
            <?php endif; ?>

            <button type="button" onclick="window.print()" class="action-btn btn-secondary-cl">
                <i class="fas fa-print"></i> Print Receipt
            </button>

            <a href="<?php echo BASE_URL; ?>shop.php" class="action-btn btn-dark-cl" data-turbo="false">
                <i class="fas fa-store"></i> Continue Shopping
            </a>

            <a href="<?php echo BASE_URL; ?>my-orders.php" class="action-btn btn-secondary-cl" data-turbo="false">
                <i class="fas fa-box-archive"></i> My Orders
            </a>
        </div>

        <!-- 7. Trust Pillars & Assistance Footer -->
        <div class="trust-pillars-card">
            <div class="pillar-item">
                <i class="fas fa-seedling pillar-icon"></i>
                <h4 class="pillar-title">100% Pure Ceylon Spices</h4>
                <p class="pillar-desc">Single-origin Ceylon harvest with certified coumarin levels (&lt;0.004%).</p>
            </div>
            <div class="pillar-item">
                <i class="fas fa-plane-departure pillar-icon"></i>
                <h4 class="pillar-title">Safe &amp; Insured Express</h4>
                <p class="pillar-desc">Aroma-lock sealed packaging delivered securely with full transit protection.</p>
            </div>
            <div class="pillar-item">
                <i class="fas fa-headset pillar-icon"></i>
                <h4 class="pillar-title">Customer Assistance</h4>
                <p class="pillar-desc">Need assistance? Call <a href="tel:+94777776492" style="color:var(--cl-gold); font-weight:600;">+94 77 777 6492</a> or WhatsApp us 24/7.</p>
            </div>
        </div>

    </div>
</section>

<!-- Copy Toast Notification -->
<div class="cl-copy-toast" id="copyToast">
    <i class="fas fa-check-circle" style="color:#10b981;"></i>
    <span>Order number copied to clipboard!</span>
</div>

<script>
// Confetti Animation Effect
(function() {
    var canvas = document.getElementById('clConfettiCanvas');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var pieces = [];
    var numberOfPieces = 50;
    var colors = ['#B37812', '#10b981', '#EADBCE', '#059669', '#F59E0B', '#1E1510'];

    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    function Piece(x, y) {
        this.x = x;
        this.y = y;
        this.size = (Math.random() * 8) + 4;
        this.gravity = (Math.random() * 1.5) + 0.8;
        this.rotation = Math.random() * 360;
        this.rotationSpeed = (Math.random() * 4) - 2;
        this.color = colors[Math.floor(Math.random() * colors.length)];
        this.opacity = 1;
    }

    Piece.prototype.update = function() {
        this.y += this.gravity;
        this.rotation += this.rotationSpeed;
        if (this.y > canvas.height * 0.7) {
            this.opacity -= 0.015;
        }
    };

    Piece.prototype.draw = function() {
        ctx.save();
        ctx.translate(this.x, this.y);
        ctx.rotate((this.rotation * Math.PI) / 180);
        ctx.fillStyle = this.color;
        ctx.globalAlpha = Math.max(0, this.opacity);
        ctx.fillRect(-this.size / 2, -this.size / 2, this.size, this.size * 0.6);
        ctx.restore();
    };

    for (var i = 0; i < numberOfPieces; i++) {
        pieces.push(new Piece(Math.random() * canvas.width, (Math.random() * canvas.height * 0.4) - 50));
    }

    var animId;
    function loop() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        var alive = false;
        for (var i = 0; i < pieces.length; i++) {
            pieces[i].update();
            pieces[i].draw();
            if (pieces[i].opacity > 0) alive = true;
        }
        if (alive) {
            animId = requestAnimationFrame(loop);
        } else {
            canvas.style.display = 'none';
        }
    }
    loop();
})();

// Copy Order Number Helper
function copyOrderNumber() {
    var numEl = document.getElementById('orderNumberVal');
    if (!numEl) return;
    var text = numEl.textContent.trim();
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text);
    } else {
        var tempInput = document.createElement('input');
        tempInput.value = text;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
    }
    var toast = document.getElementById('copyToast');
    if (toast) {
        toast.classList.add('show');
        setTimeout(function() { toast.classList.remove('show'); }, 2400);
    }
}

// WhatsApp Pending Checkout Handlers
(function() {
    function isMobileDevice() {
        return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)
            || (navigator.maxTouchPoints > 1 && window.innerWidth < 1024);
    }

    function openWhatsAppLink(appUrl, apiUrl, webUrl) {
        var primary = appUrl || apiUrl || webUrl;
        if (!primary) return false;

        if (isMobileDevice() && appUrl) {
            window.location.href = appUrl;
            return true;
        }

        if (appUrl) {
            var link = document.createElement('a');
            link.href = appUrl;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(function() {
                if (apiUrl) window.open(apiUrl, '_blank', 'noopener,noreferrer');
                else if (webUrl) window.open(webUrl, '_blank', 'noopener,noreferrer');
            }, 1200);
            return true;
        }

        window.open(apiUrl || webUrl, '_blank', 'noopener,noreferrer');
        return true;
    }

    // Check for WhatsApp order queued in sessionStorage
    var isWaPending = sessionStorage.getItem('ezymart_wa_pending') === '1';
    var appUrl = sessionStorage.getItem('ezymart_wa_app') || '';
    var apiUrl = sessionStorage.getItem('ezymart_wa_api') || '';
    var webUrl = sessionStorage.getItem('ezymart_wa_web') || '';

    var banner = document.getElementById('waPendingBanner');
    var waBtn = document.getElementById('waActionButton');

    if (isWaPending || appUrl || apiUrl || webUrl) {
        sessionStorage.removeItem('ezymart_wa_pending');
        sessionStorage.removeItem('ezymart_wa_app');
        sessionStorage.removeItem('ezymart_wa_api');
        sessionStorage.removeItem('ezymart_wa_web');

        if (banner) banner.style.display = 'flex';

        if (waBtn && (appUrl || apiUrl || webUrl)) {
            waBtn.href = appUrl || apiUrl || webUrl;
            waBtn.addEventListener('click', function(e) {
                e.preventDefault();
                openWhatsAppLink(appUrl, apiUrl, webUrl);
            });
        }

        if (isMobileDevice() && (appUrl || apiUrl || webUrl)) {
            setTimeout(function() {
                openWhatsAppLink(appUrl, apiUrl, webUrl);
            }, 600);
        }
    }
})();
</script>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
