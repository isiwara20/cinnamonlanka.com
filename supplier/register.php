<?php
/**
 * Supplier Portal - Register / Onboarding
 * Implements SRS Supplier Registration requirements (Individual / Business, BR/NIC, Bank details)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/app.php';

// Feature gate check
if (function_exists('is_feature_become_supplier_enabled') && !is_feature_become_supplier_enabled()) {
    $pageTitle = 'Supplier Onboarding Paused - Cinnamon Lanka';
    require_once __DIR__ . '/../views/partials/header.php';
    ?>
    <div style="background:#FBF7F0; min-height:60vh; display:flex; align-items:center; justify-content:center; padding:60px 20px;">
        <div style="max-width:560px; width:100%; background:#ffffff; border:1px solid #EADBCE; border-radius:18px; padding:44px 32px; text-align:center; box-shadow:0 12px 32px rgba(30,21,16,0.06);">
            <div style="width:68px; height:68px; border-radius:50%; background:#eff6ff; color:#2563eb; display:inline-flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:20px; border:1.5px solid #bfdbfe;">
                <i class="fas fa-handshake"></i>
            </div>
            <h2 style="font-family:'Playfair Display', Georgia, serif; font-size:24px; font-weight:700; color:#1E1510; margin:0 0 12px 0;">Supplier Registration Paused</h2>
            <p style="font-size:14px; color:#6B584C; line-height:1.6; margin:0 0 28px 0;">
                New supplier applications are currently paused. If you are already an active supplier, you can still sign in to the Supplier Portal when active.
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
    require_once __DIR__ . '/../views/partials/footer.php';
    exit;
}

// Handle registration post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../controllers/SupplierAuthController.php';
    $auth = new SupplierAuthController();
    $auth->register();
    exit;
}
$pageTitle = 'Supplier Onboarding Application - Cinnamon Lanka';
require_once __DIR__ . '/../views/partials/header.php';

require_once __DIR__ . '/../helpers/sri_lanka_locations.php';
require_once __DIR__ . '/../helpers/recaptcha.php';
require_once __DIR__ . '/../helpers/sms.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';
$slDistrictsByProvince = ezymart_sl_districts_by_province();
$supplierRecaptchaCfg = ezymart_recaptcha_config();
$commRateLabel = '1';
$feeRateLabel = '2.5';
$fixedFeeSuffix = '';
try {
    $regSettlementDAL = new SettlementDAL();
    $commRateLabel = SettlementDAL::formatRateLabel($regSettlementDAL->getDefaultCommissionRate());
    $feeRateLabel = SettlementDAL::formatRateLabel($regSettlementDAL->getDefaultPaymentProcessingFeeRate());
    $fixedFeeVal = $regSettlementDAL->getDefaultPaymentProcessingFixedFee();
    $fixedFeeSuffix = $fixedFeeVal > 0 ? ' + LKR ' . number_format($fixedFeeVal, 2) : '';
} catch (\Throwable $e) {
    // Fallback gracefully to default labels
}
$appSubmitted = $_SESSION['application_submitted'] ?? null;
unset($_SESSION['application_submitted']);
$sessionVerifiedWhatsapp = preg_replace('/\D+/', '', (string)($_SESSION['supplier_verified_whatsapp'] ?? ''));
?>
<style>
    :root {
        --cl-gold: #B37812;
        --cl-gold-hover: #96600A;
        --cl-dark: #1E1510;
    }
    /* Application Success Overlay Modal - Fully Responsive across All Screens */
    .cl-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(15, 23, 42, 0.82);
        backdrop-filter: blur(6px);
        z-index: 100000;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 24px 16px;
        overflow-y: auto;
        overflow-x: hidden;
        -webkit-overflow-scrolling: touch;
        animation: clFadeIn 0.3s ease;
    }
    .cl-modal-card {
        background: #ffffff;
        border-radius: 20px;
        max-width: 620px;
        width: 100%;
        margin: auto;
        box-shadow: 0 25px 60px -10px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.1);
        overflow: hidden;
        position: relative;
        animation: clModalZoom 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes clFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes clModalZoom {
        from { opacity: 0; transform: scale(0.92) translateY(20px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .cl-modal-banner {
        background: linear-gradient(135deg, #1E1510 0%, #2A1D16 55%, #992E00 100%);
        padding: 34px 30px 28px;
        text-align: center;
        color: #ffffff;
        position: relative;
    }
    .cl-modal-logo-wrap {
        text-align: center;
        margin-bottom: 14px;
    }
    .cl-modal-white-logo {
        height: 38px;
        width: auto;
        max-width: 170px;
        object-fit: contain;
        display: inline-block;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
    }
    .cl-modal-close-btn {
        position: absolute;
        top: 14px;
        right: 16px;
        background: rgba(255,255,255,0.12);
        border: none;
        color: #ffffff;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }
    .cl-modal-close-btn:hover {
        background: rgba(255,255,255,0.25);
        transform: scale(1.05);
    }
    .cl-modal-icon-circle {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: #10b981;
        color: #ffffff;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.2);
    }
    .cl-modal-banner h2 {
        font-size: 22px;
        font-weight: 700;
        margin: 0 0 6px;
        color: #ffffff;
    }
    .cl-modal-banner p {
        font-size: 13.5px;
        color: #E2D7C8;
        margin: 0;
        line-height: 1.45;
    }
    .cl-modal-body {
        padding: 26px 30px 30px;
    }
    .cl-modal-ref-box {
        background: #FAF6EE;
        border: 1px dashed #E2D0B4;
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .cl-modal-ref-item span {
        font-size: 11px;
        color: #786b5e;
        text-transform: uppercase;
        font-weight: 600;
        display: block;
    }
    .cl-modal-ref-item strong {
        font-size: 14.5px;
        color: #1E1510;
        display: block;
    }
    .cl-workflow-pipeline {
        margin: 18px 0 22px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
    }
    .cl-pipeline-title {
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cl-pipeline-steps {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        text-align: center;
    }
    .cl-step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
    }
    .cl-step-dot {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
    }
    .cl-step-dot.done { background: #10b981; color: #fff; }
    .cl-step-dot.active { background: #f59e0b; color: #fff; box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2); }
    .cl-step-dot.pending { background: #e2e8f0; color: #94a3b8; }
    .cl-step-text {
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        line-height: 1.25;
    }
    .cl-review-notice-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        padding: 14px 16px;
        font-size: 12.5px;
        color: #1e3a8a;
        line-height: 1.5;
        display: flex;
        gap: 12px;
        margin-bottom: 24px;
        align-items: flex-start;
    }
    .cl-review-notice-box i {
        font-size: 18px;
        color: #2563eb;
        margin-top: 2px;
        flex-shrink: 0;
    }
    .cl-modal-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }
    .cl-btn-primary {
        background: #B37812;
        color: #ffffff;
        font-weight: 700;
        padding: 12px 24px;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
        font-size: 13.5px;
    }
    .cl-btn-primary:hover {
        background: #96600A;
        color: #ffffff;
    }
    .cl-btn-secondary {
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        padding: 12px 20px;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13.5px;
        border: 1px solid #cbd5e1;
    }
    .cl-btn-secondary:hover {
        background: #e2e8f0;
        color: #1e293b;
    }

    /* Modal Responsive Adjustments for Mobile & Small Screens */
    @media (max-width: 540px) {
        .cl-modal-overlay { padding: 14px 10px; }
        .cl-modal-card { border-radius: 14px; }
        .cl-modal-banner { padding: 22px 16px 18px; }
        .cl-modal-white-logo { height: 32px; max-width: 140px; }
        .cl-modal-icon-circle { width: 54px; height: 54px; font-size: 24px; margin-bottom: 12px; }
        .cl-modal-banner h2 { font-size: 19px; }
        .cl-modal-banner p { font-size: 12.5px; }
        .cl-modal-body { padding: 18px 16px 22px; }
        .cl-modal-ref-box { flex-direction: column; align-items: flex-start; gap: 10px; }
        .cl-pipeline-steps { grid-template-columns: repeat(2, 1fr); gap: 10px 8px; }
        .cl-modal-actions { flex-direction: column; width: 100%; gap: 8px; }
        .cl-modal-actions .cl-btn-primary,
        .cl-modal-actions .cl-btn-secondary { width: 100%; box-sizing: border-box; text-align: center; justify-content: center; }
    }

    .supplier-register-section {
        background: #f8fafc;
        padding: 40px 20px 60px;
        min-height: calc(100vh - 200px);
    }
    .supplier-layout-wrap {
        max-width: 1220px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 390px 1fr;
        gap: 30px;
        align-items: start;
    }
    /* Left side panel: displayed on bigger screens (>= 992px) */
    .supplier-left-panel {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 30px rgba(0,0,0,0.06);
        overflow: hidden;
        position: sticky;
        top: 90px;
        height: calc(100vh - 120px);
        max-height: 850px;
        min-height: 520px;
    }
    .supplier-img-box {
        position: relative;
        width: 100%;
        height: 100%;
        overflow: hidden;
        background: #1E1510;
    }
    .supplier-hero-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center center;
        display: block;
        transition: transform 0.4s ease;
    }
    .supplier-left-panel:hover .supplier-hero-img {
        transform: scale(1.03);
    }
    .supplier-img-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 32px 24px 24px;
        background: linear-gradient(to top, rgba(20,12,8,0.92) 0%, rgba(20,12,8,0.5) 65%, transparent 100%);
        color: #ffffff;
    }
    .supplier-img-title {
        font-size: 18px;
        font-weight: 700;
        line-height: 1.35;
        color: #ffffff;
    }
    .supplier-img-sub {
        font-size: 12.5px;
        color: #E2D7C8;
        margin-top: 6px;
        line-height: 1.5;
    }
    .register-container {
        width: 100%;
        max-width: 100%;
        margin: 0 auto;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    /* Screen Breakpoints for Supplier Registration Layout */
    @media (min-width: 1280px) {
        .supplier-layout-wrap {
            max-width: 1280px;
            grid-template-columns: 420px 1fr;
            gap: 32px;
        }
    }
    @media (min-width: 992px) and (max-width: 1279px) {
        .supplier-layout-wrap {
            grid-template-columns: 340px 1fr;
            gap: 20px;
        }
    }
    /* Smaller screens breakpoint: Hide left side image column */
    @media (max-width: 991px) {
        .supplier-layout-wrap {
            grid-template-columns: 1fr;
            max-width: 800px;
            gap: 0;
        }
        .supplier-left-panel {
            display: none !important; /* Visible on bigger screens only */
        }
    }
        .header-banner {
            background: linear-gradient(135deg, #1E1510 0%, #2A1D16 60%, #992E00 100%);
            padding: 36px 40px;
            color: #ffffff;
            text-align: center;
        }
        .header-banner img {
            height: 48px;
            margin-bottom: 14px;
        }
        .header-banner h1 {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 6px;
        }
        .header-banner p {
            font-size: 14px;
            color: #D6C8B4;
            max-width: 600px;
            margin: 0 auto;
        }
        .form-content {
            padding: 40px;
        }
        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #1E1510;
            margin-top: 24px;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title i {
            color: var(--cl-gold);
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 640px) {
            .grid-2 { grid-template-columns: 1fr; }
            .form-content { padding: 24px; }
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-label span.req {
            color: #ef4444;
        }
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
            box-sizing: border-box;
            background: #fff;
            font-family: inherit;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--cl-gold);
            box-shadow: 0 0 0 3px rgba(179,120,18,0.12);
        }
        .btn-register {
            width: 100%;
            background: var(--cl-gold);
            color: #fff;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: background 0.2s;
        }
        .btn-register:hover {
            background: var(--cl-gold-hover);
        }
        .badge-info-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            padding: 16px;
            border-radius: 8px;
            font-size: 12.5px;
            color: #64748b;
            margin-top: 10px;
            line-height: 1.5;
        }
        /* Password Input & Toggle Styles */
        .pwd-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        .pwd-input-group .form-input {
            padding-right: 44px;
        }
        .pwd-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 15px;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease;
            z-index: 2;
        }
        .pwd-toggle-btn:hover {
            color: var(--cl-gold);
        }
        .pwd-strength-wrap {
            margin-top: 8px;
        }
        .pwd-strength-bar {
            height: 4px;
            width: 100%;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 5px;
        }
        .pwd-strength-bar-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease, background-color 0.3s ease;
            border-radius: 4px;
        }
        .pwd-strength-text {
            font-size: 11.5px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .pwd-rules {
            list-style: none;
            margin: 6px 0 0;
            padding: 0;
            font-size: 11.5px;
            color: #64748b;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .pwd-rule-item {
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s ease;
        }
        .pwd-rule-item.valid {
            color: #16a34a;
            font-weight: 500;
        }
        .pwd-rule-item.invalid {
            color: #64748b;
        }
        .pwd-rule-item i {
            font-size: 11px;
            width: 12px;
            text-align: center;
        }
        .pwd-feedback {
            margin-top: 6px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }
        .pwd-feedback.match {
            color: #16a34a;
        }
        .pwd-feedback.mismatch {
            color: #dc2626;
        }
        .form-input.is-valid {
            border-color: #16a34a !important;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12) !important;
        }
        .form-input.is-invalid, .form-select.is-invalid, .form-textarea.is-invalid {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
        }
        .email-verify-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }
        .email-verify-row .form-input {
            flex: 1;
            min-width: 0;
        }
        .btn-verify-email {
            background: #1E1510;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s, opacity 0.2s;
        }
        .btn-verify-email:hover {
            background: var(--cl-gold);
        }
        .btn-verify-email:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .email-otp-box {
            margin-top: 10px;
            padding: 12px 14px;
            background: #FAF6EE;
            border: 1px dashed #D4A359;
            border-radius: 10px;
        }
        .email-otp-controls {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-top: 8px;
        }
        .email-otp-controls input {
            flex: 1;
            letter-spacing: 0.25em;
            font-weight: 700;
            text-align: center;
            font-size: 15px;
        }
        .email-verified-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 7px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #dcfce7;
            color: #15803d;
            font-size: 12px;
            font-weight: 600;
        }
        .field-inline-msg {
            margin-top: 5px;
            font-size: 12px;
            line-height: 1.4;
        }
        .field-inline-msg.error { color: #dc2626; font-weight: 500; }
        .field-inline-msg.success { color: #16a34a; font-weight: 500; }
        .field-inline-msg.info { color: #64748b; }
    </style>
<div class="supplier-register-section">
<?php if (!empty($appSubmitted) || isset($_GET['submitted'])): ?>
    <?php
    $subName = $appSubmitted['name'] ?? 'Supplier';
    $subCode = $appSubmitted['code'] ?? 'SL-SUP-PENDING';
    $subEmail = $appSubmitted['email'] ?? '';
    ?>
    <!-- Application Success & Review Process Modal Overlay -->
    <div class="cl-modal-overlay" id="clApplicationSuccessOverlay">
        <div class="cl-modal-card">
            <div class="cl-modal-banner">
                <button type="button" class="cl-modal-close-btn" onclick="closeSubmissionOverlay()" title="Close">&times;</button>
                <div class="cl-modal-logo-wrap">
                    <img src="<?php echo BASE_URL; ?>assets/images/logobottom.png" alt="Cinnamon Lanka" class="cl-modal-white-logo">
                </div>
                <div class="cl-modal-icon-circle">
                    <i class="fas fa-check"></i>
                </div>
                <h2>Application Submitted Successfully!</h2>
                <p>Thank you for applying to join Cinnamon Lanka's international export platform.</p>
            </div>

            <div class="cl-modal-body">
                <div class="cl-modal-ref-box">
                    <div class="cl-modal-ref-item">
                        <span>Application Reference</span>
                        <strong><?php echo htmlspecialchars($subCode); ?></strong>
                    </div>
                    <div class="cl-modal-ref-item">
                        <span>Store / Brand</span>
                        <strong><?php echo htmlspecialchars($subName); ?></strong>
                    </div>
                    <div class="cl-modal-ref-item">
                        <span>Account Status</span>
                        <strong style="color:#b45309;"><i class="fas fa-hourglass-half" style="margin-right:4px;"></i> Pending Admin Review</strong>
                    </div>
                </div>

                <div class="cl-workflow-pipeline">
                    <div class="cl-pipeline-title">
                        <i class="fas fa-tasks" style="color:var(--cl-gold);"></i> Application Review Pipeline
                    </div>
                    <div class="cl-pipeline-steps">
                        <div class="cl-step-item">
                            <div class="cl-step-dot done"><i class="fas fa-check"></i></div>
                            <div class="cl-step-text">Application Submitted</div>
                        </div>
                        <div class="cl-step-item">
                            <div class="cl-step-dot active"><i class="fas fa-search"></i></div>
                            <div class="cl-step-text">Document Review</div>
                        </div>
                        <div class="cl-step-item">
                            <div class="cl-step-dot pending">3</div>
                            <div class="cl-step-text">Bank Verification</div>
                        </div>
                        <div class="cl-step-item">
                            <div class="cl-step-dot pending">4</div>
                            <div class="cl-step-text">Final Approval</div>
                        </div>
                    </div>
                </div>

                <div class="cl-review-notice-box">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>What happens next?</strong><br>
                        Our Export Compliance &amp; Verification Desk is currently reviewing your business registration, identity documents, and bank details.
                        Standard verification takes <strong>1 to 2 business days</strong>. You can sign in at any time with your registered credentials to check your live application status.
                    </div>
                </div>

                <div class="cl-modal-actions">
                    <a href="<?php echo BASE_URL; ?>supplier/login.php<?php echo $subEmail ? '?email=' . urlencode($subEmail) : ''; ?>" class="cl-btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Go to Supplier Login
                    </a>
                    <a href="<?php echo BASE_URL; ?>" class="cl-btn-secondary">
                        <i class="fas fa-home"></i> Back to Marketplace
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
    function closeSubmissionOverlay() {
        var el = document.getElementById('clApplicationSuccessOverlay');
        if (el) el.style.display = 'none';
        document.body.style.overflow = '';
    }
    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('clApplicationSuccessOverlay')) {
            document.body.style.overflow = 'hidden';
        }
    });
    </script>
<?php endif; ?>
    <div class="supplier-layout-wrap">
        <!-- LEFT COLUMN: Image Panel (Visible on Bigger Screens Only) -->
        <aside class="supplier-left-panel">
            <div class="supplier-img-box">
                <img src="<?php echo BASE_URL; ?>assets/images/cinnamon-export-b2b.png" alt="Ceylon Cinnamon Export" class="supplier-hero-img" loading="lazy">
                <div class="supplier-img-overlay">
                    <div class="supplier-img-title">Take Sri Lankan Craft &amp; Harvest to the World</div>
                    <div class="supplier-img-sub">Join verified Cinnamon Lanka producers exporting premium Ceylon products to global markets.</div>
                </div>
            </div>
        </aside>

        <!-- RIGHT COLUMN: Registration Form -->
        <div class="register-container">
            <div class="header-banner">
                <h1>Sri Lankan Supplier Registration</h1>
                <p>Join Cinnamon Lanka's international multi-vendor export platform. Connect your Ceylon products with verified global buyers.</p>
            </div>

        <div class="form-content">
            <?php 
            $oldData = $_SESSION['form_data'] ?? [];
            unset($_SESSION['form_data']);
            ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:12px 18px; border-radius:8px; margin-bottom:24px; font-size:13.5px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo BASE_URL; ?>supplier/register.php" enctype="multipart/form-data" id="supplierRegisterForm">
                
                <!-- SECTION 1: BUSINESS & STORE DETAILS -->
                <div class="section-title">
                    <i class="fas fa-store"></i> 1. Business & Store Information
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Store / Brand Display Name <span class="req">*</span></label>
                        <input type="text" name="store_name" class="form-input" placeholder="e.g. Ruhuna Ceylon Spices" value="<?php echo htmlspecialchars($oldData['store_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Supplier Type <span class="req">*</span></label>
                        <select name="supplier_type" class="form-select" id="supplierType" required>
                            <option value="business" <?php echo ($oldData['supplier_type'] ?? '') === 'business' ? 'selected' : ''; ?>>Registered Business / Private Limited / Partnership</option>
                            <option value="individual" <?php echo ($oldData['supplier_type'] ?? '') === 'individual' ? 'selected' : ''; ?>>Individual Entrepreneur / Artisan / Estate Owner</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Brief Business Description / Introduction</label>
                    <textarea name="business_description" class="form-textarea" rows="3" maxlength="1000" placeholder="Briefly describe your business, estate/factory background, specialties, and export capabilities..."><?php echo htmlspecialchars($oldData['business_description'] ?? ''); ?></textarea>
                </div>

                <?php
                $prefillWhatsapp = trim((string)($oldData['whatsapp_number'] ?? ''));
                $prefillWhatsappNorm = $prefillWhatsapp !== '' ? (ezymart_normalize_phone($prefillWhatsapp) ?? '') : '';
                $isWhatsappPreVerified = ($sessionVerifiedWhatsapp !== '' && $prefillWhatsappNorm !== '' && $sessionVerifiedWhatsapp === $prefillWhatsappNorm);
                ?>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Contact Person Full Name <span class="req">*</span></label>
                        <input type="text" name="contact_person_name" class="form-input" placeholder="e.g. Priyantha Jayasuriya" value="<?php echo htmlspecialchars($oldData['contact_person_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supplierEmail">Email Address (Login Username) <span class="req">*</span></label>
                        <input type="email" name="email" id="supplierEmail" class="form-input" placeholder="e.g. priyantha@spices.lk" value="<?php echo htmlspecialchars($oldData['email'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Phone Number (Calling) <span class="req">*</span></label>
                        <input type="text" name="phone" class="form-input" placeholder="e.g. 077 123 4567" value="<?php echo htmlspecialchars($oldData['phone'] ?? ''); ?>" required>
                        <span style="font-size:11px; color:#64748b; display:block; margin-top:4px;">Local numbers like 077 123 4567 accepted (+94 is not required).</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supplierWhatsapp">WhatsApp Number (Verification &amp; Alerts) <span class="req">*</span></label>
                        <div class="email-verify-row">
                            <input type="text" name="whatsapp_number" id="supplierWhatsapp" class="form-input<?php echo $isWhatsappPreVerified ? ' is-valid' : ''; ?>" placeholder="e.g. 077 123 4567" value="<?php echo htmlspecialchars($oldData['whatsapp_number'] ?? ''); ?>" <?php echo $isWhatsappPreVerified ? 'readonly' : ''; ?> required>
                            <button type="button" class="btn-verify-email" id="btnSendWhatsappOtp" style="<?php echo $isWhatsappPreVerified ? 'display:none;' : ''; ?>">
                                <i class="fab fa-whatsapp"></i> Verify WhatsApp
                            </button>
                            <button type="button" class="btn-verify-email" id="btnChangeVerifiedWhatsapp" style="background:#64748b; <?php echo $isWhatsappPreVerified ? '' : 'display:none;'; ?>">
                                Change
                            </button>
                        </div>
                        <span style="font-size:11px; color:#64748b; display:block; margin-top:4px;">+94 country code is optional. Enter OTP sent to your WhatsApp number.</span>
                        <div id="whatsappVerifiedBadge" class="email-verified-pill" style="<?php echo $isWhatsappPreVerified ? '' : 'display:none;'; ?>">
                            <i class="fab fa-whatsapp"></i> WhatsApp Verified
                        </div>
                        <div id="whatsappOtpBox" class="email-otp-box" style="display:none;">
                            <div style="font-size:12px; color:#78572A; font-weight:600;">
                                <i class="fas fa-key" style="color:var(--cl-gold); margin-right:4px;"></i> Enter the 6-digit code sent to your WhatsApp
                            </div>
                            <div class="email-otp-controls">
                                <input type="text" id="whatsappOtpInput" class="form-input" maxlength="6" inputmode="numeric" placeholder="000000" autocomplete="one-time-code">
                                <button type="button" class="btn-verify-email" id="btnVerifyWhatsappOtp" style="background:var(--cl-gold); padding:10px 14px;">
                                    Confirm Code
                                </button>
                            </div>
                            <div style="margin-top:8px; display:flex; justify-content:space-between; align-items:center; font-size:11.5px;">
                                <span id="whatsappOtpStatus" style="color:#64748b;">Code valid for 10 minutes</span>
                                <button type="button" id="btnResendWhatsappOtp" style="background:none; border:none; color:var(--cl-gold); font-weight:600; cursor:pointer; padding:0; font-size:11.5px;">Resend Code</button>
                            </div>
                        </div>
                        <div id="whatsappFieldMsg" class="field-inline-msg"></div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="supplierPassword">Create Password <span class="req">*</span></label>
                        <div class="pwd-input-group">
                            <input type="password" id="supplierPassword" name="password" class="form-input" placeholder="At least 6 characters" required autocomplete="new-password">
                            <button type="button" class="pwd-toggle-btn" onclick="togglePasswordVisibility('supplierPassword', 'toggleIconPassword')" aria-label="Show or hide password" title="Show or hide password">
                                <i class="fas fa-eye" id="toggleIconPassword"></i>
                            </button>
                        </div>
                        <div class="pwd-strength-wrap" id="pwdStrengthWrap">
                            <div class="pwd-strength-bar">
                                <div class="pwd-strength-bar-fill" id="pwdStrengthBar"></div>
                            </div>
                            <div class="pwd-strength-text">
                                <span>Strength: <strong id="pwdStrengthScore" style="color:#64748b;">Enter password</strong></span>
                            </div>
                        </div>
                        <ul class="pwd-rules">
                            <li class="pwd-rule-item" id="ruleMinLength">
                                <i class="fas fa-circle-notch"></i> <span>At least 6 characters</span>
                            </li>
                            <li class="pwd-rule-item" id="ruleLettersNumbers">
                                <i class="fas fa-circle-notch"></i> <span>Mix of letters &amp; numbers</span>
                            </li>
                        </ul>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supplierConfirmPassword">Confirm Password <span class="req">*</span></label>
                        <div class="pwd-input-group">
                            <input type="password" id="supplierConfirmPassword" name="confirm_password" class="form-input" placeholder="Repeat your password" required autocomplete="new-password">
                            <button type="button" class="pwd-toggle-btn" onclick="togglePasswordVisibility('supplierConfirmPassword', 'toggleIconConfirm')" aria-label="Show or hide confirm password" title="Show or hide confirm password">
                                <i class="fas fa-eye" id="toggleIconConfirm"></i>
                            </button>
                        </div>
                        <div class="pwd-feedback" id="confirmFeedback" style="display:none;"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Business / Estate Physical Address <span class="req">*</span></label>
                    <textarea name="business_address" class="form-textarea" rows="2" placeholder="Factory, plantation, or workshop address in Sri Lanka" required><?php echo htmlspecialchars($oldData['business_address'] ?? ''); ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="supplierCity">City <span class="req">*</span></label>
                        <input type="text" name="city" id="supplierCity" class="form-input" placeholder="e.g. Batapola / Galle / Colombo" value="<?php echo htmlspecialchars($oldData['city'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supplierProvince">Province <span class="req">*</span></label>
                        <select name="province" id="supplierProvince" class="form-select" required>
                            <option value="">Select Province</option>
                            <?php
                            $oldProvince = trim((string)($oldData['province'] ?? ''));
                            $oldDistrict = trim((string)($oldData['district'] ?? ''));
                            if ($oldProvince === '' && $oldDistrict !== '') {
                                $oldProvince = ezymart_sl_find_province_for_district($oldDistrict) ?? '';
                            }
                            foreach ($slDistrictsByProvince as $provName => $distList):
                            ?>
                                <option value="<?php echo htmlspecialchars($provName); ?>" <?php echo strcasecmp($oldProvince, $provName) === 0 ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($provName); ?> Province
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supplierDistrict">District <span class="req">*</span></label>
                    <select name="district" id="supplierDistrict" class="form-select" required>
                        <option value="">Select District</option>
                        <?php
                        $districtsToShow = ($oldProvince !== '' && isset($slDistrictsByProvince[$oldProvince]))
                            ? $slDistrictsByProvince[$oldProvince]
                            : array_merge(...array_values($slDistrictsByProvince));
                        foreach ($districtsToShow as $distOption):
                        ?>
                            <option value="<?php echo htmlspecialchars($distOption); ?>" <?php echo strcasecmp($oldDistrict, $distOption) === 0 ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($distOption); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- SECTION 2: VERIFICATION & COMPLIANCE DOCUMENTS -->
                <div class="section-title">
                    <i class="fas fa-file-shield"></i> 2. Verification & Compliance Documents
                </div>
                <p style="font-size:12.5px; color:#64748b; margin-bottom:14px;">
                    In accordance with Sri Lankan export regulations and Cinnamon Lanka verification policy, suppliers must provide valid verification documents.
                </p>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="supplierNicInput">National Identity Card (NIC) / Passport No. <span class="req">*</span></label>
                        <input type="text" name="nic_number" id="supplierNicInput" class="form-input" placeholder="e.g. 198512345678 or N1234567" value="<?php echo htmlspecialchars($oldData['nic_number'] ?? ''); ?>" required>
                        <div id="nicDuplicateMsg" class="field-inline-msg"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supplierBrInput">Business Registration (BR) Number (If applicable)</label>
                        <input type="text" name="br_number" id="supplierBrInput" class="form-input" placeholder="e.g. PV-123456" value="<?php echo htmlspecialchars($oldData['br_number'] ?? ''); ?>">
                        <div id="brDuplicateMsg" class="field-inline-msg"></div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Upload NIC / Passport Document (PDF/JPG/PNG) <span class="req">*</span></label>
                        <input type="file" name="nic_document" class="form-input" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Upload Business Reg. Certificate (BR) (Optional for Individual)</label>
                        <input type="file" name="br_document" class="form-input" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>

                <!-- SECTION 3: PAYOUT BANK ACCOUNT DETAILS -->
                <div class="section-title">
                    <i class="fas fa-university"></i> 3. Sri Lankan Bank Account (For Payouts)
                </div>
                <p style="font-size:12.5px; color:#64748b; margin-bottom:14px;">
                    Marketplace net payable settlements will be transferred to this verified Sri Lankan bank account.
                </p>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Bank Name <span class="req">*</span></label>
                        <input type="text" name="bank_name" class="form-input" placeholder="e.g. Bank of Ceylon / Commercial Bank" value="<?php echo htmlspecialchars($oldData['bank_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Branch Name / Code <span class="req">*</span></label>
                        <input type="text" name="bank_branch" class="form-input" placeholder="e.g. Batapola Branch" value="<?php echo htmlspecialchars($oldData['bank_branch'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Bank Account Holder Name <span class="req">*</span></label>
                        <input type="text" name="bank_account_name" class="form-input" placeholder="Must match Business or NIC name" value="<?php echo htmlspecialchars($oldData['bank_account_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Account Number <span class="req">*</span></label>
                        <input type="text" name="bank_account_number" class="form-input" placeholder="e.g. 100200300400" value="<?php echo htmlspecialchars($oldData['bank_account_number'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:18px;">
                    <label class="form-label">Upload Bank Account Document (Passbook / Statement Verification) <span class="req">*</span></label>
                    <input type="file" name="bank_document" class="form-input" accept=".pdf,.jpg,.jpeg,.png" required>
                    <span style="font-size:11.5px; color:#64748b; margin-top:4px; display:block;">
                        Please upload a clear scan or photo (PDF, JPG, or PNG) of your bank passbook first page or bank account statement confirming the account holder name and account number.
                    </span>
                </div>

                <div class="badge-info-box">
                    <i class="fas fa-info-circle" style="color:var(--cl-gold); margin-right:6px;"></i>
                    <strong>Transparent Financial Terms:</strong>
                    Standard marketplace commission is <?php echo $commRateLabel; ?>%. A payment processing fee (<?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?>) applies per transaction.
                    Orders remain in <em>Pending</em> status until the supplier uploads an official courier waybill/receipt.
                    Net payout statements are generated and settled to your verified bank account.
                </div>

                <?php echo ezymart_recaptcha_widget_html($supplierRecaptchaCfg, 'supplierRecaptchaContainer', '0 0 18px 0'); ?>

                <button type="submit" class="btn-register" id="btnSubmitSupplier">
                    <i class="fas fa-paper-plane" style="margin-right:8px;"></i> Submit Supplier Application
                </button>
            </form>

            <div style="margin-top:24px; text-align:center; font-size:13.5px;">
                Already have an approved supplier account? 
                <a href="<?php echo BASE_URL; ?>supplier/login.php" style="color:var(--cl-gold); font-weight:600; text-decoration:none;">Log In Here</a>
            </div>
        </div>
    </div>
    </div>
</div>

    <script>
    function togglePasswordVisibility(inputId, iconId) {
        var input = document.getElementById(inputId);
        var icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    function checkPasswordStrength(password) {
        var score = 0;
        if (password.length >= 6) score += 1;
        if (password.length >= 8) score += 1;
        if (/[a-zA-Z]/.test(password) && /[0-9]/.test(password)) score += 1;
        if (/[^a-zA-Z0-9]/.test(password)) score += 1;
        return score;
    }

    function updatePasswordValidation() {
        var pwdInput = document.getElementById('supplierPassword');
        var confirmInput = document.getElementById('supplierConfirmPassword');
        var strengthBar = document.getElementById('pwdStrengthBar');
        var strengthScore = document.getElementById('pwdStrengthScore');
        var ruleMinLength = document.getElementById('ruleMinLength');
        var ruleLettersNumbers = document.getElementById('ruleLettersNumbers');
        var confirmFeedback = document.getElementById('confirmFeedback');

        if (!pwdInput || !confirmInput) return;

        var pwd = pwdInput.value;
        var confirm = confirmInput.value;

        // Rule: Min 6 characters
        if (pwd.length >= 6) {
            ruleMinLength.className = 'pwd-rule-item valid';
            ruleMinLength.querySelector('i').className = 'fas fa-check-circle';
        } else {
            ruleMinLength.className = 'pwd-rule-item invalid';
            ruleMinLength.querySelector('i').className = 'fas fa-circle-notch';
        }

        // Rule: Letters and Numbers
        var hasLetters = /[a-zA-Z]/.test(pwd);
        var hasNumbers = /[0-9]/.test(pwd);
        if (hasLetters && hasNumbers) {
            ruleLettersNumbers.className = 'pwd-rule-item valid';
            ruleLettersNumbers.querySelector('i').className = 'fas fa-check-circle';
        } else {
            ruleLettersNumbers.className = 'pwd-rule-item invalid';
            ruleLettersNumbers.querySelector('i').className = 'fas fa-circle-notch';
        }

        // Strength Bar
        if (pwd.length === 0) {
            strengthBar.style.width = '0%';
            strengthBar.style.backgroundColor = '#e2e8f0';
            strengthScore.textContent = 'Enter password';
            strengthScore.style.color = '#64748b';
            pwdInput.classList.remove('is-valid', 'is-invalid');
        } else if (pwd.length < 6) {
            strengthBar.style.width = '25%';
            strengthBar.style.backgroundColor = '#ef4444';
            strengthScore.textContent = 'Too Short (min 6)';
            strengthScore.style.color = '#ef4444';
            pwdInput.classList.add('is-invalid');
            pwdInput.classList.remove('is-valid');
        } else {
            var score = checkPasswordStrength(pwd);
            if (score <= 2) {
                strengthBar.style.width = '50%';
                strengthBar.style.backgroundColor = '#f59e0b';
                strengthScore.textContent = 'Moderate';
                strengthScore.style.color = '#f59e0b';
            } else if (score === 3) {
                strengthBar.style.width = '75%';
                strengthBar.style.backgroundColor = '#10b981';
                strengthScore.textContent = 'Good';
                strengthScore.style.color = '#10b981';
            } else {
                strengthBar.style.width = '100%';
                strengthBar.style.backgroundColor = '#059669';
                strengthScore.textContent = 'Strong';
                strengthScore.style.color = '#059669';
            }
            pwdInput.classList.remove('is-invalid');
            pwdInput.classList.add('is-valid');
        }

        // Confirm Password Match Check
        if (confirm.length === 0) {
            confirmFeedback.style.display = 'none';
            confirmFeedback.innerHTML = '';
            confirmInput.classList.remove('is-valid', 'is-invalid');
        } else if (pwd === confirm) {
            confirmFeedback.style.display = 'flex';
            confirmFeedback.className = 'pwd-feedback match';
            confirmFeedback.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
            confirmInput.classList.add('is-valid');
            confirmInput.classList.remove('is-invalid');
        } else {
            confirmFeedback.style.display = 'flex';
            confirmFeedback.className = 'pwd-feedback mismatch';
            confirmFeedback.innerHTML = '<i class="fas fa-times-circle"></i> Passwords do not match';
            confirmInput.classList.add('is-invalid');
            confirmInput.classList.remove('is-valid');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        var pwdInput = document.getElementById('supplierPassword');
        var confirmInput = document.getElementById('supplierConfirmPassword');
        var form = document.getElementById('supplierRegisterForm');
        var authEndpoint = '<?php echo BASE_URL; ?>controllers/SupplierAuthController.php';

        // Province <-> District cascade
        var slProvinceMap = <?php echo json_encode($slDistrictsByProvince, JSON_UNESCAPED_UNICODE); ?>;
        var provSelect = document.getElementById('supplierProvince');
        var distSelect = document.getElementById('supplierDistrict');

        function findProvinceForDistrict(dist) {
            for (var p in slProvinceMap) {
                if (Object.prototype.hasOwnProperty.call(slProvinceMap, p)) {
                    if (slProvinceMap[p].indexOf(dist) !== -1) return p;
                }
            }
            return '';
        }

        function populateDistrictOptions(prov, selectedDist) {
            if (!distSelect) return;
            var list = (prov && slProvinceMap[prov]) ? slProvinceMap[prov] : [].concat.apply([], Object.keys(slProvinceMap).map(function(k) { return slProvinceMap[k]; }));
            distSelect.innerHTML = '<option value="">Select District</option>';
            list.forEach(function(d) {
                var opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                if (selectedDist && d.toLowerCase() === selectedDist.toLowerCase()) {
                    opt.selected = true;
                }
                distSelect.appendChild(opt);
            });
        }

        if (provSelect && distSelect) {
            provSelect.addEventListener('change', function() {
                var currentDist = distSelect.value;
                populateDistrictOptions(this.value, currentDist);
            });
            distSelect.addEventListener('change', function() {
                if (this.value && !provSelect.value) {
                    var matchedProv = findProvinceForDistrict(this.value);
                    if (matchedProv) {
                        provSelect.value = matchedProv;
                    }
                }
            });
        }

        // WhatsApp OTP verification flow
        var waInput = document.getElementById('supplierWhatsapp');
        var btnSendWaOtp = document.getElementById('btnSendWhatsappOtp');
        var btnChangeWa = document.getElementById('btnChangeVerifiedWhatsapp');
        var btnVerifyWaOtp = document.getElementById('btnVerifyWhatsappOtp');
        var btnResendWaOtp = document.getElementById('btnResendWhatsappOtp');
        var waOtpBox = document.getElementById('whatsappOtpBox');
        var waOtpInput = document.getElementById('whatsappOtpInput');
        var waVerifiedBadge = document.getElementById('whatsappVerifiedBadge');
        var waMsg = document.getElementById('whatsappFieldMsg');
        var waOtpStatus = document.getElementById('whatsappOtpStatus');
        var isWhatsappVerified = <?php echo $isWhatsappPreVerified ? 'true' : 'false'; ?>;
        var verifiedWhatsappVal = <?php echo $isWhatsappPreVerified ? json_encode($sessionVerifiedWhatsapp) : '""'; ?>;
        var resendCooldown = 0;
        var resendTimer = null;

        function normalizeWhatsappDigits(raw) {
            var digits = String(raw || '').replace(/\D+/g, '');
            if (!digits) return '';
            if (digits.indexOf('00') === 0) digits = digits.slice(2);
            if (digits.indexOf('0') === 0) digits = '94' + digits.slice(1);
            if (digits.indexOf('94') !== 0 && digits.length === 9) digits = '94' + digits;
            return digits;
        }

        function setWhatsappFeedback(text, type) {
            if (!waMsg) return;
            waMsg.textContent = text || '';
            waMsg.className = 'field-inline-msg' + (type ? ' ' + type : '');
        }

        function startResendCooldown(seconds) {
            if (!btnResendWaOtp) return;
            resendCooldown = seconds;
            if (resendTimer) clearInterval(resendTimer);
            btnResendWaOtp.disabled = true;
            btnResendWaOtp.style.opacity = '0.5';
            btnResendWaOtp.textContent = 'Resend in ' + resendCooldown + 's';
            resendTimer = setInterval(function() {
                resendCooldown -= 1;
                if (resendCooldown <= 0) {
                    clearInterval(resendTimer);
                    resendTimer = null;
                    btnResendWaOtp.disabled = false;
                    btnResendWaOtp.style.opacity = '1';
                    btnResendWaOtp.textContent = 'Resend Code';
                } else {
                    btnResendWaOtp.textContent = 'Resend in ' + resendCooldown + 's';
                }
            }, 1000);
        }

        function requestWhatsappOtp() {
            var rawVal = waInput ? waInput.value.trim() : '';
            var norm = normalizeWhatsappDigits(rawVal);
            if (!norm || norm.length < 10 || norm.length > 15) {
                setWhatsappFeedback('Please enter a valid WhatsApp mobile number first (e.g. 077 123 4567).', 'error');
                if (waInput) waInput.focus();
                return;
            }
            if (btnSendWaOtp) {
                btnSendWaOtp.disabled = true;
                btnSendWaOtp.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            }
            setWhatsappFeedback('Sending WhatsApp verification code...', 'info');

            var body = new URLSearchParams();
            body.append('action', 'send_whatsapp_otp');
            body.append('whatsapp_number', rawVal);

            fetch(authEndpoint + '?action=send_whatsapp_otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString(),
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    setWhatsappFeedback(data.message, 'success');
                    if (waOtpBox) waOtpBox.style.display = 'block';
                    if (waOtpInput) { waOtpInput.value = ''; waOtpInput.focus(); }
                    startResendCooldown(30);
                } else {
                    setWhatsappFeedback(data.message || 'Could not send WhatsApp verification code.', 'error');
                }
            })
            .catch(function() {
                setWhatsappFeedback('Network error while sending WhatsApp code. Please try again.', 'error');
            })
            .finally(function() {
                if (btnSendWaOtp) {
                    btnSendWaOtp.disabled = false;
                    btnSendWaOtp.innerHTML = '<i class="fab fa-whatsapp"></i> Verify WhatsApp';
                }
            });
        }

        if (btnSendWaOtp) btnSendWaOtp.addEventListener('click', requestWhatsappOtp);
        if (btnResendWaOtp) btnResendWaOtp.addEventListener('click', requestWhatsappOtp);

        if (btnVerifyWaOtp) {
            btnVerifyWaOtp.addEventListener('click', function() {
                var rawVal = waInput ? waInput.value.trim() : '';
                var codeVal = waOtpInput ? waOtpInput.value.replace(/\D+/g, '') : '';
                if (codeVal.length !== 6) {
                    setWhatsappFeedback('Please enter the 6-digit verification code from WhatsApp.', 'error');
                    if (waOtpInput) waOtpInput.focus();
                    return;
                }
                btnVerifyWaOtp.disabled = true;
                btnVerifyWaOtp.textContent = 'Checking...';

                var body = new URLSearchParams();
                body.append('action', 'verify_whatsapp_otp');
                body.append('whatsapp_number', rawVal);
                body.append('code', codeVal);

                fetch(authEndpoint + '?action=verify_whatsapp_otp', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                    credentials: 'same-origin'
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        isWhatsappVerified = true;
                        verifiedWhatsappVal = data.whatsapp_number || normalizeWhatsappDigits(rawVal);
                        if (waOtpBox) waOtpBox.style.display = 'none';
                        if (btnSendWaOtp) btnSendWaOtp.style.display = 'none';
                        if (btnChangeWa) btnChangeWa.style.display = 'inline-flex';
                        if (waVerifiedBadge) waVerifiedBadge.style.display = 'inline-flex';
                        if (waInput) {
                            waInput.readOnly = true;
                            waInput.classList.add('is-valid');
                            waInput.classList.remove('is-invalid');
                        }
                        setWhatsappFeedback('', '');
                    } else {
                        setWhatsappFeedback(data.message || 'Verification failed.', 'error');
                        if (waOtpStatus) waOtpStatus.textContent = data.message || 'Invalid code';
                    }
                })
                .catch(function() {
                    setWhatsappFeedback('Network error verifying code. Please try again.', 'error');
                })
                .finally(function() {
                    btnVerifyWaOtp.disabled = false;
                    btnVerifyWaOtp.textContent = 'Confirm Code';
                });
            });
        }

        if (btnChangeWa) {
            btnChangeWa.addEventListener('click', function() {
                isWhatsappVerified = false;
                verifiedWhatsappVal = '';
                if (waInput) {
                    waInput.readOnly = false;
                    waInput.classList.remove('is-valid');
                    waInput.focus();
                }
                if (waVerifiedBadge) waVerifiedBadge.style.display = 'none';
                if (btnChangeWa) btnChangeWa.style.display = 'none';
                if (btnSendWaOtp) btnSendWaOtp.style.display = 'inline-flex';
                setWhatsappFeedback('Enter your new WhatsApp number and click Verify WhatsApp.', 'info');
            });
        }

        if (waInput) {
            waInput.addEventListener('input', function() {
                var norm = normalizeWhatsappDigits(this.value);
                if (isWhatsappVerified && norm !== verifiedWhatsappVal) {
                    isWhatsappVerified = false;
                    verifiedWhatsappVal = '';
                    if (waVerifiedBadge) waVerifiedBadge.style.display = 'none';
                    if (btnSendWaOtp) btnSendWaOtp.style.display = 'inline-flex';
                    if (btnChangeWa) btnChangeWa.style.display = 'none';
                    this.classList.remove('is-valid');
                }
            });
        }

        // Instant duplicate check on NIC / Passport and BR Number
        var nicInput = document.getElementById('supplierNicInput');
        var brInput = document.getElementById('supplierBrInput');
        var nicMsg = document.getElementById('nicDuplicateMsg');
        var brMsg = document.getElementById('brDuplicateMsg');
        var hasDuplicateIdentity = { nic: false, br: false };

        function checkDuplicateField(fieldKey, inputEl, msgEl) {
            if (!inputEl || !msgEl) return;
            var val = inputEl.value.trim();
            if (!val) {
                hasDuplicateIdentity[fieldKey] = false;
                inputEl.classList.remove('is-invalid');
                msgEl.textContent = '';
                msgEl.className = 'field-inline-msg';
                return;
            }
            var body = new URLSearchParams();
            body.append('action', 'check_identity');
            body.append('field', fieldKey);
            body.append('value', val);

            fetch(authEndpoint + '?action=check_identity', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString(),
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.duplicate) {
                    hasDuplicateIdentity[fieldKey] = true;
                    inputEl.classList.add('is-invalid');
                    msgEl.textContent = data.message;
                    msgEl.className = 'field-inline-msg error';
                } else {
                    hasDuplicateIdentity[fieldKey] = false;
                    inputEl.classList.remove('is-invalid');
                    msgEl.textContent = '';
                    msgEl.className = 'field-inline-msg';
                }
            })
            .catch(function() {});
        }

        if (nicInput) {
            nicInput.addEventListener('blur', function() { checkDuplicateField('nic', nicInput, nicMsg); });
            nicInput.addEventListener('input', function() { hasDuplicateIdentity.nic = false; nicInput.classList.remove('is-invalid'); if (nicMsg) nicMsg.textContent = ''; });
        }
        if (brInput) {
            brInput.addEventListener('blur', function() { checkDuplicateField('br', brInput, brMsg); });
            brInput.addEventListener('input', function() { hasDuplicateIdentity.br = false; brInput.classList.remove('is-invalid'); if (brMsg) brMsg.textContent = ''; });
        }

        if (pwdInput) {
            pwdInput.addEventListener('input', updatePasswordValidation);
        }
        if (confirmInput) {
            confirmInput.addEventListener('input', updatePasswordValidation);
        }

        if (form) {
            // Client-side file size & extension pre-check
            var fileInputs = form.querySelectorAll('input[type="file"]');
            fileInputs.forEach(function(inp) {
                inp.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        var f = this.files[0];
                        var maxBytes = 8 * 1024 * 1024; // 8MB limit
                        if (f.size > maxBytes) {
                            var sizeMb = (f.size / (1024 * 1024)).toFixed(1);
                            alert("Selected file '" + f.name + "' is " + sizeMb + "MB, which exceeds the 8MB limit. Please compress your document or choose a smaller file.");
                            this.value = '';
                            return;
                        }
                        var ext = f.name.split('.').pop().toLowerCase();
                        var allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
                        if (!allowed.includes(ext)) {
                            alert("Invalid document format for '" + f.name + "'. Only PDF, JPG, PNG, and WebP files are accepted.");
                            this.value = '';
                            return;
                        }
                    }
                });
            });

            form.addEventListener('submit', function(e) {
                var currentWa = waInput ? normalizeWhatsappDigits(waInput.value) : '';
                if (!isWhatsappVerified || !currentWa || currentWa !== verifiedWhatsappVal) {
                    e.preventDefault();
                    setWhatsappFeedback('Please verify your WhatsApp number using the 6-digit code before submitting.', 'error');
                    if (waInput) {
                        waInput.classList.add('is-invalid');
                        waInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        waInput.focus();
                    }
                    return false;
                }

                if (hasDuplicateIdentity.nic) {
                    e.preventDefault();
                    alert('A supplier account with this NIC / Passport Number already exists in our system.');
                    if (nicInput) nicInput.focus();
                    return false;
                }

                if (hasDuplicateIdentity.br) {
                    e.preventDefault();
                    alert('A supplier account with this Business Registration (BR) Number already exists in our system.');
                    if (brInput) brInput.focus();
                    return false;
                }

                var pwd = pwdInput ? pwdInput.value : '';
                var confirm = confirmInput ? confirmInput.value : '';

                if (pwd.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long.');
                    pwdInput.focus();
                    return false;
                }

                if (pwd !== confirm) {
                    e.preventDefault();
                    alert('Passwords do not match. Please verify your confirm password.');
                    confirmInput.focus();
                    return false;
                }

                var supplierRecaptchaEnabled = <?php echo !empty($supplierRecaptchaCfg['enabled']) ? 'true' : 'false'; ?>;
                if (supplierRecaptchaEnabled) {
                    var recaptchaToken = '';
                    if (typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.getResponse === 'function') {
                        recaptchaToken = window.clRenderSupplierRecaptchaWidgetId !== null
                            ? window.grecaptcha.getResponse(window.clRenderSupplierRecaptchaWidgetId)
                            : window.grecaptcha.getResponse();
                    }
                    if (!recaptchaToken) {
                        e.preventDefault();
                        alert('Please complete the Google reCAPTCHA verification checkbox before submitting your application.');
                        return false;
                    }
                }

                var btn = document.getElementById('btnSubmitSupplier');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i> Uploading Documents & Submitting... Please wait';
                    btn.style.opacity = '0.75';
                }
            });
        }
    });
    </script>
    <?php echo ezymart_recaptcha_script_html($supplierRecaptchaCfg, 'supplierRecaptchaContainer', 'clRenderSupplierRecaptcha'); ?>
<?php require_once __DIR__ . '/../views/partials/footer.php'; ?>
