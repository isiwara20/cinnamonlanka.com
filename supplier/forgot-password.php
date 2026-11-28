<?php
/**
 * Supplier Portal - Forgot Password
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/app.php';

// Flash messages
$fpError = $_SESSION['fp_error'] ?? '';
$fpSuccess = $_SESSION['fp_success'] ?? '';
$fpEmail = $_SESSION['fp_email'] ?? '';
unset($_SESSION['fp_error'], $_SESSION['fp_success'], $_SESSION['fp_email']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Password Assistance - Cinnamon Lanka Export Marketplace</title>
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
            margin: 0;
            box-sizing: border-box;
        }
        .fp-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.35);
            width: 100%;
            max-width: 460px;
            padding: 38px 36px;
            box-sizing: border-box;
            animation: clFadeIn 0.3s ease;
        }
        @keyframes clFadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 480px) {
            body { padding: 16px 12px; }
            .fp-card {
                padding: 28px 20px;
                border-radius: 14px;
            }
            .fp-header h2 { font-size: 20px; }
        }
        .fp-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .fp-logo-wrap {
            text-align: center;
            margin-bottom: 16px;
        }
        .fp-logo-wrap img {
            height: 48px;
            width: auto;
            max-width: 180px;
            object-fit: contain;
            display: inline-block;
        }
        .fp-header h2 {
            font-size: 22px;
            color: #1E1510;
            font-weight: 700;
            margin: 0 0 6px;
        }
        .fp-header p {
            font-size: 13px;
            color: #64748b;
            margin: 0;
            line-height: 1.45;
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
            font-family: inherit;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--cl-gold);
            box-shadow: 0 0 0 3px rgba(179,120,18,0.15);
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
            font-size: 12.5px;
            margin-bottom: 20px;
            line-height: 1.45;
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
            line-height: 1.45;
        }
        .policy-notice {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 11px 14px;
            font-size: 12px;
            color: #475569;
            line-height: 1.45;
            margin-bottom: 20px;
            display: flex;
            gap: 8px;
            align-items: flex-start;
        }
        .policy-notice i {
            color: var(--cl-gold);
            margin-top: 2px;
            flex-shrink: 0;
        }
        .back-link {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
        }
        .back-link a {
            color: #64748b;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }
        .back-link a:hover {
            color: var(--cl-gold);
        }
    </style>
</head>
<body>
    <div class="fp-card">
        <div class="fp-header">
            <div class="fp-logo-wrap">
                <a href="<?php echo BASE_URL; ?>">
                    <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="Cinnamon Lanka">
                </a>
            </div>
            <h2>Supplier Password Assistance</h2>
            <p>Enter your registered email address or Supplier Code to receive a secure password reset link.</p>
        </div>

        <?php if ($fpError): ?>
            <div class="alert-error">
                <div style="display:flex; align-items:flex-start; gap:8px;">
                    <i class="fas fa-exclamation-circle" style="font-size:15px; margin-top:2px; flex-shrink:0;"></i>
                    <span><?php echo htmlspecialchars($fpError); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($fpSuccess): ?>
            <div class="alert-success">
                <div style="display:flex; align-items:flex-start; gap:8px;">
                    <i class="fas fa-check-circle" style="font-size:15px; margin-top:2px; flex-shrink:0;"></i>
                    <span><?php echo htmlspecialchars($fpSuccess); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="policy-notice">
            <i class="fas fa-shield-alt"></i>
            <div>
                <strong>Export Verification Policy:</strong> Password reset is available for <strong>reviewed &amp; approved</strong> suppliers only. If your application is pending review, your account is gated until Admin approval.
            </div>
        </div>

        <form method="POST" action="<?php echo BASE_URL; ?>controllers/SupplierAuthController.php">
            <input type="hidden" name="action" value="forgot_password">

            <div class="form-group">
                <label class="form-label" for="supplierEmail">Email Address or Supplier Code</label>
                <input type="text" id="supplierEmail" name="email" class="form-input" placeholder="e.g. supplier@cinnamonlanka.com or SL-SUP-1001" value="<?php echo htmlspecialchars($fpEmail); ?>" required autofocus>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-paper-plane"></i> Send Password Reset Link
            </button>
        </form>

        <div class="back-link">
            <a href="<?php echo BASE_URL; ?>supplier/login.php">
                <i class="fas fa-arrow-left"></i> Back to Supplier Login
            </a>
        </div>
    </div>
</body>
</html>
