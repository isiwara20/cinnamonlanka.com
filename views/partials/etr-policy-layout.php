<?php
/**
 * Shared Cinnamon Lanka policy page layout (hero + content shell).
 *
 * Expected variables before include:
 * - $policyPageTitle (string)
 * - $policyHeroBadge (string)
 * - $policyHeroTitle (string)
 * - $policyHeroLead (string, optional)
 * - $policyUpdated (string, optional)
 * - $policyIcon (string, optional, Font Awesome class without fa- prefix)
 */
if (!isset($policyPageTitle)) {
    $policyPageTitle = 'Policy - Cinnamon Lanka';
}
$pageTitle = $policyPageTitle;
require_once __DIR__ . '/header.php';

$storeName = store_display_name();
$policyHeroLead = $policyHeroLead ?? '';
$policyUpdated = $policyUpdated ?? 'Last updated: July 2026';
$policyIcon = $policyIcon ?? 'file-alt';

$policyBannerRoot = dirname(dirname(__DIR__));
$policyBannerPath = '';
if (!empty($policyCustomBanner) && is_file($policyBannerRoot . '/' . $policyCustomBanner)) {
    $policyBannerPath = $policyCustomBanner;
} else {
    foreach ([
        'assets/images/cinnamon-export-b2b.png',
        'assets/images/about/ezymart-about-banner.webp',
        'assets/images/about/ezymart-about-banner.png'
    ] as $candidate) {
        if (is_file($policyBannerRoot . '/' . $candidate)) {
            $policyBannerPath = $candidate;
            break;
        }
    }
}
?>

<style>
.etr-policy-page {
    background: linear-gradient(180deg, #fffaf6 0%, #ffffff 38%, #fff7f2 100%);
}
.etr-policy-hero {
    position: relative;
    overflow: hidden;
    background: #1E1510;
    color: #fff;
    padding: clamp(56px, 8vw, 88px) 0 clamp(48px, 6vw, 64px);
}
.etr-policy-hero-media,
.etr-policy-hero-overlay {
    position: absolute;
    inset: 0;
}
.etr-policy-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.etr-policy-hero-overlay {
    background:
        linear-gradient(120deg, rgba(30, 21, 16, 0.88) 0%, rgba(56, 32, 16, 0.76) 45%, rgba(179, 120, 18, 0.55) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.25) 0%, rgba(0, 0, 0, 0.55) 100%);
}
.etr-policy-hero .container {
    position: relative;
    z-index: 2;
    max-width: 860px;
}
.etr-policy-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.24);
    background: rgba(255, 255, 255, 0.12);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 18px;
}
.etr-policy-hero h1 {
    font-size: clamp(1.65rem, 2.5vw, 2.15rem);
    line-height: 1.2;
    margin: 0 0 12px;
    font-weight: 800;
}
.etr-policy-hero h1 span {
    color: #F2E7D5;
}
.etr-policy-hero p {
    color: rgba(255, 255, 255, 0.9);
    font-size: clamp(13px, 1.1vw, 14.5px);
    line-height: 1.7;
    margin: 0;
    max-width: 700px;
}
.etr-policy-body {
    padding: 0 0 80px;
    margin-top: -28px;
    position: relative;
    z-index: 3;
}
.etr-policy-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 24px;
    box-shadow: 0 18px 40px rgba(179, 120, 18, 0.08);
    overflow: hidden;
}
.etr-policy-meta {
    padding: 18px 28px;
    border-bottom: 1px solid #FFF1E9;
    background: #FDFBF8;
    font-size: 12px;
    font-weight: 600;
    color: #888;
    letter-spacing: 0.02em;
}
.etr-policy-content {
    padding: clamp(28px, 4vw, 40px);
    color: #444;
    font-size: 14px;
    line-height: 1.85;
}
.etr-policy-content > p:first-child {
    margin-top: 0;
}
.etr-policy-content h2 {
    font-size: clamp(1.15rem, 2.5vw, 1.45rem);
    color: #1f1f1f;
    font-weight: 800;
    margin: 32px 0 12px;
    padding-top: 8px;
}
.etr-policy-content h2:first-child {
    margin-top: 0;
}
.etr-policy-content h3 {
    font-size: 15px;
    color: #B37812;
    font-weight: 700;
    margin: 20px 0 10px;
}
.etr-policy-content p,
.etr-policy-content li {
    color: #555;
}
.etr-policy-content ul,
.etr-policy-content ol {
    margin: 0 0 16px;
    padding-left: 22px;
}
.etr-policy-content li {
    margin-bottom: 8px;
}
.etr-policy-content a {
    color: #B37812;
    font-weight: 600;
    text-decoration: none;
}
.etr-policy-content a:hover {
    text-decoration: underline;
}
.etr-policy-faq-list {
    display: grid;
    gap: 12px;
    margin-bottom: 8px;
}
.etr-policy-faq-item {
    border: 1px solid #FFE7D9;
    border-radius: 14px;
    background: #fff;
    overflow: hidden;
}
.etr-policy-faq-item summary {
    cursor: pointer;
    padding: 16px 18px;
    font-weight: 700;
    color: #1f1f1f;
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.etr-policy-faq-item summary::-webkit-details-marker {
    display: none;
}
.etr-policy-faq-item summary::after {
    content: '+';
    color: #B37812;
    font-size: 18px;
    font-weight: 700;
    flex-shrink: 0;
}
.etr-policy-faq-item[open] summary::after {
    content: '−';
}
.etr-policy-faq-item p,
.etr-policy-faq-item ol {
    margin: 0;
    padding: 0 18px 16px;
}
.etr-policy-links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 36px;
    padding-top: 24px;
    border-top: 1px solid #FFF1E9;
}
.etr-policy-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 999px;
    border: 1px solid #EFE0CA;
    background: #FFF7F2;
    color: #B37812;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background 0.2s ease, border-color 0.2s ease;
}
.etr-policy-link:hover {
    background: #B37812;
    border-color: #B37812;
    color: #fff;
}
.etr-policy-cta {
    margin-top: 28px;
    background: #FFFFFF;
    border: 1.5px solid #F1E2CE;
    border-radius: 20px;
    padding: 30px 24px;
    text-align: center;
    color: #1E1510;
    box-shadow: 0 10px 30px rgba(179, 120, 18, 0.08);
    position: relative;
    overflow: hidden;
}
.etr-policy-cta::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: #B37812;
}
.etr-policy-cta h3 {
    margin: 0 0 8px;
    font-size: 1.25rem;
    font-weight: 800;
    color: #1E1510;
}
.etr-policy-cta p {
    margin: 0 auto 18px;
    color: #665548;
    font-size: 13.5px;
    max-width: 580px;
    line-height: 1.6;
}
.etr-policy-cta a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 22px;
    border-radius: 12px;
    background: #B37812;
    border: 1px solid #B37812;
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 4px 14px rgba(179, 120, 18, 0.25);
    transition: transform 0.2s, background 0.2s, box-shadow 0.2s;
}
.etr-policy-cta a:hover {
    background: #8C5B09;
    border-color: #8C5B09;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(179, 120, 18, 0.35);
    text-decoration: none;
}
.etr-policy-contact-box {
    margin-top: 20px;
    padding: 18px 20px;
    border-radius: 16px;
    background: #FFF7F2;
    border: 1px solid #FFE7D9;
}
.etr-policy-contact-box ul {
    margin-bottom: 0;
}
@media (max-width: 768px) {
    .etr-policy-hero {
        padding: 38px 0 34px !important;
    }
    .etr-policy-badge {
        font-size: 10px !important;
        padding: 6px 12px !important;
        margin-bottom: 12px !important;
    }
    .etr-policy-hero h1 {
        font-size: 1.45rem !important;
        line-height: 1.22 !important;
        margin-bottom: 10px !important;
    }
    .etr-policy-hero p {
        font-size: 13px !important;
        line-height: 1.6 !important;
    }
    .etr-policy-content {
        padding: 20px 16px !important;
        font-size: 13px !important;
        line-height: 1.68 !important;
    }
    .etr-policy-content h2 {
        font-size: 1.15rem !important;
        margin: 22px 0 8px !important;
    }
    .etr-policy-content h3 {
        font-size: 13.5px !important;
        margin: 14px 0 6px !important;
    }
    .etr-policy-meta {
        padding: 12px 16px !important;
        font-size: 11px !important;
    }
    .etr-policy-faq-item summary {
        font-size: 13px !important;
        padding: 12px 14px !important;
    }
    .etr-policy-faq-item summary::after {
        font-size: 16px !important;
    }
    .etr-policy-faq-item p,
    .etr-policy-faq-item ol {
        font-size: 12.5px !important;
        padding: 0 14px 12px !important;
        line-height: 1.6 !important;
    }
    .etr-policy-cta {
        padding: 22px 18px !important;
        border-radius: 16px !important;
    }
    .etr-policy-cta h3 {
        font-size: 1.1rem !important;
    }
    .etr-policy-cta p {
        font-size: 12.5px !important;
        margin-bottom: 14px !important;
    }
    .etr-policy-cta a {
        font-size: 12px !important;
        padding: 10px 16px !important;
    }
}
@media (max-width: 480px) {
    .etr-policy-hero {
        padding: 28px 0 24px !important;
    }
    .etr-policy-hero h1 {
        font-size: 1.25rem !important;
        line-height: 1.25 !important;
    }
    .etr-policy-hero p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-policy-content {
        padding: 16px 14px !important;
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-policy-content h2 {
        font-size: 1.05rem !important;
    }
}
</style>

<div class="etr-policy-page">
    <header class="etr-policy-hero<?php echo !empty($policyBannerPath) ? ' has-banner' : ''; ?>">
        <?php if (!empty($policyBannerPath)): ?>
        <div class="etr-policy-hero-media" aria-hidden="true">
            <img src="<?php echo BASE_URL . htmlspecialchars($policyBannerPath); ?>" alt="">
        </div>
        <div class="etr-policy-hero-overlay" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="container">
            <span class="etr-policy-badge"><i class="fas fa-<?php echo htmlspecialchars($policyIcon); ?>"></i> <?php echo htmlspecialchars($policyHeroBadge); ?></span>
            <h1><?php echo htmlspecialchars($policyHeroTitle); ?> <span><?php echo htmlspecialchars($storeName); ?></span></h1>
            <?php if ($policyHeroLead !== ''): ?>
            <p><?php echo htmlspecialchars($policyHeroLead); ?></p>
            <?php endif; ?>
        </div>
    </header>

    <section class="etr-policy-body">
        <div class="container">
            <div class="etr-policy-card">
                <div class="etr-policy-meta"><?php echo htmlspecialchars($policyUpdated); ?></div>
                <div class="etr-policy-content">
