<?php
$pageTitle = "About Us - Cinnamon Lanka";
require_once __DIR__ . '/partials/header.php';

$aboutBannerPath = '';
$aboutStoryImagePath = '';
$aboutBannerRoot = dirname(__DIR__);

foreach (['assets/images/about/ezymart-about-banner.webp', 'assets/images/about/ezymart-about-banner.jpg', 'assets/images/about/ezymart-about-banner.png'] as $candidate) {
    if (is_file($aboutBannerRoot . '/' . $candidate)) {
        $aboutBannerPath = $candidate;
        break;
    }
}

foreach (['assets/images/about/ezymart-skincare-collection.webp', 'assets/images/about/ezymart-skincare-collection.png', 'assets/images/about/ezymart-beauty-store.webp'] as $candidate) {
    if (is_file($aboutBannerRoot . '/' . $candidate)) {
        $aboutStoryImagePath = $candidate;
        break;
    }
}

$storeName = store_display_name();
$tagline = store_tagline();
$ownerCompany = store_owner_company();
$ownerName = store_owner_name();
$ownerTitle = store_owner_title();
$address = store_address();
$email = store_email();
$whatsapp = store_whatsapp();
$phones = store_phones();
$businessReg = store_business_reg();
?>

<style>
.etr-about-page {
    background: linear-gradient(180deg, #FDFBF8 0%, #ffffff 38%, #FAF6EE 100%);
}
.etr-about-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, rgba(36, 23, 14, 0.95) 0%, rgba(179, 120, 18, 0.93) 55%, rgba(212, 175, 55, 0.92) 100%);
    color: #fff;
    padding: clamp(56px, 8vw, 92px) 0;
}
.etr-about-hero.has-banner {
    background: #24170E;
}
.etr-about-hero-media,
.etr-about-hero-overlay {
    position: absolute;
    inset: 0;
}
.etr-about-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.etr-about-hero-overlay {
    background:
        linear-gradient(120deg, rgba(40, 16, 3, 0.84) 0%, rgba(84, 31, 6, 0.7) 35%, rgba(179, 120, 18, 0.46) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.18), rgba(0, 0, 0, 0.45));
}
.etr-about-hero .container {
    position: relative;
    z-index: 2;
}
.etr-about-hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
    gap: 28px;
    align-items: center;
}
.etr-about-badge {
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
.etr-about-hero h1 {
    font-size: clamp(1.75rem, 2.5vw, 2.3rem);
    line-height: 1.18;
    margin: 0 0 14px;
    font-weight: 800;
}
.etr-about-hero h1 span {
    color: #F2E7D5;
}
.etr-about-hero p {
    max-width: 680px;
    color: rgba(255, 255, 255, 0.9);
    font-size: clamp(13.5px, 1.1vw, 14.5px);
    line-height: 1.7;
    margin: 0 0 22px;
}
.etr-about-hero-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.etr-about-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 22px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
}
.etr-about-btn:hover {
    transform: translateY(-2px);
}
.etr-about-btn.primary {
    background: #fff;
    color: #B37812;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.16);
}
.etr-about-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.26);
}
.etr-about-highlight {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 22px;
    padding: 24px;
    backdrop-filter: blur(6px);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
}
.etr-about-highlight h3 {
    margin: 0 0 14px;
    font-size: 18px;
    font-weight: 800;
}
.etr-about-highlight-list {
    display: grid;
    gap: 12px;
}
.etr-about-highlight-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.etr-about-highlight-item i {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
}
.etr-about-highlight-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 2px;
}
.etr-about-highlight-item span {
    display: block;
    color: rgba(255, 255, 255, 0.82);
    font-size: 12px;
    line-height: 1.6;
}
.etr-about-stats {
    margin-top: -34px;
    position: relative;
    z-index: 3;
}
.etr-about-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-stat {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 16px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 12px 30px rgba(179, 120, 18, 0.08);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.etr-about-stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(179, 120, 18, 0.12);
    border-color: #E6B567;
}
.etr-about-stat-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #FFF8EF 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #B37812;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}
.etr-about-stat-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.etr-about-stat-info strong {
    font-size: 1.25rem;
    line-height: 1.15;
    color: #1E1510;
    font-weight: 800;
    letter-spacing: -0.01em;
}
.etr-about-stat-info span {
    font-size: 11px;
    color: #7D6B5E;
    font-weight: 600;
    line-height: 1.3;
    margin-top: 2px;
}
.etr-about-body {
    padding: 56px 0 80px;
}
.etr-about-section + .etr-about-section {
    margin-top: 56px;
}
/* ===== Modern Editorial Story Showcase ===== */
.etr-about-story-showcase {
    display: grid;
    grid-template-columns: minmax(0, 44%) minmax(0, 56%);
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 24px;
    box-shadow: 0 16px 44px rgba(179, 120, 18, 0.08);
    overflow: hidden;
    align-items: stretch;
}
.etr-about-story-visual {
    position: relative;
    background: #FAF5EE;
    min-height: 380px;
    height: 100%;
    overflow: hidden;
}
.etr-about-story-visual picture,
.etr-about-story-visual img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}
.etr-about-story-visual::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 65%, rgba(30, 21, 16, 0.65) 100%);
    pointer-events: none;
}
.etr-about-story-badge {
    position: absolute;
    bottom: 20px;
    left: 20px;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(30, 21, 16, 0.85);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(212, 175, 55, 0.4);
    padding: 8px 16px;
    border-radius: 12px;
    color: #fff;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
}
.etr-about-story-badge i {
    color: #D4AF37;
    font-size: 18px;
}
.etr-about-story-badge strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.02em;
    color: #fff;
    line-height: 1.2;
}
.etr-about-story-badge span {
    font-size: 10px;
    color: #F1E5CF;
    line-height: 1.2;
}
.etr-about-story-body {
    padding: clamp(28px, 4vw, 44px);
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.etr-about-story-body h2 {
    margin: 0 0 14px;
    font-size: clamp(1.35rem, 2.5vw, 1.85rem);
    line-height: 1.22;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-story-body p {
    color: #555;
    font-size: 13.5px;
    line-height: 1.75;
    margin: 0 0 12px;
}
.etr-about-story-points {
    display: grid;
    gap: 10px;
    margin-top: 16px;
}
.etr-about-story-point {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    background: #FFFBF7;
    border: 1px solid #FFEFE6;
    border-radius: 12px;
    padding: 12px 16px;
    transition: transform 0.2s, border-color 0.2s;
}
.etr-about-story-point:hover {
    transform: translateX(4px);
    border-color: #F1DEC9;
}
.etr-about-point-icon {
    width: 28px;
    height: 28px;
    min-width: 28px;
    border-radius: 50%;
    background: #FAF6EE;
    border: 1px solid #F1E5CF;
    color: #B37812;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    margin-top: 2px;
}
.etr-about-story-point div {
    font-size: 13px;
    color: #444;
    line-height: 1.55;
}
.etr-about-story-point strong {
    color: #1E1510;
}
.etr-about-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 20px;
    box-shadow: 0 14px 36px rgba(179, 120, 18, 0.08);
    overflow: hidden;
}
.etr-about-copy {
    padding: 0;
}
.etr-about-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #B37812;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 12px;
}
.etr-about-copy h2,
.etr-about-center-head h2 {
    margin: 0 0 14px;
    font-size: clamp(1.35rem, 2.2vw, 1.75rem);
    line-height: 1.25;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-copy p,
.etr-about-center-head p {
    color: #5f5f5f;
    font-size: 14px;
    line-height: 1.85;
    margin: 0 0 14px;
}
.etr-about-story-points {
    display: grid;
    gap: 12px;
    margin-top: 20px;
}
.etr-about-story-point {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    background: #fff7f2;
    border: 1px solid #FFE7D9;
    border-radius: 14px;
    padding: 14px 16px;
}
.etr-about-story-point i {
    color: #B37812;
    margin-top: 2px;
}
.etr-about-center-head {
    max-width: 700px;
    text-align: center;
    margin: 0 auto 28px;
}
.etr-about-pillars {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.etr-about-mini-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 12px 30px rgba(179, 120, 18, 0.06);
}
.etr-about-mini-card i {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #FFF1E9;
    color: #B37812;
    font-size: 18px;
    margin-bottom: 16px;
}
.etr-about-mini-card h3 {
    margin: 0 0 10px;
    font-size: 17px;
    color: #1f1f1f;
    font-weight: 700;
}
.etr-about-mini-card p {
    margin: 0;
    color: #666;
    font-size: 13px;
    line-height: 1.75;
}

/* ===== Contact Grid Dedicated Styling ===== */
.etr-about-contact-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-contact {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 20px 18px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 8px 24px rgba(179, 120, 18, 0.05);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.etr-about-contact:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(179, 120, 18, 0.12);
    border-color: #E6B567;
}
.etr-about-contact-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF9F3 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #B37812;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(179, 120, 18, 0.08);
}
.etr-about-contact-body {
    flex: 1;
    min-width: 0;
}
.etr-about-contact-body h3 {
    margin: 0 0 5px;
    font-size: 15px;
    font-weight: 700;
    color: #1E1510;
    line-height: 1.3;
}
.etr-about-contact-body p,
.etr-about-contact-body a,
.etr-about-contact-body span {
    margin: 0;
    color: #665c54;
    font-size: 12.5px;
    line-height: 1.55;
    text-decoration: none;
    display: inline-block;
}
.etr-about-contact-body a {
    color: #B37812;
    font-weight: 600;
    transition: color 0.2s ease;
}
.etr-about-contact-body a:hover {
    color: #8C5B09;
    text-decoration: underline;
}
.etr-about-contact-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.etr-about-contact-links a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.etr-about-contact-links a.etr-about-wa-link {
    color: #1b8e49;
}
.etr-about-contact-links a.etr-about-wa-link:hover {
    color: #126332;
}

/* ===== Export Categories Dedicated Styling ===== */
.etr-about-categories {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-category {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 18px 16px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 8px 24px rgba(179, 120, 18, 0.05);
    text-decoration: none !important;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    position: relative;
    overflow: hidden;
}
.etr-about-category:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(179, 120, 18, 0.12);
    border-color: #E6B567;
}
.etr-about-category-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF9F3 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #B37812;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(179, 120, 18, 0.08);
}
.etr-about-category-body {
    flex: 1;
    min-width: 0;
}
.etr-about-category-body h3 {
    margin: 0 0 5px;
    font-size: 15px;
    font-weight: 700;
    color: #1E1510;
    line-height: 1.3;
}
.etr-about-category-body p {
    margin: 0;
    color: #665c54;
    font-size: 12.5px;
    line-height: 1.55;
}
.etr-about-category-arrow {
    align-self: center;
    color: #D4AF37;
    font-size: 13px;
    margin-left: 4px;
    flex-shrink: 0;
    transition: transform 0.2s ease, color 0.2s ease;
}
.etr-about-category:hover .etr-about-category-arrow {
    transform: translateX(3px);
    color: #B37812;
}

/* ===== Values Section Dedicated Styling ===== */
.etr-about-values {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}
.etr-about-value-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 22px 20px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    box-shadow: 0 10px 28px rgba(179, 120, 18, 0.06);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    position: relative;
    overflow: hidden;
}
.etr-about-value-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #B37812 0%, #D4AF37 100%);
    opacity: 0;
    transition: opacity 0.2s ease;
}
.etr-about-value-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(179, 120, 18, 0.12);
    border-color: #E6B567;
}
.etr-about-value-card:hover::before {
    opacity: 1;
}
.etr-about-value-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF9F3 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #B37812;
    font-size: 18px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(179, 120, 18, 0.08);
}
.etr-about-value-body {
    flex: 1;
    min-width: 0;
}
.etr-about-value-body h3 {
    margin: 0 0 6px;
    font-size: 16px;
    font-weight: 700;
    color: #1E1510;
    line-height: 1.3;
}
.etr-about-value-body p {
    margin: 0;
    color: #665c54;
    font-size: 13px;
    line-height: 1.65;
}
.etr-about-contact a:hover {
    color: #B37812;
}
.etr-about-leader-card {
    display: grid;
    grid-template-columns: 190px minmax(0, 1fr);
    overflow: hidden;
    max-width: 900px;
    margin: 0 auto;
    align-items: flex-start;
    padding: 28px 30px;
    gap: 24px;
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 20px;
    box-shadow: 0 12px 32px rgba(179, 120, 18, 0.06);
}
.etr-about-leader-visual {
    background: transparent;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 0;
    border: none;
}
.etr-about-leader-visual img {
    width: 180px;
    height: 225px;
    max-width: 180px;
    max-height: 225px;
    object-fit: cover;
    border-radius: 14px;
    border: none;
    box-shadow: none;
    display: block;
}
.etr-about-leader-copy {
    padding: 0;
}
.etr-about-leader-label {
    display: inline-block;
    color: #B37812;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 8px;
}
.etr-about-leader-copy h3 {
    margin: 0 0 6px;
    font-size: 1.5rem;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-leader-meta {
    color: #6d6d6d;
    font-size: 12.5px;
    line-height: 1.6;
    margin-bottom: 14px;
}
.etr-about-leader-copy p {
    color: #5f5f5f;
    font-size: 13.5px;
    line-height: 1.75;
    margin: 0 0 10px;
}
.etr-about-signature {
    margin-top: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding-top: 18px;
    border-top: 1px solid #F5DFD2;
}
.etr-about-signature strong {
    display: block;
    color: #1f1f1f;
    font-size: 14px;
}
.etr-about-signature span {
    color: #6d6d6d;
    font-size: 12px;
}
.etr-about-signature img {
    max-height: 42px;
    width: auto;
}
.etr-about-cta {
    background: linear-gradient(135deg, #1E1510 0%, #2E1B10 40%, #5C3512 75%, #8C5B09 100%);
    border: 1px solid rgba(212, 175, 55, 0.35);
    color: #fff;
    border-radius: 24px;
    padding: 38px 28px;
    text-align: center;
    box-shadow: 0 16px 38px rgba(30, 21, 16, 0.22);
    position: relative;
    overflow: hidden;
}
.etr-about-cta::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 85% 20%, rgba(212, 175, 55, 0.15), transparent 50%);
    pointer-events: none;
}
.etr-about-cta h2 {
    margin: 0 0 10px;
    font-size: clamp(1.35rem, 2.2vw, 1.8rem);
    font-weight: 800;
    color: #FFF8EE;
    letter-spacing: -0.01em;
}
.etr-about-cta p {
    margin: 0 auto 20px;
    max-width: 620px;
    color: rgba(255, 245, 235, 0.88);
    line-height: 1.7;
    font-size: 13.5px;
}
.etr-about-cta .etr-about-btn.primary {
    background: #B37812;
    border: 1px solid #B37812;
    color: #fff;
    box-shadow: 0 6px 18px rgba(179, 120, 18, 0.35);
}
.etr-about-cta .etr-about-btn.primary:hover {
    background: #966308;
    border-color: #966308;
}
.etr-about-cta .etr-about-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.28);
    color: #fff;
}
.etr-about-cta .etr-about-btn.secondary:hover {
    background: rgba(255, 255, 255, 0.22);
}
@media (max-width: 992px) {
    .etr-about-hero-grid,
    .etr-about-grid,
    .etr-about-pillars,
    .etr-about-contact-grid {
        grid-template-columns: 1fr;
    }
    .etr-about-categories {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .etr-about-leader-card {
        grid-template-columns: 140px minmax(0, 1fr);
        gap: 18px;
        padding: 20px 22px;
    }
    .etr-about-leader-visual {
        padding: 0;
        border: none;
    }
    .etr-about-leader-visual img {
        width: 140px;
        height: 180px;
        max-width: 140px;
        max-height: 180px;
        border-radius: 14px;
        border: none;
        box-shadow: none;
    }
    .etr-about-leader-copy {
        padding: 0;
    }
    .etr-about-story-showcase {
        grid-template-columns: 1fr;
    }
    .etr-about-story-visual {
        min-height: 240px;
        height: 240px;
    }
    .etr-about-story-body {
        padding: 26px 20px;
    }
    .etr-about-values {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 768px) {
    .etr-about-leader-card {
        grid-template-columns: 110px minmax(0, 1fr) !important;
        gap: 14px !important;
        padding: 16px !important;
        align-items: flex-start !important;
    }
    .etr-about-leader-visual {
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
    }
    .etr-about-leader-visual img {
        width: 110px !important;
        height: 140px !important;
        max-width: 110px !important;
        max-height: 140px !important;
        border-radius: 12px !important;
        border: none !important;
        box-shadow: none !important;
    }
    .etr-about-leader-copy {
        padding: 0 !important;
        text-align: left !important;
    }
    .etr-about-hero {
        padding: 38px 0 34px !important;
    }
    .etr-about-badge {
        font-size: 10px !important;
        padding: 6px 12px !important;
        margin-bottom: 12px !important;
    }
    .etr-about-hero h1 {
        font-size: 1.55rem !important;
        line-height: 1.2 !important;
        margin-bottom: 10px !important;
    }
    .etr-about-hero p {
        font-size: 13px !important;
        line-height: 1.6 !important;
    }
    .etr-about-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .etr-about-stat {
        padding: 13px 12px;
    }
    .etr-about-center-head h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-about-center-head p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-about-story-copy h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-about-story-copy p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-about-value-card {
        padding: 15px 16px;
        gap: 14px;
        border-radius: 15px;
    }
    .etr-about-value-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
        font-size: 16px;
        border-radius: 11px;
    }
    .etr-about-value-body h3 {
        font-size: 14.5px !important;
        margin-bottom: 4px;
    }
    .etr-about-value-body p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-about-category h3 {
        font-size: 14px !important;
    }
    .etr-about-category p {
        font-size: 12px !important;
        line-height: 1.5 !important;
    }
    .etr-about-cta h2 {
        font-size: 1.25rem !important;
    }
    .etr-about-cta p {
        font-size: 12.5px !important;
    }
    .etr-about-btn {
        padding: 9px 16px !important;
        font-size: 12px !important;
    }
}
@media (max-width: 520px) {
    .etr-about-story-visual {
        min-height: 185px;
        height: 185px;
    }
    .etr-about-story-badge {
        bottom: 12px;
        left: 12px;
        padding: 6px 12px;
        gap: 8px;
    }
    .etr-about-story-badge i {
        font-size: 15px;
    }
    .etr-about-story-badge strong {
        font-size: 11px;
    }
    .etr-about-story-badge span {
        font-size: 9px;
    }
    .etr-about-story-body {
        padding: 18px 14px;
    }
    .etr-about-story-point {
        padding: 10px 12px;
        gap: 10px;
    }
    .etr-about-point-icon {
        width: 24px;
        height: 24px;
        min-width: 24px;
        font-size: 10px;
    }
    .etr-about-story-point div {
        font-size: 12px;
    }
    .etr-about-hero {
        padding: 28px 0 24px !important;
    }
    .etr-about-hero h1 {
        font-size: 1.3rem !important;
        line-height: 1.22 !important;
    }
    .etr-about-hero p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-about-stats {
        margin-top: -18px !important;
    }
    .etr-about-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 8px !important;
    }
    .etr-about-stat {
        padding: 9px 8px !important;
        border-radius: 12px !important;
        gap: 8px !important;
    }
    .etr-about-stat-icon {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        font-size: 13px !important;
        border-radius: 8px !important;
    }
    .etr-about-stat-info strong {
        font-size: 0.92rem !important;
        line-height: 1.15 !important;
    }
    .etr-about-stat-info span {
        font-size: 9px !important;
        line-height: 1.25 !important;
        margin-top: 1px !important;
    }
    .etr-about-values {
        gap: 10px !important;
    }
    .etr-about-value-card {
        padding: 12px 14px !important;
        border-radius: 14px !important;
        gap: 12px !important;
        background: #fff !important;
        border: 1px solid #FFE7D9 !important;
        border-left: 3.5px solid #B37812 !important;
        box-shadow: 0 4px 16px rgba(179, 120, 18, 0.05) !important;
        align-items: flex-start !important;
    }
    .etr-about-value-card::before {
        display: none !important;
    }
    .etr-about-value-icon {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        margin-top: 1px !important;
        box-shadow: none !important;
    }
    .etr-about-value-body h3 {
        font-size: 13.5px !important;
        margin: 0 0 3px !important;
        line-height: 1.25 !important;
        font-weight: 700 !important;
        color: #1E1510 !important;
    }
    .etr-about-value-body p {
        font-size: 11px !important;
        line-height: 1.45 !important;
        color: #6a625b !important;
        margin: 0 !important;
    }
    .etr-about-pillars {
        gap: 10px !important;
    }
    .etr-about-mini-card {
        padding: 12px 14px !important;
        border-radius: 14px !important;
        gap: 12px !important;
        display: flex !important;
        align-items: flex-start !important;
        border-left: 3.5px solid #D4AF37 !important;
    }
    .etr-about-mini-card i {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        margin-bottom: 0 !important;
        margin-top: 1px !important;
        flex-shrink: 0 !important;
    }
    .etr-about-mini-card h3 {
        font-size: 13.5px !important;
        margin: 0 0 3px !important;
    }
    .etr-about-mini-card p {
        font-size: 11px !important;
        line-height: 1.45 !important;
    }
    .etr-about-categories {
        grid-template-columns: 1fr !important;
        gap: 9px !important;
    }
    .etr-about-category {
        padding: 11px 12px !important;
        border-radius: 13px !important;
        gap: 11px !important;
        align-items: center !important;
        border-left: 3.5px solid #B37812 !important;
    }
    .etr-about-category-icon {
        width: 35px !important;
        height: 35px !important;
        min-width: 35px !important;
        border-radius: 9px !important;
        font-size: 13.5px !important;
        box-shadow: none !important;
    }
    .etr-about-category-body h3 {
        font-size: 13px !important;
        margin: 0 0 2px !important;
        line-height: 1.25 !important;
    }
    .etr-about-category-body p {
        font-size: 10.5px !important;
        line-height: 1.35 !important;
        color: #6a625b !important;
    }
    .etr-about-category-arrow {
        font-size: 11px !important;
        margin-left: 4px !important;
    }
    .etr-about-leader-card {
        grid-template-columns: 85px minmax(0, 1fr) !important;
        gap: 12px !important;
        padding: 14px 12px !important;
        border-radius: 14px !important;
        align-items: flex-start !important;
    }
    .etr-about-leader-visual {
        padding: 0 !important;
        background: transparent !important;
        border: none !important;
    }
    .etr-about-leader-visual img {
        width: 85px !important;
        height: 110px !important;
        max-width: 85px !important;
        max-height: 110px !important;
        border-radius: 10px !important;
        border: none !important;
        box-shadow: none !important;
    }
    .etr-about-leader-copy {
        padding: 0 !important;
        text-align: left !important;
    }
    .etr-about-leader-label {
        font-size: 9.5px !important;
        margin-bottom: 2px !important;
    }
    .etr-about-leader-copy h3 {
        font-size: 1.15rem !important;
        margin-bottom: 2px !important;
        line-height: 1.2 !important;
    }
    .etr-about-leader-meta {
        font-size: 10px !important;
        margin-bottom: 6px !important;
        line-height: 1.35 !important;
    }
    .etr-about-leader-copy p {
        font-size: 10.5px !important;
        line-height: 1.45 !important;
        margin-bottom: 6px !important;
        text-align: left !important;
    }
    .etr-about-signature {
        margin-top: 6px !important;
        padding-top: 6px !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 4px !important;
    }
    .etr-about-signature strong {
        font-size: 11.5px !important;
    }
    .etr-about-signature span {
        font-size: 9.5px !important;
    }
    .etr-about-signature img {
        max-height: 26px !important;
    }
    .etr-about-contact-grid {
        gap: 9px !important;
    }
    .etr-about-contact {
        padding: 11px 12px !important;
        border-radius: 13px !important;
        gap: 11px !important;
        align-items: center !important;
        border-left: 3.5px solid #B37812 !important;
    }
    .etr-about-contact-icon {
        width: 35px !important;
        height: 35px !important;
        min-width: 35px !important;
        border-radius: 9px !important;
        font-size: 13.5px !important;
        box-shadow: none !important;
    }
    .etr-about-contact-body h3 {
        font-size: 13px !important;
        margin: 0 0 2px !important;
        line-height: 1.25 !important;
    }
    .etr-about-contact-body p,
    .etr-about-contact-body a,
    .etr-about-contact-body span {
        font-size: 11px !important;
        line-height: 1.4 !important;
    }
    .etr-about-center-head h2,
    .etr-about-story-copy h2 {
        font-size: 1.15rem !important;
    }
    .etr-about-hero-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .etr-about-btn {
        justify-content: center;
    }
}
</style>

<div class="etr-about-page">
    <header class="etr-about-hero<?php echo $aboutBannerPath !== '' ? ' has-banner' : ''; ?>">
        <?php if ($aboutBannerPath !== ''): ?>
        <div class="etr-about-hero-media" aria-hidden="true">
            <?php echo render_asset_image($aboutBannerPath, [
                'alt' => '',
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'width' => 1920,
                'height' => 720,
            ]); ?>
        </div>
        <div class="etr-about-hero-overlay" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="container">
            <div class="etr-about-hero-grid">
                <div>
                    <span class="etr-about-badge"><i class="fas fa-leaf"></i> <?php echo htmlspecialchars($tagline); ?></span>
                    <h1>Pure Ceylon Cinnamon &amp; Artisanal Spices with <span><?php echo htmlspecialchars($storeName); ?></span></h1>
                    <p><?php echo htmlspecialchars($storeName); ?> brings you authentic, export-grade Pure Ceylon Cinnamon (Cinnamomum Verum) and single-origin organic spices directly from the lush plantations of Sri Lanka. We serve connoisseurs, gourmet kitchens, and health-conscious buyers worldwide with laboratory-certified purity, ultra-low coumarin, and swift international delivery.</p>
                    <div class="etr-about-hero-actions">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-btn primary"><i class="fas fa-shopping-bag"></i> Explore Products</a>
                        <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-btn secondary"><i class="fas fa-envelope"></i> Contact Our Team</a>
                    </div>
                </div>
                <div class="etr-about-highlight">
                    <h3>Why Global Buyers Choose Us</h3>
                    <div class="etr-about-highlight-list">
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-award"></i>
                            <div>
                                <strong>100% True Ceylon Cinnamon</strong>
                                <span>Certified Cinnamomum Verum with health-safe, ultra-low coumarin (<0.004%).</span>
                            </div>
                        </div>
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-plane-departure"></i>
                            <div>
                                <strong>Worldwide Express Delivery</strong>
                                <span>Tracked door-to-door air freight via DHL &amp; FedEx with customs clearance.</span>
                            </div>
                        </div>
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-certificate"></i>
                            <div>
                                <strong>Direct Plantation Freshness</strong>
                                <span>Handcrafted in Batapola, Sri Lanka with phytosanitary and organic export standards.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container etr-about-stats">
        <div class="etr-about-stats-grid">
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-leaf"></i></div>
                <div class="etr-about-stat-info">
                    <strong>100%</strong>
                    <span>Pure Ceylon Cinnamon</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-plane-departure"></i></div>
                <div class="etr-about-stat-info">
                    <strong>150+</strong>
                    <span>Countries Shipped</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-award"></i></div>
                <div class="etr-about-stat-info">
                    <strong>Alba &amp; C5</strong>
                    <span>Export Hand-Rolled</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-shield-alt"></i></div>
                <div class="etr-about-stat-info">
                    <strong>&lt;0.004%</strong>
                    <span>Ultra-Low Coumarin</span>
                </div>
            </div>
        </div>
    </div>

    <section class="etr-about-body">
        <div class="container">
            <section class="etr-about-section">
                <div class="etr-about-story-showcase">
                    <div class="etr-about-story-visual">
                        <?php if ($aboutStoryImagePath !== ''): ?>
                            <?php echo render_asset_image($aboutStoryImagePath, [
                                'alt' => $storeName . ' authentic Ceylon cinnamon and spices',
                                'loading' => 'lazy',
                                'width' => 900,
                                'height' => 675,
                            ]); ?>
                        <?php endif; ?>
                        <div class="etr-about-story-badge">
                            <i class="fas fa-certificate"></i>
                            <div>
                                <strong>100% Pure Ceylon</strong>
                                <span>Batapola Heritage</span>
                            </div>
                        </div>
                    </div>
                    <div class="etr-about-story-body">
                        <span class="etr-about-eyebrow"><i class="fas fa-leaf"></i> Our Heritage &amp; Quality</span>
                        <h2><?php echo htmlspecialchars($storeName); ?> is designed around convenience, value, and trust</h2>
                        <p><?php echo htmlspecialchars($storeName); ?> was built to serve shoppers who want more than just products. We focus on a reliable buying experience, clear product presentation, and a store that keeps up with what customers actually need today.</p>
                        <p><?php if ($ownerCompany !== ''): ?>Operated by <?php echo htmlspecialchars($ownerCompany); ?>, <?php endif; ?>our store brings you authentic Pure Ceylon Cinnamon directly from the heart of Sri Lanka. From the highest grade Alba and C5 quills to organic cinnamon powder, essential oils, and aromatic spices, we aim to deliver exceptional purity, freshness, and quality from harvest to your home.</p>
                        <div class="etr-about-story-points">
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-seedling"></i></div>
                                <div><strong>100% Pure Ceylon Cinnamon:</strong> Authentic Ceylon cinnamon known worldwide for its delicate aroma, sweet flavor, and low coumarin health benefits.</div>
                            </div>
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-handshake"></i></div>
                                <div><strong>Reliable customer experience:</strong> Clear communication, fair value, and dedicated support at every step.</div>
                            </div>
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-globe-americas"></i></div>
                                <div><strong>Local heritage, global standards:</strong> Crafted in Batapola, Sri Lanka, and delivered island-wide and worldwide with pride.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-compass"></i> What Drives Us</span>
                    <h2>Committed to Ceylon's Finest Heritage &amp; Global Standards</h2>
                    <p>Everything at <?php echo htmlspecialchars($storeName); ?> is built to preserve artisanal Sri Lankan agricultural traditions while meeting stringent international quality, organic, and shipping standards.</p>
                </div>
                <div class="etr-about-pillars">
                    <div class="etr-about-mini-card">
                        <i class="fas fa-bullseye"></i>
                        <div>
                            <h3>Our Mission</h3>
                            <p>To bring genuine, health-safe Ceylon Cinnamon and artisanal single-origin spices directly from Sri Lankan plantations to kitchens and businesses across the globe.</p>
                        </div>
                    </div>
                    <div class="etr-about-mini-card">
                        <i class="fas fa-eye"></i>
                        <div>
                            <h3>Our Vision</h3>
                            <p>To be the world's most trusted direct-from-source ambassador of authentic Sri Lankan spices, celebrated for unmatched freshness, ethical trade, and pure quality.</p>
                        </div>
                    </div>
                    <div class="etr-about-mini-card">
                        <i class="fas fa-handshake"></i>
                        <div>
                            <h3>Our Promise</h3>
                            <p>To never compromise on purity: zero cassia adulteration, certified low coumarin, pristine harvest handling, and dedicated global export care.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-star"></i> Our Values</span>
                    <h2>The principles behind every export shipment</h2>
                    <p>These values define how <?php echo htmlspecialchars($storeName); ?> sources, grades, packages, and supports international customers and trade partners.</p>
                </div>
                <div class="etr-about-values">
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-shield-alt"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Purity &amp; Transparency</h3>
                            <p>100% pure botanical species (Cinnamomum Verum) with verifiable lab testing and transparent origin trace back to Batapola, Sri Lanka.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-layer-group"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Artisanal Grading</h3>
                            <p>Expert hand-rolled Alba, C5 Special quills, fine mesh organic powders, and distilled pure essential oils tailored for discerning buyers.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-bolt"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Global Convenience</h3>
                            <p>Smooth international checkout in multiple currencies, secure customs documentation, and fast air courier delivery right to your door.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-users"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Dedicated Customer Care</h3>
                            <p>Attentive support for retail connoisseurs and wholesale partners alike, from harvest inquiries to tracking and aftercare.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-leaf"></i> Authentic Ceylon Export Specialties</span>
                    <h2>From Sri Lankan Soil to Doorsteps Worldwide</h2>
                    <p><?php echo htmlspecialchars($storeName); ?> is Sri Lanka's specialized exporter of True Ceylon Cinnamon, organic spices, essential oils, and heritage teas for international connoisseurs, gourmet kitchens, and wholesale partners.</p>
                </div>
                <div class="etr-about-categories">
                    <a href="<?php echo BASE_URL; ?>shop.php?category=ceylon-cinnamon-quills" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-leaf"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Ceylon Cinnamon Quills</h3>
                            <p>Hand-rolled Alba, C5 Special, and M4 grades directly from our Batapola plantations.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=pure-cinnamon-powder" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-seedling"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Pure Cinnamon Powder</h3>
                            <p>100% organic Cinnamomum Verum ground powder with ultra-low, health-safe coumarin.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=cinnamon-essential-oils" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-flask"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Cinnamon Essential Oils</h3>
                            <p>Pure steam-distilled bark and leaf oils with concentrated natural cinnamaldehyde.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=cinnamon-tea-infusions" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-mug-hot"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Ceylon Tea &amp; Infusions</h3>
                            <p>Single-estate Ceylon black tea and herbal infusions blended with authentic cinnamon.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=ceylon-spices-blends" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-pepper-hot"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Ceylon Spices &amp; Blends</h3>
                            <p>Sun-dried green cardamom, cloves, black pepper, and artisanal Sri Lankan spice blends.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=gift-packs-hampers" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-gift"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Export Hampers &amp; Bulk RFQ</h3>
                            <p>Curated luxury gift hampers and commercial wholesale export packages for global buyers.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                </div>
            </section>

            <?php if ($ownerName !== ''): ?>
            <section class="etr-about-section">
                <div class="etr-about-card etr-about-leader-card">
                    <div class="etr-about-leader-visual">
                        <?php echo render_asset_image(store_owner_photo_path(), [
                            'alt' => $ownerName . ' - ' . $ownerTitle,
                            'loading' => 'lazy',
                            'width' => 240,
                            'height' => 300,
                        ]); ?>
                    </div>
                    <div class="etr-about-leader-copy">
                        <span class="etr-about-leader-label">Leadership Message</span>
                        <h3><?php echo htmlspecialchars($ownerName); ?></h3>
                        <div class="etr-about-leader-meta">
                            <?php echo htmlspecialchars($ownerTitle); ?>
                            <?php if ($ownerCompany !== ''): ?> · <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?>
                            <?php if ($businessReg !== ''): ?><br>Business Registration: <?php echo htmlspecialchars($businessReg); ?><?php endif; ?>
                        </div>
                        <p>We want <?php echo htmlspecialchars($storeName); ?> to be celebrated worldwide for uncompromised botanical purity, heritage craftsmanship, and direct-from-plantation trust.</p>
                        <p>As our global exports grow, we remain deeply committed to certified laboratory standards, fair trade support for Batapola growers, and delivering authentic Pure Ceylon Cinnamon directly to gourmet kitchens, herbalists, and businesses across the globe.</p>
                        <div class="etr-about-signature">
                            <div>
                                <strong><?php echo htmlspecialchars($ownerName); ?></strong>
                                <span><?php echo htmlspecialchars($ownerTitle); ?><?php if ($ownerCompany !== ''): ?>, <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?></span>
                            </div>
                            <?php echo render_asset_image(store_signature_path(), [
                                'alt' => 'Signature',
                                'loading' => 'lazy',
                                'onerror' => "this.style.display='none'",
                            ]); ?>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-phone-alt"></i> Reach Us</span>
                    <h2>Stay connected with <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>If you need help with products, orders, or general inquiries, our team is ready to assist you through the channels below.</p>
                </div>
                <div class="etr-about-contact-grid">
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Location</h3>
                            <p><?php echo htmlspecialchars($address !== '' ? $address : 'No. 197/1, Pollawwa, Batapola, Sri Lanka'); ?></p>
                        </div>
                    </div>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Phone Support</h3>
                            <?php if (!empty($phones)): ?>
                                <?php foreach ($phones as $index => $phone): ?>
                                    <a href="tel:<?php echo preg_replace('/\s+/', '', $phone); ?>"><i class="fas fa-phone-volume"></i> <?php echo htmlspecialchars($phone); ?></a><?php if ($index < count($phones) - 1): ?><br><?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span>Contact number will be updated soon.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-envelope-open-text"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Email &amp; WhatsApp</h3>
                            <div class="etr-about-contact-links">
                                <?php if ($email !== ''): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($email); ?>"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($email); ?></a>
                                <?php endif; ?>
                                <?php if ($whatsapp !== ''): ?>
                                    <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $whatsapp); ?>" target="_blank" rel="noopener" class="etr-about-wa-link"><i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($whatsapp); ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-cta">
                    <h2>Experience True Ceylon Cinnamon at <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>Order fresh Alba and C5 quills, certified pure powders, and authentic single-origin Sri Lankan spices with express worldwide air delivery.</p>
                    <div class="etr-about-hero-actions" style="justify-content:center;">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-btn primary"><i class="fas fa-store"></i> Visit Shop</a>
                        <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-btn secondary"><i class="fas fa-comments"></i> Talk to Us</a>
                    </div>
                </div>
            </section>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
