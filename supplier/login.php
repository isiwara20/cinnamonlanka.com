<?php
/**
 * Supplier Portal - Login
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/app.php';

// Feature gate check: Supplier Portal
if (function_exists('is_feature_supplier_portal_enabled') && !is_feature_supplier_portal_enabled()) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Supplier Portal Offline - Cinnamon Lanka</title>
        <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                margin: 0;
                font-family: 'Poppins', sans-serif;
                background: linear-gradient(135deg, #1E1510 0%, #2A1D16 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                box-sizing: border-box;
            }
            .offline-card {
                background: #ffffff;
                border-radius: 20px;
                max-width: 480px;
                width: 100%;
                padding: 44px 32px;
                text-align: center;
                box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            }
            .icon-bubble {
                width: 70px;
                height: 70px;
                border-radius: 50%;
                background: #fff7ed;
                color: #ea580c;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 28px;
                margin-bottom: 20px;
                border: 1.5px solid #fed7aa;
            }
            h1 {
                font-size: 22px;
                font-weight: 700;
                color: #1E1510;
                margin: 0 0 12px;
            }
            p {
                font-size: 13.5px;
                color: #64748b;
                line-height: 1.6;
                margin: 0 0 26px;
            }
            .btn-home {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 12px 28px;
                background: #B37812;
                color: #fff;
                border-radius: 10px;
                font-size: 14px;
                font-weight: 600;
                text-decoration: none;
                transition: 0.2s;
            }
            .btn-home:hover {
                background: #96600A;
            }
        </style>
    </head>
    <body>
        <div class="offline-card">
            <div class="icon-bubble">
                <i class="fas fa-store-slash"></i>
            </div>
            <h1>Supplier Portal Offline</h1>
            <p>
                The Supplier Management Workspace is currently disabled for maintenance or administrative review. Please check back later or contact administrator support for assistance.
            </p>
            <a href="<?php echo BASE_URL; ?>" class="btn-home">
                <i class="fas fa-home"></i> Return to Homepage
            </a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Check if status modal data was set from an unapproved login attempt
$statusModal = $_SESSION['supplier_status_modal'] ?? null;
unset($_SESSION['supplier_status_modal']);

// Preserved login email/code from failed attempt (prevents typed credentials from disappearing)
$savedLoginEmail = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_email']);
$hasError = !empty($_SESSION['error']);

// Redirect if already logged in and verified
if (!empty($_SESSION['supplier_id']) && ($_SESSION['supplier_status'] ?? '') === 'verified') {
    header('Location: ' . BASE_URL . 'supplier/index.php');
    exit;
}

// Handle login post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../controllers/SupplierAuthController.php';
    $auth = new SupplierAuthController();
    $auth->login();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Login - Cinnamon Lanka Export Marketplace</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --cl-gold: #B37812;
            --cl-gold-hover: #96600A;
            --cl-dark: #1E1510;
        }
        body {
            background: linear-gradient(135deg, #1E1510 0%, #2D1E16 50%, #992E00 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Poppins', sans-serif;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 440px;
            padding: 38px 36px;
            box-sizing: border-box;
            transition: all 0.25s ease;
        }
        @media (max-width: 480px) {
            body { padding: 16px 12px; }
            .login-card {
                padding: 28px 20px;
                border-radius: 14px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            }
            .login-header h2 { font-size: 20px; }
        }
        @media (min-width: 1400px) {
            .login-card {
                max-width: 460px;
                padding: 44px 40px;
            }
        }
        .login-header {
            text-align: center;
            margin-bottom: 26px;
        }
        .login-header img {
            height: 48px;
            margin-bottom: 12px;
        }
        .login-header h2 {
            font-size: 22px;
            color: #1E1510;
            font-weight: 700;
        }
        .login-header p {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            margin-bottom: 8px;
        }
        .form-input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.2s;
            box-sizing: border-box;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--cl-gold);
            box-shadow: 0 0 0 3px rgba(179,120,18,0.15);
        }
        .form-input.is-invalid {
            border-color: #dc2626 !important;
            background-color: #fffbfa !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
        }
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
        .btn-submit {
            width: 100%;
            background: var(--cl-gold);
            color: #fff;
            padding: 13px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 8px;
        }
        .btn-submit:hover {
            background: var(--cl-gold-hover);
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
            color: #991b1b;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            animation: clShake 0.4s ease;
        }
        @keyframes clShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
        .alert-dismiss-btn {
            background: none;
            border: none;
            color: #991b1b;
            cursor: pointer;
            font-size: 18px;
            line-height: 1;
            padding: 0 4px;
            opacity: 0.65;
            transition: opacity 0.15s;
        }
        .alert-dismiss-btn:hover {
            opacity: 1;
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #16a34a;
            color: #166534;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        /* Supplier Status Overlay Modal - Fully Responsive across All Screens */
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
            max-width: 580px;
            width: 100%;
            margin: auto;
            box-shadow: 0 25px 60px -10px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.1);
            overflow: hidden;
            position: relative;
            animation: clModalZoom 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @media (min-width: 1400px) {
            .cl-modal-card {
                max-width: 620px;
            }
        }
        @keyframes clFadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes clModalZoom { from { opacity: 0; transform: scale(0.92) translateY(20px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .cl-status-banner {
            padding: 30px 26px 24px;
            text-align: center;
            color: #ffffff;
            position: relative;
        }
        .cl-status-banner.pending { background: linear-gradient(135deg, #1E1510 0%, #2A1D16 50%, #992E00 100%); }
        .cl-status-banner.review { background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #1d4ed8 100%); }
        .cl-status-banner.rejected { background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 50%, #b91c1c 100%); }
        .cl-status-banner.suspended { background: linear-gradient(135deg, #18181b 0%, #27272a 50%, #3f3f46 100%); }
        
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

        .cl-status-icon-circle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #ffffff;
        }
        .cl-status-icon-circle.pending { background: #f59e0b; box-shadow: 0 0 0 6px rgba(245, 158, 11, 0.25); }
        .cl-status-icon-circle.review { background: #3b82f6; box-shadow: 0 0 0 6px rgba(59, 130, 246, 0.25); }
        .cl-status-icon-circle.rejected { background: #ef4444; box-shadow: 0 0 0 6px rgba(239, 68, 68, 0.25); }
        .cl-status-icon-circle.suspended { background: #64748b; box-shadow: 0 0 0 6px rgba(100, 116, 139, 0.25); }

        .cl-status-banner h2 { font-size: 20px; font-weight: 700; margin: 0 0 6px; color: #ffffff; }
        .cl-status-banner p { font-size: 13px; color: #E2D7C8; margin: 0; line-height: 1.4; }
        .cl-modal-close-btn {
            position: absolute;
            top: 14px;
            right: 16px;
            background: rgba(255,255,255,0.12);
            border: none;
            color: #ffffff;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .cl-modal-close-btn:hover { background: rgba(255,255,255,0.25); }
        .cl-modal-body { padding: 24px 26px 28px; }
        .cl-status-badge-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }
        .cl-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
        }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-review { background: #dbeafe; color: #1d4ed8; }
        .badge-rejected { background: #fee2e2; color: #b91c1c; }
        .badge-suspended { background: #f1f5f9; color: #475569; }

        .cl-detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 18px;
            font-size: 12.5px;
        }
        .cl-detail-cell {
            background: #fafaf9;
            border: 1px solid #f5f5f4;
            border-radius: 8px;
            padding: 10px 12px;
        }
        .cl-detail-cell span {
            display: block;
            font-size: 10.5px;
            color: #78716c;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .cl-detail-cell strong {
            display: block;
            color: #1c1917;
            font-size: 13px;
        }

        .cl-pipeline-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 18px;
        }
        .cl-pipeline-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            text-align: center;
        }
        .cl-step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        .cl-step-dot {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
        }
        .cl-step-dot.done { background: #10b981; color: #fff; }
        .cl-step-dot.active { background: #f59e0b; color: #fff; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2); }
        .cl-step-dot.pending { background: #e2e8f0; color: #94a3b8; }
        .cl-step-dot.rejected { background: #ef4444; color: #fff; }
        .cl-step-text { font-size: 10px; font-weight: 600; color: #64748b; line-height: 1.2; }

        .cl-admin-notes-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 12.5px;
            line-height: 1.45;
            margin-bottom: 18px;
        }
        .cl-status-notice {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            color: #1e40af;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 12px;
            line-height: 1.45;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .cl-status-notice i { font-size: 16px; color: #3b82f6; flex-shrink: 0; margin-top: 1px; }

        .cl-modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .cl-btn-primary {
            background: var(--cl-gold);
            color: #fff;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        .cl-btn-primary:hover { background: var(--cl-gold-hover); }
        .cl-btn-secondary {
            background: #f1f5f9;
            color: #475569;
            padding: 11px 18px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            cursor: pointer;
        }
        .cl-btn-secondary:hover { background: #e2e8f0; color: #1e293b; }

        /* Small screen responsive adjustments */
        @media (max-width: 540px) {
            .cl-modal-overlay { padding: 14px 10px; }
            .cl-modal-card { border-radius: 14px; }
            .cl-status-banner { padding: 22px 16px 18px; }
            .cl-modal-white-logo { height: 32px; max-width: 140px; }
            .cl-status-icon-circle { width: 54px; height: 54px; font-size: 24px; margin-bottom: 10px; }
            .cl-status-banner h2 { font-size: 18px; }
            .cl-status-banner p { font-size: 12px; }
            .cl-modal-body { padding: 16px 14px 20px; }
            .cl-status-badge-row { flex-direction: column; align-items: flex-start; gap: 8px; }
            .cl-status-badge-row > div:last-child { text-align: left !important; }
            .cl-detail-grid { grid-template-columns: 1fr; gap: 8px; }
            .cl-detail-cell strong { word-break: break-all; }
            .cl-pipeline-steps { grid-template-columns: repeat(2, 1fr); gap: 10px 8px; }
            .cl-modal-actions { flex-direction: column; width: 100%; gap: 8px; }
            .cl-modal-actions .cl-btn-primary,
            .cl-modal-actions .cl-btn-secondary { width: 100%; box-sizing: border-box; text-align: center; justify-content: center; }
        }
    </style>
</head>
<body>
<?php if (!empty($statusModal)): ?>
    <?php
    $sStatus = $statusModal['status'] ?? 'pending_review';
    $sName = $statusModal['name'] ?? 'Supplier';
    $sCode = $statusModal['code'] ?? 'SL-SUP-0000';
    $sEmail = $statusModal['email'] ?? '';
    $sDate = !empty($statusModal['created_at']) ? date('M d, Y', strtotime($statusModal['created_at'])) : date('M d, Y');
    $sNotes = trim($statusModal['admin_notes'] ?? '');

    $bannerTheme = 'pending';
    $iconName = 'fa-hourglass-half';
    $statusTitle = 'Application Pending Admin Review';
    $statusDesc = 'Your credentials are valid, but your supplier account has not been approved by the Admin yet.';
    $badgeClass = 'badge-pending';
    $badgeLabel = 'Pending Admin Review';

    if ($sStatus === 'under_review') {
        $bannerTheme = 'review';
        $iconName = 'fa-search';
        $statusTitle = 'Application Under Active Review';
        $statusDesc = 'The Export Compliance desk is currently checking your submitted business and identity documents.';
        $badgeClass = 'badge-review';
        $badgeLabel = 'Under Active Review';
    } elseif ($sStatus === 'rejected') {
        $bannerTheme = 'rejected';
        $iconName = 'fa-times-circle';
        $statusTitle = 'Application Not Approved';
        $statusDesc = 'The Admin team reviewed your application and was unable to approve it for the export marketplace.';
        $badgeClass = 'badge-rejected';
        $badgeLabel = 'Application Rejected';
    } elseif ($sStatus === 'suspended') {
        $bannerTheme = 'suspended';
        $iconName = 'fa-ban';
        $statusTitle = 'Account Suspended';
        $statusDesc = 'Your supplier account is temporarily suspended. Please reach out to Cinnamon Lanka support.';
        $badgeClass = 'badge-suspended';
        $badgeLabel = 'Suspended';
    }
    ?>
    <!-- Live Supplier Application Status Overlay -->
    <div class="cl-modal-overlay" id="clSupplierStatusOverlay">
        <div class="cl-modal-card">
            <div class="cl-status-banner <?php echo $bannerTheme; ?>">
                <button type="button" class="cl-modal-close-btn" onclick="closeStatusOverlay()" title="Close">&times;</button>
                <div class="cl-modal-logo-wrap">
                    <img src="<?php echo BASE_URL; ?>assets/images/logobottom.png" alt="Cinnamon Lanka" class="cl-modal-white-logo">
                </div>
                <div class="cl-status-icon-circle <?php echo $bannerTheme; ?>">
                    <i class="fas <?php echo $iconName; ?>"></i>
                </div>
                <h2><?php echo htmlspecialchars($statusTitle); ?></h2>
                <p><?php echo htmlspecialchars($statusDesc); ?></p>
            </div>

            <div class="cl-modal-body">
                <div class="cl-status-badge-row">
                    <div>
                        <span style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:600; display:block;">Current Status</span>
                        <span class="cl-status-badge <?php echo $badgeClass; ?>">
                            <i class="fas <?php echo $iconName; ?>"></i> <?php echo htmlspecialchars($badgeLabel); ?>
                        </span>
                    </div>
                    <div style="text-align:right;">
                        <span style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:600; display:block;">Supplier Code</span>
                        <strong style="font-size:14px; color:#1E1510;"><?php echo htmlspecialchars($sCode); ?></strong>
                    </div>
                </div>

                <div class="cl-detail-grid">
                    <div class="cl-detail-cell">
                        <span>Store / Brand</span>
                        <strong><?php echo htmlspecialchars($sName); ?></strong>
                    </div>
                    <div class="cl-detail-cell">
                        <span>Registered Email</span>
                        <strong><?php echo htmlspecialchars($sEmail); ?></strong>
                    </div>
                    <div class="cl-detail-cell">
                        <span>Submission Date</span>
                        <strong><?php echo htmlspecialchars($sDate); ?></strong>
                    </div>
                    <div class="cl-detail-cell">
                        <span>Catalog Access</span>
                        <strong style="color:<?php echo $sStatus === 'verified' ? '#10b981' : '#dc2626'; ?>;">
                            <?php echo $sStatus === 'verified' ? 'Active & Published' : 'Gated until Approval'; ?>
                        </strong>
                    </div>
                </div>

                <!-- Approval Workflow Pipeline Tracker -->
                <div class="cl-pipeline-box">
                    <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#475569; margin-bottom:10px; display:flex; align-items:center; gap:6px;">
                        <i class="fas fa-tasks" style="color:var(--cl-gold);"></i> Verification Progress
                    </div>
                    <div class="cl-pipeline-steps">
                        <div class="cl-step-item">
                            <div class="cl-step-dot done"><i class="fas fa-check"></i></div>
                            <div class="cl-step-text">Submitted</div>
                        </div>
                        <div class="cl-step-item">
                            <div class="cl-step-dot <?php echo $sStatus === 'rejected' ? 'rejected' : ($sStatus === 'under_review' ? 'active' : ($sStatus === 'pending_review' ? 'active' : 'pending')); ?>">
                                <?php echo $sStatus === 'rejected' ? '<i class="fas fa-times"></i>' : ($sStatus === 'under_review' ? '<i class="fas fa-search"></i>' : '2'); ?>
                            </div>
                            <div class="cl-step-text">Document Check</div>
                        </div>
                        <div class="cl-step-item">
                            <div class="cl-step-dot pending">3</div>
                            <div class="cl-step-text">Bank Verification</div>
                        </div>
                        <div class="cl-step-item">
                            <div class="cl-step-dot pending">4</div>
                            <div class="cl-step-text">Activation</div>
                        </div>
                    </div>
                </div>

                <?php if ($sNotes !== ''): ?>
                <div class="cl-admin-notes-box">
                    <strong><i class="fas fa-comment-dots" style="margin-right:6px;"></i> Feedback from Admin:</strong><br>
                    <?php echo nl2br(htmlspecialchars($sNotes)); ?>
                </div>
                <?php endif; ?>

                <div class="cl-status-notice">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        Per marketplace policy, all supplier registrations must be verified by the Admin team before products can be listed or export orders processed.
                        You will receive an email once your verification is completed.
                    </div>
                </div>

                <div class="cl-modal-actions">
                    <button type="button" class="cl-btn-secondary" onclick="closeStatusOverlay()">
                        <i class="fas fa-arrow-left"></i> Close &amp; Sign In Another Account
                    </button>
                    <a href="mailto:support@cinnamonlanka.com?subject=Supplier%20Application%20Inquiry%20<?php echo urlencode($sCode); ?>" class="cl-btn-primary">
                        <i class="fas fa-envelope"></i> Contact Export Desk
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
    function closeStatusOverlay() {
        var el = document.getElementById('clSupplierStatusOverlay');
        if (el) el.style.display = 'none';
        document.body.style.overflow = '';
    }
    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('clSupplierStatusOverlay')) {
            document.body.style.overflow = 'hidden';
        }
    });
    </script>
<?php endif; ?>
    <div class="login-card">
        <div class="login-header">
            <a href="<?php echo BASE_URL; ?>">
                <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="Cinnamon Lanka">
            </a>
            <h2>Supplier Portal Login</h2>
            <p>Access your products, orders & export payouts</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-error" id="supplierLoginAlert">
                <div style="display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-exclamation-circle" style="font-size:15px; flex-shrink:0;"></i>
                    <span><?php echo htmlspecialchars($_SESSION['error']); ?></span>
                </div>
                <button type="button" class="alert-dismiss-btn" onclick="document.getElementById('supplierLoginAlert').style.display='none'" title="Dismiss error">&times;</button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success" id="supplierLoginSuccess">
                <div style="display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-check-circle" style="font-size:15px; flex-shrink:0;"></i>
                    <span><?php echo htmlspecialchars($_SESSION['success']); ?></span>
                </div>
                <button type="button" class="alert-dismiss-btn" style="color:#166534;" onclick="document.getElementById('supplierLoginSuccess').style.display='none'" title="Dismiss">&times;</button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <form method="POST" action="<?php echo BASE_URL; ?>supplier/login.php">
            <div class="form-group">
                <label class="form-label">Email Address or Supplier Code</label>
                <input type="text" name="email" class="form-input <?php echo $hasError ? 'is-invalid' : ''; ?>" placeholder="e.g. supplier@cinnamonlanka.com or SL-SUP-1001" value="<?php echo htmlspecialchars($savedLoginEmail ?: ($_GET['email'] ?? ($statusModal['email'] ?? ''))); ?>" required autofocus>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label class="form-label" for="supplierLoginPassword">Password</label>
                <div class="pwd-input-group">
                    <input type="password" id="supplierLoginPassword" name="password" class="form-input <?php echo $hasError ? 'is-invalid' : ''; ?>" placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="pwd-toggle-btn" onclick="togglePasswordVisibility('supplierLoginPassword', 'toggleIconLogin')" aria-label="Show or hide password" title="Show or hide password">
                        <i class="fas fa-eye" id="toggleIconLogin"></i>
                    </button>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; margin-bottom: 22px;">
                <a href="<?php echo BASE_URL; ?>supplier/forgot-password.php" style="color:var(--cl-gold); font-size:12.5px; font-weight:600; text-decoration:none; transition:color 0.15s;" onmouseover="this.style.color='var(--cl-gold-hover)'" onmouseout="this.style.color='var(--cl-gold)'">
                    Forgot Password?
                </a>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-sign-in-alt"></i>
                <span>Sign In to Supplier Portal</span>
            </button>
        </form>

        <div style="margin-top:24px; text-align:center; font-size:13px; color:#64748b;">
            Not a registered supplier yet? 
            <a href="<?php echo BASE_URL; ?>supplier/register.php" style="color:var(--cl-gold); font-weight:600; text-decoration:none;">Apply to Become a Supplier</a>
        </div>

        <div style="margin-top:16px; text-align:center; font-size:12px;">
            <a href="<?php echo BASE_URL; ?>" style="color:#94a3b8; text-decoration:none;">
                <i class="fas fa-arrow-left"></i> Back to Cinnamon Lanka Marketplace
            </a>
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
    </script>
</body>
</html>
