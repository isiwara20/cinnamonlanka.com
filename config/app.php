<?php
/**
 * Application Configuration
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Optimize session cookie settings
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Output buffering with gzip for faster rendering
if (!ob_get_level()) {
    if (extension_loaded('zlib') && !ini_get('zlib.output_compression')) {
        ob_start('ob_gzhandler');
    } else {
        ob_start();
    }
}

// Base URL - adjust if needed (use '/' for production at cinnamonlanka.com root)
define('BASE_URL', '/cinnamonlanka.com/');
define('SITE_NAME', 'Cinnamon Lanka');
define('ADMIN_BRAND', 'Cinnamon Lanka');
define('STORE_OWNER', 'Cinnamon Lanka (Pvt) Ltd');
define('STORE_BUSINESS_REG', '');
define('STORE_DIRECTOR', 'Udaya Isantha');
define('STORE_DIRECTOR_TITLE', 'Owner');
define('STORE_TAGLINE', 'Premium Ceylon Cinnamon');

/**
 * Canonical site URL for SMS, emails, and other outbound links.
 * Uses PUBLIC_SITE_URL if set, otherwise https://STORE_DOMAIN + BASE_URL.
 */
function public_site_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    if (defined('PUBLIC_SITE_URL') && PUBLIC_SITE_URL !== '') {
        $base = rtrim(PUBLIC_SITE_URL, '/');
        return $base;
    }

    try {
        if (!class_exists('SiteSettingsDAL', false)) {
            require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
        }
        $fromDb = trim((new SiteSettingsDAL())->get('public_site_url') ?? '');
        if ($fromDb !== '') {
            $base = rtrim($fromDb, '/');
            return $base;
        }
    } catch (Throwable $e) {
        // fall through to domain-based default
    }

    $domain = defined('STORE_DOMAIN') ? STORE_DOMAIN : 'cinnamonlanka.com';
    $path = rtrim(BASE_URL, '/');
    if ($path === '/' . $domain) {
        $path = '';
    }
    $base = 'https://' . $domain . $path;

    return $base;
}

function public_site_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = public_site_base_url();
    if ($path === '') {
        return $base . '/';
    }
    return $base . '/' . $path;
}

/**
 * Build an absolute URL for Open Graph / social sharing.
 */
function absolute_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $isLocal = $host === 'localhost'
        || $host === '127.0.0.1'
        || str_starts_with($host, 'localhost:')
        || str_starts_with($host, '127.0.0.1:');

    // Outbound links (SMS/email) must never use localhost.
    if ($isLocal || $host === '') {
        return public_site_url($path);
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base = rtrim(BASE_URL, '/');
    if ($path === '') {
        return $scheme . '://' . $host . $base . '/';
    }
    return $scheme . '://' . $host . $base . '/' . $path;
}

// Store contact details (defaults — override in Admin → Site Settings)
define('STORE_PHONE_1', '+94777776492');
define('STORE_PHONE_2', '');
define('STORE_EMAIL', 'info@cinnamonlanka.com');
define('STORE_DOMAIN', 'cinnamonlanka.com');
define('STORE_LOCATION', 'No. 197/1, Pollawwa, Batapola');
define('STORE_WHATSAPP', '+94777776492');

// Map defaults (override in Admin → Site Settings → Store Location & Map)
define('STORE_MAP_URL', '');
define('STORE_MAP_LAT', '');
define('STORE_MAP_LNG', '');
define('STORE_MAP_ZOOM', '16');

// Social media profiles (override in Admin → Site Settings → Social Media)
define('STORE_FACEBOOK_URL', '');
define('STORE_INSTAGRAM_URL', '');
define('STORE_TIKTOK_URL', '');
define('STORE_YOUTUBE_URL', '');
define('STORE_TWITTER_URL', '');
define('STORE_LINKEDIN_URL', '');

// Currency (base prices in DB are LKR)
require_once __DIR__ . '/currency.php';
require_once __DIR__ . '/../helpers/currency.php';
require_once __DIR__ . '/../helpers/images.php';
require_once __DIR__ . '/../helpers/address.php';
require_once __DIR__ . '/../helpers/email.php';
require_once __DIR__ . '/../helpers/invoice.php';
require_once __DIR__ . '/../helpers/sms.php';
require_once __DIR__ . '/../helpers/analytics.php';
require_once __DIR__ . '/../helpers/store.php';
require_once __DIR__ . '/../helpers/admin_flash.php';
require_once __DIR__ . '/../helpers/admin_auth.php';

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
