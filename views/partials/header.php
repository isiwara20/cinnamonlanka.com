<?php
require_once __DIR__ . '/../../config/app.php';

$headerPhone1 = store_phone();
$headerPhone2 = store_phone_secondary();

$headerWishCount = 0;
$headerCartCount = 0;
$headerCartTotal = 0;
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin'])) {
    try {
        if (!class_exists('WishlistDAL')) { require_once __DIR__ . '/../../dal/WishlistDAL.php'; }
        $headerWishDAL = new WishlistDAL();
        $headerWishCount = $headerWishDAL->getCount($_SESSION['user_id']);
    } catch (Exception $e) {}
    try {
        if (!class_exists('CartDAL')) { require_once __DIR__ . '/../../dal/CartDAL.php'; }
        $headerCartDAL = new CartDAL();
        $headerCartCount = $headerCartDAL->getCount($_SESSION['user_id']);
        $headerCartItems = $headerCartDAL->getByUser($_SESSION['user_id']);
        foreach ($headerCartItems as $hItem) {
            $headerCartTotal += $hItem['price'] * $hItem['quantity'];
        }
    } catch (Exception $e) {}
}

// Active navigation page detection
$currentNavScript = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));
$currentNavPath = strtolower(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));

$activeNav = '';
if ($currentNavScript === 'shop.php' || strpos($currentNavPath, '/shop.php') !== false || $currentNavScript === 'category.php' || $currentNavScript === 'product.php') {
    $activeNav = 'shop';
} elseif ($currentNavScript === 'about.php' || strpos($currentNavPath, '/about.php') !== false) {
    $activeNav = 'about';
} elseif ($currentNavScript === 'contact.php' || strpos($currentNavPath, '/contact.php') !== false) {
    $activeNav = 'contact';
} elseif ($currentNavScript === 'faq.php' || strpos($currentNavPath, '/faq.php') !== false) {
    $activeNav = 'faq';
} elseif ($currentNavScript === 'brands.php' || strpos($currentNavPath, '/brands.php') !== false) {
    $activeNav = 'brands';
} elseif ($currentNavScript === 'rfq.php' || strpos($currentNavPath, '/rfq.php') !== false) {
    $activeNav = 'rfq';
} elseif ($currentNavScript === 'become-a-supplier.php' || strpos($currentNavPath, '/become-a-supplier.php') !== false || strpos($currentNavPath, '/supplier/register.php') !== false) {
    $activeNav = 'become-supplier';
} elseif ($currentNavScript === 'track-order.php' || strpos($currentNavPath, '/track-order.php') !== false) {
    $activeNav = 'track-order';
} elseif (strpos($currentNavPath, '/supplier') !== false) {
    $activeNav = 'supplier';
} elseif (($currentNavScript === 'index.php' || $currentNavScript === '') && strpos($currentNavPath, '/admin') === false && strpos($currentNavPath, '/supplier') === false) {
    $activeNav = 'home';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? SITE_NAME . ' - ' . STORE_TAGLINE; ?></title>
    <link rel="icon" href="<?php echo htmlspecialchars(asset_image_url('assets/images/favicon.png'), ENT_QUOTES, 'UTF-8'); ?>" type="image/webp" sizes="64x64">
    <link rel="icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png" sizes="64x64">
    <meta name="description" content="<?php echo htmlspecialchars($pageMetaDescription ?? store_display_name() . ' - ' . store_tagline() . '. Shop quality products online at ' . STORE_DOMAIN . '. Operated by ' . store_owner_company()); ?>">
    <?php if (!empty($pageOg) && is_array($pageOg)): ?>
    <meta property="og:site_name" content="<?php echo htmlspecialchars(SITE_NAME); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageOg['title'] ?? $pageTitle ?? SITE_NAME); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageOg['description'] ?? ''); ?>">
    <meta property="og:type" content="<?php echo htmlspecialchars($pageOg['type'] ?? 'website'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($pageOg['url'] ?? ''); ?>">
    <?php if (!empty($pageOg['image'])): ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($pageOg['image']); ?>">
    <meta property="og:image:alt" content="<?php echo htmlspecialchars($pageOg['title'] ?? ''); ?>">
    <?php endif; ?>
    <?php if (!empty($pageOg['price'])): ?>
    <meta property="product:price:amount" content="<?php echo htmlspecialchars((string)$pageOg['price']); ?>">
    <meta property="product:price:currency" content="<?php echo htmlspecialchars($pageOg['currency'] ?? 'LKR'); ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageOg['title'] ?? $pageTitle ?? SITE_NAME); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($pageOg['description'] ?? ''); ?>">
    <?php if (!empty($pageOg['image'])): ?>
    <meta name="twitter:image" content="<?php echo htmlspecialchars($pageOg['image']); ?>">
    <?php endif; ?>
    <?php endif; ?>
    <meta name="lumak-cart-count" content="<?php echo (int)$headerCartCount; ?>">
    <meta name="lumak-cart-total" content="<?php echo htmlspecialchars(format_price($headerCartTotal, 2)); ?>">
    <meta name="lumak-wish-count" content="<?php echo (int)$headerWishCount; ?>">
    <meta name="lumak-currency" content="<?php echo htmlspecialchars(get_current_currency()); ?>">

    <?php ezymart_render_google_analytics_head(); ?>
    
    <!-- DNS Prefetch & Preconnect for faster external resource loading -->
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="//cdn.jsdelivr.net">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    
    <!-- Critical CSS inline for above-the-fold content -->
    <style>
        :root {
            --cl-gold: #B37812;
            --cl-gold-hover: #96600A;
            --cl-dark: #1E1510;
        }
        html{scrollbar-gutter:stable}
        body{margin:0;padding:0;font-family:'Poppins',system-ui,-apple-system,sans-serif;-webkit-font-smoothing:antialiased;background:#fff;line-height:1.6}
        #page-wrapper{background:#fff}
        #site-chrome{--lumak-topbar-real:38px;--lumak-topbar-h:var(--lumak-topbar-real);--lumak-navbar-h:86px;--lumak-catnav-h:42px;--lumak-header-total-h:calc(var(--lumak-topbar-h) + var(--lumak-navbar-h) + var(--lumak-catnav-h));position:-webkit-sticky;position:sticky;top:0;left:0;right:0;z-index:1000;width:100%;background:#fff;box-shadow:0 2px 12px rgba(179,120,18,0.08)}
        #main-content{overflow-x:clip}
        .top-bar-slot{height:var(--lumak-topbar-real);overflow:visible;position:relative;z-index:200;transition:height .26s cubic-bezier(.4,0,.2,1);will-change:height}
        #site-chrome.is-scrolled .top-bar-slot{height:0;overflow:hidden}
        #site-chrome.is-scrolled{--lumak-topbar-h:0px}
        .top-bar{background:#B37812;color:#fff;font-size:11.5px;padding:8px 0;height:var(--lumak-topbar-real);box-sizing:border-box;display:flex;align-items:center;position:relative;z-index:200;overflow:visible!important}
        .top-bar-content{display:flex;justify-content:space-between;align-items:center;min-height:18px;width:100%;flex-wrap:nowrap!important;white-space:nowrap!important;position:relative;overflow:visible;gap:20px}
        .top-bar-left,.top-bar-right{display:flex;align-items:center;flex-wrap:nowrap!important;white-space:nowrap!important;gap:0;overflow:visible}
        .top-bar-left span,.top-bar-right a,.top-bar-right .top-link,.top-bar-right .language-indicator,.top-bar-right .currency-selector{display:flex;align-items:center;gap:5px;color:rgba(255,255,255,0.95);font-weight:500;text-decoration:none;white-space:nowrap!important;font-size:11.5px}
        .top-bar-left span i,.top-bar-right a i,.top-bar-right .top-link i,.top-bar-right .language-indicator i,.top-bar-right .currency-selector i{color:#fff;font-size:11px;min-width:1em;text-align:center}
        .top-bar-left span:hover,.top-bar-right a:hover,.top-bar-right .top-link:hover{color:#fff}
        .top-bar-divider{width:1px;height:12px;background:rgba(255,255,255,0.35);margin:0 9px;flex-shrink:0}
        .navbar{background:#fff;padding:5px 0;position:relative;z-index:150!important;margin:0;border:0;min-height:var(--lumak-navbar-h);box-sizing:border-box}
        .search-bar{position:relative;z-index:160}
        .search-bar:focus-within{z-index:170}
        .nav-content{display:flex;align-items:center;justify-content:space-between;gap:25px}
        .logo{display:flex;align-items:center;flex-shrink:0;text-decoration:none}
        .logo img{height:76px;max-height:80px;width:auto;display:block;object-fit:contain}
        .currency-selector{position:relative;z-index:210;flex-shrink:0;white-space:nowrap;cursor:pointer}
        #currentCurrency{display:inline-block;min-width:2.5em;text-align:left}
        .currency-dropdown{display:none!important;position:absolute;top:calc(100% + 6px);right:0;z-index:10005!important;min-width:190px;padding:6px;background:#ffffff!important;border:1px solid rgba(0,0,0,0.12);border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.18)}
        .currency-dropdown.show{display:block!important}
        .currency-dropdown a{display:block;padding:8px 12px;font-size:12px;color:#222222!important;text-decoration:none!important;white-space:nowrap;border-radius:6px;transition:background .15s,color .15s;font-weight:500}
        .currency-dropdown a:hover,.currency-dropdown a.active{background:#B37812!important;color:#ffffff!important}
        /* Category Navigation Bar Base & Responsive Customization */
        .category-nav{background:#fff;margin:0;border-top:1px solid #E8EEF5;border-bottom:1px solid #E8EEF5;height:var(--lumak-catnav-h);max-height:var(--lumak-catnav-h);position:relative;z-index:10;overflow:visible}
        .category-nav .category-nav-content{display:flex!important;align-items:stretch!important;height:var(--lumak-catnav-h)!important;flex-wrap:nowrap!important;white-space:nowrap!important;overflow:visible!important;gap:12px!important;width:100%!important;max-width:1240px!important;margin:0 auto!important;padding:0 15px!important;box-sizing:border-box}
        .category-nav .all-categories-wrapper{position:relative;height:100%;display:flex;align-items:stretch;flex-shrink:0!important}
        .category-nav .all-categories-btn{background:#B37812;color:#fff;border:none;display:flex;align-items:center;gap:8px;padding:0 16px!important;height:100%;min-height:var(--lumak-catnav-h);font-size:13px!important;font-weight:600;white-space:nowrap!important;cursor:pointer;font-family:inherit;flex-shrink:0;border-radius:4px 4px 0 0}
        .all-categories-dropdown{position:absolute;top:100%;left:0;max-height:0;overflow:hidden;opacity:0;z-index:100}
        .category-nav .category-links{display:flex!important;align-items:center!important;flex-wrap:nowrap!important;white-space:nowrap!important;flex:1 1 auto!important;min-width:0!important;overflow-x:auto!important;scrollbar-width:none;-ms-overflow-style:none;height:100%!important;margin:0!important;padding:0 4px!important;gap:6px!important}
        .category-nav .category-links::-webkit-scrollbar{display:none}
        .category-nav .cat-link{display:inline-flex!important;align-items:center!important;gap:6px!important;padding:0 14px!important;height:var(--lumak-catnav-h)!important;font-size:13px!important;font-weight:500!important;color:#333!important;text-decoration:none!important;white-space:nowrap!important;flex-shrink:0!important;transition:background .15s,color .15s,border-color .15s;border-bottom:3px solid transparent;box-sizing:border-box;border-radius:4px 4px 0 0}
        .category-nav .cat-link:hover{color:#B37812!important;background:rgba(179,120,18,0.06)!important}
        .category-nav .cat-link.active{color:#B37812!important;font-weight:700!important;border-bottom:3px solid #B37812!important;background:rgba(179,120,18,0.08)!important}
        .category-nav .cat-link.active i{color:#B37812!important}
        .category-nav .cat-link i{font-size:11px;margin-right:2px}
        .mobile-menu-item.active{background:rgba(179,120,18,0.12)!important;color:#B37812!important;font-weight:700!important;border-left:3px solid #B37812!important}
        .mobile-menu-item.active i{color:#B37812!important}
        .container{max-width:1200px;margin:0 auto;padding:0 20px}
        .header-hotline{display:flex;align-items:center;gap:10px;white-space:nowrap;flex-shrink:0}
        .header-hotline-icon{width:38px;height:38px;min-width:38px;background:#FAF6EE;border:1px solid #F1E5CF;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#B37812;font-size:15px;transition:all .2s}
        .header-hotline:hover .header-hotline-icon{background:#B37812;color:#fff;border-color:#B37812}
        .header-hotline-text{display:flex;flex-direction:column}
        .header-hotline .hotline-label{display:block;font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.8px;color:#8c827a;line-height:1.2}
        .header-hotline .hotline-numbers{display:flex;flex-direction:column;gap:1px}
        .header-hotline .hotline-number{font-size:14px;font-weight:700;color:#1E1510;font-family:'Poppins',sans-serif;letter-spacing:0.2px;line-height:1.3;text-decoration:none;transition:color .15s;display:block}
        .header-hotline .hotline-number:hover{color:#B37812}
        @media (max-width:1100px){.header-hotline{display:none!important}}
        @media (max-width:1399px){
            .top-bar-hide-laptop{display:none!important}
            .top-bar-divider{margin:0 6px}
        }
        @media (max-width:1280px){
            .category-nav .category-nav-content{padding:0 12px!important;gap:8px!important}
            .category-nav .all-categories-btn{padding:0 14px!important;font-size:12.5px!important;gap:6px!important}
            .category-nav .category-links{gap:5px!important}
            .category-nav .cat-link{padding:0 12px!important;font-size:12.5px!important;gap:5px!important}
            .category-nav .cat-link i{font-size:10.5px!important}
        }
        @media (max-width:1140px){
            .category-nav .category-nav-content{padding:0 10px!important;gap:6px!important}
            .category-nav .all-categories-btn{padding:0 12px!important;font-size:12px!important;gap:5px!important}
            .category-nav .all-categories-btn span{font-size:12px!important}
            .category-nav .category-links{gap:4px!important}
            .category-nav .cat-link{padding:0 11px!important;font-size:12px!important;gap:5px!important}
            .category-nav .cat-link i{font-size:10px!important;margin-right:2px!important}
        }
        @media (max-width:1050px){
            .category-nav .category-nav-content{padding:0 8px!important;gap:5px!important}
            .category-nav .all-categories-btn{padding:0 10px!important;font-size:11.5px!important;gap:4px!important}
            .category-nav .all-categories-btn span{font-size:11.5px!important}
            .category-nav .category-links{gap:4px!important}
            .category-nav .cat-link{padding:0 10px!important;font-size:11.5px!important;gap:4px!important}
            .category-nav .cat-link i{font-size:9.5px!important}
        }
        @media (max-width:960px){
            #site-chrome{--lumak-navbar-h:76px}
            .top-bar-hide-tablet{display:none!important}
            .logo img{height:66px!important;max-height:70px!important}
            .nav-action-text{display:none}.nav-action-item{padding:8px}.search-desktop{max-width:320px}
            .category-nav .category-nav-content{padding:0 8px!important}
            .category-nav .all-categories-btn{padding:0 10px!important;font-size:11.5px!important;gap:4px!important}
            .category-nav .all-categories-btn span{font-size:11.5px!important}
            .category-nav .category-links{gap:3px!important}
            .category-nav .cat-link{padding:0 9px!important;font-size:11px!important;gap:4px!important}
            .category-nav .cat-link i{font-size:9px!important}
        }
        @media (max-width:860px){
            .category-nav .category-nav-content{padding:0 6px!important}
            .category-nav .all-categories-btn{padding:0 8px!important;font-size:11px!important;gap:3px!important}
            .category-nav .all-categories-btn span{font-size:11px!important}
            .category-nav .category-links{gap:3px!important}
            .category-nav .cat-link{padding:0 8px!important;font-size:11px!important;gap:3px!important}
            .category-nav .cat-link i{font-size:8.5px!important}
        }
        @media (max-width:768px){
            #site-chrome{--lumak-navbar-h:68px}
            .search-desktop,.nav-actions{display:none!important}
            .mobile-header-actions{display:flex!important}
            .mobile-menu-btn{display:flex!important;align-items:center;justify-content:center}
            .logo img{height:58px!important;max-height:62px!important}
            .top-bar-left,.top-bar-hide-mobile{display:none!important}
            .top-bar-content{justify-content:stretch}
            .top-bar-right{width:100%;justify-content:space-between;gap:10px}
            .top-bar-track-link{font-size:11px;white-space:nowrap}
            .top-bar-utils{display:flex;align-items:center;margin-left:auto}
            .category-nav{display:none!important}
        }
        @media (max-width:480px){
            #site-chrome{--lumak-navbar-h:64px}
            .logo img{height:52px!important;max-height:56px!important}
        }

<?php
$isCurrentHomePage = !empty($isHomePage);
if (!$isCurrentHomePage) {
    $curScript = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));
    $curPath = strtolower(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    $isCurrentHomePage = ($curScript === 'index.php' || $curScript === '')
        && strpos($curPath, '/admin') === false
        && strpos($curPath, '/supplier') === false
        && (rtrim($curPath, '/') === '' || substr($curPath, -10) === '/index.php' || rtrim($curPath, '/') === '/cinnamonlanka.com');
}
if ($isCurrentHomePage):
?>
        /* Formal Brand Intro Preloader */
        .site-preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: radial-gradient(circle at center, #FFFFFF 0%, #FAF6EE 100%);
            z-index: 99999999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 1;
            visibility: visible;
            transition: opacity 0.6s cubic-bezier(0.16, 1, 0.3, 1), transform 0.6s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.6s;
            user-select: none;
            pointer-events: all;
        }
        .site-preloader.fade-out {
            opacity: 0;
            transform: scale(1.03);
            visibility: hidden;
            pointer-events: none;
        }
        .preloader-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            max-width: 90vw;
            animation: preloaderContentPop 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .preloader-logo-wrap {
            position: relative;
            width: 110px;
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
        }
        .preloader-logo {
            width: 68px;
            height: auto;
            object-fit: contain;
            z-index: 2;
            filter: drop-shadow(0 4px 14px rgba(179, 120, 18, 0.16));
            animation: preloaderLogoPulse 2s ease-in-out infinite;
        }
        .preloader-spinner-ring {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2.5px solid rgba(179, 120, 18, 0.12);
            border-top-color: #B37812;
            border-right-color: #D4A359;
            animation: preloaderSpin 1.1s cubic-bezier(0.5, 0.1, 0.5, 0.9) infinite;
        }
        .preloader-spinner-ring-outer {
            position: absolute;
            inset: -8px;
            border-radius: 50%;
            border: 1.5px dashed rgba(179, 120, 18, 0.22);
            animation: preloaderSpinReverse 8s linear infinite;
        }
        .preloader-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            margin-bottom: 22px;
        }
        .preloader-brand-title {
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 3.5px;
            color: #1E1510;
            text-transform: uppercase;
        }
        .preloader-brand-tagline {
            font-family: 'Poppins', sans-serif;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.8px;
            color: #8C6D46;
            text-transform: uppercase;
        }
        .preloader-progress-track {
            width: 180px;
            height: 3px;
            background: rgba(179, 120, 18, 0.15);
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        .preloader-progress-bar {
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 100%;
            background: linear-gradient(90deg, #96600A, #B37812, #E8C170, #B37812);
            background-size: 200% 100%;
            border-radius: 10px;
            animation: preloaderShimmer 1.5s linear infinite;
            transform-origin: left;
        }
        @keyframes preloaderSpin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        @keyframes preloaderSpinReverse {
            0% { transform: rotate(360deg); }
            100% { transform: rotate(0deg); }
        }
        @keyframes preloaderShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        @keyframes preloaderLogoPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.04); }
        }
        @keyframes preloaderContentPop {
            0% { opacity: 0; transform: scale(0.92); }
            100% { opacity: 1; transform: scale(1); }
        }
        @media (max-width: 480px) {
            .preloader-logo-wrap { width: 95px; height: 95px; margin-bottom: 18px; }
            .preloader-logo { width: 58px; }
            .preloader-brand-title { font-size: 13.5px; letter-spacing: 2.8px; }
            .preloader-brand-tagline { font-size: 9px; letter-spacing: 1.2px; }
            .preloader-progress-track { width: 140px; }
        }
<?php endif; ?>
    </style>
    
    <?php
    $lumakPreloadImages = array_values(array_unique(array_filter(array_merge(
        [asset_image_url('assets/images/logo.png')],
        is_array($pagePreloadImages ?? null) ? $pagePreloadImages : []
    ))));
    foreach ($lumakPreloadImages as $preloadImageUrl): ?>
    <link rel="preload" as="image" href="<?php echo htmlspecialchars($preloadImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endforeach; ?>
    <!-- CSS - versioned for cache busting -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../../assets/css/style.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"></noscript>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.12/dist/turbo.min.js" defer></script>
</head>
<body<?php echo !empty($bodyClass) ? ' class="' . htmlspecialchars($bodyClass) . '"' : ''; ?>>
    <?php if ($isCurrentHomePage): ?>
    <!-- Formal First-Visit Brand Preloader (Home Page Only) -->
    <div id="site-preloader" class="site-preloader" aria-hidden="true">
        <div class="preloader-content">
            <div class="preloader-logo-wrap">
                <div class="preloader-spinner-ring"></div>
                <div class="preloader-spinner-ring-outer"></div>
                <img src="<?php echo asset_image_url('assets/images/logo.png'); ?>" alt="<?php echo htmlspecialchars(store_display_name()); ?>" class="preloader-logo" width="68" height="68">
            </div>
            <div class="preloader-brand">
                <span class="preloader-brand-title"><?php echo htmlspecialchars(strtoupper(store_display_name())); ?></span>
                <span class="preloader-brand-tagline">100% PURE CEYLON CINNAMON &bull; BATAPOLA, SRI LANKA</span>
            </div>
            <div class="preloader-progress-track">
                <div class="preloader-progress-bar"></div>
            </div>
        </div>
    </div>
    <script>
    (function() {
        var p = document.getElementById('site-preloader');
        if (!p) return;
        if (window.__turboNavigating) {
            p.style.display = 'none';
            if (p.parentNode) p.parentNode.removeChild(p);
            return;
        }
        var start = Date.now();
        var minMs = 700;
        var maxMs = 2400;
        function closePreloader() {
            if (!p || p.classList.contains('fade-out')) return;
            var elapsed = Date.now() - start;
            var wait = Math.max(0, minMs - elapsed);
            setTimeout(function() {
                p.classList.add('fade-out');
                setTimeout(function() {
                    if (p && p.parentNode) p.parentNode.removeChild(p);
                }, 650);
            }, wait);
        }
        if (document.readyState === 'complete') {
            closePreloader();
        } else {
            window.addEventListener('load', closePreloader);
        }
        setTimeout(closePreloader, maxMs);
    })();
    document.addEventListener('turbo:before-visit', function() {
        window.__turboNavigating = true;
    });
    </script>
    <?php endif; ?>

    <div id="site-chrome" data-turbo-permanent>
    <!-- Top Bar -->
    <div class="top-bar-slot">
    <div class="top-bar">
        <div class="container top-bar-content">
            <div class="top-bar-left">
                <span class="top-bar-hide-tablet"><i class="fas fa-leaf"></i> <span>Premium Ceylon Cinnamon</span></span>
                <span class="top-bar-divider top-bar-hide-tablet"></span>
                <span><i class="fas fa-truck"></i> <span>Worldwide Delivery</span></span>
                <span class="top-bar-divider top-bar-hide-laptop"></span>
                <span class="top-bar-hide-laptop"><i class="fas fa-lock"></i> <span>Secure Checkout</span></span>
            </div>
            <div class="top-bar-right">
                <?php if (function_exists('is_feature_become_supplier_enabled') ? is_feature_become_supplier_enabled() : true): ?>
                <a href="<?php echo BASE_URL; ?>become-a-supplier.php" class="top-link top-bar-hide-laptop"><i class="fas fa-handshake"></i> <span>Sell with Us</span></a>
                <span class="top-bar-divider top-bar-hide-laptop"></span>
                <?php endif; ?>
                <?php if (function_exists('is_feature_supplier_portal_enabled') ? is_feature_supplier_portal_enabled() : true): ?>
                <a href="<?php echo BASE_URL; ?>supplier/login.php" class="top-link top-bar-hide-laptop"><i class="fas fa-store"></i> <span>Supplier Portal</span></a>
                <span class="top-bar-divider top-bar-hide-laptop"></span>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>track-order.php" class="top-link top-bar-track-link"><i class="fas fa-truck"></i> <span>Track Order</span></a>
                <span class="top-bar-divider top-bar-hide-tablet"></span>
                <a href="<?php echo BASE_URL; ?>contact.php" class="top-link top-bar-hide-tablet"><i class="fas fa-headset"></i> <span>Help</span></a>
                <span class="top-bar-divider top-bar-hide-mobile"></span>
                <div class="top-bar-utils">
                <div class="currency-selector" id="currencySelector" onclick="toggleCurrencyMenu(event)">
                    <i class="fas fa-coins"></i>
                    <span id="currentCurrency" class="js-current-currency"><?php echo htmlspecialchars(get_current_currency()); ?></span>
                    <i class="fas fa-chevron-down"></i>
                    <div class="currency-dropdown" id="currencyDropdown">
                        <?php foreach (CURRENCIES as $code => $cur): ?>
                        <a href="#" onclick="switchCurrency('<?php echo $code; ?>', event)" class="<?php echo get_current_currency() === $code ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($code); ?> — <?php echo htmlspecialchars($cur['name']); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="top-bar-divider"></span>
                <div class="language-indicator" title="Language: English" style="display:flex;align-items:center;gap:5px;color:rgba(255,255,255,0.95);font-size:11.5px;font-weight:500;cursor:default;user-select:none;white-space:nowrap;">
                    <i class="fas fa-globe" style="font-size:11px;"></i> <span>English</span>
                </div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Main Navigation -->
    <nav class="navbar">
        <div class="container nav-content">
            <!-- Logo -->
            <a href="<?php echo BASE_URL; ?>" class="logo">
                <img src="<?php echo asset_image_url('assets/images/logo.png'); ?>" alt="Cinnamon Lanka Logo" width="180" height="76" decoding="async" fetchpriority="high" style="height:76px;max-height:80px;width:auto;object-fit:contain;">
            </a>

            <?php if ($headerPhone1 !== '' || $headerPhone2 !== ''): 
                $formatPhoneDisplay = function($ph) {
                    $clean = preg_replace('/[^\d+]/', '', $ph);
                    if (strpos($clean, '+94') === 0 && strlen($clean) === 12) {
                        return substr($clean, 0, 3) . ' ' . substr($clean, 3, 2) . ' ' . substr($clean, 5, 3) . ' ' . substr($clean, 8);
                    }
                    return $ph;
                };
            ?>
            <div class="header-hotline">
                <div class="header-hotline-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <div class="header-hotline-text">
                    <span class="hotline-label">Call Us</span>
                    <div class="hotline-numbers">
                        <?php if ($headerPhone1 !== ''): ?>
                        <a class="hotline-number" href="tel:<?php echo preg_replace('/\s+/', '', $headerPhone1); ?>" aria-label="Call <?php echo htmlspecialchars($headerPhone1); ?>" data-turbo="false"><?php echo htmlspecialchars($formatPhoneDisplay($headerPhone1)); ?></a>
                        <?php endif; ?>
                        <?php if ($headerPhone2 !== ''): ?>
                        <a class="hotline-number" href="tel:<?php echo preg_replace('/\s+/', '', $headerPhone2); ?>" aria-label="Call <?php echo htmlspecialchars($headerPhone2); ?>" data-turbo="false"><?php echo htmlspecialchars($formatPhoneDisplay($headerPhone2)); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Search Bar -->
            <div class="search-bar search-desktop">
                <div class="search-input-wrap">
                    <i class="fas fa-search search-icon-inside"></i>
                    <input type="text" id="headerSearchInput" placeholder="Search products, brands, categories..." autocomplete="off" oninput="handleSearch(this.value)" onkeypress="if(event.key==='Enter')submitSearch()">
                </div>
                <button class="search-btn" onclick="submitSearch()">
                    <i class="fas fa-search"></i>
                </button>
                <!-- Search Suggestions Dropdown -->
                <div class="search-suggestions" id="searchSuggestions"></div>
            </div>

            <!-- Nav Actions (Desktop) -->
            <div class="nav-actions">
                <?php if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])): ?>
                <a href="<?php echo BASE_URL; ?>login.php" class="nav-action-item">
                    <div class="nav-action-icon">
                        <i class="far fa-user"></i>
                    </div>
                    <div class="nav-action-text">
                        <span class="nav-action-label">Account</span>
                        <span class="nav-action-sub">Login / Register</span>
                    </div>
                </a>
                <?php endif; ?>

                <a href="<?php echo BASE_URL; ?>wishlist.php" class="nav-action-item">
                    <div class="nav-action-icon">
                        <i class="far fa-heart"></i>
                        <span class="cart-badge" id="headerWishBadge" style="background:#ef4444;<?php echo $headerWishCount > 0 ? '' : 'display:none;'; ?>"><?php echo $headerWishCount; ?></span>
                    </div>
                    <div class="nav-action-text">
                        <span class="nav-action-label">Wishlist</span>
                        <span class="nav-action-sub" id="headerWishSub"><?php echo $headerWishCount; ?> Item<?php echo $headerWishCount !== 1 ? 's' : ''; ?></span>
                    </div>
                </a>

                <a href="<?php echo BASE_URL; ?>cart.php" class="nav-action-item cart-item">
                    <div class="nav-action-icon">
                        <i class="fas fa-shopping-bag"></i>
                        <span class="cart-badge js-header-cart-badge" id="headerCartBadge"><?php echo $headerCartCount; ?></span>
                    </div>
                    <div class="nav-action-text">
                        <span class="nav-action-label">Cart</span>
                        <span class="nav-action-sub" id="headerCartTotal"><?php echo format_price($headerCartTotal, 2); ?></span>
                    </div>
                </a>

                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin'])): ?>
                <div class="nav-action-item profile-dropdown-wrap" onclick="toggleProfileMenu(event)">
                    <div class="nav-action-icon">
                        <i class="far fa-user"></i>
                    </div>
                    <div class="nav-action-text">
                        <span class="nav-action-label">Hi, <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                        <span class="nav-action-sub">My Account <i class="fas fa-chevron-down" style="font-size:9px;"></i></span>
                    </div>
                    <div class="profile-dropdown" id="profileDropdown">
                        <a href="<?php echo BASE_URL; ?>profile.php" class="profile-dropdown-item"><i class="fas fa-user"></i> My Profile</a>
                        <a href="<?php echo BASE_URL; ?>my-orders.php" class="profile-dropdown-item"><i class="fas fa-box"></i> My Orders</a>
                        <a href="<?php echo BASE_URL; ?>track-order.php" class="profile-dropdown-item"><i class="fas fa-truck"></i> Track Order</a>
                        <div class="profile-dropdown-divider"></div>
                        <a href="#" onclick="showLogoutConfirm(event)" class="profile-dropdown-item logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Mobile Cart + Menu -->
            <div class="mobile-header-actions">
                <a href="<?php echo BASE_URL; ?>cart.php" class="mobile-header-cart" aria-label="View cart">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="cart-badge js-header-cart-badge" id="headerMobileNavCartBadge"><?php echo $headerCartCount; ?></span>
                </a>
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu">
                    <i class="fas fa-bars" id="menuIcon"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu Dropdown -->
        <div class="mobile-menu" id="mobileMenu">
            <div class="mobile-search" style="position:relative;">
                <div class="search-input-wrap">
                    <i class="fas fa-search search-icon-inside"></i>
                    <input type="text" id="mobileSearchInput" placeholder="Search products..." autocomplete="off" oninput="handleMobileSearch(this.value)" onkeypress="if(event.key==='Enter')submitMobileSearch()">
                </div>
                <div class="search-suggestions" id="mobileSearchSuggestions"></div>
            </div>
            <div class="mobile-menu-links">
                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin'])): ?>
                <a href="<?php echo BASE_URL; ?>my-orders.php" class="mobile-menu-item">
                    <i class="far fa-user"></i>
                    <span>Hi, <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                </a>
                <a href="<?php echo BASE_URL; ?>my-orders.php" class="mobile-menu-item">
                    <i class="fas fa-box"></i>
                    <span>My Orders</span>
                </a>
                <a href="<?php echo BASE_URL; ?>controllers/AuthController.php?action=logout" class="mobile-menu-item" data-turbo="false">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
                <?php else: ?>
                <a href="<?php echo BASE_URL; ?>login.php" class="mobile-menu-item">
                    <i class="far fa-user"></i>
                    <span>Login / Register</span>
                </a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>wishlist.php" class="mobile-menu-item">
                    <i class="far fa-heart"></i>
                    <span>Wishlist</span>
                </a>
                <a href="<?php echo BASE_URL; ?>cart.php" class="mobile-menu-item">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Cart</span>
                    <span class="mobile-badge js-header-cart-badge" id="headerMobileCartBadge"><?php echo $headerCartCount; ?></span>
                </a>
                <!-- Navigation Links for Mobile -->
                <div style="border-top:1px solid #eef2f6; margin:8px 0; padding-top:6px;">
                    <a href="<?php echo BASE_URL; ?>" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'home' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Home</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'shop' ? 'active' : ''; ?>">
                        <i class="fas fa-store"></i>
                        <span>Export Catalog</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>about.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'about' ? 'active' : ''; ?>">
                        <i class="fas fa-info-circle" style="color:#B37812;"></i>
                        <span>About Us</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>contact.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'contact' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope" style="color:#B37812;"></i>
                        <span>Contact Us</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>faq.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'faq' ? 'active' : ''; ?>">
                        <i class="fas fa-question-circle" style="color:#B37812;"></i>
                        <span>FAQ</span>
                    </a>
                    <?php if (function_exists('is_feature_rfq_enabled') ? is_feature_rfq_enabled() : true): ?>
                    <a href="<?php echo BASE_URL; ?>rfq.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'rfq' ? 'active' : ''; ?>">
                        <i class="fas fa-file-contract" style="color:#B37812;"></i>
                        <span>Wholesale RFQ</span>
                    </a>
                    <?php endif; ?>
                    <?php if (function_exists('is_feature_become_supplier_enabled') ? is_feature_become_supplier_enabled() : true): ?>
                    <a href="<?php echo BASE_URL; ?>become-a-supplier.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'become-supplier' ? 'active' : ''; ?>">
                        <i class="fas fa-handshake" style="color:#B37812;"></i>
                        <span>Become a Supplier</span>
                    </a>
                    <?php endif; ?>
                    <?php if (function_exists('is_feature_supplier_portal_enabled') ? is_feature_supplier_portal_enabled() : true): ?>
                    <a href="<?php echo BASE_URL; ?>supplier/login.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'supplier' ? 'active' : ''; ?>">
                        <i class="fas fa-warehouse"></i>
                        <span>Supplier Portal</span>
                    </a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>track-order.php" class="mobile-menu-item <?php echo ($activeNav ?? '') === 'track-order' ? 'active' : ''; ?>">
                        <i class="fas fa-truck"></i>
                        <span>Track Order</span>
                    </a>
                </div>
                <?php if ($headerPhone1 !== ''): ?>
                <a href="tel:<?php echo preg_replace('/\s+/', '', $headerPhone1); ?>" class="mobile-menu-item" data-turbo="false">
                    <i class="fas fa-phone-alt"></i>
                    <span class="mobile-hotline-number"><?php echo htmlspecialchars($headerPhone1); ?></span>
                </a>
                <?php endif; ?>
                <?php if ($headerPhone2 !== ''): ?>
                <a href="tel:<?php echo preg_replace('/\s+/', '', $headerPhone2); ?>" class="mobile-menu-item" data-turbo="false">
                    <i class="fas fa-phone-alt"></i>
                    <span class="mobile-hotline-number"><?php echo htmlspecialchars($headerPhone2); ?></span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php require_once __DIR__ . '/category-nav.php'; ?>

    <script>
    function toggleMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        const icon = document.getElementById('menuIcon');
        menu.classList.toggle('active');
        if (menu.classList.contains('active')) {
            icon.classList.remove('fa-bars');
            icon.classList.add('fa-times');
        } else {
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
        }
    }

    document.getElementById('mobileMenuBtn').addEventListener('click', toggleMobileMenu);

    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        const menu = document.getElementById('mobileMenu');
        const btn = document.getElementById('mobileMenuBtn');
        if (!menu.contains(e.target) && !btn.contains(e.target) && menu.classList.contains('active')) {
            toggleMobileMenu();
        }
    });

    // Profile dropdown toggle
    function toggleProfileMenu(e) {
        e.stopPropagation();
        var dropdown = document.getElementById('profileDropdown');
        if (dropdown) {
            dropdown.classList.toggle('show');
        }
    }

    // Close profile dropdown when clicking outside
    document.addEventListener('click', function(e) {
        var dropdown = document.getElementById('profileDropdown');
        if (dropdown && !e.target.closest('.profile-dropdown-wrap')) {
            dropdown.classList.remove('show');
        }
    });

    // ---- Search Functionality ----
    var searchTimer = null;
    function handleSearch(query) {
        clearTimeout(searchTimer);
        var suggestions = document.getElementById('searchSuggestions');
        if (!suggestions) return;
        if (query.length < 2) {
            suggestions.innerHTML = '';
            suggestions.classList.remove('is-open');
            return;
        }
        searchTimer = setTimeout(function() {
            fetch('<?php echo BASE_URL; ?>controllers/SearchController.php?q=' + encodeURIComponent(query))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!suggestions) return;
                if (data.results && data.results.length > 0) {
                    var html = '';
                    data.results.forEach(function(item) {
                        var imgSrc = item.image ? '<?php echo BASE_URL; ?>' + item.image : '';
                        html += '<a href="<?php echo BASE_URL; ?>product.php?slug=' + item.slug + '" class="search-suggestion-item">';
                        if (imgSrc) {
                            html += '<img src="' + imgSrc + '" alt="" class="search-suggestion-img">';
                        } else {
                            html += '<div class="search-suggestion-img search-suggestion-placeholder"><i class="fas fa-box"></i></div>';
                        }
                        html += '<div class="search-suggestion-info">';
                        html += '<span class="search-suggestion-name">' + item.name + '</span>';
                        html += '<span class="search-suggestion-meta">' + item.category + ' &bull; ' + (item.formatted_price || (typeof formatStorePrice === 'function' ? formatStorePrice(item.price) : item.price)) + '</span>';
                        html += '</div></a>';
                    });
                    suggestions.innerHTML = html;
                    suggestions.classList.add('is-open');
                } else {
                    suggestions.innerHTML = '<div class="search-no-results"><i class="fas fa-search"></i><p>No results found for "' + query + '"</p></div>';
                    suggestions.classList.add('is-open');
                }
            })
            .catch(function() {
                if (suggestions) {
                    suggestions.innerHTML = '';
                    suggestions.classList.remove('is-open');
                }
            });
        }, 300);
    }

    function submitSearch() {
        var query = document.getElementById('headerSearchInput').value.trim();
        if (query.length > 0) {
            window.location.href = '<?php echo BASE_URL; ?>shop.php?search=' + encodeURIComponent(query);
        }
    }

    // Close suggestions when clicking outside
    document.addEventListener('click', function(e) {
        var suggestions = document.getElementById('searchSuggestions');
        var mobileSuggestions = document.getElementById('mobileSearchSuggestions');
        if (suggestions && !e.target.closest('.search-bar')) {
            suggestions.classList.remove('is-open');
        }
        if (mobileSuggestions && !e.target.closest('.mobile-search')) {
            mobileSuggestions.classList.remove('is-open');
        }
    });

    // ---- Mobile Search ----
    var mobileSearchTimer = null;
    function handleMobileSearch(query) {
        clearTimeout(mobileSearchTimer);
        var suggestions = document.getElementById('mobileSearchSuggestions');
        if (!suggestions) return;
        if (query.length < 2) {
            suggestions.innerHTML = '';
            suggestions.classList.remove('is-open');
            return;
        }
        mobileSearchTimer = setTimeout(function() {
            fetch('<?php echo BASE_URL; ?>controllers/SearchController.php?q=' + encodeURIComponent(query))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!suggestions) return;
                if (data.results && data.results.length > 0) {
                    var html = '';
                    data.results.forEach(function(item) {
                        var imgSrc = item.image ? '<?php echo BASE_URL; ?>' + item.image : '';
                        html += '<a href="<?php echo BASE_URL; ?>product.php?slug=' + item.slug + '" class="search-suggestion-item">';
                        if (imgSrc) {
                            html += '<img src="' + imgSrc + '" alt="" class="search-suggestion-img">';
                        } else {
                            html += '<div class="search-suggestion-img search-suggestion-placeholder"><i class="fas fa-box"></i></div>';
                        }
                        html += '<div class="search-suggestion-info">';
                        html += '<span class="search-suggestion-name">' + item.name + '</span>';
                        html += '<span class="search-suggestion-meta">' + item.category + ' &bull; ' + (item.formatted_price || (typeof formatStorePrice === 'function' ? formatStorePrice(item.price) : item.price)) + '</span>';
                        html += '</div></a>';
                    });
                    suggestions.innerHTML = html;
                    suggestions.classList.add('is-open');
                } else {
                    suggestions.innerHTML = '<div class="search-no-results"><i class="fas fa-search"></i><p>No results found for "' + query + '"</p></div>';
                    suggestions.classList.add('is-open');
                }
            })
            .catch(function() {
                if (suggestions) {
                    suggestions.innerHTML = '';
                    suggestions.classList.remove('is-open');
                }
            });
        }, 300);
    }

    function submitMobileSearch() {
        var query = document.getElementById('mobileSearchInput').value.trim();
        if (query.length > 0) {
            window.location.href = '<?php echo BASE_URL; ?>shop.php?search=' + encodeURIComponent(query);
        }
    }
    </script>

    <style>
    /* Search Suggestions */
    .search-suggestions {
        display: none;
        position: absolute;
        top: calc(100% + 4px);
        left: -2px;
        right: -2px;
        background: #fff;
        border: 1px solid #e8ecf1;
        border-radius: 12px;
        box-shadow: 0 16px 48px rgba(0,0,0,0.22);
        z-index: 99999 !important;
        max-height: 360px;
        overflow-y: auto;
        padding: 6px;
    }
    .search-suggestions.is-open {
        display: block;
    }
    .search-suggestions::-webkit-scrollbar { width: 4px; }
    .search-suggestions::-webkit-scrollbar-thumb { background: #ddd; border-radius: 4px; }
    .search-suggestion-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 8px;
        text-decoration: none;
        color: #333;
        transition: background 0.15s;
    }
    .search-suggestion-item:hover {
        background: #f5f7fa;
    }
    .search-suggestion-img {
        width: 42px;
        height: 42px;
        border-radius: 8px;
        object-fit: cover;
        flex-shrink: 0;
        background: #f5f7fa;
        border: 1px solid #edf0f5;
    }
    .search-suggestion-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ccc;
        font-size: 16px;
    }
    .search-suggestion-info {
        flex: 1;
        min-width: 0;
    }
    .search-suggestion-name {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #0d1137;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .search-suggestion-meta {
        display: block;
        font-size: 11px;
        color: #6b7099;
        margin-top: 2px;
    }
    .search-no-results {
        text-align: center;
        padding: 30px 20px;
    }
    .search-no-results i {
        font-size: 28px;
        color: #ddd;
        margin-bottom: 10px;
        display: block;
    }
    .search-no-results p {
        font-size: 13px;
        color: #888;
        margin: 0;
    }

    /* Language Selector */
    .language-selector { position: relative; cursor: pointer; }
    .lang-dropdown {
        display: none;
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        background: #fff;
        border: 1px solid #eee;
        border-radius: 8px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        z-index: 9999;
        min-width: 130px;
        padding: 6px;
    }
    .lang-dropdown.show { display: block; }
    .lang-dropdown a {
        display: block;
        padding: 9px 14px;
        font-size: 13px;
        color: #333 !important;
        text-decoration: none !important;
        border-radius: 6px;
        transition: background 0.15s, color 0.15s;
        font-weight: 500;
    }
    .lang-dropdown a:hover { background: #B37812 !important; color: #fff !important; }

    /* Currency Selector Dropdown */
    .currency-selector { position: relative; z-index: 210; cursor: pointer; display: flex; align-items: center; gap: 5px; }
    .currency-dropdown {
        display: none !important;
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        background: #ffffff !important;
        border: 1px solid rgba(0,0,0,0.12);
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.18);
        z-index: 10005 !important;
        min-width: 195px;
        padding: 6px;
    }
    .currency-dropdown.show { display: block !important; }
    .currency-dropdown a {
        display: block;
        padding: 8px 12px;
        font-size: 12px;
        color: #222222 !important;
        text-decoration: none !important;
        border-radius: 6px;
        transition: background 0.15s, color 0.15s;
        font-weight: 500;
        white-space: nowrap;
    }
    .currency-dropdown a:hover,
    .currency-dropdown a.active { background: #B37812 !important; color: #ffffff !important; }

    @media (max-width: 768px) {
        .top-bar-hide-mobile { display: none !important; }
        .top-bar-right {
            display: flex !important;
            width: 100%;
            justify-content: space-between;
        }
        .top-bar-utils { display: flex; align-items: center; margin-left: auto; position: relative; z-index: 210; }
        .top-bar-track-link { font-size: 11px; }
    }
    </style>

    <script>
    var STORE_CURRENCY = <?php echo json_encode(currency_js_config()); ?>;

    function formatStorePrice(amountLkr) {
        var cfg = STORE_CURRENCY;
        var converted = Number(amountLkr) / cfg.rate;
        if (cfg.current === 'LKR') {
            return 'LKR ' + converted.toLocaleString(undefined, { minimumFractionDigits: cfg.decimals, maximumFractionDigits: cfg.decimals });
        }
        return cfg.symbol + converted.toLocaleString(undefined, { minimumFractionDigits: cfg.decimals, maximumFractionDigits: cfg.decimals });
    }

    function toggleCurrencyMenu(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var dd = document.getElementById('currencyDropdown');
        if (!dd) return;
        var isOpen = dd.classList.contains('show');
        document.querySelectorAll('.currency-dropdown').forEach(function(el) { el.classList.remove('show'); });
        if (!isOpen) {
            dd.classList.add('show');
        }
    }

    function switchCurrency(code, e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        document.querySelectorAll('.currency-dropdown').forEach(function(el) { el.classList.remove('show'); });
        fetch('<?php echo BASE_URL; ?>controllers/CurrencyController.php?code=' + encodeURIComponent(code))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                window.location.reload();
            }
        });
    }

    function toggleLangMenu(e) {}
    function switchLang(lang, label, e) {}

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#currencySelector') && !e.target.closest('.currency-selector')) {
            document.querySelectorAll('.currency-dropdown').forEach(function(el) { el.classList.remove('show'); });
        }
    });
    </script>
    </div><!-- #site-chrome -->
    <div id="page-wrapper" style="background:#fff;">
    <main id="main-content" class="page-main">
