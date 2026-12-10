<?php
/**
 * Shared Google reCAPTCHA v2 helpers (config, rendering, server-side verification).
 * Used across Contact Us, Wholesale RFQ, Customer Registration, and Supplier Registration.
 */

if (!function_exists('ezymart_recaptcha_is_localhost')) {
    function ezymart_recaptcha_is_localhost(): bool
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        return $host === 'localhost'
            || $host === '127.0.0.1'
            || str_starts_with($host, 'localhost:')
            || str_starts_with($host, '127.0.0.1:');
    }
}

if (!function_exists('ezymart_recaptcha_config')) {
    /**
     * Resolve Google reCAPTCHA v2 settings from SiteSettingsDAL or constants.
     * Falls back to Google's official v2 test keys on localhost when no keys are saved yet.
     */
    function ezymart_recaptcha_config(): array
    {
        $enabled = '1';
        $siteKey = defined('RECAPTCHA_SITE_KEY') ? (string)RECAPTCHA_SITE_KEY : '';
        $secretKey = defined('RECAPTCHA_SECRET_KEY') ? (string)RECAPTCHA_SECRET_KEY : '';

        try {
            if (!class_exists('SiteSettingsDAL', false)) {
                require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
            }
            $dal = new SiteSettingsDAL();
            $dbEnabled = $dal->get('recaptcha_enabled');
            if ($dbEnabled !== null && $dbEnabled !== '') {
                $enabled = trim((string)$dbEnabled);
            }
            $dbSite = trim((string)($dal->get('recaptcha_site_key') ?? ''));
            $dbSecret = trim((string)($dal->get('recaptcha_secret_key') ?? ''));
            if ($dbSite !== '') {
                $siteKey = $dbSite;
            }
            if ($dbSecret !== '') {
                $secretKey = $dbSecret;
            }
        } catch (\Throwable $e) {
            // Ignore DB read failure and fall back cleanly
        }

        if ($enabled === '0') {
            return ['enabled' => false, 'site_key' => '', 'secret_key' => '', 'is_test_keys' => false];
        }

        if ($siteKey !== '' && $secretKey !== '') {
            return ['enabled' => true, 'site_key' => $siteKey, 'secret_key' => $secretKey, 'is_test_keys' => false];
        }

        if (ezymart_recaptcha_is_localhost()) {
            // Google's official public v2 checkbox test keys (for localhost testing only)
            return [
                'enabled' => true,
                'site_key' => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
                'secret_key' => '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe',
                'is_test_keys' => true,
            ];
        }

        return ['enabled' => false, 'site_key' => '', 'secret_key' => '', 'is_test_keys' => false];
    }
}

if (!function_exists('ezymart_verify_recaptcha')) {
    function ezymart_verify_recaptcha(string $token, string $secretKey): bool
    {
        $token = trim($token);
        $secretKey = trim($secretKey);
        if ($token === '' || $secretKey === '') {
            return false;
        }

        $postFields = [
            'secret' => $secretKey,
            'response' => $token,
        ];
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            $postFields['remoteip'] = (string)$_SERVER['REMOTE_ADDR'];
        }

        $responseBody = '';
        if (function_exists('curl_init')) {
            $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($postFields),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $res = curl_exec($ch);
            if (is_string($res)) {
                $responseBody = $res;
            }
            curl_close($ch);
        }

        if ($responseBody === '' && ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => http_build_query($postFields),
                    'timeout' => 10,
                ],
            ]);
            $res = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $ctx);
            if (is_string($res)) {
                $responseBody = $res;
            }
        }

        if ($responseBody === '') {
            return false;
        }

        $decoded = json_decode($responseBody, true);
        return is_array($decoded) && !empty($decoded['success']);
    }
}

if (!function_exists('ezymart_recaptcha_validate_post')) {
    /**
     * Validate $_POST['g-recaptcha-response'] if reCAPTCHA is active.
     *
     * @return string|null Error message if validation fails, or null if valid / disabled.
     */
    function ezymart_recaptcha_validate_post(?array $source = null): ?string
    {
        $cfg = ezymart_recaptcha_config();
        if (empty($cfg['enabled'])) {
            return null;
        }

        $data = $source ?? $_POST;
        $token = trim((string)($data['g-recaptcha-response'] ?? ''));
        if ($token === '') {
            return 'Please complete the Google reCAPTCHA verification.';
        }

        if (!ezymart_verify_recaptcha($token, (string)$cfg['secret_key'])) {
            return 'Google reCAPTCHA verification failed. Please try again.';
        }

        return null;
    }
}

if (!function_exists('ezymart_recaptcha_widget_html')) {
    /**
     * Render a Google reCAPTCHA v2 container div (for explicit Turbo-safe rendering).
     */
    function ezymart_recaptcha_widget_html(array $cfg, string $containerId = 'clRecaptchaContainer', string $margin = '0 0 18px 0'): string
    {
        if (empty($cfg['enabled'])) {
            return '';
        }

        $safeId = htmlspecialchars($containerId, ENT_QUOTES, 'UTF-8');
        $safeKey = htmlspecialchars((string)$cfg['site_key'], ENT_QUOTES, 'UTF-8');
        $safeMargin = htmlspecialchars($margin, ENT_QUOTES, 'UTF-8');

        $html = '<div class="cl-recaptcha-wrap" style="margin:' . $safeMargin . ';">'
              . '<div id="' . $safeId . '" data-sitekey="' . $safeKey . '"></div>';

        if (!empty($cfg['is_test_keys'])) {
            $html .= '<p style="margin:6px 0 0;font-size:11px;color:#64748b;">Localhost test reCAPTCHA active (configure live keys in Admin &rarr; Site Settings).</p>';
        }

        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('ezymart_recaptcha_script_html')) {
    /**
     * Emit explicit reCAPTCHA render script supporting initial load and Turbo Drive navigation.
     */
    function ezymart_recaptcha_script_html(array $cfg, string $containerId = 'clRecaptchaContainer', string $fnName = 'clRenderRecaptcha'): string
    {
        if (empty($cfg['enabled'])) {
            return '';
        }

        $safeId = json_encode($containerId);
        $safeFn = preg_replace('/[^a-zA-Z0-9_]/', '', $fnName) ?: 'clRenderRecaptcha';
        $widgetVar = $safeFn . 'WidgetId';
        $siteKey = json_encode((string)$cfg['site_key']);

        return <<<HTML
<script>
window.{$widgetVar} = null;
window.{$safeFn} = function() {
    var container = document.getElementById({$safeId});
    if (!container || typeof window.grecaptcha === 'undefined' || typeof window.grecaptcha.render !== 'function') {
        return;
    }
    if (container.getAttribute('data-rendered') === '1') {
        return;
    }
    container.innerHTML = '';
    window.{$widgetVar} = window.grecaptcha.render(container, {
        sitekey: container.getAttribute('data-sitekey') || {$siteKey}
    });
    container.setAttribute('data-rendered', '1');
};
document.addEventListener('DOMContentLoaded', window.{$safeFn});
document.addEventListener('turbo:load', window.{$safeFn});
if (typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.render === 'function') {
    window.{$safeFn}();
}
</script>
<script src="https://www.google.com/recaptcha/api.js?onload={$safeFn}&render=explicit" async defer></script>
HTML;
    }
}
