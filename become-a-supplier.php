<?php
/**
 * Become a Supplier - Cinnamon Lanka Export Marketplace
 * Explains multi-vendor export opportunities, 1% commission, requirements, and links to registration.
 */
$pageTitle = 'Become a Supplier - Export with Cinnamon Lanka';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/views/partials/header.php';
require_once __DIR__ . '/views/partials/category-nav.php';

// Feature gate check
if (function_exists('is_feature_become_supplier_enabled') && !is_feature_become_supplier_enabled()) {
    ?>
    <div style="background:#FBF7F0; min-height:60vh; display:flex; align-items:center; justify-content:center; padding:60px 20px;">
        <div style="max-width:560px; width:100%; background:#ffffff; border:1px solid #EADBCE; border-radius:18px; padding:44px 32px; text-align:center; box-shadow:0 12px 32px rgba(30,21,16,0.06);">
            <div style="width:68px; height:68px; border-radius:50%; background:#eff6ff; color:#2563eb; display:inline-flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:20px; border:1.5px solid #bfdbfe;">
                <i class="fas fa-handshake"></i>
            </div>
            <h2 style="font-family:'Playfair Display', Georgia, serif; font-size:24px; font-weight:700; color:#1E1510; margin:0 0 12px 0;">Supplier Onboarding Paused</h2>
            <p style="font-size:14px; color:#6B584C; line-height:1.6; margin:0 0 28px 0;">
                We are currently not accepting new vendor applications while we review our current harvest intake and fulfillment capacities. Please check back later or contact our supplier relations team.
            </p>
            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                <a href="<?php echo BASE_URL; ?>shop.php" style="display:inline-flex; align-items:center; gap:8px; padding:12px 24px; background:#B37812; color:#fff; border-radius:10px; font-weight:600; font-size:13.5px; text-decoration:none; box-shadow:0 3px 10px rgba(179,120,18,0.25);">
                    <i class="fas fa-store"></i> Shop Cinnamon Lanka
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
?>

<style>
/* ===== BECOME A SUPPLIER PAGE STYLES ===== */
.supplier-landing-hero {
    background: linear-gradient(135deg, #1E1510 0%, #2A1D16 50%, #992E00 100%);
    color: #fff;
    padding: 60px 20px;
    text-align: center;
}

.supplier-hero-inner {
    max-width: 820px;
    margin: 0 auto;
}

.supplier-badge {
    display: inline-block;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: var(--cl-gold, #B37812);
    font-weight: 700;
}

.supplier-hero-title {
    font-size: 36px;
    font-weight: 800;
    color: #ffffff;
    margin: 12px 0 16px;
    line-height: 1.2;
}

.supplier-hero-desc {
    font-size: 16px;
    color: #D6C8B4;
    line-height: 1.6;
    margin-bottom: 28px;
}

.supplier-hero-actions {
    display: flex;
    justify-content: center;
    gap: 16px;
    flex-wrap: wrap;
}

.btn-supplier-hero-apply {
    background: #B37812 !important;
    color: #fff !important;
    padding: 14px 32px;
    border-radius: 30px;
    font-weight: 700;
    text-decoration: none;
    font-size: 15px;
    box-shadow: 0 8px 20px rgba(179,120,18,0.3);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.25s ease;
}

.btn-supplier-hero-apply:hover {
    background: #96600A !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(179,120,18,0.4);
}

.btn-supplier-hero-login {
    background: rgba(255,255,255,0.1);
    color: #fff;
    padding: 14px 28px;
    border-radius: 30px;
    font-weight: 600;
    text-decoration: none;
    font-size: 15px;
    border: 1px solid rgba(255,255,255,0.2);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.25s ease;
}

.btn-supplier-hero-login:hover {
    background: rgba(255,255,255,0.18);
    transform: translateY(-2px);
}

.supplier-landing-container {
    max-width: 1140px;
    margin: 50px auto;
    padding: 0 20px;
}

.supplier-section-header {
    text-align: center;
    margin-bottom: 40px;
}

.supplier-section-title {
    font-size: 28px;
    font-weight: 700;
    color: #1E1510;
}

.supplier-section-subtitle {
    font-size: 15px;
    color: #64748b;
    max-width: 620px;
    margin: 8px auto 0;
    line-height: 1.6;
}

.supplier-benefits-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 24px;
    margin-bottom: 60px;
}

.supplier-benefit-card {
    background: #fff;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.supplier-benefit-gold { border-top: 4px solid var(--cl-gold, #B37812); }
.supplier-benefit-emerald { border-top: 4px solid #10b981; }
.supplier-benefit-blue { border-top: 4px solid #3b82f6; }
.supplier-benefit-purple { border-top: 4px solid #8b5cf6; }

.supplier-benefit-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    margin-bottom: 18px;
}

.icon-gold { background: #fef3c7; color: var(--cl-gold, #B37812); }
.icon-emerald { background: #ecfdf5; color: #10b981; }
.icon-blue { background: #eff6ff; color: #3b82f6; }
.icon-purple { background: #f5f3ff; color: #8b5cf6; }

.supplier-card-title {
    font-size: 18px;
    font-weight: 700;
    color: #1E1510;
    margin-bottom: 10px;
}

.supplier-card-desc {
    font-size: 14.5px;
    color: #64748b;
    line-height: 1.65;
}

.supplier-steps-card {
    background: #f8fafc;
    border-radius: 16px;
    padding: 40px;
    border: 1px solid #e2e8f0;
    margin-bottom: 60px;
}

.supplier-steps-header {
    text-align: center;
    margin-bottom: 32px;
}

.supplier-steps-title {
    font-size: 24px;
    font-weight: 700;
    color: #1E1510;
}

.supplier-steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.supplier-step-item {
    text-align: center;
}

.supplier-step-badge {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    margin: 0 auto 12px;
}

.badge-gold { background: var(--cl-gold, #B37812); }
.badge-emerald { background: #10b981; }

.supplier-step-title {
    font-size: 16px;
    font-weight: 600;
    color: #1E1510;
    margin-bottom: 6px;
}

.supplier-step-desc {
    font-size: 14px;
    color: #64748b;
    line-height: 1.55;
}

.supplier-steps-action {
    text-align: center;
    margin-top: 36px;
}

/* Supplier Application CTA Button */
.btn-supplier-apply-now {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #B37812 !important;
    color: #fff !important;
    padding: 14px 32px;
    border-radius: 30px;
    font-weight: 700;
    text-decoration: none;
    font-size: 15px;
    white-space: nowrap; /* Keep on 1 single row */
    box-shadow: 0 6px 18px rgba(179,120,18,0.35);
    transition: all 0.25s ease;
    max-width: 100%;
    box-sizing: border-box;
}

.btn-supplier-apply-now:hover {
    background: #96600A !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(179,120,18,0.45);
}

/* ===== RESPONSIVE & LARGER FONTS FOR SMALLER SCREENS ===== */
@media (max-width: 768px) {
    .supplier-landing-hero {
        padding: 45px 16px;
    }
    .supplier-badge {
        font-size: 13.5px;
        letter-spacing: 1.5px;
    }
    .supplier-hero-title {
        font-size: 28px;
        line-height: 1.25;
    }
    .supplier-hero-desc {
        font-size: 16px;
        line-height: 1.6;
    }
    .supplier-landing-container {
        margin: 36px auto;
        padding: 0 16px;
    }
    .supplier-section-title {
        font-size: 25px;
    }
    .supplier-section-subtitle {
        font-size: 15.5px;
    }
    .supplier-benefit-card {
        padding: 24px 20px;
    }
    .supplier-card-title {
        font-size: 18px;
    }
    .supplier-card-desc {
        font-size: 15px; /* Larger readable font */
        line-height: 1.6;
    }
    .supplier-steps-card {
        padding: 30px 18px;
    }
    .supplier-steps-title {
        font-size: 22px;
    }
    .supplier-step-title {
        font-size: 16.5px;
    }
    .supplier-step-desc {
        font-size: 14.5px; /* Larger readable font */
        line-height: 1.55;
    }
    .btn-supplier-apply-now {
        font-size: 14px;
        padding: 13px 22px;
        white-space: nowrap;
    }
}

@media (max-width: 480px) {
    .supplier-landing-hero {
        padding: 36px 14px;
    }
    .supplier-badge {
        font-size: 13.5px;
        letter-spacing: 1px;
        line-height: 1.4;
    }
    .supplier-hero-title {
        font-size: 24px;
        line-height: 1.25;
        margin: 10px 0 14px;
    }
    .supplier-hero-desc {
        font-size: 15.5px;
        line-height: 1.6;
        margin-bottom: 24px;
    }
    .supplier-hero-actions {
        flex-direction: column;
        gap: 12px;
        width: 100%;
    }
    .btn-supplier-hero-apply,
    .btn-supplier-hero-login {
        width: 100%;
        padding: 13px 18px;
        font-size: 15px;
        box-sizing: border-box;
    }
    .supplier-landing-container {
        margin: 28px auto;
        padding: 0 12px;
    }
    .supplier-section-header {
        margin-bottom: 28px;
    }
    .supplier-section-title {
        font-size: 23px;
    }
    .supplier-section-subtitle {
        font-size: 15px;
        line-height: 1.55;
    }
    .supplier-benefits-grid {
        gap: 16px;
        margin-bottom: 40px;
    }
    .supplier-benefit-card {
        padding: 22px 18px;
    }
    .supplier-card-title {
        font-size: 18px;
    }
    .supplier-card-desc {
        font-size: 15px; /* Larger readable font on mobile */
        line-height: 1.6;
    }
    .supplier-steps-card {
        padding: 24px 14px;
        border-radius: 14px;
        margin-bottom: 40px;
    }
    .supplier-steps-title {
        font-size: 21px;
    }
    .supplier-step-title {
        font-size: 16.5px;
    }
    .supplier-step-desc {
        font-size: 14.5px; /* Larger readable font on mobile */
        line-height: 1.55;
    }
    .supplier-steps-action {
        margin-top: 28px;
    }
    /* Guarantees the button stays neatly on 1 single row on all mobile devices */
    .btn-supplier-apply-now {
        font-size: clamp(12px, 3.4vw, 14px);
        padding: 12px 14px;
        white-space: nowrap;
        max-width: 100%;
    }
}
</style>

<!-- Hero Section -->
<div class="supplier-landing-hero">
    <div class="supplier-hero-inner">
        <span class="supplier-badge">
            🇱🇰 Empowering Sri Lankan Producers &amp; Artisans
        </span>
        <h1 class="supplier-hero-title">
            Take Your Ceylon Products to the Global Stage
        </h1>
        <p class="supplier-hero-desc">
            Join Cinnamon Lanka's multi-vendor export marketplace. Connect directly with international retail customers and commercial wholesale buyers in the USA, UK, Europe, Middle East, and Australia.
        </p>
        <div class="supplier-hero-actions">
            <a href="<?php echo BASE_URL; ?>supplier/register.php" class="btn-supplier-hero-apply">
                <i class="fas fa-paper-plane"></i> Apply as a Supplier
            </a>
            <a href="<?php echo BASE_URL; ?>supplier/login.php" class="btn-supplier-hero-login">
                <i class="fas fa-sign-in-alt"></i> Supplier Portal Login
            </a>
        </div>
    </div>
</div>

<div class="container supplier-landing-container">
    <!-- WHY SELL ON CINNAMON LANKA -->
    <div class="supplier-section-header">
        <h2 class="supplier-section-title">Why Sell on Cinnamon Lanka?</h2>
        <p class="supplier-section-subtitle">
            A purpose-built international marketplace designed to eliminate export barriers for local entrepreneurs.
        </p>
    </div>

    <div class="supplier-benefits-grid">
        <div class="supplier-benefit-card supplier-benefit-gold">
            <div class="supplier-benefit-icon icon-gold">
                <i class="fas fa-percentage"></i>
            </div>
            <h3 class="supplier-card-title">Only 1% Marketplace Fee</h3>
            <p class="supplier-card-desc">
                Enjoy Sri Lanka's lowest export commission rate (initially 1%). Keep 99% of your merchandise earnings to reinvest in quality and local production.
            </p>
        </div>

        <div class="supplier-benefit-card supplier-benefit-emerald">
            <div class="supplier-benefit-icon icon-emerald">
                <i class="fas fa-university"></i>
            </div>
            <h3 class="supplier-card-title">Direct Bank Settlements</h3>
            <p class="supplier-card-desc">
                Receive transparent net payable payouts directly into your verified Sri Lankan bank account in LKR upon delivery confirmation.
            </p>
        </div>

        <div class="supplier-benefit-card supplier-benefit-blue">
            <div class="supplier-benefit-icon icon-blue">
                <i class="fas fa-plane-departure"></i>
            </div>
            <h3 class="supplier-card-title">Global Courier Integration</h3>
            <p class="supplier-card-desc">
                Ship seamlessly with DHL Express, FedEx, Aramex, or Sri Lanka Post EMS. Upload waybills in your supplier dashboard for verified order tracking.
            </p>
        </div>

        <div class="supplier-benefit-card supplier-benefit-purple">
            <div class="supplier-benefit-icon icon-purple">
                <i class="fas fa-file-contract"></i>
            </div>
            <h3 class="supplier-card-title">B2B Wholesale Quotes (RFQ)</h3>
            <p class="supplier-card-desc">
                Receive wholesale inquiries, commercial volume requests, and private-label quote leads from overseas importers and food processors.
            </p>
        </div>
    </div>

    <!-- ELIGIBILITY & ONBOARDING STEPS -->
    <div class="supplier-steps-card">
        <div class="supplier-steps-header">
            <h2 class="supplier-steps-title">How It Works: 4 Simple Steps</h2>
        </div>

        <div class="supplier-steps-grid">
            <div class="supplier-step-item">
                <div class="supplier-step-badge badge-gold">1</div>
                <h4 class="supplier-step-title">Register Online</h4>
                <p class="supplier-step-desc">Submit your business or individual details, NIC, and bank account info.</p>
            </div>
            <div class="supplier-step-item">
                <div class="supplier-step-badge badge-gold">2</div>
                <h4 class="supplier-step-title">Document Verification</h4>
                <p class="supplier-step-desc">Our export desk reviews compliance, origin certificates, and bank account details.</p>
            </div>
            <div class="supplier-step-item">
                <div class="supplier-step-badge badge-gold">3</div>
                <h4 class="supplier-step-title">List Export Products</h4>
                <p class="supplier-step-desc">Add photos, HS codes, weights, and set your own retail and wholesale prices.</p>
            </div>
            <div class="supplier-step-item">
                <div class="supplier-step-badge badge-emerald">4</div>
                <h4 class="supplier-step-title">Dispatch &amp; Get Paid</h4>
                <p class="supplier-step-desc">Pack orders, upload courier receipt, and receive direct net payout transfers.</p>
            </div>
        </div>

        <div class="supplier-steps-action">
            <a href="<?php echo BASE_URL; ?>supplier/register.php" class="btn-supplier-apply-now">
                <span>Start Your Supplier Application Now</span>
                <span style="display:inline-block; margin-left:4px;">&rarr;</span>
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
