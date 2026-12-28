<?php
/**
 * B2B Wholesale Request for Quotation (RFQ)
 * Public customer-facing page to submit wholesale inquiries
 * Features responsive 2-column layout: Left-side brand image on large screens, hidden on smaller screens.
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/helpers/recaptcha.php';
$rfqRecaptchaCfg = ezymart_recaptcha_config();

// Feature gate check
if (function_exists('is_feature_rfq_enabled') && !is_feature_rfq_enabled()) {
    $pageTitle = 'Request Wholesale Quote (B2B RFQ) - Cinnamon Lanka';
    require_once __DIR__ . '/views/partials/header.php';
    require_once __DIR__ . '/views/partials/category-nav.php';
    ?>
    <div style="background:#FBF7F0; min-height:60vh; display:flex; align-items:center; justify-content:center; padding:60px 20px;">
        <div style="max-width:560px; width:100%; background:#ffffff; border:1px solid #EADBCE; border-radius:18px; padding:44px 32px; text-align:center; box-shadow:0 12px 32px rgba(30,21,16,0.06);">
            <div style="width:68px; height:68px; border-radius:50%; background:#fff7ed; color:#ea580c; display:inline-flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:20px; border:1.5px solid #fed7aa;">
                <i class="fas fa-file-contract"></i>
            </div>
            <h2 style="font-family:'Playfair Display', Georgia, serif; font-size:24px; font-weight:700; color:#1E1510; margin:0 0 12px 0;">Wholesale RFQ Module Offline</h2>
            <p style="font-size:14px; color:#6B584C; line-height:1.6; margin:0 0 28px 0;">
                Our B2B wholesale quotation portal is temporarily paused for administrative review or catalog maintenance. You can still explore our retail &amp; commercial export catalog or contact our trade desk directly.
            </p>
            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                <a href="<?php echo BASE_URL; ?>shop.php" style="display:inline-flex; align-items:center; gap:8px; padding:12px 24px; background:#B37812; color:#fff; border-radius:10px; font-weight:600; font-size:13.5px; text-decoration:none; box-shadow:0 3px 10px rgba(179,120,18,0.25);">
                    <i class="fas fa-store"></i> Explore Catalog
                </a>
                <a href="<?php echo BASE_URL; ?>contact.php" style="display:inline-flex; align-items:center; gap:8px; padding:12px 24px; background:#fff; color:#1E1510; border:1.5px solid #EADBCE; border-radius:10px; font-weight:600; font-size:13.5px; text-decoration:none;">
                    <i class="fas fa-envelope"></i> Contact Us
                </a>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/views/partials/footer.php';
    exit;
}

// Handle submission BEFORE any HTML output or header inclusion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/controllers/RfqController.php';
    $controller = new RfqController();
    $controller->submitCustomerRfq();
    exit;
}

// Data preparation for page render
$pageTitle = 'Request Wholesale Quote (B2B RFQ) - Cinnamon Lanka';
require_once __DIR__ . '/dal/ProductDAL.php';
$productDAL = new ProductDAL();
$productId = !empty($_GET['product_id']) ? (int)$_GET['product_id'] : null;
$preselectedProduct = $productId ? $productDAL->getById($productId) : null;
$allProducts = $productDAL->getAll();

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Prefill buyer & company details for logged-in customer accounts (#51)
$rfqBuyerPrefill = [
    'full_name'    => '',
    'company_name' => '',
    'email'        => '',
    'phone'        => '',
    'country'      => '',
    'is_logged_in' => false,
];
if (!empty($_SESSION['logged_in']) && empty($_SESSION['is_admin']) && !empty($_SESSION['user_id'])) {
    $rfqBuyerPrefill['is_logged_in'] = true;
    $rfqBuyerPrefill['full_name'] = trim((string)($_SESSION['user_name'] ?? ''));
    $rfqBuyerPrefill['email'] = trim((string)($_SESSION['user_email'] ?? ''));
    try {
        $rfqUserId = (int)$_SESSION['user_id'];
        $rfqDbConn = Database::getInstance();
        if ($rfqDbConn) {
            $uStmt = $rfqDbConn->prepare("SELECT name, email, phone, district, city FROM users WHERE id = :id LIMIT 1");
            $uStmt->execute([':id' => $rfqUserId]);
            $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($uRow) {
                if (!empty($uRow['name'])) {
                    $rfqBuyerPrefill['full_name'] = trim((string)$uRow['name']);
                }
                if (!empty($uRow['email'])) {
                    $rfqBuyerPrefill['email'] = trim((string)$uRow['email']);
                }
                if (!empty($uRow['phone'])) {
                    $rfqBuyerPrefill['phone'] = trim((string)$uRow['phone']);
                }
                if (!empty($uRow['district']) || !empty($uRow['city'])) {
                    $rfqBuyerPrefill['country'] = 'Sri Lanka';
                }
            }
            require_once __DIR__ . '/dal/AddressDAL.php';
            $savedAddrs = (new AddressDAL())->getByUser($rfqUserId);
            if (!empty($savedAddrs)) {
                $defAddr = $savedAddrs[0];
                if ($rfqBuyerPrefill['full_name'] === '' && !empty($defAddr['full_name'])) {
                    $rfqBuyerPrefill['full_name'] = trim((string)$defAddr['full_name']);
                }
                if ($rfqBuyerPrefill['phone'] === '' && !empty($defAddr['phone'])) {
                    $rfqBuyerPrefill['phone'] = trim((string)$defAddr['phone']);
                }
                if ($rfqBuyerPrefill['country'] === '' && (!empty($defAddr['district']) || !empty($defAddr['city']))) {
                    $rfqBuyerPrefill['country'] = 'Sri Lanka';
                }
            }
            $rStmt = $rfqDbConn->prepare("SELECT company_name, country, phone FROM rfq_requests WHERE user_id = :uid OR (email != '' AND LOWER(TRIM(email)) = LOWER(TRIM(:email))) ORDER BY id DESC LIMIT 1");
            $rStmt->execute([':uid' => $rfqUserId, ':email' => $rfqBuyerPrefill['email']]);
            $prevRfq = $rStmt->fetch(PDO::FETCH_ASSOC);
            if ($prevRfq) {
                if (!empty($prevRfq['company_name'])) {
                    $rfqBuyerPrefill['company_name'] = trim((string)$prevRfq['company_name']);
                }
                if ($rfqBuyerPrefill['phone'] === '' && !empty($prevRfq['phone'])) {
                    $rfqBuyerPrefill['phone'] = trim((string)$prevRfq['phone']);
                }
                if (!empty($prevRfq['country'])) {
                    $rfqBuyerPrefill['country'] = trim((string)$prevRfq['country']);
                }
            }
        }
    } catch (\Throwable $e) {}
}

require_once __DIR__ . '/views/partials/header.php';
require_once __DIR__ . '/views/partials/category-nav.php';
?>

<style>
/* RFQ Page Styles */
.rfq-hero {
    background: linear-gradient(135deg, #1E1510 0%, #2A1D16 100%);
    color: #fff;
    padding: 44px 20px;
    text-align: center;
    border-bottom: 3px solid #B37812;
}
.rfq-hero-sub {
    font-size: 11.5px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #B37812;
    font-weight: 700;
    margin-bottom: 8px;
    display: inline-block;
}
.rfq-hero-title {
    font-size: 32px;
    font-weight: 800;
    color: #ffffff;
    margin: 8px 0 10px;
    line-height: 1.25;
}
.rfq-hero-desc {
    font-size: 14.5px;
    color: #D6C8B4;
    line-height: 1.6;
    max-width: 780px;
    margin: 0 auto;
}

.rfq-layout-container {
    max-width: 1180px;
    margin: 36px auto;
    padding: 0 20px;
}
.rfq-grid-wrap {
    display: grid;
    grid-template-columns: 410px 1fr;
    gap: 30px;
    align-items: start;
}

/* Left sidebar card - visible on larger screens */
.rfq-left-sidebar {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e8ecf1;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    position: sticky;
    top: 90px;
}
.rfq-left-img-wrap {
    position: relative;
    width: 100%;
    height: 250px;
    overflow: hidden;
    background: #1E1510;
}
.rfq-left-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.4s ease;
}
.rfq-left-sidebar:hover .rfq-left-img {
    transform: scale(1.03);
}
.rfq-img-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(30,21,16,0.92) 100%);
    padding: 20px 18px 14px;
    color: #fff;
}
.rfq-badge-origin {
    display: inline-block;
    background: #B37812;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 3px 9px;
    border-radius: 4px;
    margin-bottom: 6px;
}

.rfq-sidebar-body {
    padding: 22px;
}
.rfq-features-list {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
}
.rfq-features-list li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: #334155;
    line-height: 1.45;
}
.rfq-features-list li:last-child {
    border-bottom: none;
}
.rfq-features-list li i {
    color: #B37812;
    font-size: 15px;
    margin-top: 2px;
    min-width: 18px;
    text-align: center;
}
.rfq-contact-box {
    background: #FAF6EE;
    border: 1px solid #F1E5CF;
    border-radius: 12px;
    padding: 16px;
    margin-top: 10px;
}
.rfq-contact-box h4 {
    font-size: 13px;
    font-weight: 700;
    color: #1E1510;
    margin: 0 0 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.rfq-contact-box p {
    font-size: 12px;
    color: #555;
    margin: 0 0 6px;
    line-height: 1.4;
}
.rfq-contact-box a {
    color: #B37812;
    text-decoration: none;
    font-weight: 600;
}

/* Form Panel */
.rfq-form-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 34px 36px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
    border: 1px solid #e8ecf1;
}
.rfq-form-section-title {
    font-size: 15.5px;
    font-weight: 700;
    color: #1E1510;
    margin: 0 0 16px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 8px;
}
.rfq-form-section-title i {
    color: #B37812;
}
.rfq-field-group {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.rfq-field-group-3 {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.rfq-label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.rfq-input, .rfq-select, .rfq-textarea {
    width: 100%;
    padding: 11px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13.5px;
    color: #1E1510;
    background: #ffffff;
    box-sizing: border-box;
    font-family: inherit;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.rfq-input:focus, .rfq-select:focus, .rfq-textarea:focus {
    border-color: #B37812;
    outline: none;
    box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.15);
}
.rfq-submit-btn {
    width: 100%;
    background: #B37812 !important;
    color: #ffffff !important;
    border: none;
    padding: 16px 24px;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 6px 20px rgba(179, 120, 18, 0.35);
    transition: background 0.2s, transform 0.15s;
    font-family: inherit;
}
.rfq-submit-btn:hover {
    background: #96600A !important;
    transform: translateY(-1px);
}

/* Responsive Breakpoint: Hide left image column on smaller screens */
@media (max-width: 960px) {
    .rfq-grid-wrap {
        grid-template-columns: 1fr;
        gap: 0;
    }
    .rfq-left-sidebar {
        display: none !important; /* NO IMAGE FOR SMALLER SCREENS */
    }
    .rfq-form-card {
        padding: 24px 20px;
    }
    .rfq-hero {
        padding: 30px 16px;
    }
    .rfq-hero-title {
        font-size: 24px;
    }
}

@media (max-width: 600px) {
    .rfq-field-group, .rfq-field-group-3 {
        grid-template-columns: 1fr;
        gap: 12px;
    }
}
</style>

<!-- Hero Section -->
<div class="rfq-hero">
    <div class="container">
        <span class="rfq-hero-sub">Direct International Commercial Trade Desk</span>
        <h1 class="rfq-hero-title">B2B Wholesale Request for Quotation</h1>
        <p class="rfq-hero-desc">
            Direct bulk sourcing from certified Sri Lankan cinnamon estates, spice growers, and processors.
            Full Container Loads (FCL), LCL sea cargo, and air freight with Certificate of Origin.
        </p>
    </div>
</div>

<div class="rfq-layout-container">
    <!-- Success Banner -->
    <?php if (isset($_GET['success'])): ?>
        <div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:20px; border-radius:12px; margin-bottom:28px; text-align:center;">
            <i class="fas fa-check-circle" style="font-size:36px; margin-bottom:10px; color:#16a34a;"></i>
            <h3 style="font-size:18px; font-weight:700; margin:0 0 6px;">Quote Request Submitted Successfully!</h3>
            <p style="font-size:14px; margin:0;">
                Reference Number: <strong><?php echo htmlspecialchars($_GET['rfq_number'] ?? ''); ?></strong>.<br>
                Our commercial export trade desk will prepare an official proforma quotation with shipping schedules within 24-48 business hours.
            </p>
        </div>
    <?php endif; ?>

    <!-- Error Banner -->
    <?php if (isset($_SESSION['rfq_error'])): ?>
        <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:14px 18px; border-radius:8px; margin-bottom:24px; font-size:13.5px;">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['rfq_error']); unset($_SESSION['rfq_error']); ?>
        </div>
    <?php endif; ?>

    <div class="rfq-grid-wrap">
        <!-- LEFT COLUMN: Brand & Capabilities Sidebar (Visible on Larger Screens Only) -->
        <aside class="rfq-left-sidebar">
            <div class="rfq-left-img-wrap">
                <img src="<?php echo BASE_URL; ?>assets/images/cinnamon-export-b2b.png" alt="Ceylon Cinnamon B2B Export" class="rfq-left-img" loading="lazy">
                <div class="rfq-img-overlay">
                    <span class="rfq-badge-origin">100% Pure Ceylon</span>
                    <div style="font-size:15px; font-weight:700; line-height:1.3;">True Ceylon Cinnamon (C. verum)</div>
                    <div style="font-size:11.5px; color:#F8F3EA; margin-top:2px;">Ultra-low Coumarin (<0.004%) &bull; Single-Origin Sri Lanka</div>
                </div>
            </div>

            <div class="rfq-sidebar-body">
                <ul class="rfq-features-list">
                    <li>
                        <i class="fas fa-certificate"></i>
                        <div>
                            <strong>Certified Export Quality</strong><br>
                            Phytosanitary Certificates, GSP Form A, ISO 22000, and organic estate compliance documentation provided.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-layer-group"></i>
                        <div>
                            <strong>Full Grade Selection</strong><br>
                            Alba, C5 Special, C5, C4, M5, M4, H1 quills, organic ground powder, and pure bark/leaf essential oils.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-ship"></i>
                        <div>
                            <strong>Flexible Shipping Terms</strong><br>
                            FOB Colombo Port, CIF to major global ports (FCL 20ft/40ft, LCL), and air freight to international hubs.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-box-open"></i>
                        <div>
                            <strong>Private Label Packaging</strong><br>
                            Bulk vacuum bales (25kg/50kg), retail stand-up pouches, or custom carton packaging with your branding.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Rapid Turnaround Desk</strong><br>
                            Official commercial proforma invoice and sample dispatch arranged within 24 to 48 business hours.
                        </div>
                    </li>
                </ul>

                <!-- Official Exporter Contact Box -->
                <div class="rfq-contact-box">
                    <h4><i class="fas fa-building" style="color:#B37812;"></i> Cinnamon Lanka (Pvt) Ltd</h4>
                    <p><i class="fas fa-map-marker-alt" style="color:#B37812; width:14px;"></i> No. 197/1, Pollawwa, Batapola, Sri Lanka</p>
                    <p><i class="fab fa-whatsapp" style="color:#25D366; width:14px;"></i> <strong>WhatsApp / Call:</strong> <a href="https://wa.me/94777776492" target="_blank">+94 77 777 6492</a></p>
                    <p><i class="fas fa-envelope" style="color:#B37812; width:14px;"></i> <strong>Email:</strong> <a href="mailto:info@cinnamonlanka.com">info@cinnamonlanka.com</a></p>
                </div>
            </div>
        </aside>

        <!-- RIGHT COLUMN: Quotation Request Form (Full Width on Mobile) -->
        <main class="rfq-form-card">
            <form method="POST" action="<?php echo BASE_URL; ?>rfq.php">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="supplier_id" value="<?php echo $preselectedProduct['supplier_id'] ?? ''; ?>">

                <!-- SECTION 1: BUYER INFORMATION -->
                <div class="rfq-form-section-title" style="justify-content:space-between; flex-wrap:wrap; gap:8px;">
                    <span><i class="fas fa-user-tie"></i> 1. Buyer & Company Details</span>
                    <?php if (!empty($rfqBuyerPrefill['is_logged_in'])): ?>
                        <span style="font-size:11px; font-weight:600; background:#FAF6EE; color:#96600A; border:1px solid #ead7b7; padding:3px 10px; border-radius:999px;">
                            <i class="fas fa-check-circle"></i> Auto-filled from your account
                        </span>
                    <?php endif; ?>
                </div>

                <div class="rfq-field-group">
                    <div>
                        <label class="rfq-label">Your Full Name <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="full_name" required placeholder="e.g. Michael Schmidt" class="rfq-input" value="<?php echo htmlspecialchars($rfqBuyerPrefill['full_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div>
                        <label class="rfq-label">Company / Business Name</label>
                        <input type="text" name="company_name" placeholder="e.g. Schmidt Organic Foods GmbH" class="rfq-input" value="<?php echo htmlspecialchars($rfqBuyerPrefill['company_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div class="rfq-field-group">
                    <div>
                        <label class="rfq-label">Business Email Address <span style="color:#ef4444;">*</span></label>
                        <input type="email" name="email" required placeholder="m.schmidt@company.de" class="rfq-input" value="<?php echo htmlspecialchars($rfqBuyerPrefill['email'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div>
                        <label class="rfq-label">Phone / WhatsApp (With Country Code)</label>
                        <input type="text" name="phone" placeholder="+49 170 1234567" class="rfq-input" value="<?php echo htmlspecialchars($rfqBuyerPrefill['phone'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div style="margin-bottom:24px;">
                    <label class="rfq-label">Country of Destination <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="country" required placeholder="e.g. Germany / United States / Australia / UK / UAE" class="rfq-input" value="<?php echo htmlspecialchars($rfqBuyerPrefill['country'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <!-- SECTION 2: PRODUCT & VOLUME SPECIFICATIONS -->
                <div class="rfq-form-section-title" style="margin-top:28px;">
                    <i class="fas fa-boxes"></i> 2. Product & Commercial Requirements
                </div>

                <div style="margin-bottom:16px;">
                    <label class="rfq-label">Select Catalog Product or Type Custom Ceylon Spice Requirement <span style="color:#ef4444;">*</span></label>
                    <select name="product_id" onchange="if(this.value){document.getElementById('customProduct').value = this.options[this.selectedIndex].text;}" class="rfq-select" style="margin-bottom:8px;">
                        <option value="">— Select Catalog Product (or enter custom specification below) —</option>
                        <?php foreach ($allProducts as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo ($productId === (int)$p['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="product_interest" id="customProduct" required value="<?php echo htmlspecialchars($preselectedProduct['name'] ?? 'Ceylon Alba Cinnamon Quills'); ?>" placeholder="e.g. Ceylon Cinnamon Alba Quills / C5 Special / Organic Powder / Leaf Oil" class="rfq-input">
                </div>

                <div class="rfq-field-group-3">
                    <div>
                        <label class="rfq-label">Estimated Volume <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="estimated_quantity" required placeholder="e.g. 500 or 1 FCL" class="rfq-input">
                    </div>
                    <div>
                        <label class="rfq-label">Unit</label>
                        <select name="unit" class="rfq-select">
                            <option value="kg">Kilograms (kg)</option>
                            <option value="MT">Metric Tons (MT)</option>
                            <option value="cartons">Cartons / Boxes</option>
                            <option value="liters">Liters (Oils)</option>
                        </select>
                    </div>
                    <div>
                        <label class="rfq-label">Target Price (Optional)</label>
                        <input type="number" step="0.01" name="target_price" placeholder="Target / unit" class="rfq-input">
                    </div>
                </div>

                <div class="rfq-field-group">
                    <div>
                        <label class="rfq-label">Destination Port / Airport</label>
                        <input type="text" name="destination_port" placeholder="e.g. Port of Hamburg (CIF) or FRA Airport" class="rfq-input">
                    </div>
                    <div>
                        <label class="rfq-label">Preferred Currency</label>
                        <select name="currency" class="rfq-select">
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="AUD">AUD (A$)</option>
                            <option value="LKR">LKR (Rs)</option>
                        </select>
                    </div>
                </div>

                <!-- SECTION 3: PACKAGING & TECHNICAL DETAILS -->
                <div class="rfq-form-section-title" style="margin-top:28px;">
                    <i class="fas fa-clipboard-check"></i> 3. Packaging & Technical Specifications
                </div>

                <div style="margin-bottom:16px;">
                    <label class="rfq-label">Packaging & Private Labeling Preferences</label>
                    <input type="text" name="packaging_requirements" placeholder="e.g. 25kg vacuum-sealed bales, or 100g consumer pouches with custom private label" class="rfq-input">
                </div>

                <div style="margin-bottom:26px;">
                    <label class="rfq-label">Technical Specifications / Certifications Required</label>
                    <textarea name="specifications" rows="3" placeholder="e.g. Moisture content < 12%, Volatile oil > 2.5%, EU Organic Certification, Certificate of Origin, specific quill length..." class="rfq-textarea"></textarea>
                </div>

                <?php echo ezymart_recaptcha_widget_html($rfqRecaptchaCfg, 'rfqRecaptchaContainer', '0 0 22px 0'); ?>

                <div>
                    <button type="submit" id="submitRfqBtn" class="rfq-submit-btn">
                        <i class="fas fa-paper-plane"></i> Request Official Wholesale Quotation
                    </button>
                    <div style="text-align:center; font-size:12px; color:#64748b; margin-top:10px;">
                        <i class="fas fa-shield-alt" style="color:#B37812; margin-right:4px;"></i> Direct from Cinnamon Lanka (Pvt) Ltd &bull; 100% Confidential Trade Inquiries
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<?php if (!empty($rfqRecaptchaCfg['enabled'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var rfqForm = document.getElementById('submitRfqBtn') ? document.getElementById('submitRfqBtn').closest('form') : null;
    if (rfqForm) {
        rfqForm.addEventListener('submit', function(e) {
            var token = '';
            if (typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.getResponse === 'function') {
                token = window.clRenderRfqRecaptchaWidgetId !== null
                    ? window.grecaptcha.getResponse(window.clRenderRfqRecaptchaWidgetId)
                    : window.grecaptcha.getResponse();
            }
            if (!token) {
                e.preventDefault();
                alert('Please complete the Google reCAPTCHA verification checkbox.');
                return false;
            }
        });
    }
});
</script>
<?php echo ezymart_recaptcha_script_html($rfqRecaptchaCfg, 'rfqRecaptchaContainer', 'clRenderRfqRecaptcha'); ?>
<?php endif; ?>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
