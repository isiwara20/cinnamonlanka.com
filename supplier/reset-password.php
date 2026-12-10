<?php
/**
 * Supplier Portal - Reset Password
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/PasswordResetDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

$token = trim($_GET['token'] ?? '');
$resetError = $_SESSION['reset_error'] ?? '';
$resetSuccess = $_SESSION['reset_success'] ?? '';
unset($_SESSION['reset_error'], $_SESSION['reset_success']);

$tokenValid = false;
$supplierName = '';

if (empty($token)) {
    $resetError = $resetError ?: 'Invalid or missing password reset token.';
} else {
    $resetDAL = new PasswordResetDAL();
    $resetRecord = $resetDAL->findValidToken($token);
    if (!$resetRecord) {
        $resetError = $resetError ?: 'This password reset link has expired or is invalid. Please request a new one.';
    } else {
        $supplierDAL = new SupplierDAL();
        $supplier = $supplierDAL->getByEmail($resetRecord['email']);
        if (!$supplier) {
            $resetError = $resetError ?: 'No supplier account found associated with this reset link.';
        } elseif (!in_array(strtolower(trim((string)($supplier['status'] ?? ''))), ['verified', 'approved', 'active'], true)) {
            $resetError = $resetError ?: 'Password reset is only permitted for verified suppliers approved by Admin. Your application is not yet approved.';
        } else {
            $tokenValid = true;
            $supplierName = $supplier['store_name'] ?? $supplier['business_name'] ?? $supplier['full_name'] ?? 'Supplier';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Supplier Password - Cinnamon Lanka Export Marketplace</title>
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
        .reset-card {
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
            .reset-card {
                padding: 28px 20px;
                border-radius: 14px;
            }
            .reset-header h2 { font-size: 20px; }
        }
        .reset-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .reset-logo-wrap {
            text-align: center;
            margin-bottom: 16px;
        }
        .reset-logo-wrap img {
            height: 48px;
            width: auto;
            max-width: 180px;
            object-fit: contain;
            display: inline-block;
        }
        .reset-header h2 {
            font-size: 22px;
            color: #1E1510;
            font-weight: 700;
            margin: 0 0 6px;
        }
        .reset-header p {
            font-size: 13px;
            color: #64748b;
            margin: 0;
            line-height: 1.45;
        }
        .form-group {
            margin-bottom: 18px;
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
            gap: 8px;
            margin-top: 6px;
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
    <div class="reset-card">
        <div class="reset-header">
            <div class="reset-logo-wrap">
                <a href="<?php echo BASE_URL; ?>">
                    <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="Cinnamon Lanka">
                </a>
            </div>
            <h2>Set New Supplier Password</h2>
            <?php if ($supplierName): ?>
                <p>Welcome back, <strong><?php echo htmlspecialchars($supplierName); ?></strong>. Enter your new password below.</p>
            <?php else: ?>
                <p>Create a secure password for your verified supplier account.</p>
            <?php endif; ?>
        </div>

        <?php if ($resetError): ?>
            <div class="alert-error">
                <div style="display:flex; align-items:flex-start; gap:8px;">
                    <i class="fas fa-exclamation-circle" style="font-size:15px; margin-top:2px; flex-shrink:0;"></i>
                    <span><?php echo htmlspecialchars($resetError); ?></span>
                </div>
            </div>
            <div style="text-align:center; margin-bottom:16px;">
                <a href="<?php echo BASE_URL; ?>supplier/forgot-password.php" style="color:var(--cl-gold); font-size:13px; font-weight:600; text-decoration:none;">
                    <i class="fas fa-redo"></i> Request a new reset link
                </a>
            </div>
        <?php endif; ?>

        <?php if ($resetSuccess): ?>
            <div class="alert-success">
                <div style="display:flex; align-items:flex-start; gap:8px;">
                    <i class="fas fa-check-circle" style="font-size:15px; margin-top:2px; flex-shrink:0;"></i>
                    <span><?php echo htmlspecialchars($resetSuccess); ?></span>
                </div>
            </div>
            <div class="back-link">
                <a href="<?php echo BASE_URL; ?>supplier/login.php" style="color:var(--cl-gold); font-weight:600;">
                    <i class="fas fa-sign-in-alt"></i> Proceed to Supplier Login
                </a>
            </div>
        <?php elseif ($tokenValid): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>controllers/SupplierAuthController.php">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="form-group">
                    <label class="form-label" for="newPassword">New Password</label>
                    <div class="pwd-input-group">
                        <input type="password" id="newPassword" name="password" class="form-input" placeholder="At least 6 characters" minlength="6" required autocomplete="new-password">
                        <button type="button" class="pwd-toggle-btn" onclick="togglePasswordVisibility('newPassword', 'eyeNew')" aria-label="Show or hide password" title="Show or hide password">
                            <i class="fas fa-eye" id="eyeNew"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirmPassword">Confirm New Password</label>
                    <div class="pwd-input-group">
                        <input type="password" id="confirmPassword" name="confirm_password" class="form-input" placeholder="Repeat your new password" minlength="6" required autocomplete="new-password">
                        <button type="button" class="pwd-toggle-btn" onclick="togglePasswordVisibility('confirmPassword', 'eyeConfirm')" aria-label="Show or hide password" title="Show or hide password">
                            <i class="fas fa-eye" id="eyeConfirm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-check-circle"></i> Save New Password &amp; Sign In
                </button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="<?php echo BASE_URL; ?>supplier/login.php">
                <i class="fas fa-arrow-left"></i> Back to Supplier Login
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
