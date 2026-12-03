<?php
$pageTitle = "Contact Us - Cinnamon Lanka";
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/sms.php';
require_once __DIR__ . '/../helpers/contact.php';
require_once __DIR__ . '/partials/header.php';
$recaptchaCfg = ezymart_contact_recaptcha_config();

$contactPhones = store_phones();
$contactWhatsapp = store_whatsapp();
$contactEmail = store_email();
$contactAddress = store_address();
$contactStoreName = store_display_name();
$contactTagline = store_tagline();
$contactOwnerCompany = store_owner_company();

$contactBannerPath = '';
$contactBannerRoot = dirname(__DIR__);
foreach (['assets/images/contact/ezymart-contact-banner.webp', 'assets/images/contact/ezymart-contact-banner.jpg', 'assets/images/contact/ezymart-contact-banner.png'] as $candidate) {
    if (is_file($contactBannerRoot . '/' . $candidate)) {
        $contactBannerPath = $candidate;
        break;
    }
}
?>

<style>
.etr-contact-page {
    background: linear-gradient(180deg, #fffaf6 0%, #ffffff 38%, #fff7f2 100%);
}
.etr-contact-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, rgba(36, 23, 14, 0.95) 0%, rgba(179, 120, 18, 0.93) 55%, rgba(212, 175, 55, 0.92) 100%);
    color: #fff;
    padding: clamp(56px, 8vw, 92px) 0;
}
.etr-contact-hero.has-banner {
    background: #24170E;
}
.etr-contact-hero-media,
.etr-contact-hero-overlay {
    position: absolute;
    inset: 0;
}
.etr-contact-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.etr-contact-hero-overlay {
    background:
        linear-gradient(120deg, rgba(40, 16, 3, 0.84) 0%, rgba(84, 31, 6, 0.7) 35%, rgba(179, 120, 18, 0.46) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.18), rgba(0, 0, 0, 0.45));
}
.etr-contact-hero .container {
    position: relative;
    z-index: 2;
}
.etr-contact-hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
    gap: 28px;
    align-items: center;
}
.etr-contact-badge {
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
.etr-contact-hero h1 {
    font-size: clamp(1.75rem, 2.5vw, 2.3rem);
    line-height: 1.18;
    margin: 0 0 14px;
    font-weight: 800;
}
.etr-contact-hero h1 span {
    color: #F2E7D5;
}
.etr-contact-hero p {
    max-width: 680px;
    color: rgba(255, 255, 255, 0.9);
    font-size: clamp(13.5px, 1.1vw, 14.5px);
    line-height: 1.7;
    margin: 0 0 22px;
}
.etr-contact-hero-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.etr-contact-btn {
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
.etr-contact-btn:hover {
    transform: translateY(-2px);
}
.etr-contact-btn.primary {
    background: #fff;
    color: #B37812;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.16);
}
.etr-contact-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.26);
}
.etr-contact-highlight {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 22px;
    padding: 24px;
    backdrop-filter: blur(6px);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
}
.etr-contact-highlight h3 {
    margin: 0 0 14px;
    font-size: 18px;
    font-weight: 800;
}
.etr-contact-highlight-list {
    display: grid;
    gap: 12px;
}
.etr-contact-highlight-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.etr-contact-highlight-item i {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
}
.etr-contact-highlight-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 2px;
}
.etr-contact-highlight-item span {
    display: block;
    color: rgba(255, 255, 255, 0.82);
    font-size: 12px;
    line-height: 1.6;
}
.etr-contact-quick-wrap {
    margin-top: -34px;
    position: relative;
    z-index: 3;
}
.etr-contact-quick {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.etr-contact-quick-item {
    background: #fff;
    border: 1px solid #EFE0CA;
    border-radius: 18px;
    box-shadow: 0 14px 32px rgba(179, 120, 18, 0.08);
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
    padding: 22px 18px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}
.etr-contact-quick-item:hover {
    transform: translateY(-2px);
    border-color: #B37812;
    box-shadow: 0 18px 36px rgba(179, 120, 18, 0.12);
    color: inherit;
}
.etr-contact-quick-item > i {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: #FFF1E9;
    color: #B37812;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
    transition: background 0.2s, color 0.2s, transform 0.2s;
}
.etr-contact-quick-item:hover > i {
    background: #B37812;
    color: #fff;
    transform: scale(1.05);
}
.etr-contact-quick-content {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    width: 100%;
}
.etr-contact-quick-item strong {
    font-size: 15px;
    font-weight: 700;
    color: #1f1f1f;
    line-height: 1.25;
}
.etr-contact-quick-item span,
.etr-contact-quick-item a {
    font-size: 13px;
    color: #666;
    line-height: 1.5;
    text-decoration: none;
}
.etr-contact-quick-email {
    word-break: break-all;
    font-size: 12.5px !important;
}
.etr-contact-quick-phones {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    width: 100%;
}
.etr-contact-quick-item .etr-contact-phone--compact,
.etr-contact-quick-item .lumak-contact-phone--compact {
    font-size: 12.5px;
    font-weight: 700;
    color: #B37812;
    text-decoration: none;
    display: inline-flex;
    flex-wrap: wrap;
    gap: 3px;
}
.etr-contact-quick-item .etr-contact-quick-phones .hotline-num-seg {
    font-size: 12.5px;
    font-weight: 700;
    color: #B37812;
}
.etr-contact-body {
    padding: 56px 0 80px;
}
.etr-contact-section + .etr-contact-section {
    margin-top: 56px;
}
.etr-contact-center-head {
    max-width: 700px;
    text-align: center;
    margin: 0 auto 28px;
}
.etr-contact-eyebrow {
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
.etr-contact-center-head h2 {
    margin: 0 0 12px;
    font-size: clamp(1.35rem, 2.2vw, 1.75rem);
    line-height: 1.25;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-contact-center-head p {
    color: #5f5f5f;
    font-size: 14px;
    line-height: 1.85;
    margin: 0;
}
.etr-contact-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
    gap: 28px;
    align-items: start;
}
.etr-contact-info-stack {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.etr-contact-info-card {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 22px 20px;
    box-shadow: 0 12px 30px rgba(179, 120, 18, 0.06);
    transition: transform 0.2s ease, border-color 0.2s ease;
}
.etr-contact-info-card:hover {
    transform: translateY(-2px);
    border-color: #FFC7AD;
}
.etr-contact-info-icon {
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    border-radius: 14px;
    background: #FFF1E9;
    color: #B37812;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.etr-contact-info-icon.whatsapp {
    background: #EAFBF1;
    color: #16a34a;
}
.etr-contact-info-content h3 {
    font-size: 16px;
    font-weight: 700;
    color: #1f1f1f;
    margin: 0 0 8px;
}
.etr-contact-info-content p {
    font-size: 13px;
    color: #666;
    line-height: 1.75;
    margin: 0;
}
.etr-contact-info-content a {
    color: #B37812;
    font-weight: 600;
    text-decoration: none;
}
.etr-contact-info-content a:hover { text-decoration: underline; }
.etr-contact-phones {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    margin-top: 2px;
}
.etr-contact-phone {
    display: grid;
    grid-template-columns: 3.1ch 2.1ch 3.3ch 2.1ch;
    column-gap: 0.45em;
    font-family: 'Poppins', system-ui, sans-serif;
    font-variant-numeric: tabular-nums;
    font-size: 14px;
    font-weight: 700;
    color: #B37812;
    text-decoration: none;
    line-height: 1.3;
    letter-spacing: 0.01em;
    white-space: nowrap;
    -webkit-font-smoothing: antialiased;
    cursor: pointer;
    -webkit-tap-highlight-color: rgba(0, 82, 212, 0.15);
    padding: 2px 0;
}
.etr-contact-phone:hover {
    color: #96600A;
    text-decoration: none;
}
.etr-contact-phone:hover .hotline-num-seg {
    color: #96600A;
}
.etr-contact-phone .hotline-num-seg {
    display: block;
    font-weight: 700;
    color: #B37812;
}
.etr-contact-social {
    display: flex;
    gap: 8px;
    margin-top: 10px;
    flex-wrap: wrap;
}
.etr-contact-social a {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #FFF1E9;
    border: 1px solid #EFE0CA;
    color: #B37812;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    text-decoration: none;
    transition: all 0.2s;
}
.etr-contact-social a:hover {
    background: #B37812;
    border-color: #B37812;
    color: #fff;
    transform: translateY(-2px);
}
.etr-contact-form-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 18px 40px rgba(179, 120, 18, 0.08);
    font-family: 'Poppins', system-ui, -apple-system, sans-serif;
}
.etr-contact-form-header {
    padding: clamp(24px, 4vw, 32px) clamp(24px, 4vw, 36px);
    background: linear-gradient(135deg, #1E1510 0%, #B37812 100%);
    color: #fff;
    position: relative;
    overflow: hidden;
}
.etr-contact-form-header::before {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: rgba(255,255,255,0.08);
    pointer-events: none;
}
.etr-contact-form-header h2 {
    font-size: clamp(1.1rem, 2.5vw, 1.35rem);
    font-weight: 800;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 10px;
    position: relative;
}
.etr-contact-form-header p {
    font-size: 14px;
    font-weight: 500;
    color: rgba(255,255,255,0.9);
    margin: 0;
    position: relative;
}
.etr-contact-form-body {
    padding: clamp(24px, 4vw, 32px) clamp(24px, 4vw, 36px);
}
.etr-contact-form {
    font-family: 'Poppins', system-ui, -apple-system, sans-serif;
}
.etr-contact-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 14px;
}
.etr-contact-form .form-group {
    margin-bottom: 14px;
    position: relative;
}
.etr-contact-form .form-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #0d1137;
    margin-bottom: 8px;
    text-transform: none;
    letter-spacing: 0;
    line-height: 1.3;
}
.etr-contact-form .form-group input,
.etr-contact-form .form-group textarea,
.etr-contact-form .form-group select {
    width: 100%;
    padding: 14px 16px 14px 42px;
    border: 1.5px solid #e4e8f0;
    border-radius: 12px;
    font-family: 'Poppins', system-ui, -apple-system, sans-serif;
    font-size: 14px;
    font-weight: 600;
    outline: none;
    background: #fff;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    color: #1a1a2e;
    -webkit-font-smoothing: antialiased;
}
.etr-contact-form .form-group input::placeholder,
.etr-contact-form .form-group textarea::placeholder {
    font-family: 'Poppins', system-ui, -apple-system, sans-serif;
    font-weight: 500;
    color: #9aa3b8;
}
.etr-contact-form .form-group textarea,
.etr-contact-form .form-group select {
    padding-left: 16px;
}
.etr-contact-form .form-group select {
    font-weight: 600;
    color: #0d1137;
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%230052D4' d='M1.41 0 6 4.58 10.59 0 12 1.41l-6 6-6-6z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 36px;
}
.etr-contact-form .form-group select option {
    font-family: 'Poppins', system-ui, sans-serif;
    font-weight: 600;
    color: #1a1a2e;
}
.etr-contact-form .form-group input:focus,
.etr-contact-form .form-group textarea:focus,
.etr-contact-form .form-group select:focus {
    border-color: #B37812;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(0, 82, 212, 0.08);
}
.etr-contact-form .form-group textarea {
    min-height: 120px;
    resize: vertical;
}
.etr-contact-form .input-wrap {
    position: relative;
    width: 100%;
}
.etr-contact-form .input-wrap input,
.etr-contact-form .form-group input {
    width: 100%;
    padding: 13px 16px 13px 48px !important;
}
.etr-contact-form .input-wrap .input-icon,
.etr-contact-form .form-group .input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #B37812;
    font-size: 14px;
    pointer-events: none;
    opacity: 0.85;
    line-height: 1;
    z-index: 2;
    transition: color 0.2s ease, opacity 0.2s ease;
}
.etr-contact-form .input-wrap:focus-within .input-icon,
.etr-contact-form .form-group:focus-within .input-icon {
    color: #96600A;
    opacity: 1;
}
.etr-contact-form-actions {
    margin-top: 8px;
}
.etr-contact-btn-form {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 22px;
    border: none;
    border-radius: 12px;
    font-family: 'Poppins', system-ui, -apple-system, sans-serif;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 0.01em;
    cursor: pointer;
    text-decoration: none;
    transition: transform 0.2s, box-shadow 0.2s;
    -webkit-font-smoothing: antialiased;
}
.etr-contact-btn-form.submit {
    width: 100%;
    flex: none;
    min-width: 0;
    background: linear-gradient(135deg, #96600A, #B37812);
    color: #fff;
    box-shadow: 0 8px 22px rgba(0, 82, 212, 0.28);
    cursor: pointer;
    opacity: 1;
}
.etr-contact-btn-form.submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(0, 82, 212, 0.35);
    color: #fff;
}
.etr-contact-btn-form.submit.is-loading {
    opacity: 0.72;
    cursor: wait;
    pointer-events: none;
    transform: none;
}
.etr-contact-alert-slot {
    min-height: 52px;
    margin-top: 12px;
}
.etr-contact-alert {
    margin: 0;
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.5;
    border: 1px solid transparent;
    background: transparent;
    color: transparent;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.2s ease, visibility 0.2s ease, background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}
.etr-contact-alert.is-error.is-visible {
    opacity: 1;
    visibility: visible;
    background: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
}
.etr-contact-success-overlay {
    position: fixed;
    inset: 0;
    z-index: 12000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(0, 35, 90, 0.55);
    backdrop-filter: blur(4px);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.28s ease, visibility 0.28s ease;
}
.etr-contact-success-overlay.is-visible {
    opacity: 1;
    visibility: visible;
}
.etr-contact-success-modal {
    width: 100%;
    max-width: 440px;
    background: #fff;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 24px 64px rgba(0, 65, 168, 0.22);
    transform: translateY(16px) scale(0.98);
    transition: transform 0.28s ease;
}
.etr-contact-success-overlay.is-visible .etr-contact-success-modal {
    transform: translateY(0) scale(1);
}
.etr-contact-success-head {
    padding: 28px 28px 20px;
    text-align: center;
    background: linear-gradient(135deg, #1E1510 0%, #B37812 100%);
    color: #fff;
}
.etr-contact-success-icon {
    width: 58px;
    height: 58px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: rgba(255,255,255,0.16);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
}
.etr-contact-success-head h3 {
    margin: 0 0 6px;
    font-size: 1.25rem;
    font-weight: 800;
}
.etr-contact-success-head p {
    margin: 0;
    font-size: 13px;
    color: rgba(255,255,255,0.9);
    line-height: 1.6;
}
.etr-contact-success-body {
    padding: 24px 28px 28px;
    text-align: center;
}
.etr-contact-ref-label {
    margin: 0 0 8px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #888;
}
.etr-contact-ref-no {
    display: inline-block;
    padding: 12px 20px;
    margin-bottom: 18px;
    border-radius: 12px;
    background: linear-gradient(135deg, #FDFBF8, #fff);
    border: 2px dashed #b8d4ff;
    font-size: 1.35rem;
    font-weight: 800;
    color: #96600A;
    letter-spacing: 0.06em;
}
.etr-contact-success-note {
    margin: 0 0 8px;
    font-size: 14px;
    line-height: 1.7;
    color: #555;
}
.etr-contact-success-sla {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 10px 0 20px;
    padding: 10px 14px;
    border-radius: 999px;
    background: #ecfdf3;
    border: 1px solid #bbf7d0;
    color: #16a34a;
    font-size: 12px;
    font-weight: 700;
}
.etr-contact-success-close {
    width: 100%;
    padding: 14px 22px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, #96600A, #B37812);
    color: #fff;
    font-family: 'Poppins', system-ui, sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
}
.etr-contact-success-close:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(0, 82, 212, 0.25);
}
.etr-contact-help-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.etr-contact-help-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 22px;
    text-decoration: none;
    color: inherit;
    box-shadow: 0 12px 30px rgba(179, 120, 18, 0.06);
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}
.etr-contact-help-card:hover {
    border-color: #B37812;
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(179, 120, 18, 0.12);
    color: inherit;
}
.etr-contact-help-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #FFF1E9;
    color: #B37812;
    font-size: 18px;
    margin-bottom: 16px;
    transition: background 0.2s, color 0.2s, transform 0.2s;
}
.etr-contact-help-card:hover .etr-contact-help-icon {
    background: #B37812;
    color: #fff;
    transform: scale(1.05);
}
.etr-contact-help-body {
    flex: 1 1 auto;
    width: 100%;
}
.etr-contact-help-card strong {
    display: block;
    font-size: 16px;
    font-weight: 700;
    color: #1f1f1f;
    margin-bottom: 8px;
}
.etr-contact-help-card span {
    display: block;
    font-size: 13px;
    color: #666;
    line-height: 1.6;
}
.etr-contact-help-arrow {
    display: none;
}
.etr-contact-map-wrap {
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid #FFE7D9;
    box-shadow: 0 18px 40px rgba(179, 120, 18, 0.08);
    background: #fff;
}
.etr-contact-map-wrap iframe {
    width: 100%;
    height: clamp(260px, 40vw, 340px);
    border: none;
    display: block;
}
.etr-contact-map-footer {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    border-top: 1px solid #FFF1E9;
    flex-wrap: wrap;
}
.etr-contact-map-footer > i {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: #FFF1E9;
    color: #B37812;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.etr-contact-map-footer h4 {
    font-size: 15px;
    font-weight: 700;
    color: #1f1f1f;
    margin-bottom: 4px;
}
.etr-contact-map-footer p {
    font-size: 13px;
    color: #666;
    margin: 0;
    line-height: 1.5;
}
.etr-contact-map-footer a { color: #B37812; font-weight: 600; text-decoration: none; }
.etr-contact-map-footer a:hover { text-decoration: underline; }
.etr-contact-cta {
    background: linear-gradient(135deg, #1E1510 0%, #B37812 55%, #D4AF37 100%);
    border-radius: 24px;
    padding: 38px 28px;
    text-align: center;
    color: #fff;
    box-shadow: 0 18px 42px rgba(179, 120, 18, 0.2);
}
.etr-contact-cta h3 {
    font-size: clamp(1.6rem, 3vw, 2.2rem);
    font-weight: 800;
    margin: 0 0 12px;
}
.etr-contact-cta p {
    font-size: 14px;
    color: rgba(255,255,255,0.85);
    margin: 0 auto 22px;
    max-width: 640px;
    line-height: 1.8;
}
.etr-contact-cta-btns {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
}
.etr-contact-cta-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 24px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: transform 0.2s, box-shadow 0.2s;
}
.etr-contact-cta-btn.primary {
    background: #fff;
    color: #B37812;
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}
.etr-contact-cta-btn.primary:hover {
    transform: translateY(-2px);
    color: #96600A;
}
.etr-contact-cta-btn.secondary {
    background: rgba(255,255,255,0.12);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.28);
}
.etr-contact-cta-btn.secondary:hover {
    background: rgba(255,255,255,0.2);
    color: #fff;
}
@media (max-width: 992px) {
    .etr-contact-hero-grid,
    .etr-contact-grid {
        grid-template-columns: 1fr;
    }
    .etr-contact-quick-wrap {
        margin-top: -24px;
    }
    .etr-contact-quick {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
    }
    .etr-contact-quick-item {
        flex-direction: row !important;
        align-items: center !important;
        gap: 14px !important;
        padding: 16px 18px !important;
        border-radius: 16px !important;
    }
    .etr-contact-quick-item > i {
        width: 44px !important;
        height: 44px !important;
        min-width: 44px !important;
        font-size: 17px !important;
        margin-bottom: 0 !important;
    }
    .etr-contact-quick-content {
        flex: 1 1 auto;
        min-width: 0;
    }
    .etr-contact-help-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
}
@media (max-width: 768px) {
    .etr-contact-hero {
        padding: 38px 0 34px !important;
    }
    .etr-contact-quick-wrap {
        margin-top: -18px !important;
        padding: 0 10px !important;
    }
    .etr-contact-quick {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px !important;
    }
    .etr-contact-quick-item {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 8px !important;
        padding: 14px 12px !important;
        border-radius: 14px !important;
        min-height: 102px;
        box-shadow: 0 6px 18px rgba(179, 120, 18, 0.06) !important;
    }
    .etr-contact-quick-item > i {
        width: 38px !important;
        height: 38px !important;
        min-width: 38px !important;
        border-radius: 11px !important;
        font-size: 15px !important;
    }
    .etr-contact-quick-item strong {
        font-size: 13.5px !important;
        line-height: 1.2 !important;
    }
    .etr-contact-quick-item span,
    .etr-contact-quick-item a {
        font-size: 11.5px !important;
        line-height: 1.35 !important;
    }
    .etr-contact-quick-email {
        font-size: 11px !important;
        word-break: break-all !important;
    }
    .etr-contact-quick-item .etr-contact-phone--compact,
    .etr-contact-quick-item .etr-contact-quick-phones .hotline-num-seg {
        font-size: 11.5px !important;
    }
    .etr-contact-badge {
        font-size: 10px !important;
        padding: 6px 12px !important;
        margin-bottom: 12px !important;
    }
    .etr-contact-hero h1 {
        font-size: 1.55rem !important;
        line-height: 1.2 !important;
        margin-bottom: 10px !important;
    }
    .etr-contact-hero p {
        font-size: 13px !important;
        line-height: 1.6 !important;
    }
    .etr-contact-center-head h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-contact-center-head p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-contact-item strong {
        font-size: 14px !important;
    }
    .etr-contact-item p {
        font-size: 12px !important;
    }
    .etr-contact-box-header h2 {
        font-size: 1.15rem !important;
    }
    .etr-contact-box-header p {
        font-size: 12.5px !important;
    }
    .form-group label {
        font-size: 12px !important;
    }
    .form-group select,
    .form-group textarea {
        font-size: 13px !important;
        padding: 10px 14px !important;
    }
    .form-group select {
        padding-right: 36px !important;
    }
    .etr-contact-form .input-wrap input,
    .etr-contact-form .form-group input {
        font-size: 13px !important;
        padding: 11px 14px 11px 42px !important;
    }
    .etr-contact-form .input-wrap .input-icon,
    .etr-contact-form .form-group .input-icon {
        left: 13px;
        font-size: 13.5px;
    }
    .etr-contact-btn-form {
        padding: 11px 20px !important;
        font-size: 13px !important;
    }
    .etr-contact-form .form-row { grid-template-columns: 1fr; }
    .etr-contact-btn-form.submit { width: 100%; }
    .etr-contact-help-grid {
        display: flex !important;
        flex-direction: column !important;
        gap: 10px !important;
    }
    .etr-contact-help-card {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 14px !important;
        padding: 14px 16px !important;
        border-radius: 14px !important;
        background: #fff !important;
        border: 1px solid #FFE7D9 !important;
        box-shadow: 0 4px 14px rgba(179, 120, 18, 0.05) !important;
        text-decoration: none !important;
        transition: transform 0.18s ease, border-color 0.18s ease, background 0.18s ease !important;
    }
    .etr-contact-help-card:hover,
    .etr-contact-help-card:active {
        transform: translateY(-1px) !important;
        border-color: #B37812 !important;
        background: #FDFAF6 !important;
    }
    .etr-contact-help-icon {
        width: 42px !important;
        height: 42px !important;
        min-width: 42px !important;
        border-radius: 12px !important;
        background: #FFF1E9 !important;
        color: #B37812 !important;
        font-size: 17px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        margin-bottom: 0 !important;
    }
    .etr-contact-help-body {
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }
    .etr-contact-help-card strong {
        font-size: 14px !important;
        font-weight: 700 !important;
        color: #1E1510 !important;
        margin-bottom: 2px !important;
        line-height: 1.3 !important;
        display: block !important;
    }
    .etr-contact-help-card span {
        font-size: 12px !important;
        color: #666 !important;
        line-height: 1.4 !important;
        display: block !important;
    }
    .etr-contact-help-arrow {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        border-radius: 50% !important;
        background: #FAF6EE !important;
        color: #B37812 !important;
        font-size: 11px !important;
        flex-shrink: 0 !important;
        transition: transform 0.2s, background 0.2s, color 0.2s !important;
    }
    .etr-contact-help-card:hover .etr-contact-help-arrow,
    .etr-contact-help-card:active .etr-contact-help-arrow {
        transform: translateX(2px) !important;
        background: #B37812 !important;
        color: #fff !important;
    }
    .etr-contact-cta h2 {
        font-size: 1.25rem !important;
    }
    .etr-contact-cta p {
        font-size: 12.5px !important;
    }
    .etr-contact-cta-btn {
        padding: 9px 16px !important;
        font-size: 12px !important;
    }
}
@media (max-width: 480px) {
    .etr-contact-quick {
        gap: 8px !important;
    }
    .etr-contact-quick-item {
        padding: 12px 10px !important;
        border-radius: 12px !important;
        min-height: 96px;
    }
    .etr-contact-quick-item > i {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        font-size: 14px !important;
    }
    .etr-contact-quick-item strong {
        font-size: 12.5px !important;
    }
    .etr-contact-quick-item span,
    .etr-contact-quick-item a {
        font-size: 11px !important;
    }
    .etr-contact-quick-email {
        font-size: 10px !important;
    }
    .etr-contact-help-card {
        padding: 12px 14px !important;
        gap: 12px !important;
        border-radius: 12px !important;
    }
    .etr-contact-help-icon {
        width: 38px !important;
        height: 38px !important;
        min-width: 38px !important;
        font-size: 15px !important;
    }
    .etr-contact-help-card strong {
        font-size: 13.5px !important;
    }
    .etr-contact-help-card span {
        font-size: 11.5px !important;
    }
    .etr-contact-form .input-wrap input,
    .etr-contact-form .form-group input {
        padding: 10px 12px 10px 42px !important;
        font-size: 12.5px !important;
    }
    .etr-contact-form .input-wrap .input-icon,
    .etr-contact-form .form-group .input-icon {
        left: 13px;
        font-size: 13px;
    }
    .etr-contact-hero {
        padding: 28px 0 24px !important;
    }
    .etr-contact-hero h1 {
        font-size: 1.3rem !important;
        line-height: 1.22 !important;
    }
    .etr-contact-hero p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-contact-center-head h2 {
        font-size: 1.15rem !important;
    }
    .etr-contact-hero-actions,
    .etr-contact-cta-btns {
        flex-direction: column;
        align-items: stretch;
    }
    .etr-contact-btn,
    .etr-contact-cta-btn { justify-content: center; }
}
</style>

<div class="etr-contact-page">
<header class="etr-contact-hero<?php echo $contactBannerPath !== '' ? ' has-banner' : ''; ?>">
    <?php if ($contactBannerPath !== ''): ?>
    <div class="etr-contact-hero-media" aria-hidden="true">
        <?php echo render_asset_image($contactBannerPath, [
            'alt' => '',
            'loading' => 'eager',
            'fetchpriority' => 'high',
            'width' => 1920,
            'height' => 720,
        ]); ?>
    </div>
    <div class="etr-contact-hero-overlay" aria-hidden="true"></div>
    <?php endif; ?>
    <div class="container">
        <div class="etr-contact-hero-grid">
            <div>
                <span class="etr-contact-badge"><i class="fas fa-headset"></i> <?php echo htmlspecialchars($contactTagline !== '' ? $contactTagline : "We're Here to Help"); ?></span>
                <h1>Contact <span><?php echo htmlspecialchars($contactStoreName); ?></span></h1>
                <p>Questions about an order, product availability, delivery, or support? Reach out to <?php echo htmlspecialchars($contactStoreName); ?> and our team<?php if ($contactOwnerCompany !== ''): ?> at <?php echo htmlspecialchars($contactOwnerCompany); ?><?php endif; ?> will be happy to help.</p>
                <div class="etr-contact-hero-actions">
                    <a href="<?php echo BASE_URL; ?>shop.php" class="etr-contact-btn primary"><i class="fas fa-shopping-bag"></i> Browse Products</a>
                    <a href="<?php echo BASE_URL; ?>about.php" class="etr-contact-btn secondary"><i class="fas fa-store"></i> About Us</a>
                </div>
            </div>
            <div class="etr-contact-highlight">
                <h3>Fast ways to reach us</h3>
                <div class="etr-contact-highlight-list">
                    <div class="etr-contact-highlight-item">
                        <i class="fas fa-phone-alt"></i>
                        <div>
                            <strong>Call for quick help</strong>
                            <span>Get direct assistance for orders, delivery, or product questions.</span>
                        </div>
                    </div>
                    <div class="etr-contact-highlight-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Send detailed enquiries</strong>
                            <span>Use the contact form below when you need follow-up from our team.</span>
                        </div>
                    </div>
                    <div class="etr-contact-highlight-item">
                        <i class="fab fa-whatsapp"></i>
                        <div>
                            <strong>Chat on WhatsApp</strong>
                            <span>Ideal for quick updates and convenient customer support.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="container etr-contact-quick-wrap">
    <div class="etr-contact-quick">
        <div class="etr-contact-quick-item">
            <i class="fas fa-phone-alt"></i>
            <div class="etr-contact-quick-content">
                <strong>Call Us</strong>
                <span class="etr-contact-quick-phones">
                    <?php foreach ($contactPhones as $contactPhone): ?>
                    <a href="tel:<?php echo preg_replace('/\s+/', '', $contactPhone); ?>" class="etr-contact-phone etr-contact-phone--compact" aria-label="Call <?php echo htmlspecialchars($contactPhone); ?>" data-turbo="false"><?php foreach (preg_split('/\s+/', $contactPhone, -1, PREG_SPLIT_NO_EMPTY) as $seg) { echo '<span class="hotline-num-seg">' . htmlspecialchars($seg) . '</span>'; } ?></a>
                    <?php endforeach; ?>
                    <?php if (empty($contactPhones)): ?>
                    <span>Add phone numbers in Admin → Site Settings</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        <?php if ($contactWhatsapp !== ''): ?>
        <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $contactWhatsapp); ?>" target="_blank" rel="noopener" class="etr-contact-quick-item">
            <i class="fab fa-whatsapp"></i>
            <div class="etr-contact-quick-content">
                <strong>WhatsApp</strong>
                <span>Chat instantly</span>
            </div>
        </a>
        <?php endif; ?>
        <?php if ($contactEmail !== ''): ?>
        <a href="mailto:<?php echo htmlspecialchars($contactEmail); ?>" class="etr-contact-quick-item">
            <i class="fas fa-envelope"></i>
            <div class="etr-contact-quick-content">
                <strong>Email</strong>
                <span class="etr-contact-quick-email"><?php echo htmlspecialchars($contactEmail); ?></span>
            </div>
        </a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>track-order.php" class="etr-contact-quick-item">
            <i class="fas fa-box"></i>
            <div class="etr-contact-quick-content">
                <strong>Track Order</strong>
                <span>Check delivery status</span>
            </div>
        </a>
    </div>
</div>

<section class="etr-contact-body">
    <div class="container">
        <section class="etr-contact-section">
            <div class="etr-contact-center-head">
                <span class="etr-contact-eyebrow"><i class="fas fa-comments"></i> Customer Support</span>
                <h2>We’re ready to help with orders, products, and delivery</h2>
                <p>Use the contact form or one of the support channels below to get assistance from the <?php echo htmlspecialchars($contactStoreName); ?> team.</p>
            </div>
        </section>

        <section class="etr-contact-section">
        <div class="etr-contact-grid">
            <div class="etr-contact-info-stack">
                <div class="etr-contact-info-card">
                    <div class="etr-contact-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="etr-contact-info-content">
                        <h3>Our Location</h3>
                        <p><?php if ($contactAddress !== ''): ?><a href="<?php echo htmlspecialchars(store_map_open_url()); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($contactAddress); ?></a><?php else: ?>Add your address in Admin → Site Settings<?php endif; ?><br><a href="https://<?php echo STORE_DOMAIN; ?>" target="_blank" rel="noopener"><?php echo STORE_DOMAIN; ?></a></p>
                    </div>
                </div>

                <div class="etr-contact-info-card">
                    <div class="etr-contact-info-icon"><i class="fas fa-phone-alt"></i></div>
                    <div class="etr-contact-info-content">
                        <h3>Phone</h3>
                        <div class="etr-contact-phones">
                            <?php foreach ($contactPhones as $contactPhone):
                                $phoneParts = preg_split('/\s+/', trim($contactPhone));
                                $phoneHref = preg_replace('/\s+/', '', $contactPhone);
                            ?>
                            <a class="etr-contact-phone" href="tel:<?php echo htmlspecialchars($phoneHref); ?>" aria-label="Call <?php echo htmlspecialchars($contactPhone); ?>" data-turbo="false">
                                <?php foreach ($phoneParts as $phonePart): ?>
                                <span class="hotline-num-seg"><?php echo htmlspecialchars($phonePart); ?></span>
                                <?php endforeach; ?>
                            </a>
                            <?php endforeach; ?>
                            <?php if (empty($contactPhones)): ?>
                            <span>Add phone numbers in Admin → Site Settings</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($contactWhatsapp !== ''): ?>
                <div class="etr-contact-info-card">
                    <div class="etr-contact-info-icon whatsapp"><i class="fab fa-whatsapp"></i></div>
                    <div class="etr-contact-info-content">
                        <h3>WhatsApp Support</h3>
                        <p>Fast replies for orders &amp; delivery questions.<br><a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $contactWhatsapp); ?>" target="_blank" rel="noopener">Message us on WhatsApp</a></p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="etr-contact-info-card">
                    <div class="etr-contact-info-icon"><i class="fas fa-clock"></i></div>
                    <div class="etr-contact-info-content">
                        <h3>Working Hours</h3>
                        <p>Monday – Saturday: 8:00 AM – 6:00 PM<br>Sunday: Closed<br><span style="font-size:12px;color:#B37812;">24/7 online ordering available</span></p>
                    </div>
                </div>

                <div class="etr-contact-info-card">
                    <div class="etr-contact-info-icon"><i class="fas fa-share-alt"></i></div>
                    <div class="etr-contact-info-content">
                        <h3>Follow <?php echo htmlspecialchars($contactStoreName); ?></h3>
                        <p>Stay updated on new arrivals, offers &amp; collections.</p>
                        <?php
                        $socialWrapperClass = 'etr-contact-social';
                        $socialUsePlatformClasses = false;
                        require __DIR__ . '/partials/social-links.php';
                        ?>
                    </div>
                </div>
            </div>

            <div class="etr-contact-form-card">
                <div class="etr-contact-form-header">
                    <h2><i class="fas fa-paper-plane"></i> Send Us a Message</h2>
                    <p>Fill in the form below and we'll get back to you as soon as possible.</p>
                </div>
                <div class="etr-contact-form-body">
                    <form class="etr-contact-form" id="lumakContactForm" novalidate data-ajax>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contactName">Full Name <span style="color:#ef4444;">*</span></label>
                                <div class="input-wrap">
                                    <input type="text" id="contactName" name="name" placeholder="Your full name" required>
                                    <i class="fas fa-user input-icon"></i>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="contactPhone">Phone Number</label>
                                <div class="input-wrap">
                                    <input type="tel" id="contactPhone" name="phone" placeholder="07X XXX XXXX">
                                    <i class="fas fa-phone-alt input-icon"></i>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="contactEmail">Email Address</label>
                            <div class="input-wrap">
                                <input type="email" id="contactEmail" name="email" placeholder="your@email.com">
                                <i class="fas fa-envelope input-icon"></i>
                            </div>
                        </div>
                        <p style="margin:-6px 0 14px;font-size:11px;color:#888;line-height:1.5;">Provide your email and/or phone so we can send your enquiry reference number.</p>
                        <div class="form-group">
                            <label for="contactTopic">Topic</label>
                            <select id="contactTopic" name="topic">
                                <option value="General Enquiry">General Enquiry</option>
                                <option value="Order Question">Order Question</option>
                                <option value="Shipping & Delivery">Shipping &amp; Delivery</option>
                                <option value="Returns & Refunds">Returns &amp; Refunds</option>
                                <option value="Product Question">Product Question</option>
                                <option value="Wholesale / Bulk Order">Wholesale / Bulk Order</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="contactSubject">Subject</label>
                            <div class="input-wrap">
                                <input type="text" id="contactSubject" name="subject" placeholder="Brief summary of your message" required>
                                <i class="fas fa-tag input-icon"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="contactMessage">Message</label>
                            <textarea id="contactMessage" name="message" placeholder="Tell us how we can help you... (at least 10 characters)" required></textarea>
                        </div>
                        <?php if (!empty($recaptchaCfg['enabled'])): ?>
                        <div class="form-group" style="margin-bottom:18px;">
                            <div id="contactRecaptchaContainer" data-sitekey="<?php echo htmlspecialchars($recaptchaCfg['site_key']); ?>"></div>
                            <?php if (!empty($recaptchaCfg['is_test_keys'])): ?>
                            <p style="margin:6px 0 0;font-size:11px;color:#888;">Localhost test reCAPTCHA active. Configure live Site Key &amp; Secret Key in Admin &rarr; Site Settings.</p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="etr-contact-form-actions">
                            <button type="submit" class="etr-contact-btn-form submit" id="contactSubmitBtn">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </div>
                        <div class="etr-contact-alert-slot" aria-live="polite">
                            <div class="etr-contact-alert" id="contactFormAlert" role="alert" aria-hidden="true"></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        </section>

        <div class="etr-contact-success-overlay" id="contactSuccessOverlay" role="dialog" aria-modal="true" aria-labelledby="contactSuccessTitle" hidden>
            <div class="etr-contact-success-modal">
                <div class="etr-contact-success-head">
                    <div class="etr-contact-success-icon"><i class="fas fa-check"></i></div>
                    <h3 id="contactSuccessTitle">Message Sent Successfully</h3>
                    <p>Thank you for reaching out to <?php echo htmlspecialchars($contactStoreName); ?>.</p>
                </div>
                <div class="etr-contact-success-body">
                    <p class="etr-contact-ref-label">Your Reference Number</p>
                    <div class="etr-contact-ref-no" id="contactReferenceNo">CM-000000-0000</div>
                    <p class="etr-contact-success-note">We have emailed your enquiry to our support team. A confirmation with this reference has been sent to you<?php echo ezymart_sms_is_configured() ? ' by email and SMS' : ' by email'; ?>.</p>
                    <div class="etr-contact-success-sla">
                        <i class="fas fa-clock"></i>
                        <span>Expected response within <strong>1–3 working days</strong></span>
                    </div>
                    <button type="button" class="etr-contact-success-close" id="contactSuccessClose">Done</button>
                </div>
            </div>
        </div>

        <section class="etr-contact-section">
        <div class="etr-contact-center-head">
            <span class="etr-contact-eyebrow"><i class="fas fa-life-ring"></i> Quick Help</span>
            <h2>Common answers before you contact us</h2>
            <p>Browse our support pages to find instant guidance on orders, shipping, payments, and returns.</p>
        </div>
        <div class="etr-contact-help-grid">
            <a href="<?php echo BASE_URL; ?>faq.php" class="etr-contact-help-card">
                <div class="etr-contact-help-icon"><i class="fas fa-question-circle"></i></div>
                <div class="etr-contact-help-body">
                    <strong>FAQ</strong>
                    <span>Common questions about orders, shipping &amp; payments</span>
                </div>
                <div class="etr-contact-help-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
            <a href="<?php echo BASE_URL; ?>shipping-policy.php" class="etr-contact-help-card">
                <div class="etr-contact-help-icon"><i class="fas fa-truck"></i></div>
                <div class="etr-contact-help-body">
                    <strong>Shipping Policy</strong>
                    <span>Delivery times, tracking &amp; worldwide shipping info</span>
                </div>
                <div class="etr-contact-help-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
            <a href="<?php echo BASE_URL; ?>refund-policy.php" class="etr-contact-help-card">
                <div class="etr-contact-help-icon"><i class="fas fa-undo-alt"></i></div>
                <div class="etr-contact-help-body">
                    <strong>Refund Policy</strong>
                    <span>Returns, exchanges &amp; refund process</span>
                </div>
                <div class="etr-contact-help-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
        </div>
        </section>

        <?php if (store_has_map()): ?>
        <section class="etr-contact-section">
        <div class="etr-contact-center-head">
            <span class="etr-contact-eyebrow"><i class="fas fa-map-marked-alt"></i> Find Us</span>
            <h2>Visit or locate <?php echo htmlspecialchars($contactStoreName); ?></h2>
            <p>Use the map below to open directions, confirm our location, or connect the address with your next order or visit.</p>
        </div>
        <div class="etr-contact-map-wrap">
            <iframe
                src="<?php echo htmlspecialchars(store_map_embed_url()); ?>"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="<?php echo htmlspecialchars(store_display_name()); ?> location map"></iframe>
            <div class="etr-contact-map-footer">
                <i class="fas fa-store"></i>
                <div>
                    <h4><?php echo htmlspecialchars(store_display_name()); ?> Store</h4>
                    <p>
                        <?php if ($contactAddress !== ''): ?><a href="<?php echo htmlspecialchars(store_map_open_url()); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($contactAddress); ?></a><?php endif; ?>
                        <?php if ($contactEmail !== ''): ?><?php echo $contactAddress !== '' ? ' &bull; ' : ''; ?><a href="mailto:<?php echo htmlspecialchars($contactEmail); ?>"><?php echo htmlspecialchars($contactEmail); ?></a><?php endif; ?>
                        &bull; <a href="https://<?php echo STORE_DOMAIN; ?>" target="_blank" rel="noopener"><?php echo STORE_DOMAIN; ?></a>
                    </p>
                </div>
            </div>
        </div>
        </section>
        <?php endif; ?>

        <section class="etr-contact-section">
        <div class="etr-contact-cta">
            <h3>Need help now or ready to shop?</h3>
            <p>Explore our store, learn more about the brand, or connect with our support team whenever you need assistance.</p>
            <div class="etr-contact-cta-btns">
                <a href="<?php echo BASE_URL; ?>shop.php" class="etr-contact-cta-btn primary"><i class="fas fa-shopping-bag"></i> Shop Now</a>
                <a href="<?php echo BASE_URL; ?>about.php" class="etr-contact-cta-btn secondary"><i class="fas fa-store"></i> About Cinnamon Lanka</a>
            </div>
        </div>
        </section>

    </div>
</section>
</div>

<?php if (!empty($recaptchaCfg['enabled'])): ?>
<script>
window.lumakContactRecaptchaWidgetId = null;
window.lumakRenderContactRecaptcha = function() {
    var container = document.getElementById('contactRecaptchaContainer');
    if (!container || typeof window.grecaptcha === 'undefined' || typeof window.grecaptcha.render !== 'function') {
        return;
    }
    if (container.getAttribute('data-rendered') === '1') {
        return;
    }
    var siteKey = container.getAttribute('data-sitekey') || '';
    if (!siteKey) return;
    container.innerHTML = '';
    window.lumakContactRecaptchaWidgetId = window.grecaptcha.render(container, {
        sitekey: siteKey
    });
    container.setAttribute('data-rendered', '1');
};
document.addEventListener('turbo:load', window.lumakRenderContactRecaptcha);
</script>
<script src="https://www.google.com/recaptcha/api.js?onload=lumakRenderContactRecaptcha&render=explicit" async defer></script>
<?php endif; ?>

<script>
(function initContactForm() {
    var form = document.getElementById('lumakContactForm');
    var submitBtn = document.getElementById('contactSubmitBtn');
    var alertEl = document.getElementById('contactFormAlert');
    var overlay = document.getElementById('contactSuccessOverlay');
    var refEl = document.getElementById('contactReferenceNo');
    var closeBtn = document.getElementById('contactSuccessClose');
    var recaptchaEnabled = <?php echo !empty($recaptchaCfg['enabled']) ? 'true' : 'false'; ?>;

    if (recaptchaEnabled && typeof window.lumakRenderContactRecaptcha === 'function') {
        window.lumakRenderContactRecaptcha();
    }

    if (!form || !submitBtn) return;

    var submitBtnLabel = '<i class="fas fa-paper-plane"></i> Send Message';
    var isSubmitting = false;
    var messageField = form.querySelector('[name="message"]');

    function resetSubmitButton() {
        isSubmitting = false;
        if (form.dataset) {
            delete form.dataset.submitting;
        }
        submitBtn.disabled = false;
        submitBtn.removeAttribute('disabled');
        submitBtn.removeAttribute('aria-busy');
        submitBtn.classList.remove('is-loading');
        submitBtn.style.opacity = '';
        submitBtn.style.cursor = '';
        submitBtn.style.pointerEvents = '';
        submitBtn.innerHTML = submitBtnLabel;
    }

    function setSubmitLoading() {
        isSubmitting = true;
        submitBtn.classList.add('is-loading');
        submitBtn.setAttribute('aria-busy', 'true');
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    }

    function validateContactForm() {
        var nameField = form.querySelector('[name="name"]');
        var subjectField = form.querySelector('[name="subject"]');
        var emailField = form.querySelector('[name="email"]');
        var phoneField = form.querySelector('[name="phone"]');
        var name = nameField ? nameField.value.trim() : '';
        var subject = subjectField ? subjectField.value.trim() : '';
        var email = emailField ? emailField.value.trim() : '';
        var phone = phoneField ? phoneField.value.trim() : '';
        var message = messageField ? messageField.value.trim() : '';

        if (!name) {
            return { message: 'Please enter your full name.', field: nameField };
        }
        if (!subject) {
            return { message: 'Please enter a subject for your message.', field: subjectField };
        }
        if (!email && !phone) {
            return { message: 'Please enter your email address or phone number so we can send your reference.', field: emailField || phoneField };
        }
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return { message: 'Please enter a valid email address.', field: emailField };
        }
        if (message.length < 10) {
            return { message: 'Please provide a little more detail in your message (at least 10 characters).', field: messageField };
        }
        return null;
    }

    function showAlert(message, focusField) {
        if (!alertEl) return;
        alertEl.textContent = message;
        alertEl.setAttribute('aria-hidden', 'false');
        alertEl.classList.add('is-error', 'is-visible');
        if (focusField && typeof focusField.focus === 'function') {
            focusField.focus();
        }
    }

    function hideAlert() {
        if (!alertEl) return;
        alertEl.textContent = '';
        alertEl.setAttribute('aria-hidden', 'true');
        alertEl.classList.remove('is-error', 'is-visible');
    }

    function openSuccessOverlay(referenceNo) {
        if (!overlay || !refEl) return;
        refEl.textContent = referenceNo;
        overlay.hidden = false;
        requestAnimationFrame(function() {
            overlay.classList.add('is-visible');
        });
        document.body.style.overflow = 'hidden';
    }

    function closeSuccessOverlay() {
        if (!overlay) return;
        overlay.classList.remove('is-visible');
        document.body.style.overflow = '';
        resetSubmitButton();
        setTimeout(function() {
            overlay.hidden = true;
        }, 280);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeSuccessOverlay);
    }
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) closeSuccessOverlay();
        });
    }

    if (messageField) {
        messageField.addEventListener('input', function() {
            if (isSubmitting) return;
            resetSubmitButton();
            if (messageField.value.trim().length >= 10 && alertEl && alertEl.classList.contains('is-visible')) {
                hideAlert();
            }
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        hideAlert();

        if (isSubmitting) {
            return;
        }

        var validationError = validateContactForm();
        if (validationError) {
            resetSubmitButton();
            showAlert(validationError.message, validationError.field);
            return;
        }

        if (recaptchaEnabled) {
            var recaptchaVal = '';
            if (typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.getResponse === 'function') {
                recaptchaVal = window.lumakContactRecaptchaWidgetId !== null
                    ? window.grecaptcha.getResponse(window.lumakContactRecaptchaWidgetId)
                    : window.grecaptcha.getResponse();
            }
            if (!recaptchaVal) {
                resetSubmitButton();
                showAlert('Please complete the Google reCAPTCHA verification checkbox.');
                return;
            }
        }

        var email = form.querySelector('[name="email"]').value.trim();
        var phone = form.querySelector('[name="phone"]').value.trim();

        setSubmitLoading();

        var body = new FormData(form);
        body.append('action', 'submit_contact');

        fetch('<?php echo BASE_URL; ?>contact-api.php', {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) {
            return r.text().then(function(text) {
                var data = {};
                try {
                    data = text ? JSON.parse(text) : {};
                } catch (err) {
                    data = { success: false, message: 'Unexpected server response. Please try again.' };
                }
                return data;
            });
        })
        .then(function(data) {
            if (recaptchaEnabled && typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.reset === 'function') {
                try {
                    if (window.lumakContactRecaptchaWidgetId !== null) {
                        window.grecaptcha.reset(window.lumakContactRecaptchaWidgetId);
                    } else {
                        window.grecaptcha.reset();
                    }
                } catch (e) {}
            }
            if (data.success && data.reference_no) {
                form.reset();
                resetSubmitButton();
                openSuccessOverlay(data.reference_no);
                return;
            }
            var errMsg = data.message || 'Could not send your message. Please try again.';
            var focusEl = errMsg.toLowerCase().indexOf('message') !== -1 ? messageField : null;
            showAlert(errMsg, focusEl);
        })
        .catch(function() {
            showAlert('Something went wrong. Please try again or contact us by phone.');
        })
        .finally(function() {
            resetSubmitButton();
        });
    });
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
