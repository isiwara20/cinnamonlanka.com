<?php
$currentPage = 'site-settings';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../helpers/store.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$settingsDAL = new SiteSettingsDAL();
$adminName = $_SESSION['user_name'] ?? 'Admin';
$flash = admin_flash_consume();
$message = $flash['message'];
$messageType = $flash['type'];

// Handle test email action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_test_email') {
    $testTo = trim($_POST['test_email'] ?? '');
    if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
        admin_redirect_after_post('admin/site-settings.php', 'error', 'Invalid email address for test.');
    }
    require_once __DIR__ . '/../helpers/email.php';
    $subject = 'SMTP Email Verification - ' . lumak_email_brand_name();
    $body = '<div style="font-family:sans-serif; padding:20px; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0;">'
          . '<h2 style="color:#0d1137; margin-top:0;">SMTP Configuration Confirmed</h2>'
          . '<p style="color:#334155; font-size:14px; line-height:1.6;">This test email confirms that your outgoing SMTP server credentials are valid and working properly for Cinnamon Lanka Administrator 2FA and customer notifications.</p>'
          . '<p style="font-size:12px; color:#64748b; margin-bottom:0;">Dispatched on ' . date('Y-m-d H:i:s') . ' via PHPMailer.</p>'
          . '</div>';
    $ok = lumak_send_html_mail($testTo, 'Administrator', $subject, $body);
    if ($ok) {
        admin_redirect_after_post('admin/site-settings.php', 'success', 'Test email dispatched successfully to ' . $testTo . '!');
    } else {
        admin_redirect_after_post('admin/site-settings.php', 'error', 'Failed to send test email. Please check your SMTP host, port, username, password, and encryption.');
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settingsDAL->set('low_stock_email', trim($_POST['low_stock_email'] ?? ''));
    $settingsDAL->set('low_stock_threshold', trim($_POST['low_stock_threshold'] ?? '5'));
    $settingsDAL->set('order_notification_email', trim($_POST['order_notification_email'] ?? ''));

    // SMTP Email Server Configuration (SRS 2FA & Notifications)
    if (isset($_POST['smtp_host'])) $settingsDAL->set('smtp_host', trim($_POST['smtp_host']));
    if (isset($_POST['smtp_port'])) $settingsDAL->set('smtp_port', trim($_POST['smtp_port']));
    if (isset($_POST['smtp_username'])) $settingsDAL->set('smtp_username', trim($_POST['smtp_username']));
    if (isset($_POST['smtp_password'])) {
        $smtpPass = trim($_POST['smtp_password']);
        if ($smtpPass !== '' && strpos($smtpPass, '••••') === false) {
            $settingsDAL->set('smtp_password', $smtpPass);
        }
    }
    if (isset($_POST['smtp_encryption'])) $settingsDAL->set('smtp_encryption', trim($_POST['smtp_encryption']));
    if (isset($_POST['smtp_from_email'])) $settingsDAL->set('smtp_from_email', trim($_POST['smtp_from_email']));
    if (isset($_POST['smtp_from_name'])) $settingsDAL->set('smtp_from_name', trim($_POST['smtp_from_name']));
    $settingsDAL->set('store_name', trim($_POST['store_name'] ?? 'Cinnamon Lanka'));
    $settingsDAL->set('store_tagline', trim($_POST['store_tagline'] ?? ''));
    $settingsDAL->set('store_phone', trim($_POST['store_phone'] ?? ''));
    $settingsDAL->set('store_phone_2', trim($_POST['store_phone_2'] ?? ''));
    $settingsDAL->set('store_email', trim($_POST['store_email'] ?? ''));
    $settingsDAL->set('store_address', trim($_POST['store_address'] ?? ''));
    $settingsDAL->set('store_map_url', trim($_POST['store_map_url'] ?? ''));
    $settingsDAL->set('store_map_lat', trim($_POST['store_map_lat'] ?? ''));
    $settingsDAL->set('store_map_lng', trim($_POST['store_map_lng'] ?? ''));
    $settingsDAL->set('store_map_zoom', trim($_POST['store_map_zoom'] ?? '16'));
    $settingsDAL->set('whatsapp_number', trim($_POST['whatsapp_number'] ?? ''));
    $settingsDAL->set('social_facebook_url', trim($_POST['social_facebook_url'] ?? ''));
    $settingsDAL->set('social_instagram_url', trim($_POST['social_instagram_url'] ?? ''));
    $settingsDAL->set('social_tiktok_url', trim($_POST['social_tiktok_url'] ?? ''));
    $settingsDAL->set('social_youtube_url', trim($_POST['social_youtube_url'] ?? ''));
    $settingsDAL->set('social_twitter_url', trim($_POST['social_twitter_url'] ?? ''));
    $settingsDAL->set('social_linkedin_url', trim($_POST['social_linkedin_url'] ?? ''));
    $settingsDAL->set('owner_company', trim($_POST['owner_company'] ?? ''));
    $settingsDAL->set('owner_name', trim($_POST['owner_name'] ?? ''));
    $settingsDAL->set('owner_title', trim($_POST['owner_title'] ?? 'Director'));
    $settingsDAL->set('business_reg', trim($_POST['business_reg'] ?? ''));
    $settingsDAL->set('public_site_url', trim($_POST['public_site_url'] ?? ''));

    // Marketplace Commission & Settlement Fee Settings (SRS 9.1 & 10)
    $settingsDAL->set('marketplace_commission_percent', trim($_POST['marketplace_commission_percent'] ?? '1.00'));
    $settingsDAL->set('payment_processing_fee_percent', trim($_POST['payment_processing_fee_percent'] ?? '2.50'));
    $settingsDAL->set('payment_processing_fee_fixed', trim($_POST['payment_processing_fee_fixed'] ?? '0.00'));

    if (isset($_POST['admin_button_color'])) $settingsDAL->set('admin_button_color', trim($_POST['admin_button_color']));
    if (isset($_POST['admin_sidebar_color'])) $settingsDAL->set('admin_sidebar_color', trim($_POST['admin_sidebar_color']));

    if (!empty($_FILES['owner_photo']['tmp_name'])) {
        $upload = store_handle_brand_upload('owner_photo', 'owner');
        if ($upload['ok']) {
            $settingsDAL->set('owner_photo', $upload['path']);
        } elseif (($upload['error'] ?? '') !== 'No file uploaded') {
            $message = $upload['error'];
            $messageType = 'error';
        }
    }
    if (!empty($_FILES['owner_signature']['tmp_name'])) {
        $upload = store_handle_brand_upload('owner_signature', 'signature');
        if ($upload['ok']) {
            $settingsDAL->set('owner_signature', $upload['path']);
        } elseif (($upload['error'] ?? '') !== 'No file uploaded') {
            $message = $upload['error'];
            $messageType = 'error';
        }
    }

    $settingsDAL->set('sms_enabled', isset($_POST['sms_enabled']) ? '1' : '0');
    $settingsDAL->set('sms_api_provider', 'notify_lk');
    $settingsDAL->set('sms_api_user_id', trim($_POST['sms_api_user_id'] ?? ''));
    $settingsDAL->set('sms_api_key', trim($_POST['sms_api_key'] ?? ''));
    $settingsDAL->set('sms_sender_id', trim($_POST['sms_sender_id'] ?? ''));
    $settingsDAL->set('order_notification_sms', trim($_POST['order_notification_sms'] ?? ''));
    $settingsDAL->set('low_stock_sms', trim($_POST['low_stock_sms'] ?? ''));
    $settingsDAL->set('sms_order_placed_enabled', isset($_POST['sms_order_placed_enabled']) ? '1' : '0');
    $settingsDAL->set('sms_order_status_enabled', isset($_POST['sms_order_status_enabled']) ? '1' : '0');
    $settingsDAL->set('sms_admin_new_order_enabled', isset($_POST['sms_admin_new_order_enabled']) ? '1' : '0');
    $settingsDAL->set('sms_admin_low_stock_enabled', isset($_POST['sms_admin_low_stock_enabled']) ? '1' : '0');

    $settingsDAL->set('google_analytics_enabled', isset($_POST['google_analytics_enabled']) ? '1' : '0');
    $settingsDAL->set('google_analytics_id', trim($_POST['google_analytics_id'] ?? ''));

    // Google reCAPTCHA v2 Settings (Contact Us)
    $settingsDAL->set('recaptcha_enabled', isset($_POST['recaptcha_enabled']) ? '1' : '0');
    $settingsDAL->set('recaptcha_site_key', trim($_POST['recaptcha_site_key'] ?? ''));
    if (isset($_POST['recaptcha_secret_key'])) {
        $rcSecret = trim($_POST['recaptcha_secret_key']);
        if ($rcSecret !== '' && strpos($rcSecret, '••••') === false) {
            $settingsDAL->set('recaptcha_secret_key', $rcSecret);
        }
    }

    // Social Login Settings (Google & Facebook)
    $settingsDAL->set('google_login_enabled', isset($_POST['google_login_enabled']) ? '1' : '0');
    $settingsDAL->set('google_client_id', trim($_POST['google_client_id'] ?? ''));
    if (isset($_POST['google_client_secret'])) {
        $gSecret = trim($_POST['google_client_secret']);
        if ($gSecret !== '' && strpos($gSecret, '••••') === false) {
            $settingsDAL->set('google_client_secret', $gSecret);
        }
    }

    $settingsDAL->set('facebook_login_enabled', isset($_POST['facebook_login_enabled']) ? '1' : '0');
    $settingsDAL->set('facebook_app_id', trim($_POST['facebook_app_id'] ?? ''));
    if (isset($_POST['facebook_app_secret'])) {
        $fbSecret = trim($_POST['facebook_app_secret']);
        if ($fbSecret !== '' && strpos($fbSecret, '••••') === false) {
            $settingsDAL->set('facebook_app_secret', $fbSecret);
        }
    }

    // Seasonal Animations Setting (Christmas, New Year, Vesak, Cinnamon Leaves, Diwali, etc.)
    $seasonalTheme = trim($_POST['seasonal_animation_theme'] ?? 'none');
    $seasonalIntensity = trim($_POST['seasonal_animation_intensity'] ?? 'medium');
    $settingsDAL->set('seasonal_animation_theme', $seasonalTheme);
    $settingsDAL->set('seasonal_animation_intensity', $seasonalIntensity);

    // Feature Toggles (Wholesale RFQ, Become a Supplier, Supplier Portal)
    $authPasswordInput = trim($_POST['feature_auth_password'] ?? '');

    $prevRfq = $settingsDAL->get('feature_rfq_enabled', '1');
    $newRfq = isset($_POST['feature_rfq_enabled']) ? '1' : '0';

    $prevBecomeSupplier = $settingsDAL->get('feature_become_supplier_enabled', '1');
    $newBecomeSupplier = isset($_POST['feature_become_supplier_enabled']) ? '1' : '0';

    $prevSupplierPortal = $settingsDAL->get('feature_supplier_portal_enabled', '1');
    $newSupplierPortal = isset($_POST['feature_supplier_portal_enabled']) ? '1' : '0';

    $isEnablingRfq = ($prevRfq === '0' && $newRfq === '1');
    $isEnablingBecomeSupplier = ($prevBecomeSupplier === '0' && $newBecomeSupplier === '1');
    $isEnablingSupplierPortal = ($prevSupplierPortal === '0' && $newSupplierPortal === '1');

    if ($isEnablingRfq || $isEnablingBecomeSupplier || $isEnablingSupplierPortal) {
        if (strcasecmp($authPasswordInput, 'Vindi@123') !== 0) {
            $message = 'Security Authorization Failed: Incorrect authorization password.';
            $messageType = 'error';
            if ($isEnablingRfq) $newRfq = '0';
            if ($isEnablingBecomeSupplier) $newBecomeSupplier = '0';
            if ($isEnablingSupplierPortal) $newSupplierPortal = '0';
        }
    }

    $settingsDAL->set('feature_rfq_enabled', $newRfq);
    $settingsDAL->set('feature_become_supplier_enabled', $newBecomeSupplier);
    $settingsDAL->set('feature_supplier_portal_enabled', $newSupplierPortal);
    
    if ($messageType !== 'error') {
        $message = 'Settings saved successfully!';
        $messageType = 'success';
    }
    store_settings(true);

    admin_redirect_after_post(
        'admin/site-settings.php',
        $messageType !== 'error' ? 'success' : 'error',
        $messageType !== 'error' ? 'Settings saved successfully!' : $message
    );
}

// Load current settings
$settings = $settingsDAL->getAll();
$lowStockEmail = $settings['low_stock_email'] ?? '';
$lowStockThreshold = $settings['low_stock_threshold'] ?? '5';
$storeName = $settings['store_name'] ?? 'ETRENDING.LK';
$storeTagline = $settings['store_tagline'] ?? '';
$storePhone = $settings['store_phone'] ?? '';
$storePhone2 = $settings['store_phone_2'] ?? '';
$storeEmail = $settings['store_email'] ?? '';
$storeAddress = $settings['store_address'] ?? '';
$storeMapUrl = $settings['store_map_url'] ?? '';
$storeMapLat = $settings['store_map_lat'] ?? '';
$storeMapLng = $settings['store_map_lng'] ?? '';
$storeMapZoom = $settings['store_map_zoom'] ?? '16';
$ownerCompany = $settings['owner_company'] ?? '';
$ownerName = $settings['owner_name'] ?? '';
$ownerTitle = $settings['owner_title'] ?? 'Director';
$businessReg = $settings['business_reg'] ?? '';
$publicSiteUrl = $settings['public_site_url'] ?? '';
$ownerPhotoPath = $settings['owner_photo'] ?? '';
$ownerSignaturePath = $settings['owner_signature'] ?? '';
$whatsappNumber = $settings['whatsapp_number'] ?? '';
$socialFacebookUrl = $settings['social_facebook_url'] ?? '';
$socialInstagramUrl = $settings['social_instagram_url'] ?? '';
$socialTiktokUrl = $settings['social_tiktok_url'] ?? '';
$socialYoutubeUrl = $settings['social_youtube_url'] ?? '';
$socialTwitterUrl = $settings['social_twitter_url'] ?? '';
$socialLinkedinUrl = $settings['social_linkedin_url'] ?? '';
$smsEnabled = ($settings['sms_enabled'] ?? '0') === '1';
$smsUserId = $settings['sms_api_user_id'] ?? '';
$smsApiKey = $settings['sms_api_key'] ?? '';
$smsSenderId = $settings['sms_sender_id'] ?? '';
$orderNotificationSms = $settings['order_notification_sms'] ?? '';
$lowStockSms = $settings['low_stock_sms'] ?? '';
$smsOrderPlaced = ($settings['sms_order_placed_enabled'] ?? '1') === '1';
$smsOrderStatus = ($settings['sms_order_status_enabled'] ?? '1') === '1';
$smsAdminNewOrder = ($settings['sms_admin_new_order_enabled'] ?? '1') === '1';
$smsAdminLowStock = ($settings['sms_admin_low_stock_enabled'] ?? '1') === '1';
$gaEnabled = ($settings['google_analytics_enabled'] ?? '0') === '1';
$gaMeasurementId = $settings['google_analytics_id'] ?? '';
$recaptchaEnabled = ($settings['recaptcha_enabled'] ?? '1') === '1';
$recaptchaSiteKey = $settings['recaptcha_site_key'] ?? '';
$recaptchaSecretKey = $settings['recaptcha_secret_key'] ?? '';
$adminButtonColor = $settings['admin_button_color'] ?? '#B37812';
$adminSidebarColor = $settings['admin_sidebar_color'] ?? 'linear-gradient(180deg, #992E00 0%, #B37812 100%)';
$seasonalTheme = $settings['seasonal_animation_theme'] ?? 'none';
$seasonalIntensity = $settings['seasonal_animation_intensity'] ?? 'medium';
$smtpHost = $settings['smtp_host'] ?? (defined('MAIL_HOST') ? MAIL_HOST : 'localhost');
$smtpPort = $settings['smtp_port'] ?? (defined('MAIL_PORT') ? (string)MAIL_PORT : '587');
$smtpUsername = $settings['smtp_username'] ?? (defined('MAIL_USERNAME') ? MAIL_USERNAME : '');
$smtpPassword = $settings['smtp_password'] ?? (defined('MAIL_PASSWORD') ? MAIL_PASSWORD : '');
$smtpEncryption = $settings['smtp_encryption'] ?? (defined('MAIL_ENCRYPTION') ? MAIL_ENCRYPTION : '');
$smtpFromEmail = $settings['smtp_from_email'] ?? (defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : 'info@cinnamonlanka.com');
$smtpFromName = $settings['smtp_from_name'] ?? (defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Cinnamon Lanka');
$inputStyle = "width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;";

$featureRfqEnabled = ($settings['feature_rfq_enabled'] ?? '1') === '1';
$featureBecomeSupplierEnabled = ($settings['feature_become_supplier_enabled'] ?? '1') === '1';
$featureSupplierPortalEnabled = ($settings['feature_supplier_portal_enabled'] ?? '1') === '1';

$googleLoginEnabled = ($settings['google_login_enabled'] ?? '0') === '1';
$googleClientId = $settings['google_client_id'] ?? '';
$googleClientSecret = $settings['google_client_secret'] ?? '';

$facebookLoginEnabled = ($settings['facebook_login_enabled'] ?? '0') === '1';
$facebookAppId = $settings['facebook_app_id'] ?? '';
$facebookAppSecret = $settings['facebook_app_secret'] ?? '';

$googleCallbackUrl = absolute_url('controllers/OAuthController.php?provider=google');
$facebookCallbackUrl = absolute_url('controllers/OAuthController.php?provider=facebook');

$marketplaceCommissionPercent = $settings['marketplace_commission_percent'] ?? '1.00';
$paymentProcessingFeePercent = $settings['payment_processing_fee_percent'] ?? '2.50';
$paymentProcessingFeeFixed = $settings['payment_processing_fee_fixed'] ?? '0.00';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Settings - Admin</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    /* Feature Toggle Switch Styles */
    .cl-switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 26px;
        flex-shrink: 0;
    }
    .cl-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .cl-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background-color: #cbd5e1;
        transition: 0.25s ease;
        border-radius: 34px;
    }
    .cl-slider:before {
        position: absolute;
        content: "";
        height: 20px;
        width: 20px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: 0.25s ease;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    .cl-switch input:checked + .cl-slider {
        background-color: #10b981;
    }
    .cl-switch input:checked + .cl-slider:before {
        transform: translateX(24px);
    }

    /* Password Authorization Modal */
    .feature-auth-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(15, 23, 42, 0.75);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 9999999;
        align-items: center;
        justify-content: center;
        padding: 20px;
        box-sizing: border-box;
    }
    .feature-auth-overlay.show {
        display: flex !important;
        animation: clAuthFadeIn 0.2s ease;
    }
    .feature-auth-modal {
        background: #ffffff;
        border-radius: 18px;
        max-width: 440px;
        width: 100%;
        padding: 32px 28px;
        text-align: center;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
        animation: clAuthScaleIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }
    .cl-modal-error-box {
        display: none;
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #e11d48;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 14px;
        text-align: left;
    }
    @keyframes clAuthFadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes clAuthScaleIn { from { opacity: 0; transform: scale(0.92); } to { opacity: 1; transform: scale(1); } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Site Settings</h1>
                        <p class="page-subtitle">Manage your store configuration</p>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="admin-toast <?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <!-- Store Info -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-store" style="color:#B37812;"></i> Store Information
                        </h3>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Store Name</label>
                                <input type="text" name="store_name" value="<?php echo htmlspecialchars($storeName); ?>" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Store Tagline</label>
                                <input type="text" name="store_tagline" value="<?php echo htmlspecialchars($storeTagline); ?>" placeholder="Your Trusted Online Shopping Destination" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Store Phone (Primary)</label>
                                <input type="text" name="store_phone" value="<?php echo htmlspecialchars($storePhone); ?>" placeholder="+94 77 123 4567" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Store Phone (Secondary)</label>
                                <input type="text" name="store_phone_2" value="<?php echo htmlspecialchars($storePhone2); ?>" placeholder="+94 71 123 4567" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Store Email</label>
                                <input type="email" name="store_email" value="<?php echo htmlspecialchars($storeEmail); ?>" placeholder="info@cinnamonlanka.com" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">WhatsApp Number</label>
                                <input type="text" name="whatsapp_number" value="<?php echo htmlspecialchars($whatsappNumber); ?>" placeholder="+94771234567" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom:16px;">
                            <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Store Address</label>
                            <input type="text" name="store_address" value="<?php echo htmlspecialchars($storeAddress); ?>" placeholder="123 Main St, Colombo, Sri Lanka" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            <p style="font-size:11px; color:#6b7099; margin-top:4px;">Shown in footer, contact page, and used for map if coordinates are not set.</p>
                        </div>
                        <div class="form-group" style="margin-bottom:16px;">
                            <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Public Site URL</label>
                            <input type="url" name="public_site_url" value="<?php echo htmlspecialchars($publicSiteUrl); ?>" placeholder="https://cinnamonlanka.com" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            <p style="font-size:11px; color:#6b7099; margin-top:4px;">Used in SMS and email links (leave empty to auto-detect)</p>
                        </div>
                    </div>

                    <!-- Social Media Links -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-share-alt" style="color:#B37812;"></i> Social Media Links
                        </h3>
                        <p style="font-size:12px; color:#6b7099; margin-bottom:16px; line-height:1.6;">
                            Add your profile URLs below. Only filled links appear in the <strong>footer</strong> and <strong>Contact Us</strong> page.
                            WhatsApp uses the number from Store Information above.
                        </p>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;"><i class="fab fa-facebook-f" style="color:#1877f2;"></i> Facebook</label>
                                <input type="url" name="social_facebook_url" value="<?php echo htmlspecialchars($socialFacebookUrl); ?>" placeholder="https://facebook.com/yourpage" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;"><i class="fab fa-instagram" style="color:#e6683c;"></i> Instagram</label>
                                <input type="url" name="social_instagram_url" value="<?php echo htmlspecialchars($socialInstagramUrl); ?>" placeholder="https://instagram.com/yourpage" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;"><i class="fab fa-tiktok"></i> TikTok</label>
                                <input type="url" name="social_tiktok_url" value="<?php echo htmlspecialchars($socialTiktokUrl); ?>" placeholder="https://tiktok.com/@yourpage" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;"><i class="fab fa-youtube" style="color:#ff0000;"></i> YouTube</label>
                                <input type="url" name="social_youtube_url" value="<?php echo htmlspecialchars($socialYoutubeUrl); ?>" placeholder="https://youtube.com/@yourchannel" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;"><i class="fab fa-x-twitter"></i> X (Twitter)</label>
                                <input type="url" name="social_twitter_url" value="<?php echo htmlspecialchars($socialTwitterUrl); ?>" placeholder="https://x.com/yourpage" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;"><i class="fab fa-linkedin-in" style="color:#0a66c2;"></i> LinkedIn</label>
                                <input type="url" name="social_linkedin_url" value="<?php echo htmlspecialchars($socialLinkedinUrl); ?>" placeholder="https://linkedin.com/company/yourpage" style="<?php echo $inputStyle; ?>">
                            </div>
                        </div>

                    <!-- Social Login Configuration (Google & Facebook) -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px; box-shadow:0 2px 12px rgba(0,0,0,0.03);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; flex-wrap:wrap; gap:10px;">
                            <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-shield-alt" style="color:#B37812;"></i> Social Login Configuration (Google &amp; Facebook)
                            </h3>
                            <div style="display:flex; gap:8px;">
                                <span style="font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; background:<?php echo ($googleLoginEnabled && !empty($googleClientId)) ? '#ecfdf5' : '#f1f5f9'; ?>; color:<?php echo ($googleLoginEnabled && !empty($googleClientId)) ? '#15803d' : '#64748b'; ?>;">
                                    Google: <?php echo ($googleLoginEnabled && !empty($googleClientId)) ? 'Active' : 'Disabled'; ?>
                                </span>
                                <span style="font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; background:<?php echo ($facebookLoginEnabled && !empty($facebookAppId)) ? '#ecfdf5' : '#f1f5f9'; ?>; color:<?php echo ($facebookLoginEnabled && !empty($facebookAppId)) ? '#15803d' : '#64748b'; ?>;">
                                    Facebook: <?php echo ($facebookLoginEnabled && !empty($facebookAppId)) ? 'Active' : 'Disabled'; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                        <p style="font-size:12px; color:#6b7099; margin-bottom:20px; line-height:1.6;">
                            Allow customers to seamlessly sign in and create an account with one click using their Google or Facebook accounts.
                            Configure your API keys below and copy the Authorized Redirect URIs into your developer consoles.
                        </p>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                            <!-- Google OAuth Box -->
                            <div style="border:1.5px solid <?php echo $googleLoginEnabled ? '#bfdbfe' : '#e2e8f0'; ?>; border-radius:12px; padding:20px; background:<?php echo $googleLoginEnabled ? '#fafcff' : '#f8fafc'; ?>;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <div style="width:36px; height:36px; border-radius:8px; background:#fff; border:1px solid #e2e8f0; display:flex; align-items:center; justify-content:center; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                                            <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/></svg>
                                        </div>
                                        <div>
                                            <strong style="font-size:13.5px; color:#1e293b; display:block;">Google Sign-In</strong>
                                            <span style="font-size:11px; color:#64748b;">OAuth 2.0 Client</span>
                                        </div>
                                    </div>
                                    <label class="cl-switch">
                                        <input type="checkbox" name="google_login_enabled" value="1" <?php echo $googleLoginEnabled ? 'checked' : ''; ?>>
                                        <span class="cl-slider"></span>
                                    </label>
                                </div>

                                <div class="form-group" style="margin-bottom:14px;">
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Google Client ID</label>
                                    <input type="text" name="google_client_id" value="<?php echo htmlspecialchars($googleClientId); ?>" placeholder="e.g. 123456789-xxxx.apps.googleusercontent.com" style="<?php echo $inputStyle; ?>">
                                </div>

                                <div class="form-group" style="margin-bottom:14px;">
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Google Client Secret</label>
                                    <div style="position:relative;">
                                        <input type="password" id="googleSecretInput" name="google_client_secret" value="<?php echo htmlspecialchars($googleClientSecret ? '••••••••••••••••' : ''); ?>" placeholder="GOCSPX-xxxx" style="<?php echo $inputStyle; ?> padding-right:40px;">
                                        <button type="button" onclick="toggleSecretVisibility('googleSecretInput', this)" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#64748b; cursor:pointer; font-size:14px; padding:4px;">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <p style="font-size:11px; color:#64748b; margin-top:4px;">Leave dots unchanged to keep existing secret.</p>
                                </div>

                                <div class="form-group" style="margin-bottom:14px;">
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Authorized Redirect URI</label>
                                    <div style="display:flex; gap:6px;">
                                        <input type="text" id="googleRedirectUriField" value="<?php echo htmlspecialchars($googleCallbackUrl); ?>" readonly style="<?php echo $inputStyle; ?> background:#f1f5f9; color:#475569; font-size:11.5px; cursor:default;">
                                        <button type="button" onclick="copyToClipboard('googleRedirectUriField', this)" style="background:#1e293b; color:#fff; border:none; padding:0 14px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; flex-shrink:0;">
                                            <i class="fas fa-copy"></i> Copy
                                        </button>
                                    </div>
                                    <p style="font-size:11px; color:#64748b; margin-top:5px; line-height:1.4;">
                                        Paste into Google Cloud Console &rarr; <strong>Authorized redirect URIs</strong>.
                                    </p>
                                </div>

                                <details style="font-size:11.5px; color:#475569; background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; margin-top:12px;">
                                    <summary style="font-weight:600; cursor:pointer; color:#B37812;"><i class="fas fa-info-circle"></i> Setup Instructions for Google</summary>
                                    <ol style="margin:8px 0 0 18px; padding:0; line-height:1.6;">
                                        <li>Go to <a href="https://console.cloud.google.com/" target="_blank" style="color:#2563eb;">Google Cloud Console</a>.</li>
                                        <li>Create a project &rarr; <strong>APIs &amp; Services</strong> &rarr; <strong>Credentials</strong>.</li>
                                        <li>Click <strong>Create Credentials</strong> &rarr; <strong>OAuth client ID</strong> &rarr; Select <strong>Web application</strong>.</li>
                                        <li>Under <strong>Authorized redirect URIs</strong>, paste the exact URL copied above.</li>
                                        <li>Copy your Client ID and Client Secret, paste them here, and save!</li>
                                    </ol>
                                </details>
                            </div>

                            <!-- Facebook OAuth Box -->
                            <div style="border:1.5px solid <?php echo $facebookLoginEnabled ? '#bfdbfe' : '#e2e8f0'; ?>; border-radius:12px; padding:20px; background:<?php echo $facebookLoginEnabled ? '#fafcff' : '#f8fafc'; ?>;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <div style="width:36px; height:36px; border-radius:8px; background:#1877F2; display:flex; align-items:center; justify-content:center; box-shadow:0 1px 3px rgba(24,119,242,0.3);">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#ffffff"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                        </div>
                                        <div>
                                            <strong style="font-size:13.5px; color:#1e293b; display:block;">Facebook Login</strong>
                                            <span style="font-size:11px; color:#64748b;">Meta for Developers</span>
                                        </div>
                                    </div>
                                    <label class="cl-switch">
                                        <input type="checkbox" name="facebook_login_enabled" value="1" <?php echo $facebookLoginEnabled ? 'checked' : ''; ?>>
                                        <span class="cl-slider"></span>
                                    </label>
                                </div>

                                <div class="form-group" style="margin-bottom:14px;">
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Facebook App ID</label>
                                    <input type="text" name="facebook_app_id" value="<?php echo htmlspecialchars($facebookAppId); ?>" placeholder="e.g. 123456789012345" style="<?php echo $inputStyle; ?>">
                                </div>

                                <div class="form-group" style="margin-bottom:14px;">
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Facebook App Secret</label>
                                    <div style="position:relative;">
                                        <input type="password" id="facebookSecretInput" name="facebook_app_secret" value="<?php echo htmlspecialchars($facebookAppSecret ? '••••••••••••••••' : ''); ?>" placeholder="e.g. 4a5b6c7d8e9f..." style="<?php echo $inputStyle; ?> padding-right:40px;">
                                        <button type="button" onclick="toggleSecretVisibility('facebookSecretInput', this)" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#64748b; cursor:pointer; font-size:14px; padding:4px;">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <p style="font-size:11px; color:#64748b; margin-top:4px;">Leave dots unchanged to keep existing secret.</p>
                                </div>

                                <div class="form-group" style="margin-bottom:14px;">
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Valid OAuth Redirect URI</label>
                                    <div style="display:flex; gap:6px;">
                                        <input type="text" id="facebookRedirectUriField" value="<?php echo htmlspecialchars($facebookCallbackUrl); ?>" readonly style="<?php echo $inputStyle; ?> background:#f1f5f9; color:#475569; font-size:11.5px; cursor:default;">
                                        <button type="button" onclick="copyToClipboard('facebookRedirectUriField', this)" style="background:#1e293b; color:#fff; border:none; padding:0 14px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; flex-shrink:0;">
                                            <i class="fas fa-copy"></i> Copy
                                        </button>
                                    </div>
                                    <p style="font-size:11px; color:#64748b; margin-top:5px; line-height:1.4;">
                                        Paste into Meta for Developers &rarr; Facebook Login &rarr; <strong>Valid OAuth Redirect URIs</strong>.
                                    </p>
                                </div>

                                <details style="font-size:11.5px; color:#475569; background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; margin-top:12px;">
                                    <summary style="font-weight:600; cursor:pointer; color:#B37812;"><i class="fas fa-info-circle"></i> Setup Instructions for Facebook</summary>
                                    <ol style="margin:8px 0 0 18px; padding:0; line-height:1.6;">
                                        <li>Go to <a href="https://developers.facebook.com/" target="_blank" style="color:#2563eb;">Meta for Developers</a>.</li>
                                        <li>Create or select your App &rarr; Add product <strong>Facebook Login</strong>.</li>
                                        <li>Go to <strong>Facebook Login</strong> &rarr; <strong>Settings</strong>.</li>
                                        <li>In <strong>Valid OAuth Redirect URIs</strong>, paste the exact URL copied above.</li>
                                        <li>Go to <strong>App Settings</strong> &rarr; <strong>Basic</strong>, copy App ID and App Secret, paste them here, and save!</li>
                                    </ol>
                                </details>
                            </div>
                        </div>
                    </div>

                    
                    <!-- Marketplace Commission & Fee Management (SRS 9.1 & 10.2) -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-percentage" style="color:#B37812;"></i> Marketplace Commission &amp; Settlement Fees (SRS 9.1 &amp; 10.2)
                        </h3>
                        <p style="font-size:12px; color:#6b7099; margin-bottom:18px; line-height:1.6;">
                            Configure the default marketplace platform commission and payment processing fees deducted from multi-vendor order line items.
                            Individual suppliers can also have custom commission rates assigned under <strong>Supplier Management</strong>.
                        </p>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Default Marketplace Commission (%)</label>
                                <div style="position:relative;">
                                    <input type="number" step="0.01" min="0" max="100" name="marketplace_commission_percent" value="<?php echo htmlspecialchars($marketplaceCommissionPercent); ?>" placeholder="1.00" style="<?php echo $inputStyle; ?> padding-right:30px;">
                                    <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:#64748b; font-weight:600; font-size:13px;">%</span>
                                </div>
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Standard default is 1.00% as per SRS Section 9.1</p>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Payment Processing Fee (%)</label>
                                <div style="position:relative;">
                                    <input type="number" step="0.01" min="0" max="100" name="payment_processing_fee_percent" value="<?php echo htmlspecialchars($paymentProcessingFeePercent); ?>" placeholder="2.50" style="<?php echo $inputStyle; ?> padding-right:30px;">
                                    <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:#64748b; font-weight:600; font-size:13px;">%</span>
                                </div>
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Standard payment fee is 2.50%</p>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Fixed Processing Surcharge (LKR)</label>
                                <input type="number" step="0.01" min="0" name="payment_processing_fee_fixed" value="<?php echo htmlspecialchars($paymentProcessingFeeFixed); ?>" placeholder="0.00" style="<?php echo $inputStyle; ?>">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Fixed fee per settlement line item</p>
                            </div>
                        </div>
                    </div>
                    <!-- Store Location & Google Map -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-map-marked-alt" style="color:#B37812;"></i> Store Location &amp; Google Map
                        </h3>
                        <p style="font-size:12px; color:#6b7099; margin-bottom:16px; line-height:1.6;">
                            Used on the <strong>Contact Us</strong> page map and the <strong>footer location popup</strong>.
                            Set latitude &amp; longitude for an accurate pin, or leave coordinates empty to use the store address.
                        </p>
                        <div class="form-group" style="margin-bottom:16px;">
                            <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Google Maps Link</label>
                            <input type="url" name="store_map_url" value="<?php echo htmlspecialchars($storeMapUrl); ?>" placeholder="https://maps.app.goo.gl/..." style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            <p style="font-size:11px; color:#6b7099; margin-top:4px;">Optional. Open in Google Maps button will use this link. Get it from Google Maps → Share → Copy link.</p>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr 120px; gap:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Latitude</label>
                                <input type="text" name="store_map_lat" value="<?php echo htmlspecialchars($storeMapLat); ?>" placeholder="6.9271" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Longitude</label>
                                <input type="text" name="store_map_lng" value="<?php echo htmlspecialchars($storeMapLng); ?>" placeholder="79.8612" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Zoom</label>
                                <input type="number" name="store_map_zoom" value="<?php echo htmlspecialchars($storeMapZoom); ?>" min="1" max="21" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                        </div>
                        <?php if (store_has_map()): ?>
                        <div style="margin-top:18px; border:1px solid #e4e8f0; border-radius:12px; overflow:hidden;">
                            <iframe src="<?php echo htmlspecialchars(store_map_embed_url()); ?>" width="100%" height="220" style="border:0; display:block;" loading="lazy" title="Map preview"></iframe>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Owner / Leadership -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-user-tie" style="color:#B37812;"></i> Owner &amp; Leadership
                        </h3>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Company / Legal Name</label>
                                <input type="text" name="owner_company" value="<?php echo htmlspecialchars($ownerCompany); ?>" placeholder="Cinnamon Lanka (Pvt) Ltd" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Business Registration No.</label>
                                <input type="text" name="business_reg" value="<?php echo htmlspecialchars($businessReg); ?>" placeholder="PV00XXXXXX" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Owner / Director Name</label>
                                <input type="text" name="owner_name" value="<?php echo htmlspecialchars($ownerName); ?>" placeholder="Full name" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Title</label>
                                <input type="text" name="owner_title" value="<?php echo htmlspecialchars($ownerTitle); ?>" placeholder="Director" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            </div>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Owner Photo</label>
                                <?php if ($ownerPhotoPath): ?>
                                <div style="margin-bottom:10px;">
                                    <img src="<?php echo htmlspecialchars(BASE_URL . ltrim($ownerPhotoPath, '/')); ?>" alt="Owner" style="max-width:140px; max-height:180px; border-radius:10px; border:1px solid #eee; object-fit:cover;">
                                </div>
                                <?php endif; ?>
                                <input type="file" name="owner_photo" accept="image/jpeg,image/png,image/webp" style="font-size:12px;">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Shown on About page and invoices. JPG, PNG, or WebP.</p>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Signature Image</label>
                                <?php if ($ownerSignaturePath): ?>
                                <div style="margin-bottom:10px;">
                                    <img src="<?php echo htmlspecialchars(BASE_URL . ltrim($ownerSignaturePath, '/')); ?>" alt="Signature" style="max-width:180px; max-height:80px; border-radius:6px; border:1px solid #eee; object-fit:contain; background:#fff;">
                                </div>
                                <?php endif; ?>
                                <input type="file" name="owner_signature" accept="image/jpeg,image/png,image/webp" style="font-size:12px;">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Used on About page leadership section. Transparent PNG recommended.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-bell" style="color:#B37812;"></i> Notification Settings
                        </h3>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Low Stock Alert Email <span style="color:#ef4444;">*</span></label>
                                <input type="email" name="low_stock_email" value="<?php echo htmlspecialchars($lowStockEmail); ?>" placeholder="admin@example.com" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;" required>
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Email to receive low stock warnings</p>
                            </div>
                            <div class="form-group" style="margin-bottom:16px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Low Stock Threshold</label>
                                <input type="number" name="low_stock_threshold" value="<?php echo htmlspecialchars($lowStockThreshold); ?>" min="1" max="50" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Alert when stock falls below this number</p>
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">New Order Notification Email</label>
                            <input type="email" name="order_notification_email" value="<?php echo htmlspecialchars($settings['order_notification_email'] ?? ''); ?>" placeholder="orders@example.com" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none;">
                            <p style="font-size:11px; color:#6b7099; margin-top:4px;">Email to receive new order notifications (leave empty to disable)</p>
                        </div>
                    </div>

                    <!-- Outgoing Email (SMTP) Server Configuration -->
                    <div class="content-card" id="smtp-settings" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid #f0f0f0;">
                            <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-envelope-open-text" style="color:#B37812;"></i> Outgoing Email (SMTP) & 2FA Dispatch
                            </h3>
                            <span style="font-size:12px; background:#f1f5f9; color:#475569; padding:4px 10px; border-radius:6px; font-weight:600;">
                                <i class="fas fa-server"></i> PHPMailer
                            </span>
                        </div>
                        <p style="font-size:12px; color:#6b7099; margin-top:0; margin-bottom:18px;">
                            Configures the outgoing SMTP mail server used to dispatch <strong>Administrator Two-Factor Authentication (2FA)</strong> codes, customer order notifications, password reset links, and supplier disbursement statements.
                        </p>

                        <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:16px; margin-bottom:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">SMTP Host</label>
                                <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($smtpHost); ?>" placeholder="e.g. smtp.gmail.com or mail.cinnamonlanka.com" style="<?php echo $inputStyle; ?>">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Use 'localhost' for cPanel server or remote host like 'smtp.gmail.com'</p>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">SMTP Port</label>
                                <input type="number" name="smtp_port" value="<?php echo htmlspecialchars($smtpPort); ?>" placeholder="587" style="<?php echo $inputStyle; ?>">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Common ports: 587 (TLS), 465 (SSL), 25</p>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Encryption</label>
                                <select name="smtp_encryption" style="<?php echo $inputStyle; ?> background:#fff;">
                                    <option value="" <?php echo $smtpEncryption === '' ? 'selected' : ''; ?>>Auto-detect / None</option>
                                    <option value="tls" <?php echo strtolower($smtpEncryption) === 'tls' ? 'selected' : ''; ?>>TLS (Port 587 recommended)</option>
                                    <option value="ssl" <?php echo strtolower($smtpEncryption) === 'ssl' ? 'selected' : ''; ?>>SSL (Port 465)</option>
                                </select>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">SMTP Username / Email</label>
                                <input type="text" name="smtp_username" value="<?php echo htmlspecialchars($smtpUsername); ?>" placeholder="info@cinnamonlanka.com" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">SMTP Password / App Password</label>
                                <input type="password" name="smtp_password" value="<?php echo !empty($smtpPassword) ? '••••••••••••' : ''; ?>" placeholder="Leave blank to keep unchanged" style="<?php echo $inputStyle; ?>">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Sender Email (From)</label>
                                <input type="email" name="smtp_from_email" value="<?php echo htmlspecialchars($smtpFromEmail); ?>" placeholder="info@cinnamonlanka.com" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Sender Display Name</label>
                                <input type="text" name="smtp_from_name" value="<?php echo htmlspecialchars($smtpFromName); ?>" placeholder="Cinnamon Lanka Security" style="<?php echo $inputStyle; ?>">
                            </div>
                        </div>

                        <!-- Quick SMTP Test Box -->
                        <div style="margin-top:20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                            <div>
                                <span style="font-size:12.5px; font-weight:700; color:#0d1137; display:block;">Verify Mail Dispatch</span>
                                <span style="font-size:11.5px; color:#64748b;">Send a quick verification email to ensure your SMTP server delivers 2FA codes.</span>
                            </div>
                            <button type="button" onclick="document.getElementById('testEmailModal').style.display='flex'" style="background:#0d1137; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="fas fa-paper-plane"></i> Send Test Email
                            </button>
                        </div>
                    </div>

                    <!-- SMS (Notify.lk) -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-sms" style="color:#B37812;"></i> SMS Notifications (Notify.lk)
                        </h3>
                        <label style="display:flex; align-items:center; gap:10px; margin-bottom:18px; cursor:pointer;">
                            <input type="checkbox" name="sms_enabled" value="1" <?php echo $smsEnabled ? 'checked' : ''; ?> style="width:18px; height:18px;">
                            <span style="font-size:13px; font-weight:600; color:#333;">Enable SMS notifications</span>
                        </label>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; margin-bottom:16px;">
                            <div class="form-group">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Notify.lk User ID</label>
                                <input type="text" name="sms_api_user_id" value="<?php echo htmlspecialchars($smsUserId); ?>" placeholder="From Notify.lk settings" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Notify.lk API Key</label>
                                <input type="password" name="sms_api_key" value="<?php echo htmlspecialchars($smsApiKey); ?>" placeholder="From Notify.lk settings" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Sender ID</label>
                                <input type="text" name="sms_sender_id" value="<?php echo htmlspecialchars($smsSenderId); ?>" placeholder="e.g. ETRENDING" style="<?php echo $inputStyle; ?>">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Your approved sender ID from <a href="https://www.notify.lk/" target="_blank" rel="noopener">Notify.lk</a> (case sensitive)</p>
                            </div>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                            <div class="form-group">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">New Order Alert SMS Number(s)</label>
                                <input type="text" name="order_notification_sms" value="<?php echo htmlspecialchars($orderNotificationSms); ?>" placeholder="94774370039, 94714370039" style="<?php echo $inputStyle; ?>">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Comma-separated. SMS when a new order is placed.</p>
                            </div>
                            <div class="form-group">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Low Stock Alert SMS Number(s)</label>
                                <input type="text" name="low_stock_sms" value="<?php echo htmlspecialchars($lowStockSms); ?>" placeholder="94774370039" style="<?php echo $inputStyle; ?>">
                                <p style="font-size:11px; color:#6b7099; margin-top:4px;">Comma-separated. SMS when product stock is low.</p>
                            </div>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                            <label style="display:flex; align-items:center; gap:8px; font-size:12px; color:#333; cursor:pointer;">
                                <input type="checkbox" name="sms_order_placed_enabled" value="1" <?php echo $smsOrderPlaced ? 'checked' : ''; ?>> Customer SMS when order is placed
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:12px; color:#333; cursor:pointer;">
                                <input type="checkbox" name="sms_order_status_enabled" value="1" <?php echo $smsOrderStatus ? 'checked' : ''; ?>> Customer SMS on order status updates
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:12px; color:#333; cursor:pointer;">
                                <input type="checkbox" name="sms_admin_new_order_enabled" value="1" <?php echo $smsAdminNewOrder ? 'checked' : ''; ?>> Admin SMS for new orders
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:12px; color:#333; cursor:pointer;">
                                <input type="checkbox" name="sms_admin_low_stock_enabled" value="1" <?php echo $smsAdminLowStock ? 'checked' : ''; ?>> Admin SMS for low stock
                            </label>
                        </div>
                        <p style="font-size:11px; color:#6b7099; margin-top:14px;">
                            <i class="fas fa-info-circle"></i> Email notifications above remain unchanged. SMS uses <a href="https://www.notify.lk/" target="_blank" rel="noopener">Notify.lk</a>.
                            API docs: <a href="https://developer.notify.lk/api-endpoints/" target="_blank" rel="noopener">developer.notify.lk</a>.
                            <a href="<?php echo BASE_URL; ?>admin/sms-campaign.php" style="color:#B37812; font-weight:600;">Send SMS campaign &rarr;</a>
                        </p>
                    </div>

                    <!-- Google Analytics -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-chart-line" style="color:#B37812;"></i> Google Analytics (GA4)
                        </h3>
                        <label style="display:flex; align-items:center; gap:10px; margin-bottom:18px; cursor:pointer;">
                            <input type="checkbox" name="google_analytics_enabled" value="1" <?php echo $gaEnabled ? 'checked' : ''; ?> style="width:18px; height:18px;">
                            <span style="font-size:13px; font-weight:600; color:#333;">Enable Google Analytics tracking</span>
                        </label>
                        <div class="form-group" style="max-width:420px; margin-bottom:0;">
                            <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Measurement ID</label>
                            <input type="text" name="google_analytics_id" value="<?php echo htmlspecialchars($gaMeasurementId); ?>" placeholder="G-XXXXXXXXXX" style="<?php echo $inputStyle; ?>">
                            <p style="font-size:11px; color:#6b7099; margin-top:6px; line-height:1.6;">
                                Create a property at <a href="https://analytics.google.com/" target="_blank" rel="noopener">Google Analytics</a>,
                                then copy the <strong>Measurement ID</strong> (starts with <code>G-</code>) from
                                Admin &rarr; Data streams &rarr; your web stream.
                                Tracking runs on the storefront only (not the admin panel).
                            </p>
                        </div>
                    </div>

                    <!-- Google reCAPTCHA (Spam & Bot Protection) -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-shield-alt" style="color:#B37812;"></i> Google reCAPTCHA v2 (Contact Us, RFQ &amp; Registration)
                        </h3>
                        <label style="display:flex; align-items:center; gap:10px; margin-bottom:18px; cursor:pointer;">
                            <input type="checkbox" name="recaptcha_enabled" value="1" <?php echo $recaptchaEnabled ? 'checked' : ''; ?> style="width:18px; height:18px;">
                            <span style="font-size:13px; font-weight:600; color:#333;">Enable Google reCAPTCHA verification on Contact Us, Wholesale RFQ, Customer Register &amp; Supplier Register</span>
                        </label>
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:16px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Site Key</label>
                                <input type="text" name="recaptcha_site_key" value="<?php echo htmlspecialchars($recaptchaSiteKey); ?>" placeholder="6Lc..." style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Secret Key</label>
                                <input type="password" name="recaptcha_secret_key" value="<?php echo $recaptchaSecretKey !== '' ? '••••••••••••' : ''; ?>" placeholder="Paste reCAPTCHA Secret Key" autocomplete="off" style="<?php echo $inputStyle; ?>">
                            </div>
                        </div>
                        <p style="font-size:11px; color:#6b7099; margin-top:10px; line-height:1.6;">
                            Register your domain at <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">Google reCAPTCHA Admin</a>,
                            select <strong>reCAPTCHA v2 &rarr; "I'm not a robot" Checkbox</strong>, add your domain (e.g. <code>cinnamonlanka.com</code>),
                            and paste both keys here. On localhost without keys, Google's test checkbox keys are used automatically.
                        </p>
                    </div>

                    <!-- Portal Modules & Feature Management -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; flex-wrap:wrap; gap:10px;">
                            <div>
                                <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin:0 0 6px 0; display:flex; align-items:center; gap:8px;">
                                    <i class="fas fa-cubes" style="color:#B37812;"></i> Portal Modules &amp; Feature Management
                                </h3>
                                <p style="font-size:12px; color:#6b7099; margin:0;">
                                    Enable or disable major business features. Enabling requires master administrator authorization.
                                </p>
                            </div>
                        </div>

                        <!-- Hidden authorization password captured upon verification -->
                        <input type="hidden" name="feature_auth_password" id="featureAuthPasswordInput" value="">

                        <div style="display:flex; flex-direction:column; gap:16px;">
                            <!-- Feature 1: Wholesale RFQ -->
                            <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 18px; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; flex-wrap:wrap; gap:12px;">
                                <div style="display:flex; align-items:flex-start; gap:14px; flex:1 1 280px;">
                                    <div style="width:42px; height:42px; border-radius:10px; background:#fff7ed; color:#ea580c; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; border:1px solid #fed7aa;">
                                        <i class="fas fa-file-contract"></i>
                                    </div>
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <span style="font-size:13.5px; font-weight:700; color:#1e293b;">Wholesale RFQ (Request for Quotation)</span>
                                            <a href="<?php echo BASE_URL; ?>rfq.php" target="_blank" style="font-size:11px; color:#B37812; text-decoration:none;" title="Preview Page"><i class="fas fa-external-link-alt"></i> rfq.php</a>
                                        </div>
                                        <p style="font-size:12px; color:#64748b; margin:4px 0 0 0; line-height:1.4;">
                                            Allows commercial buyers to request wholesale pricing, destination port delivery, and custom container volume quotes.
                                        </p>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <span id="rfqStatusLabel" style="font-size:12px; font-weight:600; color:<?php echo $featureRfqEnabled ? '#10b981' : '#64748b'; ?>;">
                                        <?php echo $featureRfqEnabled ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                    <label class="cl-switch">
                                        <input type="checkbox" name="feature_rfq_enabled" id="switchRfq" value="1" <?php echo $featureRfqEnabled ? 'checked' : ''; ?> data-initially-enabled="<?php echo $featureRfqEnabled ? '1' : '0'; ?>" onchange="handleFeatureToggle(this, 'Wholesale RFQ')">
                                        <span class="cl-slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Feature 2: Become a Supplier -->
                            <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 18px; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; flex-wrap:wrap; gap:12px;">
                                <div style="display:flex; align-items:flex-start; gap:14px; flex:1 1 280px;">
                                    <div style="width:42px; height:42px; border-radius:10px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; border:1px solid #bfdbfe;">
                                        <i class="fas fa-handshake"></i>
                                    </div>
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <span style="font-size:13.5px; font-weight:700; color:#1e293b;">Become a Supplier (Vendor Onboarding)</span>
                                            <a href="<?php echo BASE_URL; ?>become-a-supplier.php" target="_blank" style="font-size:11px; color:#B37812; text-decoration:none;" title="Preview Page"><i class="fas fa-external-link-alt"></i> become-a-supplier.php</a>
                                        </div>
                                        <p style="font-size:12px; color:#64748b; margin:4px 0 0 0; line-height:1.4;">
                                            Public landing page and registration form for local cinnamon growers and spice producers to apply as export suppliers.
                                        </p>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <span id="becomeSupplierStatusLabel" style="font-size:12px; font-weight:600; color:<?php echo $featureBecomeSupplierEnabled ? '#10b981' : '#64748b'; ?>;">
                                        <?php echo $featureBecomeSupplierEnabled ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                    <label class="cl-switch">
                                        <input type="checkbox" name="feature_become_supplier_enabled" id="switchBecomeSupplier" value="1" <?php echo $featureBecomeSupplierEnabled ? 'checked' : ''; ?> data-initially-enabled="<?php echo $featureBecomeSupplierEnabled ? '1' : '0'; ?>" onchange="handleFeatureToggle(this, 'Become a Supplier')">
                                        <span class="cl-slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Feature 3: Supplier Portal -->
                            <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 18px; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; flex-wrap:wrap; gap:12px;">
                                <div style="display:flex; align-items:flex-start; gap:14px; flex:1 1 280px;">
                                    <div style="width:42px; height:42px; border-radius:10px; background:#f0fdf4; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; border:1px solid #bbf7d0;">
                                        <i class="fas fa-store"></i>
                                    </div>
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <span style="font-size:13.5px; font-weight:700; color:#1e293b;">Supplier Portal &amp; Dashboard</span>
                                            <a href="<?php echo BASE_URL; ?>supplier/login.php" target="_blank" style="font-size:11px; color:#B37812; text-decoration:none;" title="Preview Page"><i class="fas fa-external-link-alt"></i> supplier/login.php</a>
                                        </div>
                                        <p style="font-size:12px; color:#64748b; margin:4px 0 0 0; line-height:1.4;">
                                            Login portal and vendor workspace for managing products, tracking export orders, viewing payout statements, and courier manifests.
                                        </p>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <span id="supplierPortalStatusLabel" style="font-size:12px; font-weight:600; color:<?php echo $featureSupplierPortalEnabled ? '#10b981' : '#64748b'; ?>;">
                                        <?php echo $featureSupplierPortalEnabled ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                    <label class="cl-switch">
                                        <input type="checkbox" name="feature_supplier_portal_enabled" id="switchSupplierPortal" value="1" <?php echo $featureSupplierPortalEnabled ? 'checked' : ''; ?> data-initially-enabled="<?php echo $featureSupplierPortalEnabled ? '1' : '0'; ?>" onchange="handleFeatureToggle(this, 'Supplier Portal')">
                                        <span class="cl-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Seasonal Website Animations -->
                    <div class="content-card" style="background:#fff; border:1px solid #FFE7D9; border-radius:14px; padding:28px; margin-bottom:20px; box-shadow:0 4px 16px rgba(179,120,18,0.06);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid #FAF0E4;">
                            <h3 style="font-size:16px; font-weight:700; color:#1E1510; margin:0; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-magic" style="color:#B37812;"></i> Seasonal &amp; Festive Animations (Entire Website)
                            </h3>
                            <span style="font-size:11.5px; background:<?php echo $seasonalTheme !== 'none' ? '#ecfdf5' : '#f1f5f9'; ?>; color:<?php echo $seasonalTheme !== 'none' ? '#15803d' : '#64748b'; ?>; padding:3px 10px; border-radius:20px; font-weight:600;">
                                <?php echo $seasonalTheme !== 'none' ? 'Active: ' . ucfirst($seasonalTheme) : 'Disabled'; ?>
                            </span>
                        </div>
                        <p style="font-size:12.5px; color:#6b7099; margin-bottom:20px; line-height:1.5;">
                            Add interactive holiday or festive floating animations (e.g. Christmas snow, New Year confetti, Cinnamon harvest leaves, Golden sparks) across the entire public store. Light on performance and fully responsive on both mobile and desktop screens.
                        </p>

                        <div style="display:grid; grid-template-columns:1.5fr 1fr; gap:20px; align-items:start;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:8px;">
                                    Select Seasonal Animation Theme
                                </label>
                                <select name="seasonal_animation_theme" id="seasonalThemeSelect" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; background:#fff; outline:none; cursor:pointer;" onchange="previewSeasonalTheme(this.value)">
                                    <option value="none" <?php echo $seasonalTheme === 'none' ? 'selected' : ''; ?>>None (Standard Store Theme)</option>
                                    <option value="christmas" <?php echo $seasonalTheme === 'christmas' ? 'selected' : ''; ?>>🎄 Christmas &amp; Winter (Gently Falling Snowflakes &amp; Festive Bells)</option>
                                    <option value="new_year" <?php echo $seasonalTheme === 'new_year' ? 'selected' : ''; ?>>🎉 New Year Celebration (Floating Gold &amp; Ruby Confetti)</option>
                                    <option value="cinnamon_harvest" <?php echo $seasonalTheme === 'cinnamon_harvest' ? 'selected' : ''; ?>>🍂 Cinnamon Harvest (Organic Ceylon Cinnamon Leaves &amp; Spices)</option>
                                    <option value="golden_glow" <?php echo $seasonalTheme === 'golden_glow' ? 'selected' : ''; ?>>✨ Ceylon Gold Sparkles (Luxury Shimmer &amp; Warm Glow)</option>
                                    <option value="vesak" <?php echo $seasonalTheme === 'vesak' ? 'selected' : ''; ?>>🏮 Vesak &amp; Lanterns (Gentle Floating Lanterns &amp; Lotus Petals)</option>
                                    <option value="diwali" <?php echo $seasonalTheme === 'diwali' ? 'selected' : ''; ?>>🪔 Deepavali / Festival of Lights (Floating Diya Sparks)</option>
                                </select>
                                <small style="display:block; font-size:11px; color:#888; margin-top:6px;">
                                    Visitors can browse smoothly without interference with clicking, cart actions, or checkout.
                                </small>
                            </div>

                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:8px;">
                                    Effect Intensity &amp; Density
                                </label>
                                <select name="seasonal_animation_intensity" style="width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; background:#fff; outline:none; cursor:pointer;">
                                    <option value="light" <?php echo $seasonalIntensity === 'light' ? 'selected' : ''; ?>>Subtle / Light (Recommended for Mobile)</option>
                                    <option value="medium" <?php echo $seasonalIntensity === 'medium' ? 'selected' : ''; ?>>Balanced / Medium (Default)</option>
                                    <option value="high" <?php echo $seasonalIntensity === 'high' ? 'selected' : ''; ?>>Vibrant / High Density</option>
                                </select>
                                <small style="display:block; font-size:11px; color:#888; margin-top:6px;">
                                    Controls particle density and falling speed.
                                </small>
                            </div>
                        </div>

                        <!-- Live Animation Mini-Preview Box -->
                        <div id="seasonalPreviewBox" style="margin-top:18px; padding:16px 20px; border-radius:12px; background:#1E1510; color:#fff; display:flex; align-items:center; justify-content:space-between; position:relative; overflow:hidden;">
                            <div style="position:relative; z-index:2;">
                                <strong id="previewThemeTitle" style="font-size:13px; color:#F2E7D5;">
                                    <?php echo $seasonalTheme !== 'none' ? 'Current Effect: ' . ucwords(str_replace('_', ' ', $seasonalTheme)) : 'No animation active.'; ?>
                                </strong>
                                <span style="display:block; font-size:11.5px; color:#D6C8B4; margin-top:2px;">
                                    Floating animations automatically start on all public store pages (Home, Shop, Product, About, Contact, etc.).
                                </span>
                            </div>
                            <button type="button" onclick="testSeasonalAnimationNow()" style="position:relative; z-index:2; background:#B37812; color:#fff; border:none; padding:7px 16px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                                <i class="fas fa-play"></i> Test Effect Now
                            </button>
                        </div>
                    </div>

                    <!-- Dashboard Appearance & Theme Colors -->
                    <div class="content-card" style="background:#fff; border:1px solid #eee; border-radius:14px; padding:28px; margin-bottom:20px;">
                        <h3 style="font-size:15px; font-weight:700; color:#0d1137; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-palette" style="color:var(--admin-btn-color, #B37812);"></i> Dashboard Appearance & Colors
                        </h3>
                        <p style="font-size:12px; color:#6b7099; margin-bottom:18px;">Customize the button color and side menu bar color across the entire admin dashboard.</p>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:8px;">Button Theme Color</label>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <input type="color" name="admin_button_color" id="siteSettingsBtnColor" value="<?php echo htmlspecialchars($adminButtonColor); ?>" onchange="setAdminButtonColor(this.value)" style="width:48px; height:42px; border:1.5px solid #e4e8f0; border-radius:8px; cursor:pointer; background:#fff; padding:2px;">
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <button type="button" class="color-preset-dot" title="Cinnamon Gold" onclick="document.getElementById('siteSettingsBtnColor').value='#B37812'; setAdminButtonColor('#B37812');" style="width:24px; height:24px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#B37812; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Cinnamon Rust" onclick="document.getElementById('siteSettingsBtnColor').value='#992E00'; setAdminButtonColor('#992E00');" style="width:24px; height:24px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#992E00; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Royal Blue" onclick="document.getElementById('siteSettingsBtnColor').value='#2563eb'; setAdminButtonColor('#2563eb');" style="width:24px; height:24px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#2563eb; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Emerald Green" onclick="document.getElementById('siteSettingsBtnColor').value='#059669'; setAdminButtonColor('#059669');" style="width:24px; height:24px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#059669; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Ruby Crimson" onclick="document.getElementById('siteSettingsBtnColor').value='#dc2626'; setAdminButtonColor('#dc2626');" style="width:24px; height:24px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#dc2626; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Deep Purple" onclick="document.getElementById('siteSettingsBtnColor').value='#7c3aed'; setAdminButtonColor('#7c3aed');" style="width:24px; height:24px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#7c3aed; cursor:pointer;"></button>
                                    </div>
                                </div>
                                <p style="font-size:11px; color:#6b7099; margin-top:6px;">Changes all buttons and active navigation states throughout the dashboard.</p>
                            </div>

                            <div class="form-group" style="margin-bottom:0;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:8px;">Side Menu Bar Color</label>
                                <div style="display:flex; flex-direction:column; gap:8px;">
                                    <input type="text" name="admin_sidebar_color" id="siteSettingsSidebarColor" value="<?php echo htmlspecialchars($adminSidebarColor); ?>" oninput="setAdminSidebarColor(this.value)" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:8px; font-size:13px; font-family:monospace;">
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <button type="button" title="Cinnamon Heritage" onclick="document.getElementById('siteSettingsSidebarColor').value='linear-gradient(180deg, #992E00 0%, #B37812 100%)'; setAdminSidebarColor('linear-gradient(180deg, #992E00 0%, #B37812 100%)');" style="flex:1 1 28%; height:26px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #992E00 0%, #B37812 100%); cursor:pointer;"></button>
                                        <button type="button" title="Executive Navy" onclick="document.getElementById('siteSettingsSidebarColor').value='linear-gradient(180deg, #1e2235 0%, #16192b 100%)'; setAdminSidebarColor('linear-gradient(180deg, #1e2235 0%, #16192b 100%)');" style="flex:1 1 28%; height:26px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #1e2235 0%, #16192b 100%); cursor:pointer;"></button>
                                        <button type="button" title="Forest Green" onclick="document.getElementById('siteSettingsSidebarColor').value='linear-gradient(180deg, #0f2b1d 0%, #1e4a33 100%)'; setAdminSidebarColor('linear-gradient(180deg, #0f2b1d 0%, #1e4a33 100%)');" style="flex:1 1 28%; height:26px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #0f2b1d 0%, #1e4a33 100%); cursor:pointer;"></button>
                                        <button type="button" title="Royal Purple" onclick="document.getElementById('siteSettingsSidebarColor').value='linear-gradient(180deg, #1e1b4b 0%, #312e81 100%)'; setAdminSidebarColor('linear-gradient(180deg, #1e1b4b 0%, #312e81 100%)');" style="flex:1 1 28%; height:26px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #1e1b4b 0%, #312e81 100%); cursor:pointer;"></button>
                                        <button type="button" title="Charcoal Noir" onclick="document.getElementById('siteSettingsSidebarColor').value='linear-gradient(180deg, #18181b 0%, #27272a 100%)'; setAdminSidebarColor('linear-gradient(180deg, #18181b 0%, #27272a 100%)');" style="flex:1 1 28%; height:26px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #18181b 0%, #27272a 100%); cursor:pointer;"></button>
                                        <button type="button" title="Deep Crimson" onclick="document.getElementById('siteSettingsSidebarColor').value='linear-gradient(180deg, #4c0519 0%, #881337 100%)'; setAdminSidebarColor('linear-gradient(180deg, #4c0519 0%, #881337 100%)');" style="flex:1 1 28%; height:26px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #4c0519 0%, #881337 100%); cursor:pointer;"></button>
                                    </div>
                                </div>
                                <p style="font-size:11px; color:#6b7099; margin-top:6px;">Accepts CSS gradient or hex color (e.g. <code>#1e2235</code>).</p>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="padding:13px 30px; font-size:14px; font-weight:600; cursor:pointer;">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </form>

                <!-- Feature Authorization Password Modal -->
                <div class="feature-auth-overlay" id="featureAuthOverlay" onclick="handleAuthBackdropClick(event)">
                    <div class="feature-auth-modal" onclick="event.stopPropagation()">
                        <div style="width:52px; height:52px; border-radius:50%; background:#fef3c7; color:#b45309; display:inline-flex; align-items:center; justify-content:center; font-size:24px; margin-bottom:14px; box-shadow:0 0 0 8px #fef9c3;">
                            <i class="fas fa-lock"></i>
                        </div>
                        <h3 style="font-size:17px; font-weight:700; color:#0f172a; margin:0 0 6px 0;">Security Authorization Required</h3>
                        <p style="font-size:13px; color:#64748b; margin:0 0 18px 0; line-height:1.5;">
                            Enabling <strong id="authTargetFeatureName" style="color:#0f172a;">this module</strong> requires the master administrator authorization password:
                        </p>

                        <div id="authErrorMessage" class="cl-modal-error-box">
                            <i class="fas fa-exclamation-triangle" style="margin-right:4px;"></i> <span id="authErrorText"></span>
                        </div>

                        <div style="position:relative; margin-bottom:20px; text-align:left;">
                            <label style="display:block; font-size:11.5px; font-weight:600; color:#475569; margin-bottom:6px;">Master Security Password</label>
                            <div style="position:relative;">
                                <input type="password" id="featureAuthInput" placeholder="Enter authorization password" autocomplete="off" style="width:100%; padding:11px 40px 11px 14px; border:1.5px solid #cbd5e1; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; outline:none; box-sizing:border-box;">
                                <button type="button" onclick="toggleAuthPasswordVisibility()" style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; font-size:14px; padding:4px;">
                                    <i class="fas fa-eye" id="authPasswordEyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div style="display:flex; gap:10px; justify-content:flex-end;">
                            <button type="button" onclick="closeAuthModal(false)" style="flex:1; padding:11px 18px; border-radius:8px; border:1.5px solid #e2e8f0; background:#fff; color:#475569; font-size:13px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif;">
                                Cancel
                            </button>
                            <button type="button" onclick="confirmFeatureAuth()" style="flex:1; padding:11px 18px; border-radius:8px; border:none; background:#B37812; color:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif; box-shadow:0 2px 6px rgba(179,120,18,0.35);">
                                Authorize &amp; Enable
                            </button>
                        </div>
                    </div>
                </div>

                <script>
                let currentAuthCheckbox = null;
                let currentAuthFeatureName = '';

                function handleFeatureToggle(checkbox, featureName) {
                    const isChecked = checkbox.checked;

                    // If turning OFF: allow immediately without password
                    if (!isChecked) {
                        updateFeatureLabel(checkbox, false);
                        return;
                    }

                    // If turning ON:
                    // Check if already authenticated in this session or was already initially enabled
                    const masterPass = document.getElementById('featureAuthPasswordInput').value;
                    if (masterPass.toLowerCase() === 'vindi@123' || checkbox.getAttribute('data-initially-enabled') === '1') {
                        updateFeatureLabel(checkbox, true);
                        return;
                    }

                    // Temporarily keep the switch OFF until password is authenticated in overlay
                    checkbox.checked = false;
                    currentAuthCheckbox = checkbox;
                    currentAuthFeatureName = featureName;

                    document.getElementById('authTargetFeatureName').textContent = featureName;
                    document.getElementById('featureAuthInput').value = '';
                    document.getElementById('authErrorMessage').style.display = 'none';
                    document.getElementById('featureAuthOverlay').classList.add('show');
                    setTimeout(() => {
                        document.getElementById('featureAuthInput').focus();
                    }, 120);
                }

                function updateFeatureLabel(checkbox, isEnabled) {
                    let labelId = '';
                    if (checkbox.id === 'switchRfq') labelId = 'rfqStatusLabel';
                    else if (checkbox.id === 'switchBecomeSupplier') labelId = 'becomeSupplierStatusLabel';
                    else if (checkbox.id === 'switchSupplierPortal') labelId = 'supplierPortalStatusLabel';

                    if (labelId) {
                        const el = document.getElementById(labelId);
                        if (el) {
                            el.textContent = isEnabled ? 'Enabled' : 'Disabled';
                            el.style.color = isEnabled ? '#10b981' : '#64748b';
                        }
                    }
                }

                function confirmFeatureAuth() {
                    const input = document.getElementById('featureAuthInput');
                    const entered = input.value.trim();

                    if (entered.toLowerCase() === 'vindi@123') {
                        // Authorized!
                        document.getElementById('featureAuthPasswordInput').value = 'Vindi@123';
                        if (currentAuthCheckbox) {
                            currentAuthCheckbox.checked = true;
                            updateFeatureLabel(currentAuthCheckbox, true);
                        }
                        closeAuthModal(true);
                    } else {
                        // Error message
                        const errBox = document.getElementById('authErrorMessage');
                        const errText = document.getElementById('authErrorText');
                        errText.textContent = entered === '' ? 'Please enter the authorization password.' : 'Incorrect authorization password. Please try again.';
                        errBox.style.display = 'block';
                        input.focus();
                        input.select();
                    }
                }

                function closeAuthModal(authorized = false) {
                    document.getElementById('featureAuthOverlay').classList.remove('show');
                    if (!authorized && currentAuthCheckbox) {
                        currentAuthCheckbox.checked = false;
                        updateFeatureLabel(currentAuthCheckbox, false);
                    }
                    currentAuthCheckbox = null;
                    currentAuthFeatureName = '';
                }

                function handleAuthBackdropClick(e) {
                    if (e.target.id === 'featureAuthOverlay') {
                        closeAuthModal(false);
                    }
                }

                function toggleSecretVisibility(inputId, btn) {
                    const input = document.getElementById(inputId);
                    if (!input) return;
                    const icon = btn.querySelector('i');
                    if (input.type === 'password') {
                        input.type = 'text';
                        if (icon) {
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        }
                    } else {
                        input.type = 'password';
                        if (icon) {
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        }
                    }
                }

                function copyToClipboard(elementId, btn) {
                    const input = document.getElementById(elementId);
                    if (!input) return;
                    const text = input.value;
                    const originalHtml = btn.innerHTML;
                    const showSuccess = () => {
                        btn.innerHTML = '<i class="fas fa-check" style="color:#22c55e;"></i> Copied!';
                        btn.style.background = '#065f46';
                        setTimeout(() => {
                            btn.innerHTML = originalHtml;
                            btn.style.background = '#1e293b';
                        }, 2200);
                    };

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(showSuccess).catch(() => {
                            input.select();
                            document.execCommand('copy');
                            showSuccess();
                        });
                    } else {
                        input.select();
                        document.execCommand('copy');
                        showSuccess();
                    }
                }

                function toggleAuthPasswordVisibility() {
                    const input = document.getElementById('featureAuthInput');
                    const icon = document.getElementById('authPasswordEyeIcon');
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

                document.addEventListener('DOMContentLoaded', () => {
                    const authInput = document.getElementById('featureAuthInput');
                    if (authInput) {
                        authInput.addEventListener('keydown', (e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                confirmFeatureAuth();
                            } else if (e.key === 'Escape') {
                                closeAuthModal(false);
                            }
                        });
                    }
                });

                function previewSeasonalTheme(theme) {
                    var titleEl = document.getElementById('previewThemeTitle');
                    if (!titleEl) return;
                    if (theme === 'none') {
                        titleEl.textContent = 'No animation active.';
                    } else {
                        var names = {
                            'christmas': 'Christmas & Winter (Snow & Bells)',
                            'new_year': 'New Year Celebration (Confetti)',
                            'cinnamon_harvest': 'Cinnamon Harvest (Organic Leaves)',
                            'golden_glow': 'Ceylon Gold Sparkles (Shimmer)',
                            'vesak': 'Vesak & Lanterns (Floating Lanterns)',
                            'diwali': 'Deepavali (Diya Sparks)'
                        };
                        titleEl.textContent = 'Selected: ' + (names[theme] || theme);
                    }
                }

                function testSeasonalAnimationNow() {
                    var sel = document.getElementById('seasonalThemeSelect');
                    var theme = sel ? sel.value : 'christmas';
                    if (theme === 'none') theme = 'christmas';
                    if (window.SeasonalEffects) {
                        window.SeasonalEffects.init(theme, 'medium');
                    }
                }
                </script>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
                <script src="<?php echo BASE_URL; ?>assets/js/seasonal-effects.js"></script>
            </div>
        </main>
    </div>

    <!-- Test Email Modal -->
    <div id="testEmailModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); z-index:999999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:16px; max-width:440px; width:100%; padding:28px; box-shadow:0 25px 50px rgba(0,0,0,0.25);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid #f1f5f9;">
                <h3 style="font-size:16px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-paper-plane" style="color:#B37812;"></i> Send Test Email
                </h3>
                <button type="button" onclick="document.getElementById('testEmailModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="send_test_email">
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:#334155; margin-bottom:6px;">Recipient Email Address</label>
                    <input type="email" name="test_email" required value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? $lowStockEmail ?? ''); ?>" placeholder="admin@example.com" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; box-sizing:border-box;">
                    <p style="font-size:11px; color:#64748b; margin-top:4px;">A test message will be sent through your configured SMTP server credentials.</p>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('testEmailModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:8px; cursor:pointer; font-size:12.5px;">Cancel</button>
                    <button type="submit" style="background:#0d1137; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-weight:600; font-size:12.5px; cursor:pointer;">Send Verification Email</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
