<?php
/**
 * Administrator Two-Factor Authentication Verification (SRS 2FA)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/AdminDAL.php';
require_once __DIR__ . '/../helpers/admin_auth.php';

// Verify that a 2FA session is pending
if (empty($_SESSION['admin_2fa_pending']) || empty($_SESSION['admin_2fa_id'])) {
    if (!empty($_SESSION['is_admin'])) {
        header('Location: ' . BASE_URL . 'admin/index.php');
    } else {
        header('Location: ' . BASE_URL . 'login.php');
    }
    exit;
}

$adminDAL = new AdminDAL();
$adminId = (int)$_SESSION['admin_2fa_id'];
$adminEmail = $_SESSION['admin_2fa_email'] ?? '';
$adminName = $_SESSION['admin_2fa_name'] ?? 'Administrator';
$adminRole = $_SESSION['admin_2fa_role'] ?? 'super_admin';

$error = '';
$message = '';

// Handle OTP submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify_otp';

    if ($action === 'verify_otp') {
        $code = trim($_POST['otp_code'] ?? '');
        $code = preg_replace('/\D+/', '', $code);

        if (strlen($code) !== 6) {
            $error = 'Please enter a valid 6-digit verification code.';
        } elseif ($adminDAL->verifyTwoFactorCode($adminId, $code)) {
            // Verification successful: clear OTP code and promote session
            $adminDAL->clearTwoFactorCode($adminId);

            $_SESSION['user_id'] = $adminId;
            $_SESSION['user_name'] = $adminName;
            $_SESSION['user_email'] = $adminEmail;
            $_SESSION['user_role'] = $adminRole;
            $_SESSION['is_admin'] = true;
            $_SESSION['logged_in'] = true;

            // Clear temporary 2FA state
            unset(
                $_SESSION['admin_2fa_pending'],
                $_SESSION['admin_2fa_id'],
                $_SESSION['admin_2fa_name'],
                $_SESSION['admin_2fa_email'],
                $_SESSION['admin_2fa_role'],
                $_SESSION['admin_2fa_remember'],
                $_SESSION['admin_2fa_dev_code']
            );

            // Redirect to admin dashboard
            header('Location: ' . BASE_URL . 'admin/index.php');
            exit;
        } else {
            $error = 'Invalid or expired verification code. Please check your email or request a new code.';
        }
    } elseif ($action === 'resend_otp') {
        $newCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $adminDAL->setTwoFactorCode($adminId, $newCode, 10);
        admin_send_2fa_email($adminEmail, $adminName, $newCode);
        $_SESSION['admin_2fa_dev_code'] = $newCode;
        $message = 'A new 6-digit security code has been dispatched to your email.';
    }
}

// Mask email for privacy display
$emailParts = explode('@', $adminEmail);
$maskedEmail = '';
if (count($emailParts) === 2) {
    $userPart = $emailParts[0];
    $domainPart = $emailParts[1];
    $maskedUser = strlen($userPart) > 2 ? substr($userPart, 0, 2) . str_repeat('*', max(3, strlen($userPart) - 2)) : $userPart . '***';
    $maskedEmail = $maskedUser . '@' . $domainPart;
} else {
    $maskedEmail = 'your email';
}

$devCode = $_SESSION['admin_2fa_dev_code'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication - <?php echo ADMIN_BRAND; ?> Portal</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #0d1137 0%, #1a1f4e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #333;
        }
        .twofa-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
            max-width: 460px;
            width: 100%;
            overflow: hidden;
            animation: fadeIn 0.3s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .twofa-header {
            background: #0d1137;
            padding: 32px 24px 26px;
            text-align: center;
            position: relative;
        }
        .twofa-header .shield-icon {
            width: 64px;
            height: 64px;
            background: rgba(179, 120, 18, 0.15);
            border: 2px solid #B37812;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #B37812;
            font-size: 26px;
            margin-bottom: 14px;
        }
        .twofa-header h2 {
            color: #ffffff;
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .twofa-header p {
            color: #94a3b8;
            font-size: 12px;
        }
        .twofa-body {
            padding: 32px 28px;
        }
        .twofa-alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 12.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            line-height: 1.4;
        }
        .twofa-alert.error {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            color: #b91c1c;
        }
        .twofa-alert.success {
            background: #ecfdf5;
            border: 1px solid #d1fae5;
            color: #047857;
        }
        .otp-input-wrap {
            margin-bottom: 24px;
            text-align: center;
        }
        .otp-input-wrap label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 10px;
        }
        .otp-input {
            width: 100%;
            max-width: 280px;
            padding: 14px 18px;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 12px;
            text-align: center;
            font-family: 'Courier New', monospace;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            outline: none;
            transition: all 0.2s;
            color: #0d1137;
        }
        .otp-input:focus {
            border-color: #B37812;
            box-shadow: 0 0 0 4px rgba(179, 120, 18, 0.15);
        }
        .btn-verify {
            width: 100%;
            padding: 14px;
            background: #B37812;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-verify:hover {
            background: #96600A;
        }
        .btn-verify:active {
            transform: scale(0.99);
        }
        .twofa-footer {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
        }
        .btn-resend {
            background: none;
            border: none;
            color: #B37812;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px;
        }
        .btn-resend:hover {
            text-decoration: underline;
        }
        .btn-cancel {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
        }
        .btn-cancel:hover {
            color: #ef4444;
        }
        .dev-badge {
            margin-top: 16px;
            padding: 10px 14px;
            background: #fffbeb;
            border: 1px dashed #f59e0b;
            border-radius: 8px;
            font-size: 11px;
            color: #92400e;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="twofa-card">
        <div class="twofa-header">
            <div class="shield-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2>Two-Factor Authentication</h2>
            <p>High-security verification for administrator access</p>
        </div>

        <div class="twofa-body">
            <?php if ($error): ?>
            <div class="twofa-alert error">
                <i class="fas fa-exclamation-circle" style="font-size:16px; flex-shrink:0;"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <?php if ($message): ?>
            <div class="twofa-alert success">
                <i class="fas fa-check-circle" style="font-size:16px; flex-shrink:0;"></i>
                <span><?php echo htmlspecialchars($message); ?></span>
            </div>
            <?php endif; ?>

            <p style="font-size:13px; color:#475569; line-height:1.6; margin-bottom:20px; text-align:center;">
                A 6-digit security verification code has been dispatched to <br>
                <strong style="color:#0d1137;"><?php echo htmlspecialchars($maskedEmail); ?></strong>.
            </p>

            <form method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <div class="otp-input-wrap">
                    <label for="otpCode">ENTER 6-DIGIT CODE</label>
                    <input 
                        type="text" 
                        id="otpCode" 
                        name="otp_code" 
                        class="otp-input" 
                        maxlength="6" 
                        pattern="[0-9]{6}" 
                        inputmode="numeric" 
                        autocomplete="one-time-code" 
                        placeholder="••••••" 
                        required 
                        autofocus
                    >
                </div>

                <button type="submit" class="btn-verify">
                    <i class="fas fa-lock-open"></i> Verify &amp; Continue
                </button>
            </form>

            <?php if ($devCode): ?>
            <div class="dev-badge">
                <i class="fas fa-terminal"></i> <strong>Dev Mode (Localhost):</strong> Verification Code: <strong><?php echo htmlspecialchars($devCode); ?></strong>
            </div>
            <?php endif; ?>

            <div class="twofa-footer">
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="action" value="resend_otp">
                    <button type="submit" class="btn-resend">
                        <i class="fas fa-redo-alt"></i> Resend Code
                    </button>
                </form>
                <a href="<?php echo BASE_URL; ?>login.php" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>

    <script>
        // Auto-select text and format numeric only
        const otpInput = document.getElementById('otpCode');
        if (otpInput) {
            otpInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/\D/g, '').substring(0, 6);
                if (this.value.length === 6) {
                    this.form.submit();
                }
            });
        }
    </script>
</body>
</html>
