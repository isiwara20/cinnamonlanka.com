<?php
require_once __DIR__ . '/../config/app.php';
$policyPageTitle = 'FAQ - Cinnamon Lanka';
$policyHeroBadge = 'Help Center';
$policyHeroTitle = 'Frequently Asked Questions';
$policyHeroLead = 'Quick answers about shopping, orders, delivery, payments, and support at ' . store_display_name() . '.';
$policyUpdated = 'Last updated: July 2026';
$policyIcon = 'question-circle';
require_once __DIR__ . '/partials/etr-policy-layout.php';

$storeName = store_display_name();
$ownerCompany = store_owner_company();
$email = store_email();
$whatsapp = store_whatsapp();
$phones = store_phones();
$address = store_address();
?>

<p>Find answers to common questions about shopping at <?php echo htmlspecialchars($storeName); ?><?php if ($ownerCompany !== ''): ?>, operated by <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?>. For anything not covered here, <a href="<?php echo BASE_URL; ?>contact.php">contact our team</a>.</p>

<h2>About <?php echo htmlspecialchars($storeName); ?></h2>
<div class="etr-policy-faq-list">
    <details class="etr-policy-faq-item" open>
        <summary>What is <?php echo htmlspecialchars($storeName); ?>?</summary>
        <p><?php echo htmlspecialchars($storeName); ?> is Sri Lanka's dedicated export portal specializing in 100% Pure True Ceylon Cinnamon (<em>Cinnamomum Verum</em>), organic spices, steam-distilled essential oils, and heritage Ceylon teas. We deliver directly from our Batapola plantations to international buyers and households worldwide.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>How is True Ceylon Cinnamon different from Cassia?</summary>
        <p>True Ceylon Cinnamon (<em>Cinnamomum Verum</em>) is native exclusively to Sri Lanka. Unlike common Cassia (from China/Indonesia), Ceylon cinnamon has paper-thin golden-brown layers, a sweet delicate aroma, and critically, <strong>ultra-low coumarin (&lt;0.004%)</strong>, making it safe for daily wellness and gourmet consumption without risking liver toxicity.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>Are your products certified for export?</summary>
        <p>Yes. All export orders are accompanied by official Sri Lankan Department of Agriculture <strong>Phytosanitary Certificates</strong> and Certificate of Origin, complying with US FDA, EU, and international food safety regulations.</p>
    </details>
</div>

<h2>Account &amp; Orders</h2>
<div class="etr-policy-faq-list">
    <details class="etr-policy-faq-item" open>
        <summary>Do I need an account to place an order?</summary>
        <p><strong>Yes.</strong> You need a registered account to add items to your cart and complete checkout. <a href="<?php echo BASE_URL; ?>register.php">Create a free account</a> or <a href="<?php echo BASE_URL; ?>login.php">log in</a> to start shopping.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>How do I place an order?</summary>
        <ol>
            <li><a href="<?php echo BASE_URL; ?>register.php">Register</a> or <a href="<?php echo BASE_URL; ?>login.php">log in</a>.</li>
            <li>Browse products and add items to your cart.</li>
            <li>Go to checkout, enter delivery details, and complete payment.</li>
            <li>You will receive an order confirmation by email.</li>
        </ol>
    </details>
    <details class="etr-policy-faq-item">
        <summary>Can I change or cancel my order?</summary>
        <p>If your order has not been packed or shipped, contact us as soon as possible<?php if ($email !== ''): ?> at <a href="mailto:<?php echo htmlspecialchars($email); ?>"><?php echo htmlspecialchars($email); ?></a><?php endif; ?><?php if ($whatsapp !== ''): ?> or <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $whatsapp); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>How do I view my past orders?</summary>
        <p>Log in and go to <a href="<?php echo BASE_URL; ?>my-orders.php">My Orders</a> to see order history and status.</p>
    </details>
</div>

<h2>Shipping &amp; Delivery</h2>
<div class="etr-policy-faq-list">
    <details class="etr-policy-faq-item">
        <summary>Where do you deliver?</summary>
        <p>We proudly offer <strong>Worldwide International Shipping</strong> to over 150+ countries including the United States, United Kingdom, European Union, Australia, Canada, UAE, Japan, and Singapore via <strong>DHL Express, FedEx</strong>, and Sri Lanka Post International EMS. Domestic delivery across Sri Lanka is also available.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>How long does international delivery take?</summary>
        <p>International express air shipments typically arrive in <strong>3–7 business days</strong>. Standard international tracked air mail takes <strong>7–14 business days</strong>. Orders within Sri Lanka arrive in 2–4 business days. See our <a href="<?php echo BASE_URL; ?>shipping-policy.php">Shipping Policy</a> for full details.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>How can I track my order?</summary>
        <p>Use our <a href="<?php echo BASE_URL; ?>track-order.php">Track Order</a> page or check <a href="<?php echo BASE_URL; ?>my-orders.php">My Orders</a> when logged in.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>Do you offer free shipping?</summary>
        <p>Free or discounted shipping may be available during promotions or on qualifying order values. Active offers are shown at checkout.</p>
    </details>
</div>

<h2>Payments</h2>
<div class="etr-policy-faq-list">
    <details class="etr-policy-faq-item">
        <summary>What payment methods do you accept?</summary>
        <p>We accept major cards and other payment options shown at checkout, including Cash on Delivery where available. All online payments use secure gateways.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>Is my payment information secure?</summary>
        <p>Yes. We use encrypted connections (SSL) and do not store full card details on our servers.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>What currency are prices shown in?</summary>
        <p>Prices are based on Sri Lankan Rupees (LKR). You may switch display currency using the site currency selector.</p>
    </details>
</div>

<h2>Returns &amp; Refunds</h2>
<div class="etr-policy-faq-list">
    <details class="etr-policy-faq-item">
        <summary>What is your return policy?</summary>
        <p>Returns are handled according to our <a href="<?php echo BASE_URL; ?>refund-policy.php">Refund Policy</a>. Eligible unused items in original packaging may be returned within the stated timeframe.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>What if my order arrives damaged?</summary>
        <p>Contact us within <strong>48 hours</strong> of delivery with photos. We will arrange a replacement or refund where applicable.</p>
    </details>
</div>

<h2>Customer Support</h2>
<div class="etr-policy-faq-list">
    <details class="etr-policy-faq-item">
        <summary>How do I contact support?</summary>
        <p>Reach us via the <a href="<?php echo BASE_URL; ?>contact.php">Contact page</a><?php if ($email !== ''): ?>, email at <a href="mailto:<?php echo htmlspecialchars($email); ?>"><?php echo htmlspecialchars($email); ?></a><?php endif; ?><?php if (!empty($phones)): ?>, or phone at <?php echo htmlspecialchars(implode(' / ', $phones)); ?><?php endif; ?>. You can also use the website chat widget.</p>
    </details>
    <details class="etr-policy-faq-item">
        <summary>What are your support hours?</summary>
        <p>Our team aims to respond as quickly as possible. For urgent order questions, WhatsApp is often the fastest option.</p>
    </details>
</div>

<?php require_once __DIR__ . '/partials/etr-policy-layout-end.php'; ?>
