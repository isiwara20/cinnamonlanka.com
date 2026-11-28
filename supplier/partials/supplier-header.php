<?php
/**
 * Supplier Portal - Header & Sidebar Navigation
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../dal/SupplierDAL.php';

// Feature gate check: Supplier Portal
if (function_exists('is_feature_supplier_portal_enabled') && !is_feature_supplier_portal_enabled()) {
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

// Authentication check
if (empty($_SESSION['supplier_id'])) {
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

$supplierDAL = new SupplierDAL();
$currentSupplier = $supplierDAL->getById((int)$_SESSION['supplier_id']);

if (!$currentSupplier) {
    session_destroy();
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

$supplierName = !empty($currentSupplier['business_name']) ? $currentSupplier['business_name'] : (!empty($currentSupplier['full_name']) ? $currentSupplier['full_name'] : ($currentSupplier['store_name'] ?? 'Supplier'));
$supplierLogo = $currentSupplier['logo'] ?? null;
$supplierCode = $currentSupplier['supplier_code'] ?? 'SL-SUP-0000';
$supplierStatus = $currentSupplier['status'] ?? 'pending_review';
$activePage = $currentPage ?? 'dashboard';
$isSupplierDarkMode = (!empty($_COOKIE['supplier_dark_theme']) && $_COOKIE['supplier_dark_theme'] === '1');

// Status badge styling
$statusBadges = [
    'verified'       => ['class' => 'badge-success', 'label' => 'Verified Export Supplier', 'icon' => 'fa-check-circle'],
    'under_review'   => ['class' => 'badge-warning', 'label' => 'Under Review', 'icon' => 'fa-clock'],
    'pending_review' => ['class' => 'badge-info', 'label' => 'Pending Verification', 'icon' => 'fa-hourglass-half'],
    'suspended'      => ['class' => 'badge-danger', 'label' => 'Suspended', 'icon' => 'fa-ban'],
    'rejected'       => ['class' => 'badge-danger', 'label' => 'Application Rejected', 'icon' => 'fa-times-circle'],
];
$statusInfo = $statusBadges[$supplierStatus] ?? ['class' => 'badge-secondary', 'label' => ucfirst($supplierStatus), 'icon' => 'fa-info-circle'];

// Extract flash messages for popup notifications
$supplierPopupMsg = '';
$supplierPopupType = '';
if (!empty($_SESSION['success'])) {
    $supplierPopupMsg = $_SESSION['success'];
    $supplierPopupType = 'success';
    unset($_SESSION['success']);
} elseif (!empty($_SESSION['error'])) {
    $supplierPopupMsg = $_SESSION['error'];
    $supplierPopupType = 'error';
    unset($_SESSION['error']);
} elseif (!empty($_SESSION['supplier_flash'])) {
    $supplierPopupMsg = $_SESSION['supplier_flash']['message'] ?? '';
    $supplierPopupType = $_SESSION['supplier_flash']['type'] ?? 'info';
    unset($_SESSION['supplier_flash']);
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $isSupplierDarkMode ? 'dark-theme' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Supplier Portal'); ?> - Cinnamon Lanka Export Marketplace</title>
    <!-- Favicon -->
    <?php if (!empty($supplierLogo) && file_exists(__DIR__ . '/../../' . $supplierLogo)): ?>
        <link rel="icon" href="<?php echo BASE_URL . $supplierLogo; ?>" type="image/png">
        <link rel="shortcut icon" href="<?php echo BASE_URL . $supplierLogo; ?>" type="image/png">
        <link rel="apple-touch-icon" href="<?php echo BASE_URL . $supplierLogo; ?>">
    <?php else: ?>
        <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
        <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
        <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
    (function() {
        try {
            var isDark = localStorage.getItem('supplier_dark_theme') === '1' ||
                         (document.cookie.match(/(?:^|; )supplier_dark_theme=([^;]*)/) || [])[1] === '1';
            if (isDark) {
                document.documentElement.classList.add('dark-theme');
            } else if (localStorage.getItem('supplier_dark_theme') === '0') {
                document.documentElement.classList.remove('dark-theme');
            }

            if (window.innerWidth >= 992) {
                var stored = localStorage.getItem('supplier_sidebar_collapsed');
                if (stored === '1') {
                    document.cookie = 'supplier_sidebar_collapsed=1; path=/; max-age=31536000; SameSite=Lax';
                } else if (stored === '0') {
                    document.cookie = 'supplier_sidebar_collapsed=0; path=/; max-age=31536000; SameSite=Lax';
                }
            }
        } catch(e) {}
    })();
    </script>
    <style>
        :root {
            --cl-gold: #B37812;
            --cl-gold-hover: #96600A;
            --cl-deep: #992E00;
            --cl-dark: #1E1510;
            --cl-green: #4B832B;
            --supplier-topbar-h: 68px;
        }

        /* Universal Toast Popup Notifications (Bottom-Right Corner) */
        .cl-popup-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            top: auto !important;
            left: auto !important;
            z-index: 99999999;
            display: flex;
            flex-direction: column-reverse;
            gap: 12px;
            pointer-events: none;
            max-width: 430px;
            width: calc(100% - 48px);
        }
        .cl-popup-toast {
            pointer-events: auto;
            position: relative;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 16px 36px -6px rgba(15, 23, 42, 0.22), 0 0 0 1px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            padding: 0;
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            transform: translateY(24px) scale(0.95);
            opacity: 0;
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .cl-popup-toast.show {
            transform: translateY(0) scale(1);
            opacity: 1;
        }
        .cl-popup-toast.hide {
            transform: translateX(115%) scale(0.95);
            opacity: 0;
        }
        .cl-popup-content-wrap {
            display: flex;
            align-items: flex-start;
            padding: 16px 18px 14px 16px;
            gap: 14px;
        }
        .cl-popup-icon-box {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .cl-popup-toast.success { border-left: 5px solid #10b981; }
        .cl-popup-toast.success .cl-popup-icon-box { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
        .cl-popup-toast.success .cl-popup-badge { background: #dcfce7; color: #15803d; }
        .cl-popup-toast.error { border-left: 5px solid #ef4444; }
        .cl-popup-toast.error .cl-popup-icon-box { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .cl-popup-toast.error .cl-popup-badge { background: #fee2e2; color: #991b1b; }
        .cl-popup-toast.warning { border-left: 5px solid #f59e0b; }
        .cl-popup-toast.warning .cl-popup-icon-box { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
        .cl-popup-toast.warning .cl-popup-badge { background: #fef3c7; color: #92400e; }
        .cl-popup-toast.info { border-left: 5px solid var(--cl-gold, #B37812); }
        .cl-popup-toast.info .cl-popup-icon-box { background: #fef7ed; color: var(--cl-gold, #B37812); border: 1px solid #fed7aa; }
        .cl-popup-toast.info .cl-popup-badge { background: #ffedd5; color: #9a3412; }

        .cl-popup-body { flex: 1; min-width: 0; }
        .cl-popup-header-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; }
        .cl-popup-badge { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; padding: 2px 7px; border-radius: 4px; }
        .cl-popup-time { font-size: 11px; color: #94a3b8; margin-left: 8px; }
        .cl-popup-close-btn { background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 18px; line-height: 1; padding: 2px 6px; border-radius: 6px; transition: all 0.15s; margin-left: 6px; }
        .cl-popup-close-btn:hover { color: #0f172a; background: #f1f5f9; }
        .cl-popup-title { font-size: 14px; font-weight: 700; color: #0f172a; margin: 2px 0 3px; line-height: 1.3; }
        .cl-popup-message { font-size: 12.5px; color: #475569; line-height: 1.45; word-break: break-word; }
        .cl-popup-progress-track { width: 100%; height: 3px; background: rgba(0,0,0,0.05); position: relative; overflow: hidden; }
        .cl-popup-progress-fill { height: 100%; width: 100%; transform-origin: left; transition: transform linear; }
        .cl-popup-toast.success .cl-popup-progress-fill { background: #10b981; }
        .cl-popup-toast.error .cl-popup-progress-fill { background: #ef4444; }
        .cl-popup-toast.warning .cl-popup-progress-fill { background: #f59e0b; }
        .cl-popup-toast.info .cl-popup-progress-fill { background: var(--cl-gold, #B37812); }

        /* Status Filter Bar */
        .supplier-filter-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .table-filter-btn {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            color: #475569;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
        }
        .table-filter-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #1e293b;
        }
        .table-filter-btn.active {
            background: var(--cl-gold, #B37812) !important;
            border-color: var(--cl-gold, #B37812) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(179, 120, 18, 0.25);
        }

        /* DataTables Modern & Gold Theming */
        .dataTables_wrapper {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 13px;
            color: #475569;
            padding: 8px 0;
            width: 100%;
        }
        .dataTables_wrapper .dataTables_length {
            margin-bottom: 12px;
            float: left;
        }
        .dataTables_wrapper .dataTables_length select {
            padding: 6px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            font-size: 12.5px;
            color: #1e293b;
            background: #ffffff;
            margin: 0 6px;
        }
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 12px;
            float: right;
        }
        .dataTables_wrapper .dataTables_filter input {
            padding: 7px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
            margin-left: 8px;
            color: #1e293b;
            background: #ffffff;
            transition: all 0.2s ease;
            min-width: 220px;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: var(--cl-gold, #B37812);
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.15);
        }
        .dataTables_wrapper .dataTables_info {
            padding-top: 14px;
            font-size: 12.5px;
            color: #64748b;
            float: left;
        }
        .dataTables_wrapper .dataTables_paginate {
            padding-top: 10px;
            float: right;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 6px 12px !important;
            border-radius: 6px !important;
            border: 1px solid #e2e8f0 !important;
            background: #ffffff !important;
            color: #475569 !important;
            font-size: 12.5px !important;
            font-weight: 500 !important;
            margin: 0 2px !important;
            cursor: pointer;
            transition: all 0.2s ease !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f8fafc !important;
            border-color: #cbd5e1 !important;
            color: var(--cl-gold, #B37812) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: var(--cl-gold, #B37812) !important;
            border-color: var(--cl-gold, #B37812) !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 6px rgba(179, 120, 18, 0.25);
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            opacity: 0.45;
            cursor: not-allowed;
            background: #f8fafc !important;
            border-color: #e2e8f0 !important;
            color: #94a3b8 !important;
        }
        @media (max-width: 768px) {
            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_filter,
            .dataTables_wrapper .dataTables_info,
            .dataTables_wrapper .dataTables_paginate {
                float: none;
                text-align: left;
                width: 100%;
                margin-bottom: 10px;
            }
            .dataTables_wrapper .dataTables_filter input {
                width: 100%;
                margin-left: 0;
                margin-top: 6px;
                box-sizing: border-box;
            }
        }

        /* Viewport & Universal Box Sizing */
        html, body {
            max-width: 100vw;
            overflow-x: hidden;
            -webkit-text-size-adjust: 100%;
            margin: 0 !important;
            padding: 0 !important;
        }
        .admin-layout {
            width: 100%;
            max-width: 100vw;
            min-height: 100vh;
            display: flex;
            position: relative;
            overflow-x: hidden;
            margin: 0 !important;
            padding: 0 !important;
        }
        .main-content {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
            margin-left: 260px;
            transition: margin-left 0.3s ease;
            overflow-x: hidden;
            padding-top: var(--supplier-topbar-h, 68px) !important;
            margin-top: 0 !important;
        }

        /* Sidebar Styling */
        .supplier-sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1E1510 0%, #2A1D16 60%, #992E00 100%) !important;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .supplier-sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .supplier-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.15);
            border-radius: 4px;
        }
        .sidebar-close-btn {
            display: none;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: #fff;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .sidebar-close-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Topbar Styling (Fixed header - does not move when scrolling) */
        .topbar {
            background: #fff;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e8ecf1;
            position: fixed !important;
            top: 0 !important;
            left: 260px !important;
            right: 0 !important;
            height: var(--supplier-topbar-h, 68px);
            box-sizing: border-box;
            margin: 0 !important;
            z-index: 900;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: left 0.3s ease, height 0.2s ease;
        }
        .supplier-topbar-title {
            font-size: 18px;
            font-weight: 600;
            color: #1E1510;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Menu Toggle Button (Sidebar Hamburger) */
        .menu-toggle {
            width: 38px;
            height: 38px;
            min-width: 38px;
            border-radius: 9px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #1E1510;
            font-size: 16px;
            transition: all 0.2s ease;
            outline: none;
            padding: 0;
            box-sizing: border-box;
        }
        .menu-toggle:hover {
            background: #f1f5f9;
            border-color: var(--cl-gold, #B37812);
            color: var(--cl-gold, #B37812);
            transform: scale(1.05);
        }

        /* Topbar Icon Button (Theme Toggle, etc.) */
        .topbar-icon-btn {
            width: 38px;
            height: 38px;
            min-width: 38px;
            border-radius: 50%;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #475569;
            font-size: 15px;
            transition: all 0.2s ease;
            outline: none;
            padding: 0;
        }
        .topbar-icon-btn:hover {
            background: #f1f5f9;
            border-color: var(--cl-gold, #B37812);
            color: var(--cl-gold, #B37812);
            transform: scale(1.05);
        }

        /* Supplier Profile Trigger & Dropdown Menu */
        .supplier-user-dropdown-wrap {
            position: relative;
            display: inline-block;
        }
        .supplier-profile-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            padding: 4px 12px 4px 5px;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: 'Poppins', sans-serif;
            text-align: left;
            outline: none;
        }
        .supplier-profile-trigger:hover,
        .supplier-profile-trigger[aria-expanded="true"] {
            background: #ffffff;
            border-color: var(--cl-gold, #B37812);
            box-shadow: 0 4px 14px rgba(179, 120, 18, 0.15);
        }
        .supplier-avatar {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--cl-gold);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
            border: 1.5px solid #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .supplier-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .supplier-trigger-meta {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }
        .supplier-name-text {
            font-size: 13px;
            font-weight: 600;
            color: #1E1510;
            max-width: 140px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .supplier-code-sub {
            font-size: 10px;
            color: var(--cl-gold, #B37812);
            font-family: monospace;
            font-weight: 600;
        }
        .supplier-caret {
            font-size: 11px;
            color: #94a3b8;
            transition: transform 0.2s ease;
            margin-left: 2px;
        }
        .supplier-profile-trigger[aria-expanded="true"] .supplier-caret {
            transform: rotate(180deg);
            color: var(--cl-gold, #B37812);
        }

        /* Dropdown Card */
        .supplier-user-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 320px;
            max-width: calc(100vw - 24px);
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 16px 40px -6px rgba(15, 23, 42, 0.2), 0 0 0 1px rgba(15, 23, 42, 0.08);
            padding: 0;
            z-index: 999999;
            overflow: hidden;
            animation: clDropFade 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes clDropFade {
            from { opacity: 0; transform: translateY(-8px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .supplier-user-dropdown-menu.show {
            display: block;
        }
        .dropdown-user-header {
            padding: 16px 18px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .dropdown-avatar-lg {
            width: 46px;
            height: 46px;
            min-width: 46px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--cl-gold, #B37812);
            background: #1E1510;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }
        .dropdown-avatar-lg img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .dropdown-user-title {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }
        .dropdown-user-email {
            font-size: 11.5px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }

        /* Dark Theme Toggle inside Dropdown */
        .dropdown-theme-toggle-row {
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fffbeb;
            border-bottom: 1px solid #fef3c7;
        }
        .theme-info-box {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #92400e;
        }
        .theme-info-box i {
            font-size: 15px;
            color: #d97706;
        }
        .cl-theme-switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
            margin: 0;
            cursor: pointer;
        }
        .cl-theme-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }
        .cl-theme-slider {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #cbd5e1;
            transition: 0.25s;
            border-radius: 24px;
        }
        .cl-theme-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: #ffffff;
            transition: 0.25s;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.25);
        }
        .cl-theme-switch input:checked + .cl-theme-slider {
            background-color: var(--cl-gold, #B37812);
        }
        .cl-theme-switch input:checked + .cl-theme-slider:before {
            transform: translateX(20px);
        }

        /* Dropdown Nav List */
        .dropdown-nav-list {
            padding: 6px 0;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 18px;
            color: #334155;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.15s ease;
        }
        .dropdown-item i {
            width: 20px;
            font-size: 14px;
            color: var(--cl-gold, #B37812);
            flex-shrink: 0;
            text-align: center;
        }
        .dropdown-item:hover {
            background: #f8fafc;
            color: var(--cl-gold, #B37812);
        }
        .dropdown-item-title {
            font-weight: 600;
            color: #1e293b;
            line-height: 1.25;
            font-size: 13px;
        }
        .dropdown-item-desc {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 2px;
        }
        .dropdown-divider {
            height: 1px;
            background: #f1f5f9;
            margin: 4px 0;
        }
        .dropdown-switch-login i {
            color: #0284c7;
        }
        .dropdown-logout {
            color: #dc2626 !important;
            font-weight: 600;
        }
        .dropdown-logout i {
            color: #dc2626 !important;
        }
        .dropdown-logout:hover {
            background: #fef2f2 !important;
        }

        /* ================= DARK THEME STYLING ================= */
        html.dark-theme, body.dark-theme {
            background-color: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        body.dark-theme .main-content {
            background-color: #0b1120 !important;
        }
        body.dark-theme .topbar {
            background: #111827 !important;
            border-bottom-color: #1f2937 !important;
            box-shadow: 0 4px 16px rgba(0,0,0,0.4) !important;
        }
        body.dark-theme .menu-toggle,
        html.dark-theme .menu-toggle,
        .dark-theme .menu-toggle {
            background: #1e293b !important;
            border: 1.5px solid #334155 !important;
            color: #f8fafc !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3) !important;
        }
        body.dark-theme .menu-toggle:hover,
        html.dark-theme .menu-toggle:hover,
        .dark-theme .menu-toggle:hover {
            background: #283548 !important;
            border-color: var(--cl-gold, #B37812) !important;
            color: var(--cl-gold, #B37812) !important;
            transform: scale(1.05);
        }
        body.dark-theme .menu-toggle i,
        html.dark-theme .menu-toggle i,
        .dark-theme .menu-toggle i {
            color: #f8fafc !important;
        }
        body.dark-theme .menu-toggle:hover i,
        html.dark-theme .menu-toggle:hover i,
        .dark-theme .menu-toggle:hover i {
            color: var(--cl-gold, #B37812) !important;
        }
        body.dark-theme .supplier-topbar-title {
            color: #f9fafb !important;
        }
        body.dark-theme .topbar-icon-btn {
            background: #1e293b !important;
            border-color: #334155 !important;
            color: #f59e0b !important;
        }
        body.dark-theme .topbar-icon-btn:hover {
            background: #283548 !important;
            border-color: #f59e0b !important;
        }
        body.dark-theme .supplier-profile-trigger {
            background: #1e293b !important;
            border-color: #334155 !important;
        }
        body.dark-theme .supplier-profile-trigger:hover,
        body.dark-theme .supplier-profile-trigger[aria-expanded="true"] {
            background: #283548 !important;
            border-color: var(--cl-gold, #B37812) !important;
        }
        body.dark-theme .supplier-name-text {
            color: #f8fafb !important;
        }
        body.dark-theme .supplier-user-dropdown-menu {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
            box-shadow: 0 20px 48px rgba(0,0,0,0.6) !important;
        }
        body.dark-theme .dropdown-user-header {
            background: #182234 !important;
            border-bottom-color: #1f2937 !important;
        }
        body.dark-theme .dropdown-user-title {
            color: #f9fafb !important;
        }
        body.dark-theme .dropdown-user-email {
            color: #94a3b8 !important;
        }
        body.dark-theme .dropdown-theme-toggle-row {
            background: #1e293b !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-theme .theme-info-box {
            color: #f59e0b !important;
        }
        body.dark-theme .theme-info-box i {
            color: #f59e0b !important;
        }
        body.dark-theme .dropdown-item {
            color: #cbd5e1 !important;
        }
        body.dark-theme .dropdown-item:hover {
            background: #1e293b !important;
            color: var(--cl-gold, #B37812) !important;
        }
        body.dark-theme .dropdown-item-title {
            color: #f1f5f9 !important;
        }
        body.dark-theme .dropdown-item-desc {
            color: #64748b !important;
        }
        body.dark-theme .dropdown-divider {
            background: #1f2937 !important;
        }
        body.dark-theme .dropdown-logout:hover {
            background: rgba(220, 38, 38, 0.15) !important;
        }

        /* ================= COMPREHENSIVE DARK THEME FONT & COLOR OVERRIDES ================= */
        /* 1. All Headings, Titles, Bold text & Primary Dark Colors */
        body.dark-theme h1, body.dark-theme h2, body.dark-theme h3, 
        body.dark-theme h4, body.dark-theme h5, body.dark-theme h6,
        body.dark-theme strong, body.dark-theme b,
        body.dark-theme [style*="color:#1E1510"],
        body.dark-theme [style*="color: #1E1510"],
        body.dark-theme [style*="color:#0f172a"],
        body.dark-theme [style*="color: #0f172a"],
        body.dark-theme [style*="color:#1e293b"],
        body.dark-theme [style*="color: #1e293b"],
        body.dark-theme [style*="color:#000000"],
        body.dark-theme [style*="color:#000"],
        body.dark-theme [style*="color: #000"],
        body.dark-theme [style*="color:#111827"],
        body.dark-theme [style*="color: #111827"],
        body.dark-theme [style*="color:#111"],
        body.dark-theme [style*="color:#222"],
        body.dark-theme [style*="color:#333"] {
            color: #f8fafc !important;
        }

        /* 2. Form Labels, Table Text & Intermediate Dark Texts */
        body.dark-theme label,
        body.dark-theme [style*="color:#334155"],
        body.dark-theme [style*="color: #334155"],
        body.dark-theme [style*="color:#475569"],
        body.dark-theme [style*="color: #475569"] {
            color: #e2e8f0 !important;
        }

        /* 3. Subtitles, Paragraphs, Muted/Meta Text */
        body.dark-theme p,
        body.dark-theme [style*="color:#64748b"],
        body.dark-theme [style*="color: #64748b"],
        body.dark-theme [style*="color:#94a3b8"],
        body.dark-theme [style*="color: #94a3b8"] {
            color: #94a3b8 !important;
        }

        /* 4. High-Contrast Status Colors (Greens, Blues, Yellows, Reds) */
        body.dark-theme [style*="color:#059669"],
        body.dark-theme [style*="color: #059669"],
        body.dark-theme [style*="color:#16a34a"],
        body.dark-theme [style*="color: #16a34a"],
        body.dark-theme [style*="color:#15803d"],
        body.dark-theme [style*="color: #15803d"],
        body.dark-theme [style*="color:#166534"],
        body.dark-theme [style*="color: #166534"],
        body.dark-theme [style*="color:#10b981"],
        body.dark-theme [style*="color: #10b981"] {
            color: #34d399 !important;
        }

        body.dark-theme [style*="color:#0284c7"],
        body.dark-theme [style*="color: #0284c7"],
        body.dark-theme [style*="color:#0369a1"],
        body.dark-theme [style*="color: #0369a1"],
        body.dark-theme [style*="color:#1e40af"],
        body.dark-theme [style*="color: #1e40af"],
        body.dark-theme [style*="color:#1e3a8a"],
        body.dark-theme [style*="color: #1e3a8a"],
        body.dark-theme [style*="color:#3b82f6"],
        body.dark-theme [style*="color: #3b82f6"] {
            color: #60a5fa !important;
        }

        body.dark-theme [style*="color:#7c3aed"],
        body.dark-theme [style*="color: #7c3aed"],
        body.dark-theme [style*="color:#8b5cf6"],
        body.dark-theme [style*="color: #8b5cf6"] {
            color: #c4b5fd !important;
        }
        body.dark-theme div[style*="background:#f5f3ff"],
        body.dark-theme div[style*="background: #f5f3ff"] {
            background-color: rgba(139, 92, 246, 0.18) !important;
            border-color: rgba(139, 92, 246, 0.3) !important;
            color: #c4b5fd !important;
        }

        body.dark-theme [style*="color:#d97706"],
        body.dark-theme [style*="color: #d97706"],
        body.dark-theme [style*="color:#b45309"],
        body.dark-theme [style*="color: #b45309"],
        body.dark-theme [style*="color:#92400e"],
        body.dark-theme [style*="color: #92400e"],
        body.dark-theme [style*="color:#f59e0b"],
        body.dark-theme [style*="color: #f59e0b"] {
            color: #fbbf24 !important;
        }

        body.dark-theme [style*="color:#dc2626"],
        body.dark-theme [style*="color: #dc2626"],
        body.dark-theme [style*="color:#b91c1c"],
        body.dark-theme [style*="color: #b91c1c"],
        body.dark-theme [style*="color:#991b1b"],
        body.dark-theme [style*="color: #991b1b"],
        body.dark-theme [style*="color:#ef4444"],
        body.dark-theme [style*="color: #ef4444"] {
            color: #f87171 !important;
        }

        /* 5. Gold links and branded elements */
        body.dark-theme a[style*="color:var(--cl-gold)"],
        body.dark-theme a[style*="color: var(--cl-gold)"] {
            color: #eab308 !important;
        }

        /* 6. Cards, Modals, Forms & Box Containers in Dark Theme */
        body.dark-theme .stat-card,
        body.dark-theme .supplier-card,
        body.dark-theme .table-responsive,
        body.dark-theme form,
        body.dark-theme .dashboard-content > div[style*="background:#fff"],
        body.dark-theme .dashboard-content > div[style*="background: #fff"],
        body.dark-theme div[style*="background:#fff"],
        body.dark-theme div[style*="background: #fff"],
        body.dark-theme div[style*="background:#ffffff"],
        body.dark-theme div[style*="background: #ffffff"],
        body.dark-theme div[id*="modal"] > div,
        body.dark-theme div[id*="modal-"] > div,
        body.dark-theme div[id*="rfq-modal-"] > div {
            background-color: #111827 !important;
            border-color: #1f2937 !important;
            color: #e2e8f0 !important;
        }

        /* 7. Inner Sub-Cards / Information Callouts */
        body.dark-theme div[style*="background:#f8fafc"],
        body.dark-theme div[style*="background: #f8fafc"],
        body.dark-theme div[style*="background:#f1f5f9"],
        body.dark-theme div[style*="background: #f1f5f9"],
        body.dark-theme .supplier-avatar-upload-card {
            background-color: #182234 !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }

        body.dark-theme div[style*="background:#eff6ff"],
        body.dark-theme div[style*="background: #eff6ff"] {
            background-color: #172554 !important;
            border-color: #1e40af !important;
            color: #bfdbfe !important;
        }

        body.dark-theme div[style*="background:#fef3c7"],
        body.dark-theme div[style*="background: #fef3c7"],
        body.dark-theme div[style*="background:#fffbeb"],
        body.dark-theme div[style*="background: #fffbeb"] {
            background-color: #3b280c !important;
            border-color: #78350f !important;
            color: #fef08a !important;
        }

        body.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"],
        html.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"],
        .dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] {
            background: linear-gradient(135deg, #261b0c 0%, #1e1510 100%) !important;
            border-color: #78350f !important;
        }
        body.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] h4,
        html.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] h4,
        .dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] h4 {
            color: #fbbf24 !important;
        }
        body.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] ul,
        html.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] ul,
        body.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] li,
        html.dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] li,
        .dark-theme div[style*="linear-gradient(135deg, #fdfbf7"] li {
            color: #fde68a !important;
        }

        body.dark-theme div[style*="background:#ecfdf5"],
        body.dark-theme div[style*="background: #ecfdf5"],
        body.dark-theme div[style*="background:#f0fdf4"],
        body.dark-theme div[style*="background: #f0fdf4"] {
            background-color: #064e3b !important;
            border-color: #047857 !important;
            color: #a7f3d0 !important;
        }

        body.dark-theme div[style*="background:#fee2e2"],
        body.dark-theme div[style*="background: #fee2e2"],
        body.dark-theme div[style*="background:#fef2f2"],
        body.dark-theme div[style*="background: #fef2f2"] {
            background-color: #450a0a !important;
            border-color: #7f1d1d !important;
            color: #fecaca !important;
        }

        /* 8. Table Cells & Text Inside Rows */
        body.dark-theme .cl-table {
            background: #111827 !important;
            color: #e2e8f0 !important;
            border-color: #1f2937 !important;
        }
        body.dark-theme .cl-table thead th {
            background: #182234 !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        body.dark-theme .cl-table tbody tr {
            border-color: #1f2937 !important;
            background: transparent !important;
        }
        body.dark-theme .cl-table tbody tr:hover {
            background-color: #182234 !important;
        }
        body.dark-theme .cl-table td {
            color: #cbd5e1 !important;
            border-color: #1f2937 !important;
        }

        /* 9. Borders & Dividers */
        body.dark-theme [style*="border-bottom:1px solid #f1f5f9"],
        body.dark-theme [style*="border-bottom: 1px solid #f1f5f9"],
        body.dark-theme [style*="border:1px solid #e2e8f0"],
        body.dark-theme [style*="border: 1px solid #e2e8f0"],
        body.dark-theme [style*="border:1px solid #cbd5e1"],
        body.dark-theme [style*="border: 1px solid #cbd5e1"] {
            border-color: #334155 !important;
        }

        /* 10. Form Controls (Inputs, Selects, Textareas) */
        body.dark-theme input[type="text"],
        body.dark-theme input[type="email"],
        body.dark-theme input[type="password"],
        body.dark-theme input[type="number"],
        body.dark-theme select,
        body.dark-theme textarea {
            background-color: #182234 !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }
        body.dark-theme input:focus,
        body.dark-theme select:focus,
        body.dark-theme textarea:focus {
            border-color: var(--cl-gold, #B37812) !important;
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.2) !important;
        }
        body.dark-theme input[readonly] {
            background-color: #0f172a !important;
            border-color: #1e293b !important;
            color: #94a3b8 !important;
        }
        body.dark-theme input::placeholder,
        body.dark-theme textarea::placeholder {
            color: #64748b !important;
        }

        /* 11. Modal Close Buttons */
        body.dark-theme div[id*="modal"] button[onclick*="style.display='none'"] {
            color: #94a3b8 !important;
        }
        body.dark-theme div[id*="modal"] button[onclick*="style.display='none'"]:hover {
            color: #f8fafc !important;
        }
        body.dark-theme div[id*="modal"] button[type="button"][style*="background:#fff"],
        body.dark-theme div[id*="modal"] button[type="button"][style*="background: #fff"] {
            background-color: #182234 !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }

        /* 12. Alert Banners */
        body.dark-theme .status-alert-banner {
            border-color: #78350f !important;
            background: #2a1b0a !important;
            color: #fef08a !important;
        }

        /* 13. DataTables and Table Cards in Dark Theme */
        html.dark-theme .table-responsive,
        body.dark-theme .table-responsive,
        .dark-theme .table-responsive,
        html.dark-theme .dataTables_wrapper,
        body.dark-theme .dataTables_wrapper,
        .dark-theme .dataTables_wrapper {
            background: #111827 !important;
            background-color: #111827 !important;
            border: 1px solid #1f2937 !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4) !important;
            color: #cbd5e1 !important;
            padding: 14px 16px !important;
            box-sizing: border-box !important;
        }
        html.dark-theme .table-responsive > .dataTables_wrapper,
        body.dark-theme .table-responsive > .dataTables_wrapper,
        .dark-theme .table-responsive > .dataTables_wrapper {
            background: transparent !important;
            background-color: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_length,
        body.dark-theme .dataTables_wrapper .dataTables_length,
        .dark-theme .dataTables_wrapper .dataTables_length,
        html.dark-theme .dataTables_wrapper .dataTables_info,
        body.dark-theme .dataTables_wrapper .dataTables_info,
        .dark-theme .dataTables_wrapper .dataTables_info {
            color: #94a3b8 !important;
            font-size: 13px !important;
            font-weight: 500 !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_filter,
        body.dark-theme .dataTables_wrapper .dataTables_filter {
            color: #94a3b8 !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_filter input,
        body.dark-theme .dataTables_wrapper .dataTables_filter input,
        html.dark-theme .dataTables_wrapper .dataTables_length select,
        body.dark-theme .dataTables_wrapper .dataTables_length select {
            background: #182234 !important;
            background-color: #182234 !important;
            border: 1.5px solid #334155 !important;
            color: #f8fafc !important;
            border-radius: 8px !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_filter input::placeholder,
        body.dark-theme .dataTables_wrapper .dataTables_filter input::placeholder {
            color: #64748b !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_filter input:focus,
        body.dark-theme .dataTables_wrapper .dataTables_filter input:focus {
            border-color: var(--cl-gold, #B37812) !important;
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.25) !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button,
        body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button {
            background: #182234 !important;
            background-color: #182234 !important;
            border: 1px solid #334155 !important;
            color: #cbd5e1 !important;
            border-radius: 6px !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button:hover,
        body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #243048 !important;
            border-color: #4b5563 !important;
            color: var(--cl-gold, #B37812) !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: var(--cl-gold, #B37812) !important;
            border-color: var(--cl-gold, #B37812) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
        }
        html.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            background: #182234 !important;
            border-color: #1f2937 !important;
            color: #475569 !important;
            opacity: 0.45 !important;
        }

        /* 13b. Table Rows, Cell Colors & Badges in Dark Theme */
        html.dark-theme .cl-table,
        body.dark-theme .cl-table {
            background: #111827 !important;
            background-color: #111827 !important;
            color: #cbd5e1 !important;
            border-color: #1f2937 !important;
        }
        html.dark-theme .cl-table thead th,
        body.dark-theme .cl-table thead th {
            background: #182234 !important;
            background-color: #182234 !important;
            color: #f8fafc !important;
            border-bottom: 2px solid #334155 !important;
            letter-spacing: 0.5px;
        }
        html.dark-theme .cl-table tbody tr,
        body.dark-theme .cl-table tbody tr {
            background: #111827 !important;
            border-bottom: 1px solid #1f2937 !important;
        }
        html.dark-theme .cl-table tbody tr:hover,
        body.dark-theme .cl-table tbody tr:hover {
            background-color: #182234 !important;
        }
        html.dark-theme .cl-table td,
        body.dark-theme .cl-table td {
            color: #cbd5e1 !important;
            border-bottom: 1px solid #1f2937 !important;
        }
        html.dark-theme .cl-table [style*="color:#1E1510"],
        body.dark-theme .cl-table [style*="color:#1E1510"] {
            color: #f8fafc !important;
        }
        html.dark-theme .cl-table [style*="color:#64748b"],
        body.dark-theme .cl-table [style*="color:#64748b"],
        html.dark-theme .cl-table span[style*="color:#64748b"],
        body.dark-theme .cl-table span[style*="color:#64748b"],
        html.dark-theme .cl-table div[style*="color:#64748b"],
        body.dark-theme .cl-table div[style*="color:#64748b"] {
            color: #94a3b8 !important;
        }
        html.dark-theme .cl-table a[style*="color:#64748b"],
        body.dark-theme .cl-table a[style*="color:#64748b"] {
            color: #94a3b8 !important;
            transition: color 0.2s ease;
        }
        html.dark-theme .cl-table a[style*="color:#64748b"]:hover,
        body.dark-theme .cl-table a[style*="color:#64748b"]:hover {
            color: #38bdf8 !important;
        }
        html.dark-theme .cl-table [style*="color:#059669"],
        body.dark-theme .cl-table [style*="color:#059669"] {
            color: #34d399 !important;
        }
        html.dark-theme .cl-table [style*="color:#16a34a"],
        body.dark-theme .cl-table [style*="color:#16a34a"] {
            color: #4ade80 !important;
        }
        html.dark-theme .cl-table [style*="color:#d97706"],
        body.dark-theme .cl-table [style*="color:#d97706"] {
            color: #fbbf24 !important;
        }
        html.dark-theme .cl-table [style*="color:#dc2626"],
        body.dark-theme .cl-table [style*="color:#dc2626"] {
            color: #f87171 !important;
        }

        /* Status & Export Badges in Dark Theme */
        html.dark-theme .supplier-badge.badge-danger,
        body.dark-theme .supplier-badge.badge-danger {
            background: rgba(239, 68, 68, 0.18) !important;
            color: #f87171 !important;
            border: 1px solid rgba(239, 68, 68, 0.35) !important;
        }
        html.dark-theme .supplier-badge.badge-success,
        body.dark-theme .supplier-badge.badge-success {
            background: rgba(16, 185, 129, 0.18) !important;
            color: #34d399 !important;
            border: 1px solid rgba(16, 185, 129, 0.35) !important;
        }
        html.dark-theme .supplier-badge.badge-warning,
        body.dark-theme .supplier-badge.badge-warning {
            background: rgba(245, 158, 11, 0.18) !important;
            color: #fbbf24 !important;
            border: 1px solid rgba(245, 158, 11, 0.35) !important;
        }
        html.dark-theme .supplier-badge.badge-info,
        body.dark-theme .supplier-badge.badge-info {
            background: rgba(14, 165, 233, 0.18) !important;
            color: #38bdf8 !important;
            border: 1px solid rgba(14, 165, 233, 0.35) !important;
        }
        html.dark-theme [style*="background:#fef3c7"],
        body.dark-theme [style*="background:#fef3c7"] {
            background: rgba(245, 158, 11, 0.18) !important;
            color: #fbbf24 !important;
            border: 1px solid rgba(245, 158, 11, 0.3) !important;
        }
        html.dark-theme [style*="background:#dcfce7"],
        body.dark-theme [style*="background:#dcfce7"] {
            background: rgba(16, 185, 129, 0.18) !important;
            color: #34d399 !important;
            border: 1px solid rgba(16, 185, 129, 0.3) !important;
        }
        html.dark-theme [style*="background:#e0f2fe"],
        body.dark-theme [style*="background:#e0f2fe"] {
            background: rgba(14, 165, 233, 0.18) !important;
            color: #38bdf8 !important;
            border: 1px solid rgba(14, 165, 233, 0.3) !important;
        }

        /* 14. Filter Pills in Dark Theme */
        html.dark-theme .table-filter-btn,
        body.dark-theme .table-filter-btn {
            background: #182234 !important;
            border-color: #334155 !important;
            color: #94a3b8 !important;
        }
        html.dark-theme .table-filter-btn:hover,
        body.dark-theme .table-filter-btn:hover {
            background: #243048 !important;
            color: #f9fafb !important;
        }
        html.dark-theme .table-filter-btn.active,
        body.dark-theme .table-filter-btn.active {
            background: var(--cl-gold, #B37812) !important;
            border-color: var(--cl-gold, #B37812) !important;
            color: #ffffff !important;
        }

        /* 15. Popups in Dark Theme */
        body.dark-theme .cl-popup-toast {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
        }
        body.dark-theme .cl-popup-title {
            color: #f8fafc !important;
        }
        body.dark-theme .cl-popup-message {
            color: #cbd5e1 !important;
        }

        /* 16. Admin Footer in Dark Theme */
        body.dark-theme .admin-footer,
        html.dark-theme .admin-footer {
            background: #111827 !important;
            border-top: 1px solid #1f2937 !important;
            box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.45) !important;
            color: #94a3b8 !important;
        }
        body.dark-theme .admin-footer p,
        html.dark-theme .admin-footer p {
            color: #94a3b8 !important;
        }
        body.dark-theme .admin-footer a,
        html.dark-theme .admin-footer a {
            color: var(--cl-gold, #B37812) !important;
        }
        body.dark-theme .admin-footer a:hover,
        html.dark-theme .admin-footer a:hover {
            color: #d99b26 !important;
        }

        /* ================= OVERLAYS (LOGOUT CONFIRMATION & DOCUMENT PREVIEW) ================= */
        .supplier-logout-overlay,
        .supplier-doc-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            z-index: 99999999;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }
        .supplier-logout-overlay.show,
        .supplier-doc-overlay.show {
            display: flex;
            animation: clOverlayFadeIn 0.2s ease;
        }
        @keyframes clOverlayFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes clModalScaleIn {
            from { opacity: 0; transform: scale(0.92) translateY(-10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* Logout Confirmation Modal */
        .supplier-logout-modal {
            background: #ffffff;
            border-radius: 20px;
            padding: 34px 28px;
            max-width: 410px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.35);
            animation: clModalScaleIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-sizing: border-box;
        }
        .supplier-logout-icon {
            width: 64px;
            height: 64px;
            background: #fee2e2;
            color: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 16px;
            border: 4px solid #fef2f2;
        }
        .supplier-logout-title {
            font-size: 19px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 8px;
        }
        .supplier-logout-desc {
            font-size: 13.5px;
            color: #64748b;
            margin: 0 0 24px;
            line-height: 1.5;
        }
        .supplier-logout-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .supplier-logout-cancel-btn {
            flex: 1;
            padding: 12px 20px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s ease;
        }
        .supplier-logout-cancel-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }
        .supplier-logout-confirm-btn {
            flex: 1;
            padding: 12px 20px;
            background: #ef4444;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        .supplier-logout-confirm-btn:hover {
            background: #dc2626;
            box-shadow: 0 6px 16px rgba(220, 38, 38, 0.4);
        }

        /* Document Preview Modal */
        .supplier-doc-modal {
            background: #ffffff;
            border-radius: 18px;
            max-width: 860px;
            width: 100%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.45);
            animation: clModalScaleIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-sizing: border-box;
        }
        .supplier-doc-header {
            padding: 16px 22px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .supplier-doc-header-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #fef3c7;
            color: var(--cl-gold, #B37812);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .supplier-doc-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }
        .supplier-doc-subtitle {
            font-size: 11.5px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .supplier-doc-close-btn {
            background: none;
            border: none;
            font-size: 24px;
            line-height: 1;
            color: #64748b;
            cursor: pointer;
            padding: 6px 10px;
            border-radius: 8px;
            transition: all 0.15s;
        }
        .supplier-doc-close-btn:hover {
            color: #0f172a;
            background: #e2e8f0;
        }
        .supplier-doc-body {
            padding: 24px;
            overflow-y: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0b1120;
            min-height: 280px;
        }
        .supplier-doc-body img {
            max-width: 100%;
            max-height: 72vh;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
        }
        .supplier-doc-body iframe {
            width: 100%;
            height: 72vh;
            border: none;
            border-radius: 8px;
            background: #ffffff;
        }
        .supplier-doc-info-card {
            background: #182234;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 34px 28px;
            text-align: center;
            max-width: 500px;
            width: 100%;
            box-sizing: border-box;
        }

        /* Dark Theme for Overlays */
        body.dark-theme .supplier-logout-modal {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.7) !important;
        }
        body.dark-theme .supplier-logout-icon {
            background: rgba(239, 68, 68, 0.15) !important;
            border-color: rgba(239, 68, 68, 0.25) !important;
            color: #f87171 !important;
        }
        body.dark-theme .supplier-logout-title {
            color: #f8fafc !important;
        }
        body.dark-theme .supplier-logout-desc {
            color: #94a3b8 !important;
        }
        body.dark-theme .supplier-logout-cancel-btn {
            background: #182234 !important;
            border-color: #334155 !important;
            color: #cbd5e1 !important;
        }
        body.dark-theme .supplier-logout-cancel-btn:hover {
            background: #243048 !important;
            color: #f8fafc !important;
        }
        body.dark-theme .supplier-doc-modal {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
        }
        body.dark-theme .supplier-doc-header {
            background: #182234 !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-theme .supplier-doc-title {
            color: #f8fafc !important;
        }
        body.dark-theme .supplier-doc-subtitle {
            color: #94a3b8 !important;
        }
        body.dark-theme .supplier-doc-close-btn {
            color: #94a3b8 !important;
        }
        body.dark-theme .supplier-doc-close-btn:hover {
            color: #f8fafc !important;
            background: #243048 !important;
        }

        /* Badges */
        .supplier-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            padding: 5px 11px;
            border-radius: 20px;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
        .badge-danger { background: #fee2e2; color: #b91c1c; }
        .badge-secondary { background: #f3f4f6; color: #4b5563; }

        /* Status Banner */
        .status-alert-banner {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            font-size: 13.5px;
            line-height: 1.5;
        }
        .status-alert-pending { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .status-alert-verified { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .status-alert-suspended { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

        /* Buttons */
        .btn-gold {
            background: var(--cl-gold);
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-gold:hover {
            background: var(--cl-gold-hover);
            color: #fff;
        }

        /* Dashboard Grids */
        .supplier-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }
        .supplier-dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 28px;
        }
        .supplier-card {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            box-sizing: border-box;
        }

        /* Tables */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-top: 10px;
        }
        html.dark-theme .table-responsive,
        body.dark-theme .table-responsive,
        .dark-theme .table-responsive {
            background: #111827 !important;
            background-color: #111827 !important;
            border: 1px solid #1f2937 !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4) !important;
        }
        .table-responsive::-webkit-scrollbar {
            height: 6px;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        .cl-table {
            width: 100%;
            min-width: 620px;
            border-collapse: collapse;
            text-align: left;
            font-size: 13.5px;
        }
        .cl-table th {
            background: #f8fafc;
            padding: 14px 18px;
            font-weight: 600;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .cl-table td {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }
        .cl-table tr:hover {
            background: #fafafa;
        }

        /* Content Area */
        .dashboard-content {
            padding: 24px 24px 80px 24px !important;
            box-sizing: border-box;
            max-width: 100%;
        }

        /* Supplier / Admin Footer */
        .admin-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 30px;
            border-top: 1px solid #e8ecf1;
            background: #ffffff;
            position: fixed !important;
            bottom: 0 !important;
            left: 260px !important;
            right: 0 !important;
            z-index: 85;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
            box-sizing: border-box;
            transition: left 0.3s ease;
        }

        /* Dark Theme Footer Overrides */
        body.dark-theme .admin-footer,
        html.dark-theme .admin-footer {
            background: #111827 !important;
            border-top: 1px solid #1f2937 !important;
            box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.45) !important;
            color: #94a3b8 !important;
        }
        body.dark-theme .admin-footer p,
        html.dark-theme .admin-footer p {
            color: #94a3b8 !important;
        }
        body.dark-theme .admin-footer a,
        html.dark-theme .admin-footer a {
            color: var(--cl-gold, #B37812) !important;
        }
        body.dark-theme .admin-footer a:hover,
        html.dark-theme .admin-footer a:hover {
            color: #d99b26 !important;
        }

        /* ================= OVERLAYS (LOGOUT CONFIRMATION & DOCUMENT PREVIEW) ================= */
        .supplier-logout-overlay,
        .supplier-doc-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            z-index: 99999999;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }
        .supplier-logout-overlay.show,
        .supplier-doc-overlay.show {
            display: flex;
            animation: clOverlayFadeIn 0.2s ease;
        }
        @keyframes clOverlayFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes clModalScaleIn {
            from { opacity: 0; transform: scale(0.92) translateY(-10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* Logout Confirmation Modal */
        .supplier-logout-modal {
            background: #ffffff;
            border-radius: 20px;
            padding: 34px 28px;
            max-width: 410px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.35);
            animation: clModalScaleIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-sizing: border-box;
        }
        .supplier-logout-icon {
            width: 64px;
            height: 64px;
            background: #fee2e2;
            color: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 16px;
            border: 4px solid #fef2f2;
        }
        .supplier-logout-title {
            font-size: 19px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 8px;
        }
        .supplier-logout-desc {
            font-size: 13.5px;
            color: #64748b;
            margin: 0 0 24px;
            line-height: 1.5;
        }
        .supplier-logout-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .supplier-logout-cancel-btn {
            flex: 1;
            padding: 12px 20px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s ease;
        }
        .supplier-logout-cancel-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }
        .supplier-logout-confirm-btn {
            flex: 1;
            padding: 12px 20px;
            background: #ef4444;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        .supplier-logout-confirm-btn:hover {
            background: #dc2626;
            box-shadow: 0 6px 16px rgba(220, 38, 38, 0.4);
        }

        /* Document Preview Modal */
        .supplier-doc-modal {
            background: #ffffff;
            border-radius: 18px;
            max-width: 860px;
            width: 100%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.45);
            animation: clModalScaleIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-sizing: border-box;
        }
        .supplier-doc-header {
            padding: 16px 22px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .supplier-doc-header-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #fef3c7;
            color: var(--cl-gold, #B37812);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .supplier-doc-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }
        .supplier-doc-subtitle {
            font-size: 11.5px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .supplier-doc-close-btn {
            background: none;
            border: none;
            font-size: 24px;
            line-height: 1;
            color: #64748b;
            cursor: pointer;
            padding: 6px 10px;
            border-radius: 8px;
            transition: all 0.15s;
        }
        .supplier-doc-close-btn:hover {
            color: #0f172a;
            background: #e2e8f0;
        }
        .supplier-doc-body {
            padding: 24px;
            overflow-y: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0b1120;
            min-height: 280px;
        }
        .supplier-doc-body img {
            max-width: 100%;
            max-height: 72vh;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
        }
        .supplier-doc-body iframe {
            width: 100%;
            height: 72vh;
            border: none;
            border-radius: 8px;
            background: #ffffff;
        }
        .supplier-doc-info-card {
            background: #182234;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 34px 28px;
            text-align: center;
            max-width: 500px;
            width: 100%;
            box-sizing: border-box;
        }

        /* Dark Theme for Overlays */
        body.dark-theme .supplier-logout-modal {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.7) !important;
        }
        body.dark-theme .supplier-logout-icon {
            background: rgba(239, 68, 68, 0.15) !important;
            border-color: rgba(239, 68, 68, 0.25) !important;
            color: #f87171 !important;
        }
        body.dark-theme .supplier-logout-title {
            color: #f8fafc !important;
        }
        body.dark-theme .supplier-logout-desc {
            color: #94a3b8 !important;
        }
        body.dark-theme .supplier-logout-cancel-btn {
            background: #182234 !important;
            border-color: #334155 !important;
            color: #cbd5e1 !important;
        }
        body.dark-theme .supplier-logout-cancel-btn:hover {
            background: #243048 !important;
            color: #f8fafc !important;
        }
        body.dark-theme .supplier-doc-modal {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
        }
        body.dark-theme .supplier-doc-header {
            background: #182234 !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-theme .supplier-doc-title {
            color: #f8fafc !important;
        }
        body.dark-theme .supplier-doc-subtitle {
            color: #94a3b8 !important;
        }
        body.dark-theme .supplier-doc-close-btn {
            color: #94a3b8 !important;
        }
        body.dark-theme .supplier-doc-close-btn:hover {
            color: #f8fafc !important;
            background: #243048 !important;
        }

        /* Collapsed Sidebar State (Desktop >= 992px) - Eliminates gap when reducing menu bar */
        .supplier-sidebar-header {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
            padding: 22px 20px 16px 20px;
            box-sizing: border-box;
            width: 100%;
            transition: all 0.3s ease;
        }
        .supplier-brand-wrap {
            display: flex;
            justify-content: center !important;
            align-items: center;
            width: 100%;
            position: relative;
            text-align: center;
            transition: all 0.3s ease;
        }
        .supplier-sidebar .sidebar-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            margin: 0 auto;
            text-align: center;
        }
        .supplier-logo-full {
            height: 54px;
            max-width: 200px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 6px rgba(0,0,0,0.35));
            transition: all 0.3s ease;
            display: block;
            margin: 0 auto;
        }
        .supplier-logo-mini {
            display: none;
            width: 44px;
            height: 44px;
            border-radius: 11px;
            background: linear-gradient(135deg, var(--cl-gold, #B37812) 0%, #992E00 100%);
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.35);
            border: 1.5px solid rgba(255,255,255,0.25);
            margin: 0 auto;
            flex-shrink: 0;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .supplier-logo-mini:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 14px rgba(179, 120, 18, 0.45);
        }
        .supplier-logo-mini img {
            width: 28px;
            height: 28px;
            object-fit: contain;
            filter: drop-shadow(0 1px 3px rgba(0,0,0,0.3));
        }
        .supplier-logo-mini span {
            font-size: 16px;
            font-weight: 800;
            color: #ffffff !important;
            letter-spacing: 0.5px;
            display: none;
        }
        .supplier-sidebar-info {
            margin-top: 6px;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            box-sizing: border-box;
            transition: opacity 0.2s ease;
        }
        .supplier-sidebar-avatar {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--cl-gold, #B37812);
            flex-shrink: 0;
            background: #1E1510;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .supplier-sidebar-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .supplier-sidebar-avatar span {
            font-size: 14px;
            font-weight: 700;
            color: #fff;
        }
        .supplier-sidebar-meta {
            min-width: 0;
            flex: 1;
        }
        .supplier-sidebar-subtext {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #D6C8B4;
            font-weight: 600;
            display: block;
        }
        .supplier-sidebar-name {
            font-size: 12px;
            color: #fff;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .supplier-sidebar-code {
            font-size: 10.5px;
            color: var(--cl-gold);
            font-family: monospace;
        }

        /* Collapsed Sidebar Rules (Universal across selectors) */
        .sidebar-collapsed .supplier-sidebar-header,
        .admin-layout.sidebar-collapsed .supplier-sidebar-header {
            padding: 16px 8px !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
        }
        .sidebar-collapsed .supplier-brand-wrap,
        .admin-layout.sidebar-collapsed .supplier-brand-wrap {
            justify-content: center !important;
            width: 100% !important;
        }
        .sidebar-collapsed .supplier-sidebar .sidebar-brand,
        .admin-layout.sidebar-collapsed .supplier-sidebar .sidebar-brand {
            margin: 0 auto !important;
            justify-content: center !important;
        }
        .sidebar-collapsed .supplier-logo-full,
        .admin-layout.sidebar-collapsed .supplier-logo-full {
            display: none !important;
        }
        .sidebar-collapsed .supplier-logo-mini,
        .admin-layout.sidebar-collapsed .supplier-logo-mini {
            display: flex !important;
        }
        .sidebar-collapsed .supplier-sidebar-info,
        .admin-layout.sidebar-collapsed .supplier-sidebar-info {
            display: none !important;
        }
        .sidebar-collapsed .sidebar.supplier-sidebar .sidebar-close-btn,
        .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .sidebar-close-btn {
            display: none !important;
        }

        @media (min-width: 992px) {
            .sidebar-collapsed .sidebar.supplier-sidebar,
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar {
                width: 70px !important;
            }
            .sidebar-collapsed .main-content,
            .admin-layout.sidebar-collapsed .main-content {
                margin-left: 70px !important;
            }
            .sidebar-collapsed .topbar,
            .admin-layout.sidebar-collapsed .topbar {
                left: 70px !important;
            }
            .sidebar-collapsed .admin-footer,
            .admin-layout.sidebar-collapsed .admin-footer {
                left: 70px !important;
            }
        }

        /* ==========================================================================
           RESPONSIVE BREAKPOINTS (DESKTOP, LAPTOPS, TABLETS, PHONES)
           ========================================================================== */

        /* Laptops & Small Desktops (<= 1200px) */
        @media (max-width: 1200px) {
            .supplier-stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
        }

        /* Tablets & Below (<= 991px): Off-Canvas Drawer Layout */
        @media (max-width: 991px) {
            :root {
                --supplier-topbar-h: 60px;
            }
            .sidebar.supplier-sidebar {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                bottom: 0 !important;
                width: 280px !important;
                max-width: 84vw !important;
                transform: translateX(-100%) !important;
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
                z-index: 10000 !important;
                box-shadow: none;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar {
                transform: translateX(0) !important;
                box-shadow: 6px 0 30px rgba(0, 0, 0, 0.45) !important;
            }
            .admin-layout.sidebar-collapsed::before {
                content: '';
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.55);
                backdrop-filter: blur(2px);
                -webkit-backdrop-filter: blur(2px);
                z-index: 9999;
                pointer-events: auto;
            }
            .main-content,
            .admin-layout.sidebar-collapsed .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100vw !important;
                padding-top: var(--supplier-topbar-h, 60px) !important;
                margin-top: 0 !important;
            }
            .sidebar-close-btn {
                display: inline-flex !important;
                position: absolute !important;
                right: 12px !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                z-index: 5 !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .supplier-sidebar-header,
            .sidebar-collapsed .sidebar.supplier-sidebar .supplier-sidebar-header {
                padding: 20px 18px 16px 18px !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .supplier-brand-wrap,
            .sidebar-collapsed .sidebar.supplier-sidebar .supplier-brand-wrap {
                justify-content: center !important;
                position: relative !important;
                width: 100% !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .sidebar-brand,
            .sidebar-collapsed .sidebar.supplier-sidebar .sidebar-brand {
                margin: 0 auto !important;
                justify-content: center !important;
                text-align: center !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .supplier-logo-full,
            .sidebar-collapsed .sidebar.supplier-sidebar .supplier-logo-full {
                display: block !important;
                margin: 0 auto !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .supplier-logo-mini,
            .sidebar-collapsed .sidebar.supplier-sidebar .supplier-logo-mini {
                display: none !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .supplier-sidebar-info,
            .sidebar-collapsed .sidebar.supplier-sidebar .supplier-sidebar-info {
                display: flex !important;
            }
            .admin-layout.sidebar-collapsed .sidebar.supplier-sidebar .sidebar-close-btn,
            .sidebar-collapsed .sidebar.supplier-sidebar .sidebar-close-btn {
                display: inline-flex !important;
            }
            .supplier-dashboard-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .topbar {
                left: 0 !important;
                right: 0 !important;
                height: var(--supplier-topbar-h, 60px);
                padding: 12px 18px;
            }
            .dashboard-content {
                padding: 20px 16px 85px 16px !important;
            }
            .admin-footer {
                left: 0 !important;
                right: 0 !important;
                padding: 12px 18px;
            }
        }

        /* Tablets Portrait & Large Mobile (<= 768px) */
        @media (max-width: 768px) {
            /* Auto-collapse inline form & detail grids on mobile */
            div[style*="grid-template-columns: 1fr 1fr"],
            div[style*="grid-template-columns: 2fr 1fr"],
            div[style*="grid-template-columns: 1fr 2fr"],
            div[style*="grid-template-columns: repeat(3, 1fr)"],
            div[style*="grid-template-columns: repeat(4, 1fr)"],
            div[style*="grid-template-columns:repeat(3, 1fr)"],
            div[style*="grid-template-columns:repeat(4, 1fr)"] {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
            }

            .status-alert-banner {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            .status-alert-banner .btn-gold {
                width: 100%;
                justify-content: center;
                box-sizing: border-box;
            }
            .supplier-topbar-title {
                font-size: 15px;
                max-width: 160px;
            }
            .supplier-name-text {
                display: none;
            }
            .topbar-right {
                gap: 10px !important;
            }
            .supplier-card {
                padding: 18px 16px;
            }
            .supplier-stats-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 14px !important;
            }
            .supplier-stats-grid .stat-card {
                text-align: center !important;
                padding: 18px 16px !important;
            }
            .supplier-stats-grid .stat-card > div,
            .supplier-stats-grid .stat-card .stat-card-inner {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
                gap: 10px !important;
            }
            .supplier-stats-grid .stat-card > div > div:first-child,
            .supplier-stats-grid .stat-card .stat-card-content {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
                width: 100% !important;
                min-width: 0 !important;
            }
            .supplier-stats-grid .stat-card > div > div:last-child,
            .supplier-stats-grid .stat-card .stat-card-icon-box {
                order: -1 !important;
                margin: 0 auto 6px auto !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .supplier-stats-grid .stat-card p,
            .supplier-stats-grid .stat-card .stat-card-label {
                text-align: center !important;
                margin: 0 auto 4px auto !important;
                font-size: 11.5px !important;
            }
            .supplier-stats-grid .stat-card h3,
            .supplier-stats-grid .stat-card .stat-card-value {
                text-align: center !important;
                margin: 0 auto 4px auto !important;
                word-break: break-word !important;
                font-size: clamp(20px, 4.5vw, 24px) !important;
            }
            .supplier-stats-grid .stat-card span,
            .supplier-stats-grid .stat-card a,
            .supplier-stats-grid .stat-card .stat-card-subtext {
                text-align: center !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                margin: 0 auto !important;
                line-height: 1.35 !important;
            }
        }

        /* Phablets & Mobile Devices (<= 640px) */
        @media (max-width: 640px) {
            .supplier-stats-grid {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
                margin-bottom: 22px !important;
            }
            .supplier-stats-grid .stat-card {
                padding: 20px 16px !important;
            }
        }

        /* Mobile Phones (<= 576px) */
        @media (max-width: 576px) {
            :root {
                --supplier-topbar-h: 56px;
            }
            .main-content,
            .admin-layout.sidebar-collapsed .main-content {
                padding-top: var(--supplier-topbar-h, 56px) !important;
            }
            .supplier-stats-grid {
                grid-template-columns: 1fr;
                gap: 14px;
                margin-bottom: 20px;
            }
            .topbar {
                padding: 10px 14px;
                height: var(--supplier-topbar-h, 56px);
            }
            .topbar-left {
                gap: 8px !important;
            }
            .supplier-topbar-title {
                font-size: 14px;
                max-width: 120px;
            }
            .dashboard-content {
                padding: 14px 12px 95px 12px !important;
            }
            .admin-footer {
                flex-direction: column;
                gap: 6px;
                text-align: center;
                padding: 10px 14px;
            }
            .supplier-card {
                padding: 16px 12px;
                border-radius: 10px;
            }
            .stat-card {
                padding: 16px 14px !important;
            }
            .stat-card h3 {
                font-size: 19px !important;
            }
            .supplier-trigger-meta {
                display: none;
            }
            .supplier-profile-trigger {
                padding: 3px;
                border-radius: 50%;
            }
            .supplier-caret {
                display: none;
            }
            .supplier-user-dropdown-menu {
                right: -8px;
                width: calc(100vw - 20px);
                max-width: 320px;
            }
            .cl-popup-container {
                bottom: 16px !important;
                right: 16px !important;
                width: calc(100% - 32px) !important;
                max-width: 100% !important;
            }
        }

        /* Tiny Screens (<= 420px) */
        @media (max-width: 420px) {
            .supplier-topbar-title {
                max-width: 95px;
                font-size: 13.5px;
            }
            .supplier-badge .badge-label-text {
                display: none;
            }
            .supplier-badge {
                padding: 6px 9px;
            }
            .supplier-avatar {
                width: 32px;
                height: 32px;
                min-width: 32px;
                font-size: 12px;
            }
            .menu-toggle {
                padding: 6px 8px;
            }
        }
    </style>
    <script>
    window.SupplierPopup = (function() {
        var container = null;
        function getContainer() {
            if (!container || !document.body.contains(container)) {
                container = document.createElement('div');
                container.className = 'cl-popup-container';
                document.body.appendChild(container);
            }
            return container;
        }

        function show(message, type, title, duration) {
            if (!message) return;
            type = type || 'success';
            if (type === 'danger') type = 'error';
            title = title || (type === 'error' ? 'Notice' : (type === 'success' ? 'Success' : 'Information'));
            duration = duration || (type === 'error' ? 6000 : 4500);

            var c = getContainer();
            var toast = document.createElement('div');
            toast.className = 'cl-popup-toast ' + type;

            var iconClass = 'fa-check-circle';
            if (type === 'error') iconClass = 'fa-exclamation-triangle';
            else if (type === 'warning') iconClass = 'fa-exclamation-circle';
            else if (type === 'info') iconClass = 'fa-info-circle';

            toast.innerHTML = 
                '<div class="cl-popup-content-wrap">' +
                    '<div class="cl-popup-icon-box"><i class="fas ' + iconClass + '"></i></div>' +
                    '<div class="cl-popup-body">' +
                        '<div class="cl-popup-header-row">' +
                            '<span class="cl-popup-badge">' + type + '</span>' +
                            '<div style="display:flex;align-items:center;">' +
                                '<span class="cl-popup-time">Just now</span>' +
                                '<button type="button" class="cl-popup-close-btn" aria-label="Close">&times;</button>' +
                            '</div>' +
                        '</div>' +
                        '<div class="cl-popup-title">' + title + '</div>' +
                        '<div class="cl-popup-message">' + message + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="cl-popup-progress-track">' +
                    '<div class="cl-popup-progress-fill" style="transform: scaleX(1); transition-duration: ' + duration + 'ms;"></div>' +
                '</div>';

            c.appendChild(toast);

            requestAnimationFrame(function() {
                toast.classList.add('show');
                var fill = toast.querySelector('.cl-popup-progress-fill');
                if (fill) {
                    requestAnimationFrame(function() {
                        fill.style.transform = 'scaleX(0)';
                    });
                }
            });

            var timer = setTimeout(dismiss, duration);

            function dismiss() {
                if (toast.dataset.dismissed) return;
                toast.dataset.dismissed = 'true';
                toast.classList.remove('show');
                toast.classList.add('hide');
                setTimeout(function() { toast.remove(); }, 360);
            }

            var closeBtn = toast.querySelector('.cl-popup-close-btn');
            if (closeBtn) {
                closeBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    clearTimeout(timer);
                    dismiss();
                });
            }

            toast.addEventListener('mouseenter', function() {
                clearTimeout(timer);
                var fill = toast.querySelector('.cl-popup-progress-fill');
                if (fill) fill.style.transitionPlayState = 'paused';
            });

            toast.addEventListener('mouseleave', function() {
                var fill = toast.querySelector('.cl-popup-progress-fill');
                if (fill) fill.style.transitionPlayState = 'running';
                timer = setTimeout(dismiss, duration);
            });

            return { dismiss: dismiss };
        }

        return {
            show: show,
            success: function(msg, title, duration) { return show(msg, 'success', title || 'Success', duration); },
            error: function(msg, title, duration) { return show(msg, 'error', title || 'Notice', duration); },
            warning: function(msg, title, duration) { return show(msg, 'warning', title || 'Warning', duration); },
            info: function(msg, title, duration) { return show(msg, 'info', title || 'Information', duration); }
        };
    })();

    window.supplierPopup = window.SupplierPopup;
    window.showSupplierNotification = function(msg, type) { return window.SupplierPopup.show(msg, type); };

    <?php if (!empty($supplierPopupMsg)): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            window.SupplierPopup.show(
                <?php echo json_encode($supplierPopupMsg); ?>,
                <?php echo json_encode($supplierPopupType); ?>
            );
        }, 200);
    });
    <?php endif; ?>

    // Auto-scan static inline alert elements and convert them to popups
    document.addEventListener('DOMContentLoaded', function() {
        var inlineAlerts = document.querySelectorAll('.alert, [class*="alert-"], [style*="#f0fdf4"], [style*="#fef2f2"], [style*="#fee2e2"]');
        inlineAlerts.forEach(function(el) {
            if (el.closest('.status-alert-banner')) return;
            var text = el.textContent.trim();
            var isMsg = false;
            var type = 'success';
            var bg = el.style.backgroundColor || el.getAttribute('style') || '';
            if (el.classList.contains('alert-success') || el.classList.contains('alert-info') || bg.includes('#f0fdf4') || bg.includes('240, 253, 244')) {
                isMsg = true;
                type = 'success';
            } else if (el.classList.contains('alert-danger') || el.classList.contains('alert-error') || bg.includes('#fef2f2') || bg.includes('#fee2e2') || bg.includes('254, 242, 242')) {
                isMsg = true;
                type = 'error';
            }
            if (isMsg && text && text.length > 0 && text.length < 350) {
                el.style.display = 'none';
                if (!window.__clLastSupplierPopup || window.__clLastSupplierPopup !== text) {
                    window.__clLastSupplierPopup = text;
                    window.SupplierPopup.show(text, type);
                }
            }
        });

        var origAlert = window.alert;
        window.alert = function(msg) {
            if (typeof msg === 'string' && msg.length > 0) {
                var lower = msg.toLowerCase();
                var t = (lower.includes('error') || lower.includes('fail') || lower.includes('invalid') || lower.includes('required') || lower.includes('not')) ? 'error' : 'success';
                window.SupplierPopup.show(msg, t);
            } else {
                origAlert(msg);
            }
        };
    });

    // Supplier User Profile Dropdown & Theme Management
    window.toggleSupplierUserDropdown = function(e) {
        if (e) {
            if (typeof e.preventDefault === 'function') e.preventDefault();
            if (typeof e.stopPropagation === 'function') e.stopPropagation();
        }
        var menu = document.getElementById('supplierUserDropdown');
        var trigger = document.getElementById('supplierProfileTrigger');
        if (!menu) return;
        var isOpen = menu.classList.contains('show');
        if (isOpen) {
            menu.classList.remove('show');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        } else {
            menu.classList.add('show');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
        }
    };

    // Supplier Sidebar Navigation Toggle Handler
    var _lastSidebarToggle = 0;
    window.toggleSupplierSidebar = function(e) {
        if (e) {
            if (typeof e.preventDefault === 'function') e.preventDefault();
            if (typeof e.stopPropagation === 'function') e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
        }
        var now = Date.now();
        if (now - _lastSidebarToggle < 250) return;
        _lastSidebarToggle = now;

        var layout = document.getElementById('supplierLayout') || document.querySelector('.admin-layout');
        if (layout) {
            layout.classList.toggle('sidebar-collapsed');
            if (window.innerWidth >= 992) {
                var isCollapsed = layout.classList.contains('sidebar-collapsed');
                try {
                    localStorage.setItem('supplier_sidebar_collapsed', isCollapsed ? '1' : '0');
                    document.cookie = 'supplier_sidebar_collapsed=' + (isCollapsed ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
                } catch(err) {}
            }
        }
    };

    window.closeSupplierSidebar = function(e) {
        if (e) {
            if (typeof e.preventDefault === 'function') e.preventDefault();
            if (typeof e.stopPropagation === 'function') e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
        }
        var layout = document.getElementById('supplierLayout') || document.querySelector('.admin-layout');
        if (layout) {
            layout.classList.remove('sidebar-collapsed');
            if (window.innerWidth >= 992) {
                try {
                    localStorage.setItem('supplier_sidebar_collapsed', '0');
                    document.cookie = 'supplier_sidebar_collapsed=0; path=/; max-age=31536000; SameSite=Lax';
                } catch(err) {}
            }
        }
    };

    window.setSupplierDarkTheme = function(enable) {
        try {
            if (enable) {
                document.documentElement.classList.add('dark-theme');
                document.body.classList.add('dark-theme');
                localStorage.setItem('supplier_dark_theme', '1');
                document.cookie = 'supplier_dark_theme=1; path=/; max-age=31536000; SameSite=Lax';
            } else {
                document.documentElement.classList.remove('dark-theme');
                document.body.classList.remove('dark-theme');
                localStorage.setItem('supplier_dark_theme', '0');
                document.cookie = 'supplier_dark_theme=0; path=/; max-age=31536000; SameSite=Lax';
            }
            var sw = document.getElementById('darkThemeSwitchCheckbox');
            if (sw) sw.checked = !!enable;
            var btn = document.getElementById('supplierThemeBtn');
            if (btn) {
                btn.innerHTML = enable ? '<i class="fas fa-sun" style="color:#f59e0b;"></i>' : '<i class="fas fa-moon"></i>';
                btn.title = enable ? 'Switch to Light Theme' : 'Switch to Dark Theme';
            }
            var icon = document.getElementById('themeToggleIcon');
            if (icon) {
                icon.className = enable ? 'fas fa-sun' : 'fas fa-moon';
                icon.style.color = enable ? '#f59e0b' : '';
            }
            var text = document.getElementById('themeToggleText');
            if (text) {
                text.textContent = enable ? 'Dark Mode (Active)' : 'Dark Appearance';
            }
        } catch(err) {}
    };

    window.toggleSupplierDarkTheme = function(e) {
        if (e && typeof e.stopPropagation === 'function') e.stopPropagation();
        var isDark = document.body.classList.contains('dark-theme') || document.documentElement.classList.contains('dark-theme');
        window.setSupplierDarkTheme(!isDark);
    };

    // Logout Confirmation Handlers
    window.openSupplierLogoutConfirm = function(e) {
        if (e) {
            if (typeof e.preventDefault === 'function') e.preventDefault();
            if (typeof e.stopPropagation === 'function') e.stopPropagation();
        }
        var menu = document.getElementById('supplierUserDropdown');
        if (menu) menu.classList.remove('show');
        var overlay = document.getElementById('supplierLogoutOverlay');
        if (overlay) overlay.classList.add('show');
    };

    window.closeSupplierLogoutConfirm = function() {
        var overlay = document.getElementById('supplierLogoutOverlay');
        if (overlay) overlay.classList.remove('show');
    };

    window.handleSupplierLogoutBackdrop = function(e) {
        var overlay = document.getElementById('supplierLogoutOverlay');
        if (e.target === overlay) {
            window.closeSupplierLogoutConfirm();
        }
    };

    // Document Preview Overlay Handlers
    window.showDocumentOverlay = function(title, fileUrl, type, infoText) {
        var overlay = document.getElementById('supplierDocOverlay');
        var modalTitle = document.getElementById('docModalTitle');
        var modalSubtitle = document.getElementById('docModalSubtitle');
        var modalBody = document.getElementById('docModalBody');
        var downloadBtn = document.getElementById('docModalDownloadBtn');
        var iconBox = document.getElementById('docModalIcon');

        if (!overlay || !modalBody) return;

        if (modalTitle) modalTitle.textContent = title || 'Document Preview';

        if (type === 'info') {
            if (modalSubtitle) modalSubtitle.textContent = 'Account classification notice';
            if (downloadBtn) downloadBtn.style.display = 'none';
            if (iconBox) iconBox.innerHTML = '<i class="fas fa-info-circle"></i>';
            modalBody.style.background = 'transparent';
            modalBody.innerHTML = 
                '<div class="supplier-doc-info-card">' +
                    '<div style="width:60px; height:60px; border-radius:50%; background:#dbeafe; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:24px; margin:0 auto 16px;">' +
                        '<i class="fas fa-user-check"></i>' +
                    '</div>' +
                    '<h4 style="margin:0 0 8px; font-size:17px; font-weight:700; color:#f8fafc;">' + (title || 'Account Notice') + '</h4>' +
                    '<p style="margin:0 0 20px; font-size:13.5px; color:#cbd5e1; line-height:1.6;">' + (infoText || 'Document not required for this supplier account type.') + '</p>' +
                    '<button type="button" class="btn-gold" onclick="closeDocumentOverlay()" style="padding:9px 24px; font-size:13px; justify-content:center;">Got It</button>' +
                '</div>';
        } else {
            if (modalSubtitle) modalSubtitle.textContent = 'Verified compliance record on file';
            if (downloadBtn) {
                downloadBtn.style.display = 'inline-flex';
                downloadBtn.href = fileUrl;
            }

            var isPdf = fileUrl && fileUrl.toLowerCase().endsWith('.pdf');
            if (iconBox) iconBox.innerHTML = isPdf ? '<i class="fas fa-file-pdf" style="color:#ef4444;"></i>' : '<i class="fas fa-image" style="color:var(--cl-gold);"></i>';

            modalBody.style.background = '#0b1120';
            if (isPdf) {
                modalBody.innerHTML = '<iframe src="' + fileUrl + '" title="' + title + '"></iframe>';
            } else {
                modalBody.innerHTML = 
                    '<div style="text-align:center;">' +
                        '<img src="' + fileUrl + '" alt="' + title + '" style="max-width:100%; max-height:72vh; object-fit:contain; border-radius:8px;">' +
                        '<div style="margin-top:10px; font-size:12px; color:#94a3b8;">Click "Open Full" in the top-right to view or download at original resolution</div>' +
                    '</div>';
            }
        }

        overlay.classList.add('show');
    };

    window.closeDocumentOverlay = function() {
        var overlay = document.getElementById('supplierDocOverlay');
        if (overlay) overlay.classList.remove('show');
    };

    window.handleDocOverlayBackdrop = function(e) {
        var overlay = document.getElementById('supplierDocOverlay');
        if (e.target === overlay) {
            window.closeDocumentOverlay();
        }
    };

    // Close dropdown & overlays on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.closeDocumentOverlay();
            window.closeSupplierLogoutConfirm();
            var menu = document.getElementById('supplierUserDropdown');
            if (menu && menu.classList.contains('show')) {
                menu.classList.remove('show');
                var trigger = document.getElementById('supplierProfileTrigger');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        var wrap = document.querySelector('.supplier-user-dropdown-wrap');
        var menu = document.getElementById('supplierUserDropdown');
        if (wrap && menu && !wrap.contains(e.target)) {
            menu.classList.remove('show');
            var trigger = document.getElementById('supplierProfileTrigger');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    });

    // Synchronize toggle UI state and attach logout confirmation on load
    document.addEventListener('DOMContentLoaded', function() {
        var isDark = document.documentElement.classList.contains('dark-theme') ||
                     localStorage.getItem('supplier_dark_theme') === '1' ||
                     (document.cookie.match(/(?:^|; )supplier_dark_theme=([^;]*)/) || [])[1] === '1';
        if (isDark) {
            document.body.classList.add('dark-theme');
            var sw = document.getElementById('darkThemeSwitchCheckbox');
            if (sw) sw.checked = true;
            var btn = document.getElementById('supplierThemeBtn');
            if (btn) btn.innerHTML = '<i class="fas fa-sun" style="color:#f59e0b;"></i>';
        }

        // Intercept any logout link
        document.querySelectorAll('a[href*="supplier/logout.php"]').forEach(function(link) {
            link.addEventListener('click', function(e) {
                window.openSupplierLogoutConfirm(e);
            });
        });
    });
    </script>
</head>
<body class="<?php echo $isSupplierDarkMode ? 'dark-theme' : ''; ?>">
    <script>
    (function() {
        try {
            var isDark = localStorage.getItem('supplier_dark_theme') === '1' ||
                         (document.cookie.match(/(?:^|; )supplier_dark_theme=([^;]*)/) || [])[1] === '1';
            if (isDark) {
                document.documentElement.classList.add('dark-theme');
                if (document.body) document.body.classList.add('dark-theme');
            }
        } catch(e) {}
    })();
    </script>
    <!-- SUPPLIER LOGOUT CONFIRMATION MODAL OVERLAY -->
    <div class="supplier-logout-overlay" id="supplierLogoutOverlay" onclick="handleSupplierLogoutBackdrop(event)">
        <div class="supplier-logout-modal">
            <div class="supplier-logout-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h3 class="supplier-logout-title">Sign Out of Supplier Portal?</h3>
            <p class="supplier-logout-desc">Are you sure you want to end your current session? You will need to sign in again to manage products and orders.</p>
            <div class="supplier-logout-actions">
                <button type="button" class="supplier-logout-cancel-btn" onclick="closeSupplierLogoutConfirm()">Cancel</button>
                <a href="<?php echo BASE_URL; ?>supplier/logout.php" class="supplier-logout-confirm-btn">
                    <i class="fas fa-sign-out-alt"></i> Yes, Sign Out
                </a>
            </div>
        </div>
    </div>

    <!-- DOCUMENT PREVIEW MODAL OVERLAY -->
    <div class="supplier-doc-overlay" id="supplierDocOverlay" onclick="handleDocOverlayBackdrop(event)">
        <div class="supplier-doc-modal">
            <div class="supplier-doc-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="supplier-doc-header-icon" id="docModalIcon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div>
                        <h4 class="supplier-doc-title" id="docModalTitle">Document Preview</h4>
                        <span class="supplier-doc-subtitle" id="docModalSubtitle">Verified compliance document on file</span>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <a href="#" id="docModalDownloadBtn" target="_blank" class="btn-gold" style="font-size:12px; padding:6px 14px; text-decoration:none;" title="Open full resolution in new tab">
                        <i class="fas fa-external-link-alt"></i> Open Full
                    </a>
                    <button type="button" class="supplier-doc-close-btn" onclick="closeDocumentOverlay()" aria-label="Close Preview">&times;</button>
                </div>
            </div>

            <div class="supplier-doc-body" id="docModalBody">
                <!-- Dynamically populated -->
            </div>
        </div>
    </div>
<?php
$isSidebarCollapsed = (!empty($_COOKIE['supplier_sidebar_collapsed']) && $_COOKIE['supplier_sidebar_collapsed'] === '1');
?>
    <div class="admin-layout <?php echo $isSidebarCollapsed ? 'sidebar-collapsed' : ''; ?>" id="supplierLayout">
    <script>
    (function() {
        try {
            if (window.innerWidth >= 992) {
                var stored = localStorage.getItem('supplier_sidebar_collapsed');
                var layout = document.getElementById('supplierLayout');
                if (stored === '1' && layout && !layout.classList.contains('sidebar-collapsed')) {
                    layout.classList.add('sidebar-collapsed');
                } else if (stored === '0' && layout && layout.classList.contains('sidebar-collapsed')) {
                    layout.classList.remove('sidebar-collapsed');
                }
            }
        } catch(e) {}
    })();
    </script>
        <!-- Supplier Portal Sidebar -->
        <aside class="sidebar supplier-sidebar" id="sidebar">
            <div class="sidebar-header supplier-sidebar-header">
                <div class="supplier-brand-wrap">
                    <a href="<?php echo BASE_URL; ?>supplier/index.php" class="sidebar-brand" title="Cinnamon Lanka">
                        <img src="<?php echo BASE_URL; ?>assets/images/logobottom.png" alt="Cinnamon Lanka" class="sidebar-logo-full supplier-logo-full">
                        <div class="sidebar-logo-mini supplier-logo-mini" title="Cinnamon Lanka">
                            <img src="<?php echo BASE_URL; ?>assets/images/favicon.png" alt="CL" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <span>CL</span>
                        </div>
                    </a>
                    <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" onclick="closeSupplierSidebar(event)" aria-label="Close Sidebar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="supplier-sidebar-info">
                    <div class="supplier-sidebar-avatar">
                        <?php if (!empty($supplierLogo) && file_exists(__DIR__ . '/../../' . $supplierLogo)): ?>
                            <img src="<?php echo BASE_URL . $supplierLogo; ?>" alt="<?php echo htmlspecialchars($supplierName); ?>">
                        <?php else: ?>
                            <span><?php echo strtoupper(substr($supplierName, 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="supplier-sidebar-meta">
                        <span class="supplier-sidebar-subtext">Supplier Portal</span>
                        <div class="supplier-sidebar-name" title="<?php echo htmlspecialchars($supplierName); ?>">
                            <?php echo htmlspecialchars($supplierName); ?>
                        </div>
                        <div class="supplier-sidebar-code">
                            <?php echo htmlspecialchars($supplierCode); ?>
                        </div>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <a href="<?php echo BASE_URL; ?>supplier/index.php" class="nav-item <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-th-large"></i><span>Dashboard</span>
                    </a>
                </div>

                <div class="nav-section">
                    <p class="nav-section-title">CATALOG & PRODUCTS</p>
                    <a href="<?php echo BASE_URL; ?>supplier/products.php" class="nav-item <?php echo $activePage === 'products' ? 'active' : ''; ?>">
                        <i class="fas fa-box-open"></i><span>My Products</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>supplier/add-product.php" class="nav-item <?php echo $activePage === 'add-product' ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle"></i><span>Add New Product</span>
                    </a>
                </div>

                <div class="nav-section">
                    <p class="nav-section-title">ORDERS & FULFILLMENT</p>
                    <a href="<?php echo BASE_URL; ?>supplier/orders.php" class="nav-item <?php echo $activePage === 'orders' ? 'active' : ''; ?>">
                        <i class="fas fa-shipping-fast"></i><span>Orders & Courier</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>supplier/rfq.php" class="nav-item <?php echo $activePage === 'rfq' ? 'active' : ''; ?>">
                        <i class="fas fa-file-contract"></i><span>Wholesale RFQ</span>
                    </a>
                </div>

                <div class="nav-section">
                    <p class="nav-section-title">FINANCIALS & EARNINGS</p>
                    <a href="<?php echo BASE_URL; ?>supplier/finances.php" class="nav-item <?php echo $activePage === 'finances' ? 'active' : ''; ?>">
                        <i class="fas fa-file-invoice-dollar"></i><span>Earnings & Payouts</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>supplier/reports.php" class="nav-item <?php echo $activePage === 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i><span>Reports & Statements</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>supplier/complaints.php" class="nav-item <?php echo $activePage === 'complaints' ? 'active' : ''; ?>">
                        <i class="fas fa-exclamation-triangle"></i><span>Complaints & Holds</span>
                    </a>
                </div>

                <div class="nav-section">
                    <p class="nav-section-title">SETTINGS</p>
                    <a href="<?php echo BASE_URL; ?>supplier/profile.php" class="nav-item <?php echo $activePage === 'profile' ? 'active' : ''; ?>">
                        <i class="fas fa-id-card"></i><span>Business Profile & Bank</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>" target="_blank" class="nav-item">
                        <i class="fas fa-external-link-alt"></i><span>Visit Marketplace</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <a href="<?php echo BASE_URL; ?>supplier/logout.php" class="nav-item logout-item">
                    <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Topbar -->
            <header class="topbar">
                <div class="topbar-left" style="display:flex; align-items:center; gap:12px; min-width:0;">
                    <button class="menu-toggle" id="menuToggle" type="button" onclick="toggleSupplierSidebar(event)" aria-label="Toggle Navigation" title="Toggle Sidebar Menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h2 class="supplier-topbar-title">
                        <?php echo htmlspecialchars($pageTitle ?? 'Supplier Portal'); ?>
                    </h2>
                </div>
                <div class="topbar-right" style="display:flex; align-items:center; gap:12px; flex-shrink:0;">
                    <!-- QUICK DARK / LIGHT THEME TOGGLE BUTTON -->
                    <button type="button" class="topbar-icon-btn" id="supplierThemeBtn" onclick="toggleSupplierDarkTheme()" title="Switch Light / Dark Theme" aria-label="Toggle Theme">
                        <i class="fas <?php echo $isSupplierDarkMode ? 'fa-sun' : 'fa-moon'; ?>"></i>
                    </button>

                    <!-- VERIFICATION BADGE -->
                    <span class="supplier-badge <?php echo $statusInfo['class']; ?>">
                        <i class="fas <?php echo $statusInfo['icon']; ?>"></i>
                        <span class="badge-label-text"><?php echo $statusInfo['label']; ?></span>
                    </span>

                    <!-- USER PROFILE DROPDOWN WRAPPER -->
                    <div class="supplier-user-dropdown-wrap">
                        <button type="button" class="supplier-profile-trigger" id="supplierProfileTrigger" onclick="toggleSupplierUserDropdown(event)" aria-expanded="false" title="<?php echo htmlspecialchars($supplierName); ?>">
                            <div class="supplier-avatar">
                                <?php if (!empty($supplierLogo) && file_exists(__DIR__ . '/../../' . $supplierLogo)): ?>
                                    <img src="<?php echo BASE_URL . $supplierLogo; ?>" alt="<?php echo htmlspecialchars($supplierName); ?>" class="supplier-avatar-img">
                                <?php else: ?>
                                    <span><?php echo strtoupper(substr($supplierName, 0, 1)); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="supplier-trigger-meta">
                                <span class="supplier-name-text"><?php echo htmlspecialchars($supplierName); ?></span>
                                <span class="supplier-code-sub"><?php echo htmlspecialchars($supplierCode); ?></span>
                            </div>
                            <i class="fas fa-chevron-down supplier-caret"></i>
                        </button>

                        <!-- DROPDOWN MENU -->
                        <div class="supplier-user-dropdown-menu" id="supplierUserDropdown">
                            <div class="dropdown-user-header">
                                <div class="dropdown-avatar-lg">
                                    <?php if (!empty($supplierLogo) && file_exists(__DIR__ . '/../../' . $supplierLogo)): ?>
                                        <img src="<?php echo BASE_URL . $supplierLogo; ?>" alt="<?php echo htmlspecialchars($supplierName); ?>">
                                    <?php else: ?>
                                        <span><?php echo strtoupper(substr($supplierName, 0, 1)); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="dropdown-user-info" style="min-width:0; flex:1;">
                                    <div class="dropdown-user-title"><?php echo htmlspecialchars($supplierName); ?></div>
                                    <div class="dropdown-user-email"><?php echo htmlspecialchars($currentSupplier['email'] ?? ''); ?></div>
                                    <div style="display:flex; align-items:center; gap:6px; margin-top:4px;">
                                        <span class="supplier-badge <?php echo $statusInfo['class']; ?>" style="font-size:10.5px; padding:2px 8px;">
                                            <i class="fas <?php echo $statusInfo['icon']; ?>"></i> <?php echo $statusInfo['label']; ?>
                                        </span>
                                        <span style="font-size:11px; color:#64748b; font-family:monospace;"><?php echo htmlspecialchars($supplierCode); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- THEME TOGGLE ROW IN DROPDOWN -->
                            <div class="dropdown-theme-toggle-row" onclick="toggleSupplierDarkTheme(event)" style="cursor:pointer;" title="Switch light or dark appearance">
                                <div class="theme-info-box">
                                    <i class="fas <?php echo $isSupplierDarkMode ? 'fa-sun' : 'fa-moon'; ?>" id="themeToggleIcon" style="<?php echo $isSupplierDarkMode ? 'color:#f59e0b;' : ''; ?>"></i>
                                    <span id="themeToggleText"><?php echo $isSupplierDarkMode ? 'Dark Mode (Active)' : 'Dark Appearance'; ?></span>
                                </div>
                                <label class="cl-theme-switch" onclick="event.stopPropagation();" title="Toggle Dark Theme">
                                    <input type="checkbox" id="darkThemeSwitchCheckbox" onchange="setSupplierDarkTheme(this.checked)" <?php echo $isSupplierDarkMode ? 'checked' : ''; ?>>
                                    <span class="cl-theme-slider"></span>
                                </label>
                            </div>

                            <div class="dropdown-nav-list">
                                <a href="<?php echo BASE_URL; ?>supplier/profile.php" class="dropdown-item">
                                    <i class="fas fa-id-card"></i>
                                    <div>
                                        <div class="dropdown-item-title">My Business Profile</div>
                                        <div class="dropdown-item-desc">Store logo, contact & bank details</div>
                                    </div>
                                </a>
                                <a href="<?php echo BASE_URL; ?>supplier/products.php" class="dropdown-item">
                                    <i class="fas fa-box-open"></i>
                                    <div>
                                        <div class="dropdown-item-title">My Export Catalog</div>
                                        <div class="dropdown-item-desc">Products, pricing & stock inventory</div>
                                    </div>
                                </a>
                                <a href="<?php echo BASE_URL; ?>supplier/orders.php" class="dropdown-item">
                                    <i class="fas fa-shipping-fast"></i>
                                    <div>
                                        <div class="dropdown-item-title">Orders & Fulfillment</div>
                                        <div class="dropdown-item-desc">Track customer orders & courier slips</div>
                                    </div>
                                </a>
                                <a href="<?php echo BASE_URL; ?>" target="_blank" class="dropdown-item">
                                    <i class="fas fa-store"></i>
                                    <div>
                                        <div class="dropdown-item-title">Visit Public Marketplace</div>
                                        <div class="dropdown-item-desc">Browse Cinnamon Lanka storefront</div>
                                    </div>
                                </a>
                            </div>

                            <div class="dropdown-divider"></div>

                            <div class="dropdown-auth-actions" style="padding: 4px 0;">
                                <a href="<?php echo BASE_URL; ?>supplier/login.php" class="dropdown-item dropdown-switch-login">
                                    <i class="fas fa-user-circle"></i>
                                    <div>
                                        <div class="dropdown-item-title">Supplier Portal Login</div>
                                        <div class="dropdown-item-desc">Switch or re-authenticate account</div>
                                    </div>
                                </a>
                                <a href="<?php echo BASE_URL; ?>supplier/logout.php" class="dropdown-item dropdown-logout">
                                    <i class="fas fa-sign-out-alt"></i>
                                    <div class="dropdown-item-title" style="color:#dc2626;">Sign Out</div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:13.5px; flex-wrap:wrap;">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:13.5px; flex-wrap:wrap;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($supplierStatus !== 'verified'): ?>
                    <div class="status-alert-banner status-alert-pending">
                        <div>
                            <i class="fas fa-shield-alt" style="margin-right:8px;"></i>
                            <strong>Account Status: <?php echo htmlspecialchars($statusInfo['label']); ?>.</strong>
                            <?php if ($supplierStatus === 'pending_review' || $supplierStatus === 'under_review'): ?>
                                Our Export Compliance team is currently reviewing your business registration and identity documents. You may list products, but they will go live once verification is complete.
                            <?php elseif ($supplierStatus === 'suspended'): ?>
                                Your supplier account is temporarily suspended. Please review open complaints or contact support at support@cinnamonlanka.com.
                            <?php endif; ?>
                        </div>
                        <a href="<?php echo BASE_URL; ?>supplier/profile.php" class="btn-gold" style="font-size:12px; padding:6px 12px;">Review Documents</a>
                    </div>
                <?php endif; ?>
