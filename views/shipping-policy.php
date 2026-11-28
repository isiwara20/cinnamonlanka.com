<?php
require_once __DIR__ . '/../config/app.php';
$policyPageTitle = 'Shipping & Delivery Policy - Cinnamon Lanka';
$policyHeroBadge = 'Delivery Information';
$policyHeroTitle = 'Shipping & Delivery Policy';
$policyHeroLead = 'How we process, pack, and deliver your orders across Sri Lanka.';
$policyUpdated = 'Effective Date: 01 January 2026 · Last updated: July 2026';
$policyIcon = 'truck';
require_once __DIR__ . '/partials/etr-policy-layout.php';

$storeName = store_display_name();
$ownerCompany = store_owner_company();
$businessReg = store_business_reg();
?>

<p>This Shipping &amp; Delivery Policy applies to all orders placed on <a href="https://<?php echo STORE_DOMAIN; ?>"><?php echo STORE_DOMAIN; ?></a><?php if ($ownerCompany !== ''): ?>, operated by <?php echo htmlspecialchars($ownerCompany); ?><?php if ($businessReg !== ''): ?> (Business Registration: <?php echo htmlspecialchars($businessReg); ?>)<?php endif; ?><?php endif; ?>.</p>
<p>We proudly export and deliver <strong>worldwide to over 150+ countries</strong> via premier international courier partners (<strong>DHL Express, FedEx</strong>) and Sri Lanka Post International Air Mail / EMS, alongside dedicated domestic delivery across Sri Lanka.</p>
<p>By placing an order on <?php echo htmlspecialchars($storeName); ?>, you agree to the terms below. Please also review our <a href="<?php echo BASE_URL; ?>terms.php">Terms &amp; Conditions</a> and <a href="<?php echo BASE_URL; ?>refund-policy.php">Refund Policy</a>.</p>

<h2>1. Delivery Coverage &amp; Export Regions</h2>
<p>We ship internationally to North America (USA, Canada), Europe (UK, Germany, France, Italy, etc.), Asia-Pacific (Australia, New Zealand, Japan, Singapore), the Middle East (UAE, Saudi Arabia, Qatar), and globally. Domestic delivery is available to all provinces and districts within Sri Lanka.</p>

<h2>2. Order Processing &amp; Export Inspection Time</h2>
<p>Retail export orders are typically processed within <strong>24–48 hours</strong>. Commercial or bulk wholesale orders requiring specialized phytosanitary certification, fumigation, or Certificate of Origin from the Department of Agriculture are prepared within 2–4 business days.</p>
<p>Processing includes harvesting/batch selection, purity verification, airtight export packaging, and handover to international air cargo or postal carriers.</p>

<h2>3. Estimated Delivery Time</h2>
<ul>
    <li><strong>International Express Courier (DHL / FedEx):</strong> 3–7 business days worldwide</li>
    <li><strong>International Standard Tracked Air Mail:</strong> 7–14 business days</li>
    <li><strong>Domestic Sri Lanka (Colombo &amp; Western Province):</strong> 1–3 business days</li>
    <li><strong>Domestic Sri Lanka (Other Districts):</strong> 2–5 business days</li>
</ul>
<p>Delivery times are estimates. International deliveries are subject to standard customs clearance in the destination country.</p>

<h2>4. Customs, Duties &amp; Phytosanitary Documentation</h2>
<p>All agricultural exports (Cinnamon quills, ground powder, and spices) are dispatched with required export documentation and declared under appropriate international HS codes. International customers are responsible for any applicable local import duties or VAT levied by their home country's customs authority.</p>

<h2>5. Payment &amp; Currencies</h2>
<p>We accept international Visa, MasterCard, and online payment methods in major global currencies including <strong>USD ($), EUR (€), GBP (£), AUD (A$), and LKR</strong>. Cash on Delivery (COD) is available exclusively for domestic orders within Sri Lanka.</p>

<h2>6. Delivery Charges</h2>
<p>Charges depend on product weight, package size, delivery location, and applicable postal or courier rates. Fees are shown at checkout where applicable. Free or discounted shipping may be offered during promotions.</p>

<h2>7. Order Tracking</h2>
<p>After dispatch, you may receive a tracking reference, email update, or SMS/WhatsApp notification when contact details are provided. Track orders on our <a href="<?php echo BASE_URL; ?>track-order.php">Track Order</a> page.</p>

<h2>8. Address Responsibility</h2>
<p>Customers are responsible for providing accurate delivery details and being available to receive parcels. <?php echo htmlspecialchars($storeName); ?> is not responsible for failed delivery caused by incorrect addresses, wrong contact numbers, or customer unavailability.</p>

<h2>9. Damaged or Lost Parcels</h2>
<p>Report damaged, missing, or incorrect items within <strong>48 hours</strong> of delivery or delivery attempt. We will investigate and offer replacement or refund where applicable under our <a href="<?php echo BASE_URL; ?>refund-policy.php">Refund Policy</a>.</p>

<h2>10. Packaging</h2>
<p>All orders are packed securely to protect products during transit. Fragile items receive additional protective wrapping where needed.</p>

<h2>11. Customer Support</h2>
<p>For delivery questions or issues, contact us:</p>
<?php require_once __DIR__ . '/partials/etr-policy-contact.php'; ?>

<h2>12. Policy Updates</h2>
<p>We may update this policy at any time. Changes take effect upon posting on this page.</p>

<?php require_once __DIR__ . '/partials/etr-policy-layout-end.php'; ?>
