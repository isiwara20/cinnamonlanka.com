<?php
require_once __DIR__ . '/../config/app.php';
$policyPageTitle = 'Refund Policy - Cinnamon Lanka';
$policyHeroBadge = 'Returns & Refunds';
$policyHeroTitle = 'Refund Policy';
$policyHeroLead = 'How returns, exchanges, and refunds work at ' . store_display_name() . '.';
$policyUpdated = 'Last updated: July 2026';
$policyIcon = 'undo-alt';
require_once __DIR__ . '/partials/etr-policy-layout.php';

$storeName = store_display_name();
$email = store_email();
?>

<p>We want you to shop with confidence at <?php echo htmlspecialchars($storeName); ?>. If something is not right with your order, this policy explains how returns, exchanges, and refunds are handled.</p>

<h2>1. Return Eligibility</h2>
<p>You may request a return if all of the following apply:</p>
<ul>
    <li>You contact us within <strong>7 days</strong> of receiving your order.</li>
    <li>The item is <strong>unused</strong>, in <strong>original condition</strong>, and in <strong>original packaging</strong> with tags attached (where applicable).</li>
    <li>You provide your order number and reason for the return.</li>
</ul>

<h2>2. Non-Returnable Items</h2>
<p>The following may not be returnable unless damaged, defective, or incorrectly supplied:</p>
<ul>
    <li>Personalized or custom-made products.</li>
    <li>Opened hygiene-sensitive, sealed, or consumable items.</li>
    <li>Items marked as final sale or clearance.</li>
    <li>Gift cards or digital products.</li>
    <li>Items damaged due to misuse after delivery.</li>
</ul>

<h2>3. Damaged or Wrong Items</h2>
<p>If you receive a damaged, defective, or incorrect item:</p>
<ul>
    <li>Contact us within <strong>48 hours</strong> of delivery.</li>
    <li>Send photos of the product and packaging.</li>
    <li>We will arrange a replacement, exchange, or full refund where we are at fault.</li>
</ul>

<h2>4. How to Request a Return</h2>
<ol>
    <li>Email <?php if ($email !== ''): ?><a href="mailto:<?php echo htmlspecialchars($email); ?>"><?php echo htmlspecialchars($email); ?></a><?php else: ?>our support team<?php endif; ?> with your order number, item(s), and reason.</li>
    <li>Wait for return approval and instructions.</li>
    <li>Ship the item back in secure packaging. Return shipping is the customer's responsibility unless the return is due to our error.</li>
    <li>After inspection, we process your refund or exchange.</li>
</ol>

<h2>5. Refund Processing</h2>
<ul>
    <li>Approved refunds are processed within <strong>7–10 business days</strong> after we receive the returned item.</li>
    <li>Refunds are issued to the <strong>original payment method</strong> where possible.</li>
    <li>Bank or card processing may take an additional 3–7 business days.</li>
    <li>Original shipping fees are non-refundable unless the return is due to a <?php echo htmlspecialchars($storeName); ?> error.</li>
</ul>

<h2>6. Exchanges</h2>
<p>Request an exchange when submitting your return. Exchanges depend on stock availability. Price differences may apply.</p>

<h2>7. Cancellations</h2>
<ul>
    <li>Orders may be cancelled before packing or shipping — contact us immediately.</li>
    <li>If already dispatched, the standard return process may apply after delivery.</li>
    <li>Cancelled orders are refunded within 5–7 business days where payment was captured.</li>
</ul>

<h2>8. Policy Updates</h2>
<p>We may update this Refund Policy from time to time. Changes are posted on this page with an updated date.</p>

<h2>9. Contact Us</h2>
<?php require_once __DIR__ . '/partials/etr-policy-contact.php'; ?>

<?php require_once __DIR__ . '/partials/etr-policy-layout-end.php'; ?>
