<?php
require_once __DIR__ . '/../config/app.php';
$policyPageTitle = 'Terms & Conditions - Cinnamon Lanka';
$policyHeroBadge = 'Legal Information';
$policyHeroTitle = 'Terms & Conditions';
$policyHeroLead = 'The terms governing your use of ' . store_display_name() . ' and our online store services.';
$policyUpdated = 'Effective Date: 01 January 2026 · Last updated: July 2026';
$policyIcon = 'file-contract';
require_once __DIR__ . '/partials/etr-policy-layout.php';

$storeName = store_display_name();
$ownerCompany = store_owner_company();
$businessReg = store_business_reg();
?>

<p>Welcome to <a href="https://<?php echo STORE_DOMAIN; ?>"><?php echo STORE_DOMAIN; ?></a><?php if ($ownerCompany !== ''): ?>, operated by <?php echo htmlspecialchars($ownerCompany); ?><?php if ($businessReg !== ''): ?> (Business Registration: <?php echo htmlspecialchars($businessReg); ?>)<?php endif; ?><?php endif; ?>.</p>
<p>By accessing or using this website, you agree to these Terms &amp; Conditions. If you do not agree, please do not use our website or services.</p>

<h2>1. Company Information</h2>
<?php require_once __DIR__ . '/partials/etr-policy-contact.php'; ?>

<h2>2. Acceptance of Terms</h2>
<p>By using <?php echo htmlspecialchars($storeName); ?>, you agree to these Terms, our <a href="<?php echo BASE_URL; ?>privacy.php">Privacy Policy</a>, <a href="<?php echo BASE_URL; ?>refund-policy.php">Refund Policy</a>, and <a href="<?php echo BASE_URL; ?>shipping-policy.php">Shipping Policy</a>.</p>

<h2>3. Eligibility</h2>
<ul>
    <li>You must be at least <strong>18 years old</strong>, or have parental or guardian consent, to use this website and place orders.</li>
    <li>By placing an order, you confirm you are legally capable of entering into a binding contract under Sri Lankan law.</li>
</ul>

<h2>4. Customer Accounts</h2>
<p>To add items to your cart and complete checkout, you <strong>must register and maintain an active customer account</strong>. You are responsible for keeping your login credentials secure and for all activity under your account.</p>

<h2>5. Products and Services</h2>
<p><?php echo htmlspecialchars($storeName); ?> is a specialized online store and exporter of authentic True Ceylon Cinnamon (<em>Cinnamomum Verum</em>), organic spices, essential oils, artisan Ceylon teas, and Sri Lankan heritage products. We serve both global retail customers and commercial wholesale importers.</p>

<h2>6. Pricing</h2>
<ul>
    <li>Prices are displayed in <strong>Sri Lankan Rupees (LKR)</strong> unless otherwise stated.</li>
    <li>We may correct pricing errors and cancel orders resulting from incorrect pricing or system errors.</li>
    <li>Promotional prices apply only for the stated period and terms.</li>
</ul>

<h2>7. Orders</h2>
<p>By placing an order, you confirm that all information provided is accurate and that you are authorised to use the selected payment method. An order is confirmed only after you receive an order confirmation from us.</p>

<h2>8. Payments</h2>
<p>Accepted methods may include Cash on Delivery (where available), bank transfer, QR payments, and online card payments shown at checkout. Online payments are processed through secure encrypted connections.</p>

<h2>9. Shipping and Delivery</h2>
<p><?php echo htmlspecialchars($storeName); ?> provides <strong>islandwide delivery within Sri Lanka</strong>. Full details are in our <a href="<?php echo BASE_URL; ?>shipping-policy.php">Shipping Policy</a>.</p>

<h2>10. Returns and Refunds</h2>
<p>Returns and refunds are handled in accordance with our <a href="<?php echo BASE_URL; ?>refund-policy.php">Refund Policy</a> and applicable consumer protection laws in Sri Lanka.</p>

<h2>11. Promotions and Coupons</h2>
<p>Promotional codes, coupons, and special offers are subject to stated terms and expiry dates. We may modify or withdraw promotions at any time.</p>

<h2>12. Intellectual Property</h2>
<p>All website content including logos, branding, images, text, and design is owned by or licensed to <?php echo htmlspecialchars($ownerCompany !== '' ? $ownerCompany : $storeName); ?> and protected by applicable intellectual property laws.</p>

<h2>13. Prohibited Activities</h2>
<p>Users must not use the website for unlawful, fraudulent, or abusive purposes, attempt unauthorised access, submit false information, or misuse promotions or support channels.</p>

<h2>14. Limitation of Liability</h2>
<p>To the maximum extent permitted by law, we are not liable for indirect or consequential damages, delays caused by third-party couriers or payment processors, or events beyond our reasonable control. Our total liability for a specific order shall not exceed the amount paid for the products giving rise to the claim, except where liability cannot be limited by law.</p>

<h2>15. Privacy</h2>
<p>Your use of <?php echo htmlspecialchars($storeName); ?> is governed by our <a href="<?php echo BASE_URL; ?>privacy.php">Privacy Policy</a>.</p>

<h2>16. Modifications</h2>
<p>We may update these Terms at any time. Changes take effect upon publication on this page.</p>

<h2>17. Governing Law</h2>
<p>These Terms are governed by the laws of the <strong>Democratic Socialist Republic of Sri Lanka</strong>. Disputes are subject to the jurisdiction of Sri Lankan courts, except where mandatory consumer law provides otherwise.</p>

<h2>18. Contact</h2>
<?php require_once __DIR__ . '/partials/etr-policy-contact.php'; ?>

<?php require_once __DIR__ . '/partials/etr-policy-layout-end.php'; ?>
