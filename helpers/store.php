<?php
/**
 * Cinnamon Lanka — dynamic store settings from database with config fallbacks.
 */

require_once __DIR__ . '/../dal/SiteSettingsDAL.php';

function store_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    try {
        $all = (new SiteSettingsDAL())->getAll();
    } catch (Throwable $e) {
        $all = [];
    }

    $cache = $all;
    return $cache;
}

function store_setting(string $key, string $default = ''): string
{
    $all = store_settings();
    $value = trim((string)($all[$key] ?? ''));
    return $value !== '' ? $value : $default;
}

function store_display_name(): string
{
    return store_setting('store_name', defined('SITE_NAME') ? SITE_NAME : 'Cinnamon Lanka');
}

function store_tagline(): string
{
    return store_setting('store_tagline', defined('STORE_TAGLINE') ? STORE_TAGLINE : 'Your Trusted Online Shopping Destination');
}

function store_phone(): string
{
    return store_setting('store_phone', defined('STORE_PHONE_1') ? STORE_PHONE_1 : '');
}

function store_phone_secondary(): string
{
    return store_setting('store_phone_2', defined('STORE_PHONE_2') ? STORE_PHONE_2 : '');
}

function store_email(): string
{
    return store_setting('store_email', defined('STORE_EMAIL') ? STORE_EMAIL : '');
}

function store_address(): string
{
    return store_setting('store_address', defined('STORE_LOCATION') ? STORE_LOCATION : '');
}

/**
 * Cinnamon Lanka Hub dispatch destination (where suppliers send parcels).
 * Editable from Admin → Shipping & Courier API.
 *
 * @return array{name:string,address:string,city:string,postal:string,country:string,phone:string,email:string}
 */
function store_hub_dispatch(): array
{
    $defaultAddress = store_address();
    return [
        'name'    => store_setting('hub_dispatch_name', (defined('SITE_NAME') ? SITE_NAME : 'Cinnamon Lanka') . ' — Receiving & QC Desk'),
        'address' => store_setting('hub_dispatch_address', $defaultAddress !== '' ? $defaultAddress : (defined('STORE_LOCATION') ? STORE_LOCATION : '')),
        'city'    => store_setting('hub_dispatch_city', store_setting('courier_origin_city', 'Batapola')),
        'postal'  => store_setting('hub_dispatch_postal', store_setting('courier_origin_postal', '80320')),
        'country' => store_setting('hub_dispatch_country', 'Sri Lanka'),
        'phone'   => store_setting('hub_dispatch_phone', store_phone()),
        'email'   => store_setting('hub_dispatch_email', store_email()),
    ];
}

function store_is_sri_lanka_country(?string $countryCode): bool
{
    $c = strtoupper(trim((string)$countryCode));
    return $c === '' || $c === 'LK' || $c === 'SRI LANKA';
}

function store_whatsapp(): string
{
    return store_setting('whatsapp_number', defined('STORE_WHATSAPP') ? STORE_WHATSAPP : '');
}

function store_normalize_social_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    return $url;
}

/**
 * @return array<string, array{label:string, icon:string, setting:string, default:string}>
 */
function store_social_platforms(): array
{
    return [
        'facebook' => [
            'label' => 'Facebook',
            'icon' => 'fab fa-facebook-f',
            'setting' => 'social_facebook_url',
            'default' => defined('STORE_FACEBOOK_URL') ? STORE_FACEBOOK_URL : '',
        ],
        'instagram' => [
            'label' => 'Instagram',
            'icon' => 'fab fa-instagram',
            'setting' => 'social_instagram_url',
            'default' => defined('STORE_INSTAGRAM_URL') ? STORE_INSTAGRAM_URL : '',
        ],
        'tiktok' => [
            'label' => 'TikTok',
            'icon' => 'fab fa-tiktok',
            'setting' => 'social_tiktok_url',
            'default' => defined('STORE_TIKTOK_URL') ? STORE_TIKTOK_URL : '',
        ],
        'youtube' => [
            'label' => 'YouTube',
            'icon' => 'fab fa-youtube',
            'setting' => 'social_youtube_url',
            'default' => defined('STORE_YOUTUBE_URL') ? STORE_YOUTUBE_URL : '',
        ],
        'twitter' => [
            'label' => 'X (Twitter)',
            'icon' => 'fab fa-x-twitter',
            'setting' => 'social_twitter_url',
            'default' => defined('STORE_TWITTER_URL') ? STORE_TWITTER_URL : '',
        ],
        'linkedin' => [
            'label' => 'LinkedIn',
            'icon' => 'fab fa-linkedin-in',
            'setting' => 'social_linkedin_url',
            'default' => defined('STORE_LINKEDIN_URL') ? STORE_LINKEDIN_URL : '',
        ],
    ];
}

/**
 * @return list<array{key:string, label:string, url:string, icon:string}>
 */
function store_social_links(): array
{
    $links = [];
    foreach (store_social_platforms() as $key => $platform) {
        $url = store_normalize_social_url(store_setting($platform['setting'], $platform['default']));
        if ($url !== '') {
            $links[] = [
                'key' => $key,
                'label' => $platform['label'],
                'url' => $url,
                'icon' => $platform['icon'],
            ];
        }
    }

    $whatsapp = store_whatsapp();
    if ($whatsapp !== '') {
        $links[] = [
            'key' => 'whatsapp',
            'label' => 'WhatsApp',
            'url' => 'https://wa.me/' . preg_replace('/\D+/', '', $whatsapp),
            'icon' => 'fab fa-whatsapp',
        ];
    }

    return $links;
}

function store_owner_company(): string
{
    return store_setting('owner_company', defined('STORE_OWNER') ? STORE_OWNER : '');
}

function store_owner_name(): string
{
    return store_setting('owner_name', defined('STORE_DIRECTOR') ? STORE_DIRECTOR : '');
}

function store_owner_title(): string
{
    return store_setting('owner_title', defined('STORE_DIRECTOR_TITLE') ? STORE_DIRECTOR_TITLE : 'Director');
}

function store_business_reg(): string
{
    return store_setting('business_reg', defined('STORE_BUSINESS_REG') ? STORE_BUSINESS_REG : '');
}

function store_owner_photo_path(): string
{
    $path = store_setting('owner_photo', '');
    if ($path !== '' && is_file(dirname(__DIR__) . '/' . ltrim($path, '/'))) {
        return $path;
    }
    // Fallbacks: check for uploaded owner photo or static owner asset
    foreach ([
        'assets/uploads/site/owner_1783356625_082e6a76.jpg',
        'assets/uploads/site/owner_1783345157_bd07bf32.jpg',
        'assets/images/owner.png',
        'assets/images/owner.jpg',
    ] as $candidate) {
        if (is_file(dirname(__DIR__) . '/' . $candidate)) {
            return $candidate;
        }
    }
    return 'assets/images/owner.png';
}

function store_signature_path(): string
{
    $path = store_setting('owner_signature', '');
    if ($path !== '' && is_file(dirname(__DIR__) . '/' . ltrim($path, '/'))) {
        return $path;
    }
    return 'assets/images/signature.png';
}

function store_phones(): array
{
    $phones = [];
    if (store_phone() !== '') {
        $phones[] = store_phone();
    }
    if (store_phone_secondary() !== '') {
        $phones[] = store_phone_secondary();
    }
    return $phones;
}

function store_map_url_setting(): string
{
    return store_setting('store_map_url', defined('STORE_MAP_URL') ? STORE_MAP_URL : '');
}

function store_map_lat(): ?float
{
    $val = store_setting('store_map_lat', '');
    if ($val === '' && defined('STORE_MAP_LAT') && STORE_MAP_LAT !== '') {
        $val = (string)STORE_MAP_LAT;
    }
    if ($val === '' || !is_numeric($val)) {
        return null;
    }
    return (float)$val;
}

function store_map_lng(): ?float
{
    $val = store_setting('store_map_lng', '');
    if ($val === '' && defined('STORE_MAP_LNG') && STORE_MAP_LNG !== '') {
        $val = (string)STORE_MAP_LNG;
    }
    if ($val === '' || !is_numeric($val)) {
        return null;
    }
    return (float)$val;
}

function store_map_zoom(): int
{
    $val = store_setting('store_map_zoom', defined('STORE_MAP_ZOOM') ? (string)STORE_MAP_ZOOM : '16');
    $zoom = (int)$val;
    return max(1, min(21, $zoom > 0 ? $zoom : 16));
}

function store_has_map(): bool
{
    return store_map_embed_url() !== '';
}

function store_map_embed_url(): string
{
    $lat = store_map_lat();
    $lng = store_map_lng();
    $zoom = store_map_zoom();
    $address = store_address();
    $label = store_display_name() . ($address !== '' ? ' - ' . $address : '');

    if ($lat !== null && $lng !== null) {
        $query = sprintf('%s,%s (%s)', $lat, $lng, $label);
        return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&hl=en&z=' . $zoom . '&output=embed';
    }

    if ($address !== '') {
        return 'https://maps.google.com/maps?q=' . rawurlencode($address) . '&hl=en&z=' . $zoom . '&output=embed';
    }

    return '';
}

function store_map_open_url(): string
{
    $url = store_map_url_setting();
    if ($url !== '') {
        return $url;
    }

    $lat = store_map_lat();
    $lng = store_map_lng();
    if ($lat !== null && $lng !== null) {
        return 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng);
    }

    $address = store_address();
    if ($address !== '') {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
    }

    return '';
}


function store_owner_photo_url(): string
{
    return media_image_url(store_owner_photo_path());
}

function store_signature_url(): string
{
    return media_image_url(store_signature_path());
}

/**
 * Handle owner photo or signature upload from site settings form.
 *
 * @return array{ok:bool, path?:string, error?:string}
 */
/**
 * Safely detect MIME type of an uploaded file without crashing if PHP fileinfo extension is disabled.
 */
function lumak_detect_mime_type(string $filePath, ?string $originalName = null): string
{
    if (empty($filePath) || !is_file($filePath)) {
        return '';
    }

    // 1. PHP Fileinfo extension (if enabled on server)
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string)@finfo_file($finfo, $filePath);
            @finfo_close($finfo);
            if (!empty($mime) && $mime !== 'application/octet-stream') {
                return strtolower(trim($mime));
            }
        }
    }

    // 2. mime_content_type function
    if (function_exists('mime_content_type')) {
        $mime = (string)@mime_content_type($filePath);
        if (!empty($mime) && $mime !== 'application/octet-stream') {
            return strtolower(trim($mime));
        }
    }

    // 3. getimagesize for images
    if (function_exists('getimagesize')) {
        $img = @getimagesize($filePath);
        if (!empty($img['mime'])) {
            return strtolower(trim($img['mime']));
        }
    }

    // 4. Inspect magic bytes for PDF
    $handle = @fopen($filePath, 'rb');
    if ($handle) {
        $header = fread($handle, 5);
        fclose($handle);
        if ($header === '%PDF-') {
            return 'application/pdf';
        }
    }

    // 5. Fallback based on extension
    $filename = $originalName ?: basename($filePath);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'pdf' => 'application/pdf',
        default => 'application/octet-stream'
    };
}

function store_handle_brand_upload(string $field, string $prefix): array
{
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return ['ok' => false, 'error' => 'No file uploaded'];
    }

    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed'];
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $mime = lumak_detect_mime_type($file['tmp_name'], $file['name'] ?? null);
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'error' => 'Please upload a JPG, PNG, or WebP image'];
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => 'jpg',
    };

    $dir = dirname(__DIR__) . '/assets/uploads/site';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => 'Could not create upload directory'];
    }

    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded file'];
    }

    return ['ok' => true, 'path' => 'assets/uploads/site/' . $filename];
}

/**
 * Feature Toggles (Wholesale RFQ, Become a Supplier, Supplier Portal)
 */
function is_feature_rfq_enabled(): bool
{
    return store_setting('feature_rfq_enabled', '1') === '1';
}

function is_feature_become_supplier_enabled(): bool
{
    return store_setting('feature_become_supplier_enabled', '1') === '1';
}

function is_feature_supplier_portal_enabled(): bool
{
    return store_setting('feature_supplier_portal_enabled', '1') === '1';
}
