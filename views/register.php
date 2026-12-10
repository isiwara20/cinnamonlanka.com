<?php
$pageTitle = "Register - Cinnamon Lanka";
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/recaptcha.php';
require_once __DIR__ . '/../helpers/phone.php';
$registerRecaptchaCfg = ezymart_recaptcha_config();
$pagePreloadImages = [asset_image_url('assets/images/login-couple2.png')];
require_once __DIR__ . '/partials/header.php';

// Get flash messages
$registerError = $_SESSION['register_error'] ?? '';
$registerSuccess = $_SESSION['register_success'] ?? '';
$registerName = $_SESSION['register_name'] ?? '';
$registerEmail = $_SESSION['register_email'] ?? '';
$registerPhone = $_SESSION['register_phone'] ?? '';
$registerPhoneParts = ezymart_split_phone($registerPhone, $_SESSION['register_phone_country_code'] ?? '+94');
unset($_SESSION['register_error'], $_SESSION['register_success'], $_SESSION['register_name'], $_SESSION['register_email'], $_SESSION['register_phone'], $_SESSION['register_phone_country_code']);
?>

<!-- Register Section -->
<section class="login-section">
    <div class="container">
        <div class="login-wrapper">
            <!-- Left: Register Form -->
            <div class="login-form-container">
                <h1>Create Your Account</h1>
                <p class="login-subtitle">Join Cinnamon Lanka and start your success journey</p>

                <!-- SUCCESS OVERLAY (WITH AUTO-REDIRECT TO LOGIN) -->
                <?php if ($registerSuccess): ?>
                <div class="cl-auth-overlay show" id="registerSuccessModal" role="dialog" aria-modal="true" style="display:flex;">
                    <div class="cl-auth-modal cl-auth-modal-success">
                        <div class="cl-auth-icon-wrap success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="cl-auth-modal-title">Account Created Successfully!</h3>
                        <p class="cl-auth-modal-desc"><?php echo htmlspecialchars($registerSuccess); ?></p>
                        
                        <div class="cl-auth-redirect-box">
                            <span class="cl-auth-countdown-text">Redirecting to login in <strong id="redirectCountdown">3</strong>s...</span>
                            <div class="cl-auth-progress-bar">
                                <div class="cl-auth-progress-fill" id="redirectProgress"></div>
                            </div>
                        </div>

                        <div class="cl-auth-modal-actions">
                            <a href="<?php echo BASE_URL; ?>login.php" class="cl-auth-btn cl-auth-btn-gold">
                                <span>Go to Login Now</span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ERROR OVERLAY (REPLACES INLINE ALERT & ACCEPTS CLIENT ERRORS) -->
                <div class="cl-auth-overlay <?php echo $registerError ? 'show' : ''; ?>" id="registerErrorModal" role="dialog" aria-modal="true" style="<?php echo $registerError ? 'display:flex;' : 'display:none;'; ?>">
                    <div class="cl-auth-modal cl-auth-modal-error">
                        <div class="cl-auth-icon-wrap error">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3 class="cl-auth-modal-title">Registration Notice</h3>
                        <p class="cl-auth-modal-desc" id="registerErrorDesc"><?php echo htmlspecialchars($registerError ?: 'An error occurred during registration.'); ?></p>
                        
                        <div class="cl-auth-modal-actions">
                            <button type="button" class="cl-auth-btn cl-auth-btn-danger" onclick="closeAuthOverlay('registerErrorModal')">
                                <i class="fas fa-redo-alt"></i>
                                <span>Dismiss & Try Again</span>
                            </button>
                        </div>
                    </div>
                </div>

                <form action="<?php echo BASE_URL; ?>controllers/AuthController.php" method="POST" class="login-form" data-turbo="false">
                    <input type="hidden" name="action" value="register">

                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" id="name" name="name" 
                                   placeholder="Enter your full name" 
                                   value="<?php echo htmlspecialchars($registerName); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" id="email" name="email" 
                                   placeholder="Enter your email" 
                                   value="<?php echo htmlspecialchars($registerEmail); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <div class="input-wrapper" style="gap:8px;">
                            <i class="fas fa-phone-alt input-icon"></i>
                            <select name="phone_country_code" id="phone_country_code" aria-label="Country Code" style="border:none; border-right:1px solid #e2e8f0; background:transparent; padding:8px 6px 8px 34px; font-size:13px; color:#1E1510; font-weight:600; max-width:155px; outline:none; cursor:pointer; flex-shrink:0;">
                                <?php echo ezymart_render_country_code_options($registerPhoneParts['code']); ?>
                            </select>
                            <input type="tel" id="phone" name="phone" 
                                   placeholder="77 123 4567" 
                                   value="<?php echo htmlspecialchars($registerPhoneParts['number']); ?>" style="padding-left:8px;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" 
                                   placeholder="Create a password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password', 'eyeIcon1')">
                                <i class="fas fa-eye" id="eyeIcon1"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   placeholder="Confirm your password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', 'eyeIcon2')">
                                <i class="fas fa-eye" id="eyeIcon2"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="terms" required>
                            <span>I agree to the <a href="<?php echo BASE_URL; ?>terms.php" class="forgot-password">Terms & Conditions</a> and <a href="<?php echo BASE_URL; ?>privacy.php" class="forgot-password">Privacy Policy</a></span>
                        </label>
                    </div>

                    <?php echo ezymart_recaptcha_widget_html($registerRecaptchaCfg, 'registerRecaptchaContainer', '0 0 18px 0'); ?>

                    <button type="submit" class="btn-login">
                        <span>Create Account</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="login-social-block" style="margin-top:20px;">
                    <div class="login-divider"><span>Or register with</span></div>
                    <div class="login-social-buttons">
                        <a href="<?php echo BASE_URL; ?>controllers/OAuthController.php?provider=google" class="login-social-btn login-social-btn--google" data-turbo="false" title="Sign up with Google">
                            <svg class="login-social-svg" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                            </svg>
                            <span>Google</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>controllers/OAuthController.php?provider=facebook" class="login-social-btn login-social-btn--facebook" data-turbo="false" title="Sign up with Facebook">
                            <svg class="login-social-svg" width="20" height="20" viewBox="0 0 24 24" fill="#ffffff" aria-hidden="true">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                            <span>Facebook</span>
                        </a>
                    </div>
                </div>

                <p class="register-link">
                    Already have an account? <a href="<?php echo BASE_URL; ?>login.php">Login Now</a>
                </p>
            </div>

            <!-- Right: Branding Panel -->
            <div class="login-brand-panel">
                <?php echo render_asset_image('assets/images/login-couple2.png', [
                    'alt' => 'Style That Defines You',
                    'class' => 'brand-panel-img',
                    'fetchpriority' => 'high',
                    'loading' => 'eager',
                    'decoding' => 'async',
                ]); ?>
            </div>
        </div>
    </div>
</section>

<style>
/* Register Auth Overlays */
.cl-auth-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.72);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    z-index: 9999999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
    animation: clAuthFadeIn 0.25s ease;
}
.cl-auth-overlay.show {
    display: flex !important;
}
@keyframes clAuthFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes clAuthScaleIn {
    from { opacity: 0; transform: scale(0.92) translateY(12px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.cl-auth-modal {
    background: #ffffff;
    border-radius: 20px;
    max-width: 440px;
    width: 100%;
    padding: 36px 28px 30px;
    text-align: center;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3), 0 0 0 1px rgba(0, 0, 0, 0.06);
    animation: clAuthScaleIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
    box-sizing: border-box;
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
}
.cl-auth-icon-wrap {
    width: 76px;
    height: 76px;
    border-radius: 50%;
    margin: 0 auto 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
}
.cl-auth-icon-wrap.success {
    background: #ecfdf5;
    color: #10b981;
    border: 3px solid #a7f3d0;
    box-shadow: 0 0 24px rgba(16, 185, 129, 0.22);
}
.cl-auth-icon-wrap.error {
    background: #fef2f2;
    color: #ef4444;
    border: 3px solid #fecaca;
    box-shadow: 0 0 24px rgba(239, 68, 68, 0.22);
}
.cl-auth-modal-title {
    font-size: 21px;
    font-weight: 700;
    color: #1E1510;
    margin: 0 0 10px 0;
    line-height: 1.3;
}
.cl-auth-modal-desc {
    font-size: 14px;
    color: #64748b;
    line-height: 1.55;
    margin: 0 0 22px 0;
    word-break: break-word;
}
.cl-auth-redirect-box {
    background: #f8fafc;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 24px;
    border: 1px solid #e2e8f0;
}
.cl-auth-countdown-text {
    font-size: 13px;
    color: #475569;
    font-weight: 500;
    display: block;
    margin-bottom: 8px;
}
.cl-auth-countdown-text strong {
    color: var(--cl-gold, #B37812);
    font-size: 15px;
    font-weight: 700;
}
.cl-auth-progress-bar {
    height: 4px;
    background: #e2e8f0;
    border-radius: 2px;
    overflow: hidden;
    width: 100%;
}
.cl-auth-progress-fill {
    height: 100%;
    width: 100%;
    background: linear-gradient(90deg, var(--cl-gold, #B37812), #10b981);
    transform-origin: left;
    transition: transform 3000ms linear;
    transform: scaleX(1);
}
.cl-auth-modal-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cl-auth-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 14px 22px;
    font-size: 14.5px;
    font-weight: 600;
    border-radius: 10px;
    cursor: pointer;
    text-decoration: none;
    border: none;
    transition: all 0.2s ease;
    box-sizing: border-box;
}
.cl-auth-btn-gold {
    background: var(--cl-gold, #B37812);
    color: #ffffff !important;
    box-shadow: 0 4px 14px rgba(179, 120, 18, 0.3);
}
.cl-auth-btn-gold:hover {
    background: #96600A;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(179, 120, 18, 0.45);
}
.cl-auth-btn-danger {
    background: #ef4444;
    color: #ffffff !important;
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.3);
}
.cl-auth-btn-danger:hover {
    background: #dc2626;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(239, 68, 68, 0.45);
}
</style>

<script>
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    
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

function closeAuthOverlay(id) {
    var overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.remove('show');
        overlay.style.display = 'none';
    }
}

function showClientError(msg) {
    var errModal = document.getElementById('registerErrorModal');
    var desc = document.getElementById('registerErrorDesc');
    if (desc) desc.textContent = msg;
    if (errModal) {
        errModal.classList.add('show');
        errModal.style.display = 'flex';
    }
}

// Auto redirect countdown on success & client validation
document.addEventListener('DOMContentLoaded', function() {
    var successModal = document.getElementById('registerSuccessModal');
    if (successModal) {
        var countdownEl = document.getElementById('redirectCountdown');
        var progressEl = document.getElementById('redirectProgress');
        var secondsLeft = 3;
        
        if (progressEl) {
            requestAnimationFrame(function() {
                progressEl.style.transform = 'scaleX(0)';
            });
        }
        
        var timer = setInterval(function() {
            secondsLeft--;
            if (countdownEl) countdownEl.textContent = secondsLeft;
            if (secondsLeft <= 0) {
                clearInterval(timer);
                window.location.href = '<?php echo BASE_URL; ?>login.php';
            }
        }, 1000);
    }

    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAuthOverlay('registerErrorModal');
        }
    });

    // Close modal when clicking backdrop
    var errorModal = document.getElementById('registerErrorModal');
    if (errorModal) {
        errorModal.addEventListener('click', function(e) {
            if (e.target === errorModal) {
                closeAuthOverlay('registerErrorModal');
            }
        });
    }

    // Client-side quick validation on register form submission
    var form = document.querySelector('.login-form');
    var registerRecaptchaEnabled = <?php echo !empty($registerRecaptchaCfg['enabled']) ? 'true' : 'false'; ?>;
    if (form) {
        form.addEventListener('submit', function(e) {
            var pwd = document.getElementById('password');
            var cpwd = document.getElementById('confirm_password');
            if (pwd && cpwd && pwd.value !== cpwd.value) {
                e.preventDefault();
                showClientError('Passwords do not match. Please verify your password and confirmation.');
                cpwd.focus();
                return false;
            }
            if (pwd && pwd.value.length < 6) {
                e.preventDefault();
                showClientError('Password must be at least 6 characters long.');
                pwd.focus();
                return false;
            }
            if (registerRecaptchaEnabled) {
                var token = '';
                if (typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.getResponse === 'function') {
                    token = window.clRenderRegisterRecaptchaWidgetId !== null
                        ? window.grecaptcha.getResponse(window.clRenderRegisterRecaptchaWidgetId)
                        : window.grecaptcha.getResponse();
                }
                if (!token) {
                    e.preventDefault();
                    showClientError('Please complete the Google reCAPTCHA verification checkbox before creating your account.');
                    return false;
                }
            }
        });
    }
});
</script>

<?php echo ezymart_recaptcha_script_html($registerRecaptchaCfg, 'registerRecaptchaContainer', 'clRenderRegisterRecaptcha'); ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
