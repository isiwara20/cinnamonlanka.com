<?php
require_once __DIR__ . '/../config/app.php';
$policyPageTitle = 'Privacy Policy - Cinnamon Lanka';
$policyHeroBadge = 'Your Privacy';
$policyHeroTitle = 'Privacy Policy';
$policyHeroLead = 'How ' . store_display_name() . ' collects, uses, and protects your personal information.';
$policyUpdated = 'Effective Date: 01 January 2026 · Last updated: July 2026';
$policyIcon = 'shield-alt';
require_once __DIR__ . '/partials/etr-policy-layout.php';

$storeName = store_display_name();
$ownerCompany = store_owner_company();
$email = store_email();
?>

<p>Welcome to <a href="https://<?php echo STORE_DOMAIN; ?>"><?php echo STORE_DOMAIN; ?></a><?php if ($ownerCompany !== ''): ?>, operated by <?php echo htmlspecialchars($ownerCompany); ?> ("we", "our", or "us")<?php endif; ?>.</p>
<p>This Privacy Policy explains how we collect, use, disclose, store, and protect your personal information when you use <?php echo htmlspecialchars($storeName); ?>, including our website, online store, customer account portal, and related services.</p>
<p>By using <?php echo htmlspecialchars($storeName); ?>, creating an account, or placing an order, you agree to this Privacy Policy and our <a href="<?php echo BASE_URL; ?>terms.php">Terms &amp; Conditions</a>.</p>

<h2>1. Company Information</h2>
<?php require_once __DIR__ . '/partials/etr-policy-contact.php'; ?>

<h2>2. Information We Collect</h2>
<h3>Personal Information</h3>
<ul>
    <li>Full name, email address, and phone number</li>
    <li>Billing and delivery addresses</li>
    <li>Account credentials (passwords stored in encrypted/hashed form)</li>
    <li>Order history, wishlist items, and support messages</li>
</ul>

<h3>Payment Information</h3>
<p>We collect payment method and transaction references. We do <strong>not</strong> store complete card numbers on our servers. Card payments are processed by secure payment gateway partners.</p>

<h3>Automatically Collected Data</h3>
<ul>
    <li>IP address, browser type, and device information</li>
    <li>Pages visited, products viewed, and session data</li>
    <li>Cookies used for login sessions, cart, preferences, and site performance</li>
</ul>

<h2>3. How We Use Your Information</h2>
<ul>
    <li>Creating and managing your customer account</li>
    <li>Processing, fulfilling, and delivering orders</li>
    <li>Verifying payments and preventing fraud</li>
    <li>Sending order confirmations and delivery updates</li>
    <li>Providing customer support via email, phone, WhatsApp, and chat</li>
    <li>Improving our website, products, and user experience</li>
    <li>Sending promotional communications where permitted (with opt-out options)</li>
    <li>Complying with legal and regulatory obligations</li>
</ul>

<h2>4. Email, SMS &amp; WhatsApp</h2>
<p>We may send transactional messages about orders, account security, and support. Promotional messages are sent only where permitted, and you may opt out of marketing communications at any time<?php if ($email !== ''): ?> by contacting <a href="mailto:<?php echo htmlspecialchars($email); ?>"><?php echo htmlspecialchars($email); ?></a><?php endif; ?>.</p>

<h2>5. Social Login</h2>
<p>If you register or log in using Google or Facebook, we may receive profile information you authorise those providers to share (such as name and email). We do not receive your social media passwords.</p>

<h2>6. Website Chat</h2>
<p>If you use our chat widget, we may collect your name, email, messages, and order-related information shared during support conversations to assist you and improve service quality.</p>

<h2>7. Information Sharing</h2>
<p><strong>We do not sell your personal information.</strong> We may share data only with trusted parties who help us operate <?php echo htmlspecialchars($storeName); ?>, including payment processors, courier partners, email/SMS providers, hosting providers, and authorities when required by law.</p>

<h2>8. Data Security</h2>
<p>We use SSL/TLS encryption, secure hosting, encrypted password storage, access controls, and security monitoring. No internet transmission method is 100% secure, so we encourage strong passwords and careful protection of your login details.</p>

<h2>9. Data Retention</h2>
<p>We retain information while your account is active, as needed to fulfil orders and support, and as required for legal, tax, or dispute resolution purposes. Data no longer needed is securely deleted or anonymised where possible.</p>

<h2>10. Your Rights</h2>
<p>Subject to applicable law, you may request access, correction, deletion, restriction, or opt-out from certain processing. Contact us to exercise these rights<?php if ($email !== ''): ?> at <a href="mailto:<?php echo htmlspecialchars($email); ?>"><?php echo htmlspecialchars($email); ?></a><?php endif; ?>.</p>

<h2>11. Children's Privacy</h2>
<p><?php echo htmlspecialchars($storeName); ?> is not intended for children under 13. Account holders must be at least 18 or have parental/guardian consent, as stated in our <a href="<?php echo BASE_URL; ?>terms.php">Terms &amp; Conditions</a>.</p>

<h2>12. Third-Party Links</h2>
<p>Our website may link to third-party sites or social platforms. We are not responsible for their privacy practices. Please review their policies independently.</p>

<h2>13. Policy Updates</h2>
<p>We may update this Privacy Policy at any time. Changes take effect upon posting on this page. Continued use of <?php echo htmlspecialchars($storeName); ?> after updates constitutes acceptance.</p>

<h2>14. Contact Us</h2>
<?php require_once __DIR__ . '/partials/etr-policy-contact.php'; ?>

<?php require_once __DIR__ . '/partials/etr-policy-layout-end.php'; ?>
