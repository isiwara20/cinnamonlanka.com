<?php
if (!class_exists('SiteSettingsDAL')) {
    require_once __DIR__ . '/../../dal/SiteSettingsDAL.php';
}
if (!function_exists('admin_flash_consume')) {
    @require_once __DIR__ . '/../../helpers/admin_flash.php';
}

// Gather pending flash / session / GET message for popup display
$adminPopupMsg = '';
$adminPopupType = 'success';

if (isset($GLOBALS['CONSUMED_ADMIN_FLASH']) && !empty($GLOBALS['CONSUMED_ADMIN_FLASH']['message'])) {
    $adminPopupMsg = $GLOBALS['CONSUMED_ADMIN_FLASH']['message'];
    $adminPopupType = $GLOBALS['CONSUMED_ADMIN_FLASH']['type'];
} elseif (function_exists('admin_flash_consume')) {
    $fl = admin_flash_consume();
    if (!empty($fl['message'])) {
        $adminPopupMsg = $fl['message'];
        $adminPopupType = $fl['type'];
    }
}
if ($adminPopupMsg === '') {
    if (!empty($_SESSION['admin_error'])) {
        $adminPopupMsg = $_SESSION['admin_error'];
        $adminPopupType = 'error';
        unset($_SESSION['admin_error']);
    } elseif (!empty($_SESSION['admin_success'])) {
        $adminPopupMsg = $_SESSION['admin_success'];
        $adminPopupType = 'success';
        unset($_SESSION['admin_success']);
    } elseif (!empty($_SESSION['error'])) {
        $adminPopupMsg = $_SESSION['error'];
        $adminPopupType = 'error';
        unset($_SESSION['error']);
    } elseif (!empty($_SESSION['success'])) {
        $adminPopupMsg = $_SESSION['success'];
        $adminPopupType = 'success';
        unset($_SESSION['success']);
    } elseif (!empty($_GET['success']) && is_string($_GET['success'])) {
        $adminPopupMsg = (string)$_GET['success'];
        $adminPopupType = 'success';
    } elseif (!empty($_GET['error']) && is_string($_GET['error'])) {
        $adminPopupMsg = (string)$_GET['error'];
        $adminPopupType = 'error';
    } elseif (!empty($message) && is_string($message)) {
        $adminPopupMsg = $message;
        $adminPopupType = !empty($messageType) ? $messageType : 'success';
    }
}

$topbarThemeDAL = new SiteSettingsDAL();
$currentBtnColor = $topbarThemeDAL->get('admin_button_color', '#B37812');
$currentSidebarColor = $topbarThemeDAL->get('admin_sidebar_color', 'linear-gradient(180deg, #992E00 0%, #B37812 100%)');
?>
<!-- Dynamic Theme Styles Injection -->
<style id="adminDynamicThemeStyles">
:root {
    --admin-btn-color: <?php echo htmlspecialchars($currentBtnColor); ?>;
    --admin-sidebar-bg: <?php echo htmlspecialchars($currentSidebarColor); ?>;
}

/* Universal Admin Popup Notifications */
.cl-popup-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    top: auto;
    z-index: 9999999;
    display: flex;
    flex-direction: column-reverse;
    gap: 12px;
    pointer-events: none;
    max-width: 440px;
    width: calc(100% - 48px);
}
.cl-popup-toast {
    pointer-events: auto;
    position: relative;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 16px 36px -6px rgba(15, 23, 42, 0.18), 0 0 0 1px rgba(15, 23, 42, 0.08);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    padding: 0;
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    transform: translateY(20px) scale(0.95);
    opacity: 0;
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
}
.cl-popup-toast.show {
    transform: translateY(0) scale(1);
    opacity: 1;
}
.cl-popup-toast.hide {
    transform: translateX(110%) scale(0.95);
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
/* Success */
.cl-popup-toast.success {
    border-left: 5px solid #10b981;
}
.cl-popup-toast.success .cl-popup-icon-box {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.cl-popup-toast.success .cl-popup-badge {
    background: #dcfce7;
    color: #15803d;
}
/* Error */
.cl-popup-toast.error {
    border-left: 5px solid #ef4444;
}
.cl-popup-toast.error .cl-popup-icon-box {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}
.cl-popup-toast.error .cl-popup-badge {
    background: #fee2e2;
    color: #991b1b;
}
/* Warning */
.cl-popup-toast.warning {
    border-left: 5px solid #f59e0b;
}
.cl-popup-toast.warning .cl-popup-icon-box {
    background: #fffbeb;
    color: #d97706;
    border: 1px solid #fde68a;
}
.cl-popup-toast.warning .cl-popup-badge {
    background: #fef3c7;
    color: #92400e;
}
/* Info */
.cl-popup-toast.info {
    border-left: 5px solid var(--admin-btn-color, #B37812);
}
.cl-popup-toast.info .cl-popup-icon-box {
    background: #fef7ed;
    color: var(--admin-btn-color, #B37812);
    border: 1px solid #fed7aa;
}
.cl-popup-toast.info .cl-popup-badge {
    background: #ffedd5;
    color: #9a3412;
}

.cl-popup-body {
    flex: 1;
    min-width: 0;
}
.cl-popup-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 4px;
}
.cl-popup-badge {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    padding: 2px 7px;
    border-radius: 4px;
    display: inline-block;
}
.cl-popup-time {
    font-size: 11px;
    color: #94a3b8;
    margin-left: 8px;
}
.cl-popup-close-btn {
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    font-size: 18px;
    line-height: 1;
    padding: 2px 6px;
    border-radius: 6px;
    transition: all 0.15s;
    margin-left: 6px;
}
.cl-popup-close-btn:hover {
    color: #0f172a;
    background: #f1f5f9;
}
.cl-popup-title {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    margin: 2px 0 3px;
    line-height: 1.3;
}
.cl-popup-message {
    font-size: 12.5px;
    color: #475569;
    line-height: 1.45;
    word-break: break-word;
}
.cl-popup-progress-track {
    width: 100%;
    height: 3px;
    background: rgba(0,0,0,0.05);
    position: relative;
    overflow: hidden;
}
.cl-popup-progress-fill {
    height: 100%;
    width: 100%;
    transform-origin: left;
    transition: transform linear;
}
.cl-popup-toast.success .cl-popup-progress-fill { background: #10b981; }
.cl-popup-toast.error .cl-popup-progress-fill { background: #ef4444; }
.cl-popup-toast.warning .cl-popup-progress-fill { background: #f59e0b; }
.cl-popup-toast.info .cl-popup-progress-fill { background: var(--admin-btn-color, #B37812); }

/* Dark mode support */
body.dark-theme .cl-popup-toast {
    background: #1e293b;
    box-shadow: 0 16px 36px -6px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.08);
}
body.dark-theme .cl-popup-title { color: #f8fafc; }
body.dark-theme .cl-popup-message { color: #cbd5e1; }
body.dark-theme .cl-popup-close-btn { color: #64748b; }
body.dark-theme .cl-popup-close-btn:hover { color: #f8fafc; background: #334155; }

@media (max-width: 600px) {
    .cl-popup-container {
        bottom: 14px;
        top: auto;
        right: 14px;
        left: 14px;
        width: auto;
        max-width: none;
    }
}

/* Eliminate white gap above the header on mobile screens */
@media (max-width: 768px) {
    .main-content,
    .admin-layout.sidebar-collapsed .main-content {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }
    .topbar {
        position: sticky !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        margin-top: 0 !important;
        width: 100% !important;
        z-index: 900 !important;
    }
}
</style>
<script>
(function() {
    var storedBtn = localStorage.getItem('admin_btn_color');
    var storedSidebar = localStorage.getItem('admin_sidebar_color');
    if (storedBtn || storedSidebar) {
        var el = document.getElementById('adminDynamicThemeStyles');
        if (el) {
            el.innerHTML = ':root { ' +
                (storedBtn ? '--admin-btn-color: ' + storedBtn + ' !important; ' : '') +
                (storedSidebar ? '--admin-sidebar-bg: ' + storedSidebar + ' !important; ' : '') +
            '}';
        }
    }
})();
</script>

            <!-- Top Bar -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" id="menuToggle" type="button" onclick="toggleAdminSidebar(event)" aria-label="Toggle Navigation">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="search-box" style="position:relative;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="adminSearchInput" placeholder="Search pages..." autocomplete="off" oninput="handleAdminSearch(this.value)" onkeydown="handleAdminSearchKey(event)">
                        <div class="admin-search-results" id="adminSearchResults"></div>
                    </div>
                </div>
                <div class="topbar-right">
                    <!-- Quick Theme Toggle (Prominent Direct Button) -->
                    <button type="button" class="topbar-icon theme-quick-toggle-btn" id="themeQuickToggleBtn" onclick="toggleDarkThemeQuick(event)" title="Toggle Dark / Light Theme" aria-label="Toggle Dark Mode" style="cursor:pointer; display:inline-flex; align-items:center; justify-content:center; position:relative;">
                        <i class="fas fa-moon" id="themeQuickToggleIcon"></i>
                    </button>

                    <!-- Settings Button -->
                    <div class="topbar-dropdown-wrap">
                        <button class="topbar-icon" onclick="toggleDropdown('settingsDropdown', event)" title="Theme & Settings">
                            <i class="fas fa-cog"></i>
                        </button>
                        <div class="topbar-dropdown" id="settingsDropdown" style="width:310px; max-width:calc(100vw - 20px);">
                            <div class="topbar-dropdown-header">
                                <h4>Settings & Appearance</h4>
                            </div>
                            <div class="topbar-dropdown-body">
                                <div class="theme-toggle-row">
                                    <div class="theme-toggle-info">
                                        <i class="fas fa-moon"></i>
                                        <span>Dark Theme</span>
                                    </div>
                                    <label class="theme-switch">
                                        <input type="checkbox" id="darkThemeToggle" onchange="toggleDarkTheme(this.checked)">
                                        <span class="theme-slider"></span>
                                    </label>
                                </div>

                                <!-- Theme Customization: Button & Sidebar Colors -->
                                <div class="theme-customize-box" style="padding:12px; margin:8px 0; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0;">
                                    <div style="font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
                                        <span><i class="fas fa-palette" style="color:var(--admin-btn-color, #B37812); margin-right:5px;"></i> Button Color</span>
                                        <input type="color" id="customBtnColorInput" value="<?php echo htmlspecialchars($currentBtnColor); ?>" onchange="setAdminButtonColor(this.value)" style="width:24px; height:24px; border:none; padding:0; cursor:pointer; border-radius:4px; background:none;">
                                    </div>
                                    <div class="theme-color-palette" style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:12px;">
                                        <button type="button" class="color-preset-dot" title="Cinnamon Gold" onclick="setAdminButtonColor('#B37812')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#B37812; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Cinnamon Rust" onclick="setAdminButtonColor('#992E00')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#992E00; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Royal Blue" onclick="setAdminButtonColor('#2563eb')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#2563eb; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Emerald Green" onclick="setAdminButtonColor('#059669')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#059669; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Ruby Crimson" onclick="setAdminButtonColor('#dc2626')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#dc2626; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Midnight Slate" onclick="setAdminButtonColor('#1E1510')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#1E1510; cursor:pointer;"></button>
                                        <button type="button" class="color-preset-dot" title="Deep Purple" onclick="setAdminButtonColor('#7c3aed')" style="width:22px; height:22px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px #cbd5e1; background:#7c3aed; cursor:pointer;"></button>
                                    </div>

                                    <div style="font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
                                        <span><i class="fas fa-bars" style="color:var(--admin-btn-color, #B37812); margin-right:5px;"></i> Side Menu Color</span>
                                        <input type="color" id="customSidebarColorInput" value="#B37812" onchange="setAdminSidebarColor(this.value)" style="width:24px; height:24px; border:none; padding:0; cursor:pointer; border-radius:4px; background:none;">
                                    </div>
                                    <div class="theme-sidebar-palette" style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <button type="button" title="Cinnamon Heritage" onclick="setAdminSidebarColor('linear-gradient(180deg, #992E00 0%, #B37812 100%)')" style="flex:1 1 28%; height:22px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #992E00 0%, #B37812 100%); cursor:pointer;"></button>
                                        <button type="button" title="Executive Navy" onclick="setAdminSidebarColor('linear-gradient(180deg, #1e2235 0%, #16192b 100%)')" style="flex:1 1 28%; height:22px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #1e2235 0%, #16192b 100%); cursor:pointer;"></button>
                                        <button type="button" title="Forest Green" onclick="setAdminSidebarColor('linear-gradient(180deg, #0f2b1d 0%, #1e4a33 100%)')" style="flex:1 1 28%; height:22px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #0f2b1d 0%, #1e4a33 100%); cursor:pointer;"></button>
                                        <button type="button" title="Royal Purple" onclick="setAdminSidebarColor('linear-gradient(180deg, #1e1b4b 0%, #312e81 100%)')" style="flex:1 1 28%; height:22px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #1e1b4b 0%, #312e81 100%); cursor:pointer;"></button>
                                        <button type="button" title="Charcoal Black" onclick="setAdminSidebarColor('linear-gradient(180deg, #18181b 0%, #27272a 100%)')" style="flex:1 1 28%; height:22px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #18181b 0%, #27272a 100%)'); cursor:pointer;"></button>
                                        <button type="button" title="Deep Crimson" onclick="setAdminSidebarColor('linear-gradient(180deg, #4c0519 0%, #881337 100%)')" style="flex:1 1 28%; height:22px; border-radius:6px; border:1px solid #cbd5e1; background:linear-gradient(180deg, #4c0519 0%, #881337 100%); cursor:pointer;"></button>
                                    </div>
                                    <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center;">
                                        <span id="themeSaveStatus" style="font-size:10.5px; color:#10b981; font-weight:600; display:none;">Saved!</span>
                                        <button type="button" onclick="resetAdminTheme(event)" style="background:none; border:none; color:#ef4444; font-size:11px; cursor:pointer; font-weight:600; margin-left:auto;"><i class="fas fa-undo"></i> Reset Colors</button>
                                    </div>
                                </div>

                                <a href="<?php echo BASE_URL; ?>admin/site-settings.php" class="topbar-dropdown-item">
                                    <i class="fas fa-cog"></i> Site Settings
                                </a>
                                <a href="<?php echo BASE_URL; ?>admin/admins.php" class="topbar-dropdown-item">
                                    <i class="fas fa-user-shield"></i> Manage Admins
                                </a>
                            </div>
                            <div class="topbar-dropdown-footer">
                                <a href="#" onclick="showAdminLogoutConfirm(event)" class="topbar-dropdown-item logout-item">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Button -->
                    <div class="topbar-dropdown-wrap">
                        <button class="topbar-icon notification-btn" onclick="toggleDropdown('notificationDropdown', event); markNotificationsRead();">
                            <i class="fas fa-bell"></i>
                            <span class="notification-dot" id="notifDot"></span>
                        </button>
                        <div class="topbar-dropdown notification-dropdown" id="notificationDropdown">
                            <div class="topbar-dropdown-header">
                                <h4>Notifications</h4>
                                <a href="#" onclick="clearAllNotifications(event)" class="clear-all-btn">Clear All</a>
                            </div>
                            <div class="topbar-dropdown-body notification-list" id="notificationList">
                                <div class="notification-loading">
                                    <i class="fas fa-spinner fa-spin"></i> Loading...
                                </div>
                            </div>
                            <div class="topbar-dropdown-footer">
                                <a href="<?php echo BASE_URL; ?>admin/orders.php" class="topbar-dropdown-item" style="justify-content:center; color:#2563eb;">
                                    View All Orders <i class="fas fa-arrow-right" style="font-size:10px;"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Profile Dropdown Wrap -->
                    <div class="topbar-dropdown-wrap admin-profile-wrap">
                        <div class="admin-profile" onclick="toggleDropdown('adminProfileDropdown', event)" style="cursor:pointer;" title="Admin Profile & Settings">
                            <div class="admin-avatar">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <?php
                            $currentRoleMeta = function_exists('admin_get_role_info') ? admin_get_role_info($_SESSION['user_role'] ?? 'super_admin') : ['label' => 'Administrator', 'color' => '#1e40af', 'bg' => '#dbeafe'];
                            ?>
                            <div class="admin-info">
                                <span class="admin-name" id="topbarAdminName"><?php echo htmlspecialchars($adminName); ?></span>
                                <span class="admin-role"><?php echo htmlspecialchars($currentRoleMeta['label']); ?></span>
                            </div>
                            <i class="fas fa-chevron-down admin-caret" style="font-size:10px; color:#94a3b8; margin-left:6px; transition:transform 0.2s;"></i>
                        </div>
                        <div class="topbar-dropdown admin-profile-dropdown" id="adminProfileDropdown" style="width:250px; right:0;">
                            <div class="topbar-dropdown-header" style="padding:14px 16px; border-bottom:1px solid #f1f5f9; background:#fafafa;">
                                <div style="font-weight:700; color:#1e293b; font-size:13.5px;" id="dropdownAdminName"><?php echo htmlspecialchars($adminName); ?></div>
                                <div style="font-size:11.5px; color:#64748b;" id="dropdownAdminEmail"><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'admin@cinnamonlanka.com'); ?></div>
                            </div>
                            <div class="topbar-dropdown-body" style="padding:6px 0;">
                                <a href="#" onclick="openAdminProfileOverlay(event)" class="topbar-dropdown-item" style="padding:10px 16px; display:flex; align-items:center; gap:10px; color:#334155; text-decoration:none; font-size:13px; font-weight:500;">
                                    <i class="fas fa-user-cog" style="color:var(--admin-btn-color, #B37812); width:18px;"></i>
                                    <span>Admin Profile Settings</span>
                                </a>
                                <div style="height:1px; background:#f1f5f9; margin:4px 0;"></div>
                                <a href="#" onclick="showAdminLogoutConfirm(event)" class="topbar-dropdown-item" style="padding:10px 16px; display:flex; align-items:center; gap:10px; color:#ef4444; text-decoration:none; font-size:13px; font-weight:500;">
                                    <i class="fas fa-sign-out-alt" style="width:18px;"></i>
                                    <span>Logout</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Admin Profile Edit Overlay Modal -->
            <div class="admin-profile-overlay" id="adminProfileOverlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15, 23, 42, 0.65); backdrop-filter:blur(4px); z-index:99999; align-items:center; justify-content:center; padding:16px; box-sizing:border-box;">
                <div class="admin-profile-modal-card" style="background:#ffffff; border-radius:16px; max-width:520px; width:100%; max-height:92vh; overflow-y:auto; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); border:1px solid #e2e8f0; font-family:'Poppins',sans-serif;">
                    <!-- Modal Header -->
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid #f1f5f9;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:40px; height:40px; border-radius:10px; background:rgba(179,120,18,0.12); color:var(--admin-btn-color, #B37812); display:flex; align-items:center; justify-content:center; font-size:18px;">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div>
                                <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin:0;">Admin Profile Settings</h3>
                                <p style="font-size:12px; color:#64748b; margin-top:2px;">Update credentials &amp; account security</p>
                            </div>
                        </div>
                        <button type="button" onclick="closeAdminProfileOverlay()" style="background:none; border:none; font-size:22px; cursor:pointer; color:#94a3b8; padding:4px 8px; border-radius:6px; line-height:1;">&times;</button>
                    </div>

                    <!-- Form Content -->
                    <form id="adminProfileEditForm" onsubmit="handleAdminProfileSubmit(event)" style="padding:24px;">
                        <div id="adminProfileFeedback" style="display:none; padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:18px; font-weight:500;"></div>

                        <!-- Profile Info Section -->
                        <div style="margin-bottom:20px;">
                            <div style="font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#64748b; margin-bottom:12px;">
                                <i class="fas fa-id-badge" style="margin-right:4px;"></i> Account Information
                            </div>
                            <div style="margin-bottom:14px;">
                                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:6px;">Full Name *</label>
                                <input type="text" id="adminEditName" name="name" required value="<?php echo htmlspecialchars($adminName); ?>" style="width:100%; padding:10px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box;">
                            </div>
                            <div style="margin-bottom:14px;">
                                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:6px;">Email Address *</label>
                                <input type="email" id="adminEditEmail" name="email" required value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" style="width:100%; padding:10px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box;">
                            </div>
                            <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
                                <span style="font-size:12px; color:#64748b; font-weight:500;">Role &amp; Permissions</span>
                                <span style="font-size:11px; font-weight:700; background:<?php echo $currentRoleMeta['bg']; ?>; color:<?php echo $currentRoleMeta['color']; ?>; padding:3px 10px; border-radius:12px;"><?php echo htmlspecialchars($currentRoleMeta['label']); ?></span>
                            </div>
                        </div>

                        <!-- Password Change Section -->
                        <div style="padding-top:16px; border-top:1px dashed #e2e8f0; margin-bottom:20px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <span style="font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#64748b;">
                                    <i class="fas fa-lock" style="margin-right:4px;"></i> Change Password
                                </span>
                                <span style="font-size:11px; color:#94a3b8;">(Optional)</span>
                            </div>

                            <!-- Current Password -->
                            <div style="margin-bottom:14px; position:relative;">
                                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:6px;">Current Password</label>
                                <div style="position:relative;">
                                    <input type="password" id="adminEditCurrentPassword" name="current_password" placeholder="Enter current password to verify" style="width:100%; padding:10px 42px 10px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box;">
                                    <button type="button" onclick="togglePasswordVisibility('adminEditCurrentPassword', this)" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px;">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- New Password -->
                            <div style="margin-bottom:14px; position:relative;">
                                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:6px;">New Password</label>
                                <div style="position:relative;">
                                    <input type="password" id="adminEditNewPassword" name="new_password" placeholder="At least 6 characters" oninput="checkAdminPasswordStrength()" style="width:100%; padding:10px 42px 10px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box;">
                                    <button type="button" onclick="togglePasswordVisibility('adminEditNewPassword', this)" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px;">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="passwordStrengthText" style="font-size:11px; margin-top:4px; display:none;"></div>
                            </div>

                            <!-- Confirm Password -->
                            <div style="margin-bottom:10px; position:relative;">
                                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:6px;">Confirm New Password</label>
                                <div style="position:relative;">
                                    <input type="password" id="adminEditConfirmPassword" name="confirm_password" placeholder="Re-enter new password" oninput="checkAdminPasswordStrength()" style="width:100%; padding:10px 42px 10px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; font-family:'Poppins',sans-serif; box-sizing:border-box;">
                                    <button type="button" onclick="togglePasswordVisibility('adminEditConfirmPassword', this)" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px;">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="passwordMatchText" style="font-size:11px; margin-top:4px; display:none;"></div>
                            </div>
                        </div>

                        <!-- Footer Buttons -->
                        <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid #f1f5f9;">
                            <button type="button" onclick="closeAdminProfileOverlay()" style="padding:10px 18px; border:1.5px solid #e2e8f0; background:#fff; color:#475569; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif;">Cancel</button>
                            <button type="submit" id="adminProfileSubmitBtn" style="padding:10px 22px; background:var(--admin-btn-color, #B37812); color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; font-family:'Poppins',sans-serif; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-check"></i> <span>Save Profile Changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Logout Confirmation Overlay -->
            <div class="admin-logout-overlay" id="adminLogoutOverlay">
                <div class="admin-logout-modal">
                    <div class="admin-logout-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <h3>Confirm Logout</h3>
                    <p>Are you sure you want to log out of the admin dashboard?</p>
                    <div class="admin-logout-actions">
                        <button class="admin-logout-cancel" onclick="hideAdminLogoutConfirm()">Cancel</button>
                        <a href="<?php echo BASE_URL; ?>controllers/AuthController.php?action=logout" class="admin-logout-confirm">Yes, Logout</a>
                    </div>
                </div>
            </div>

            <style>
            /* Admin Search */
            .admin-search-results {
                display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0;
                background: #fff; border: 1px solid #e8ecf1; border-radius: 12px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.12); z-index: 9999; max-height: 300px;
                overflow-y: auto; padding: 6px;
            }
            .admin-search-results.show { display: block; }
            .admin-search-item {
                display: flex; align-items: center; gap: 10px; padding: 10px 12px;
                border-radius: 8px; text-decoration: none; color: #333; transition: background 0.15s; cursor: pointer;
            }
            .admin-search-item:hover, .admin-search-item.highlighted { background: #f5f7fa; }
            .admin-search-item i { width: 18px; text-align: center; color: #6b7099; font-size: 13px; }
            .admin-search-item span { font-size: 13px; font-weight: 500; }
            .admin-search-item small { font-size: 10px; color: #aaa; margin-left: auto; }
            .admin-search-empty { text-align: center; padding: 16px; font-size: 12px; color: #aaa; }

            /* Topbar Dropdowns */
            .topbar-dropdown-wrap { position: relative; }
            .topbar-dropdown {
                display: none;
                position: absolute;
                top: calc(100% + 10px);
                right: 0;
                background: #fff;
                border: 1px solid #e8ecf1;
                border-radius: 14px;
                box-shadow: 0 12px 40px rgba(0,0,0,0.12);
                z-index: 9999;
                min-width: 280px;
                overflow: hidden;
            }
            .topbar-dropdown.show { display: block; animation: dropdownFadeIn 0.2s ease; }
            @keyframes dropdownFadeIn { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
            .topbar-dropdown-header {
                display: flex; justify-content: space-between; align-items: center;
                padding: 14px 18px; border-bottom: 1px solid #f0f0f0;
            }
            .topbar-dropdown-header h4 { font-size: 14px; font-weight: 700; color: #0d1137; margin: 0; }
            .clear-all-btn { font-size: 11px; color: #6b7099; text-decoration: none; font-weight: 500; }
            .clear-all-btn:hover { color: #ef4444; }
            .topbar-dropdown-body { max-height: 320px; overflow-y: auto; padding: 8px; }
            .topbar-dropdown-body::-webkit-scrollbar { width: 4px; }
            .topbar-dropdown-body::-webkit-scrollbar-thumb { background: #ddd; border-radius: 4px; }
            .topbar-dropdown-footer { border-top: 1px solid #f0f0f0; padding: 8px; }
            .topbar-dropdown-item {
                display: flex; align-items: center; gap: 10px;
                padding: 10px 14px; font-size: 13px; color: #333;
                text-decoration: none; border-radius: 8px; transition: background 0.15s;
            }
            .topbar-dropdown-item:hover { background: #f5f7fa; }
            .topbar-dropdown-item.logout-item { color: #ef4444; }
            .topbar-dropdown-item.logout-item:hover { background: #fef2f2; }
            .topbar-dropdown-item i { width: 16px; text-align: center; font-size: 13px; color: #6b7099; }
            .topbar-dropdown-item.logout-item i { color: #ef4444; }

            /* Theme Toggle */
            .theme-toggle-row {
                display: flex; justify-content: space-between; align-items: center;
                padding: 12px 14px; border-radius: 8px; background: #f8f9fc; margin-bottom: 6px;
            }
            .theme-toggle-info { display: flex; align-items: center; gap: 10px; font-size: 13px; color: #333; font-weight: 500; }
            .theme-toggle-info i { color: #6b7099; }
            .theme-switch { position: relative; width: 42px; height: 22px; }
            .theme-switch input { opacity: 0; width: 0; height: 0; }
            .theme-slider {
                position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
                background: #e4e8f0; border-radius: 22px; transition: 0.3s;
            }
            .theme-slider:before {
                content: ''; position: absolute; height: 16px; width: 16px; left: 3px; bottom: 3px;
                background: #fff; border-radius: 50%; transition: 0.3s; box-shadow: 0 1px 3px rgba(0,0,0,0.15);
            }
            .theme-switch input:checked + .theme-slider { background: #2563eb; }
            .theme-switch input:checked + .theme-slider:before { transform: translateX(20px); }

            /* Notification Items */
            .notification-list { padding: 6px 8px; }
            .notification-item {
                display: flex; gap: 12px; padding: 12px; border-radius: 10px; transition: background 0.15s; cursor: pointer;
            }
            .notification-item:hover { background: #f5f7fa; }
            .notification-item .notif-icon {
                width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
                font-size: 14px; flex-shrink: 0;
            }
            .notification-item .notif-icon.order { background: #eff6ff; color: #2563eb; }
            .notification-item .notif-icon.whatsapp { background: #ecfdf5; color: #25d366; }
            .notification-item .notif-icon.payment { background: #f0fdf4; color: #16a34a; }
            .notification-item .notif-icon.cancelled { background: #fef2f2; color: #ef4444; }
            .notification-item .notif-content { flex: 1; min-width: 0; }
            .notification-item .notif-title { font-size: 12px; font-weight: 600; color: #0d1137; margin-bottom: 2px; }
            .notification-item .notif-desc { font-size: 11px; color: #6b7099; line-height: 1.4; }
            .notification-item .notif-time { font-size: 10px; color: #aaa; margin-top: 4px; }
            .notification-empty { text-align: center; padding: 30px 20px; color: #aaa; font-size: 12px; }
            .notification-empty i { font-size: 24px; display: block; margin-bottom: 8px; }
            .notification-loading { text-align: center; padding: 20px; color: #aaa; font-size: 12px; }

            /* Logout Overlay */
            .admin-logout-overlay {
                display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
                background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;
                backdrop-filter: blur(3px);
            }
            .admin-logout-overlay.show { display: flex; animation: fadeInOverlay 0.2s ease; }
            .admin-logout-modal {
                background: #fff; border-radius: 16px; padding: 36px; max-width: 380px; width: 90%;
                text-align: center; animation: scaleIn 0.25s ease; box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            }
            .admin-logout-icon {
                width: 60px; height: 60px; background: #fef2f2; border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                margin: 0 auto 18px; font-size: 24px; color: #ef4444;
            }
            .admin-logout-modal h3 { font-size: 18px; font-weight: 700; color: #0d1137; margin-bottom: 8px; }
            .admin-logout-modal p { font-size: 13px; color: #666; margin-bottom: 24px; line-height: 1.5; }
            .admin-logout-actions { display: flex; gap: 12px; justify-content: center; }
            .admin-logout-cancel {
                padding: 11px 24px; background: #f0f2f8; color: #333; border: none; border-radius: 10px;
                font-size: 13px; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: background 0.2s;
            }
            .admin-logout-cancel:hover { background: #e4e8f0; }
            .admin-logout-confirm {
                padding: 11px 24px; background: #ef4444; color: #fff; border: none; border-radius: 10px;
                font-size: 13px; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;
                text-decoration: none; display: inline-flex; align-items: center; transition: background 0.2s;
            }
            .admin-logout-confirm:hover { background: #dc2626; }
            @keyframes fadeInOverlay { from { opacity: 0; } to { opacity: 1; } }
            @keyframes scaleIn { from { transform: scale(0.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }

            /* ==========================================================================
               COMPREHENSIVE ADMIN DARK THEME SYSTEM
               ========================================================================== */
            html.dark-theme,
            body.dark-theme {
                background-color: #121520 !important;
                color: #cbd5e1 !important;
            }

            body.dark-theme .admin-layout,
            body.dark-theme .main-content,
            body.dark-theme .dashboard-content,
            body.dark-theme .content-wrapper {
                background: #121520 !important;
                color: #cbd5e1 !important;
            }

            /* Sidebar in Dark Theme */
            body.dark-theme .sidebar {
                background: #161928 !important;
                border-right: 1px solid #23283e !important;
            }
            body.dark-theme .sidebar-header {
                border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            }
            body.dark-theme .sidebar-nav .nav-item {
                color: #c8cce6 !important;
            }
            body.dark-theme .sidebar-nav .nav-item:hover {
                background: #23283e !important;
                color: #ffffff !important;
            }
            body.dark-theme .sidebar-nav .nav-item.active {
                background: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
            }
            body.dark-theme .nav-section-title {
                color: #64748b !important;
            }

            /* Topbar in Dark Theme */
            body.dark-theme .topbar {
                background: #1c2033 !important;
                border-bottom: 1px solid #282e48 !important;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3) !important;
            }
            body.dark-theme .topbar-icon {
                background: #252b44 !important;
                border-color: #343c5e !important;
                color: #a0a5c8 !important;
            }
            body.dark-theme .topbar-icon:hover {
                background: #31395b !important;
                color: #ffffff !important;
            }
            body.dark-theme .search-box {
                background: #252b44 !important;
                border-color: #343c5e !important;
            }
            body.dark-theme .search-box input {
                color: #f1f5f9 !important;
                background: transparent !important;
            }
            body.dark-theme .search-box input::placeholder {
                color: #7982a9 !important;
            }
            body.dark-theme .admin-name {
                color: #ffffff !important;
            }
            body.dark-theme .admin-role {
                color: #94a3b8 !important;
            }

            /* Cards, Panels, and Containers */
            body.dark-theme .content-card,
            body.dark-theme .table-card,
            body.dark-theme .dashboard-card,
            body.dark-theme .stat-card,
            body.dark-theme .order-card,
            body.dark-theme .ordering-card,
            body.dark-theme .payment-card,
            body.dark-theme .admin-card,
            body.dark-theme .add-admin-form,
            body.dark-theme .order-stat-card,
            body.dark-theme .card,
            body.dark-theme .box,
            body.dark-theme .filter-card,
            body.dark-theme .product-filters,
            body.dark-theme .settings-card,
            body.dark-theme div[style*="background:#fff"],
            body.dark-theme div[style*="background: #fff"],
            body.dark-theme div[style*="background:#FFF"],
            body.dark-theme div[style*="background: #FFF"],
            body.dark-theme div[style*="background:#ffffff"],
            body.dark-theme div[style*="background: #ffffff"],
            body.dark-theme div[style*="background:#FFFFFF"],
            body.dark-theme div[style*="background: #FFFFFF"],
            body.dark-theme div[style*="background:#fafafa"],
            body.dark-theme div[style*="background: #fafafa"],
            body.dark-theme div[style*="background:#f8fafc"],
            body.dark-theme div[style*="background: #f8fafc"],
            body.dark-theme div[style*="background:#FFFBF5"],
            body.dark-theme div[style*="background: #FFFBF5"],
            body.dark-theme div[style*="background:#FAF6EE"],
            body.dark-theme div[style*="background: #FAF6EE"],
            body.dark-theme div[style*="background:#f0f2f8"],
            body.dark-theme div[style*="background: #f0f2f8"],
            body.dark-theme section[style*="background:#fff"],
            body.dark-theme section[style*="background: #fff"] {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25) !important;
            }

            /* Sub-wells / Nested Boxes / Info strips */
            body.dark-theme .nested-well,
            body.dark-theme div[id="videoBlock"],
            body.dark-theme div[style*="background:#f8fafc; border:1.5px solid #e2e8f0"],
            body.dark-theme div[style*="background: #f8fafc; border: 1.5px solid #e2e8f0"],
            body.dark-theme div[style*="background:#f8fafc; border-radius:8px"] {
                background-color: #161928 !important;
                border-color: #282e48 !important;
            }

            /* Headings and Titles */
            body.dark-theme h1,
            body.dark-theme h2,
            body.dark-theme h3,
            body.dark-theme h4,
            body.dark-theme h5,
            body.dark-theme h6,
            body.dark-theme .page-title,
            body.dark-theme .card-header h3,
            body.dark-theme strong,
            body.dark-theme b,
            body.dark-theme [style*="color:#1E1510"],
            body.dark-theme [style*="color: #1E1510"],
            body.dark-theme [style*="color:#0d1137"],
            body.dark-theme [style*="color: #0d1137"],
            body.dark-theme [style*="color:#0f2b1d"],
            body.dark-theme [style*="color: #0f2b1d"],
            body.dark-theme [style*="color:#1e293b"],
            body.dark-theme [style*="color: #1e293b"],
            body.dark-theme [style*="color:#333"],
            body.dark-theme [style*="color: #333"] {
                color: #f8fafc !important;
            }

            /* Subtitles, labels, and muted text */
            body.dark-theme .page-subtitle,
            body.dark-theme .stat-card .stat-label,
            body.dark-theme label,
            body.dark-theme small,
            body.dark-theme .text-muted,
            body.dark-theme .form-group label,
            body.dark-theme [style*="color:#64748b"],
            body.dark-theme [style*="color: #64748b"],
            body.dark-theme [style*="color:#6b7099"],
            body.dark-theme [style*="color: #6b7099"],
            body.dark-theme [style*="color:#475569"],
            body.dark-theme [style*="color: #475569"],
            body.dark-theme [style*="color:#555"],
            body.dark-theme [style*="color: #555"],
            body.dark-theme [style*="color:#666"],
            body.dark-theme [style*="color: #666"] {
                color: #94a3b8 !important;
            }

            body.dark-theme p {
                color: #cbd5e1 !important;
            }

            /* Form inputs, select dropdowns, and textareas */
            body.dark-theme input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="color"]):not([type="range"]),
            body.dark-theme select,
            body.dark-theme textarea,
            body.dark-theme .form-control,
            body.dark-theme .search-input,
            body.dark-theme .order-status-select,
            body.dark-theme .payment-status-select {
                background-color: #252b44 !important;
                border: 1.5px solid #363d5e !important;
                color: #f8fafc !important;
            }
            body.dark-theme input:focus,
            body.dark-theme select:focus,
            body.dark-theme textarea:focus {
                border-color: var(--admin-btn-color, #B37812) !important;
                box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.25) !important;
                outline: none !important;
            }
            body.dark-theme input::placeholder,
            body.dark-theme textarea::placeholder {
                color: #7982a9 !important;
            }
            body.dark-theme select option {
                background-color: #1c2033 !important;
                color: #f8fafc !important;
            }

            /* Dividers & Borders */
            body.dark-theme hr,
            body.dark-theme [style*="border-bottom:1px solid #f0f0f0"],
            body.dark-theme [style*="border-bottom: 1px solid #f0f0f0"],
            body.dark-theme [style*="border-bottom:1px solid #f1f5f9"],
            body.dark-theme [style*="border-bottom: 1px solid #f1f5f9"],
            body.dark-theme [style*="border-bottom:1px solid #e2e8f0"],
            body.dark-theme [style*="border-bottom: 1px solid #e2e8f0"],
            body.dark-theme [style*="border-bottom:1px solid #eee"],
            body.dark-theme [style*="border-bottom: 1px solid #eee"],
            body.dark-theme [style*="border:1px solid #eee"],
            body.dark-theme [style*="border: 1px solid #eee"],
            body.dark-theme [style*="border:1.5px solid #e4e8f0"],
            body.dark-theme [style*="border: 1.5px solid #e4e8f0"],
            body.dark-theme [style*="border:1.5px solid #e2e8f0"],
            body.dark-theme [style*="border: 1.5px solid #e2e8f0"],
            body.dark-theme [style*="border:1px solid #cbd5e1"],
            body.dark-theme [style*="border: 1px solid #cbd5e1"],
            body.dark-theme [style*="border:1px solid #FFE7D9"],
            body.dark-theme [style*="border:1.5px solid #F1E2CE"] {
                border-color: #282e48 !important;
            }

            /* Tables and DataTables */
            body.dark-theme table,
            body.dark-theme .data-table,
            body.dark-theme table.dataTable,
            body.dark-theme .table-card table {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
            }
            body.dark-theme table thead th,
            body.dark-theme table.dataTable thead th,
            body.dark-theme table.dataTable thead td,
            body.dark-theme .dataTables_wrapper table.dataTable thead th,
            body.dark-theme tr[style*="background:#f8fafc"],
            body.dark-theme tr[style*="background: #f8fafc"] {
                background-color: #161928 !important;
                color: #94a3b8 !important;
                border-bottom: 1.5px solid #282e48 !important;
                border-top: none !important;
            }
            body.dark-theme table tbody td,
            body.dark-theme table.dataTable tbody td,
            body.dark-theme .dataTables_wrapper table.dataTable tbody td {
                background-color: transparent !important;
                color: #cbd5e1 !important;
                border-bottom: 1px solid #24293f !important;
            }
            body.dark-theme table tbody tr,
            body.dark-theme table.dataTable tbody tr {
                background-color: #1c2033 !important;
            }
            body.dark-theme table tbody tr:hover,
            body.dark-theme table.dataTable tbody tr:hover,
            body.dark-theme .dataTables_wrapper table.dataTable tbody tr:hover {
                background-color: #252b44 !important;
            }
            body.dark-theme table.dataTable.no-footer,
            body.dark-theme .dataTables_wrapper table.dataTable.no-footer {
                border-bottom: 1px solid #282e48 !important;
            }

            /* DataTables Controls & Pagination */
            body.dark-theme .dataTables_wrapper {
                background: transparent !important;
                color: #94a3b8 !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_info,
            body.dark-theme .dataTables_wrapper .dataTables_length,
            body.dark-theme .dataTables_wrapper .dataTables_length label,
            body.dark-theme .dataTables_wrapper .dataTables_filter,
            body.dark-theme .dataTables_wrapper .dataTables_filter label {
                color: #94a3b8 !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_filter input {
                background-color: #252b44 !important;
                border: 1.5px solid #363d5e !important;
                color: #f8fafc !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_length select {
                background-color: #252b44 !important;
                border: 1.5px solid #363d5e !important;
                color: #f8fafc !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button {
                background-color: #252b44 !important;
                border: 1px solid #363d5e !important;
                color: #cbd5e1 !important;
                box-shadow: none !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button:hover:not(.current):not(.disabled) {
                background-color: #31395b !important;
                color: #ffffff !important;
                border-color: #444e79 !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.current,
            body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
                background: var(--admin-btn-color, #B37812) !important;
                border-color: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
            }
            body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
            body.dark-theme .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
                background-color: #1c2033 !important;
                color: #555d7e !important;
                border-color: #282e48 !important;
            }

            /* Modals & Overlays */
            body.dark-theme .modal-content,
            body.dark-theme .delete-cat-modal,
            body.dark-theme .admin-profile-modal,
            body.dark-theme .admin-logout-modal,
            body.dark-theme div[id*="Modal"] > div,
            body.dark-theme div[id*="modal"] > div,
            body.dark-theme div[id*="Overlay"] > div,
            body.dark-theme div[id*="overlay"] > div {
                background-color: #1c2033 !important;
                border: 1px solid #2d3452 !important;
                color: #cbd5e1 !important;
                box-shadow: 0 24px 60px rgba(0, 0, 0, 0.7) !important;
            }
            body.dark-theme .admin-profile-header,
            body.dark-theme .admin-logout-header {
                background: #161928 !important;
                border-bottom: 1px solid #282e48 !important;
            }
            body.dark-theme .admin-profile-footer,
            body.dark-theme .admin-logout-actions {
                background: #161928 !important;
                border-top: 1px solid #282e48 !important;
            }
            body.dark-theme .admin-logout-cancel {
                background: #252b44 !important;
                color: #cbd5e1 !important;
                border: 1px solid #363d5e !important;
            }
            body.dark-theme .admin-logout-cancel:hover {
                background: #31395b !important;
                color: #ffffff !important;
            }

            /* Dropdowns & Popups */
            body.dark-theme .topbar-dropdown,
            body.dark-theme .date-filter-dropdown,
            body.dark-theme .admin-search-results {
                background-color: #1c2033 !important;
                border-color: #2d3452 !important;
                box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5) !important;
                color: #cbd5e1 !important;
            }
            body.dark-theme .topbar-dropdown-header,
            body.dark-theme .topbar-dropdown-footer {
                border-color: #282e48 !important;
            }
            body.dark-theme .topbar-dropdown-item {
                color: #cbd5e1 !important;
            }
            body.dark-theme .topbar-dropdown-item:hover,
            body.dark-theme .notification-item:hover,
            body.dark-theme .admin-search-item:hover,
            body.dark-theme .admin-search-item.highlighted {
                background-color: #252b44 !important;
                color: #ffffff !important;
            }
            body.dark-theme .notification-item .notif-title {
                color: #ffffff !important;
            }
            body.dark-theme .notification-item .notif-desc {
                color: #94a3b8 !important;
            }
            body.dark-theme .theme-toggle-row {
                background-color: #252b44 !important;
                border-radius: 10px !important;
            }
            body.dark-theme .theme-toggle-info {
                color: #ffffff !important;
            }
            body.dark-theme .date-preset-pill {
                background-color: #252b44 !important;
                color: #cbd5e1 !important;
                border-color: #363d5e !important;
            }
            body.dark-theme .date-preset-pill:hover {
                background-color: #31395b !important;
                color: #ffffff !important;
            }
            body.dark-theme .date-preset-pill.active {
                background: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
            }

            /* Secondary Buttons & Actions */
            body.dark-theme .btn-secondary,
            body.dark-theme .btn-light,
            body.dark-theme .action-btn,
            body.dark-theme .btn-print-label,
            body.dark-theme button[type="button"][style*="background:#fff"],
            body.dark-theme button[type="button"][style*="background: #fff"],
            body.dark-theme button[type="button"][style*="background:#f1f5f9"],
            body.dark-theme button[type="button"][style*="background: #f1f5f9"] {
                background-color: #252b44 !important;
                color: #cbd5e1 !important;
                border: 1px solid #363d5e !important;
            }
            body.dark-theme .btn-secondary:hover,
            body.dark-theme .btn-light:hover,
            body.dark-theme .action-btn:hover,
            body.dark-theme .btn-print-label:hover,
            body.dark-theme button[type="button"][style*="background:#fff"]:hover,
            body.dark-theme button[type="button"][style*="background: #fff"]:hover,
            body.dark-theme button[type="button"][style*="background:#f1f5f9"]:hover,
            body.dark-theme button[type="button"][style*="background: #f1f5f9"]:hover {
                background-color: #31395b !important;
                color: #ffffff !important;
            }
            body.dark-theme .btn-view-order {
                background-color: rgba(37, 99, 235, 0.2) !important;
                color: #93b5f5 !important;
            }
            body.dark-theme .btn-view-order:hover {
                background-color: #2563eb !important;
                color: #ffffff !important;
            }

            /* Badges with Dark Glow / Contrast */
            body.dark-theme .status-badge.pending,
            body.dark-theme .cl-badge.badge-warning,
            body.dark-theme span[style*="background:#fff7ed"],
            body.dark-theme span[style*="background: #fff7ed"] {
                background-color: rgba(234, 88, 12, 0.22) !important;
                color: #fb923c !important;
                border: 1px solid rgba(234, 88, 12, 0.35) !important;
            }
            body.dark-theme .status-badge.processing,
            body.dark-theme .cl-badge.badge-info,
            body.dark-theme span[style*="background:#eff6ff"],
            body.dark-theme span[style*="background: #eff6ff"] {
                background-color: rgba(37, 99, 235, 0.22) !important;
                color: #93c5fd !important;
                border: 1px solid rgba(37, 99, 235, 0.35) !important;
            }
            body.dark-theme .status-badge.shipped,
            body.dark-theme .status-badge.delivered,
            body.dark-theme .status-badge.paid,
            body.dark-theme .cl-badge.badge-success,
            body.dark-theme span[style*="background:#ecfdf5"],
            body.dark-theme span[style*="background: #ecfdf5"],
            body.dark-theme span[style*="background:#f0fdf4"],
            body.dark-theme span[style*="background: #f0fdf4"] {
                background-color: rgba(22, 163, 74, 0.22) !important;
                color: #4ade80 !important;
                border: 1px solid rgba(22, 163, 74, 0.35) !important;
            }
            body.dark-theme .status-badge.cancelled,
            body.dark-theme .status-badge.failed,
            body.dark-theme .cl-badge.badge-danger,
            body.dark-theme span[style*="background:#fef2f2"],
            body.dark-theme span[style*="background: #fef2f2"] {
                background-color: rgba(239, 68, 68, 0.22) !important;
                color: #f87171 !important;
                border: 1px solid rgba(239, 68, 68, 0.35) !important;
            }

            /* Support Chat in Dark Theme */
            body.dark-theme .chat-page-layout {
                background-color: #121520 !important;
            }
            body.dark-theme .chat-panel-sidebar,
            body.dark-theme .chat-panel-header,
            body.dark-theme .chat-main-top,
            body.dark-theme .chat-main-footer {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
            }
            body.dark-theme .chat-item {
                color: #cbd5e1 !important;
            }
            body.dark-theme .chat-item:hover {
                background-color: #252b44 !important;
            }
            body.dark-theme .chat-item.active {
                background-color: #2d3452 !important;
                border-left-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .chat-item-name {
                color: #ffffff !important;
            }
            body.dark-theme .chat-item-avatar {
                background: linear-gradient(135deg, #252b44, #363d5e) !important;
                color: #f8fafc !important;
            }
            body.dark-theme .chat-main-top-left h4 {
                color: #ffffff !important;
            }
            body.dark-theme .chat-main-top-left p {
                color: #94a3b8 !important;
            }
            body.dark-theme .msg-row.from-user .msg-bubble {
                background-color: #252b44 !important;
                border-color: #363d5e !important;
                color: #f8fafc !important;
            }
            body.dark-theme .msg-row.from-bot .msg-bubble {
                background-color: #1e243a !important;
                border-color: #2c3350 !important;
                color: #94a3b8 !important;
            }

            /* Flatpickr Calendar in Dark Theme */
            body.dark-theme .flatpickr-calendar {
                background: #1c2033 !important;
                border: 1px solid #2d3452 !important;
                box-shadow: 0 16px 40px rgba(0, 0, 0, 0.6) !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-months {
                background: #161928 !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-months .flatpickr-month,
            body.dark-theme .flatpickr-calendar .flatpickr-current-month,
            body.dark-theme .flatpickr-calendar .flatpickr-current-month input.cur-year,
            body.dark-theme .flatpickr-calendar .flatpickr-current-month select.flatpickr-monthDropdown-months {
                color: #f8fafc !important;
                fill: #f8fafc !important;
            }
            body.dark-theme .flatpickr-calendar span.flatpickr-weekday {
                background: #161928 !important;
                color: #94a3b8 !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-day {
                color: #cbd5e1 !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-day:hover {
                background: #252b44 !important;
                border-color: #363d5e !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-day.selected,
            body.dark-theme .flatpickr-calendar .flatpickr-day.startRange,
            body.dark-theme .flatpickr-calendar .flatpickr-day.endRange {
                background: var(--admin-btn-color, #B37812) !important;
                border-color: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-day.inRange {
                background: rgba(179, 120, 18, 0.25) !important;
                border-color: transparent !important;
                color: #f8fafc !important;
            }
            body.dark-theme .flatpickr-calendar .flatpickr-day.prevMonthDay,
            body.dark-theme .flatpickr-calendar .flatpickr-day.nextMonthDay {
                color: #555d7e !important;
            }

            /* Toast Popups in Dark Theme */
            body.dark-theme .cl-popup-toast {
                background-color: #1c2033 !important;
                color: #f8fafc !important;
                box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6), 0 0 0 1px #2d3452 !important;
            }
            body.dark-theme .cl-popup-title {
                color: #ffffff !important;
            }
            body.dark-theme .cl-popup-desc {
                color: #cbd5e1 !important;
            }
            body.dark-theme .cl-popup-close {
                background-color: #252b44 !important;
                color: #a0a5c8 !important;
            }
            body.dark-theme .cl-popup-close:hover {
                background-color: #31395b !important;
                color: #ffffff !important;
            }

            /* Footer in Dark Theme */
            body.dark-theme .admin-footer {
                background-color: #161928 !important;
                border-top: 1px solid #23283e !important;
                box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.4) !important;
            }
            body.dark-theme .admin-footer p {
                color: #94a3b8 !important;
            }
            body.dark-theme .admin-footer a {
                color: var(--admin-btn-color, #B37812) !important;
            }

            /* ==========================================================================
               SPECIFIC PAGES DARK THEME EXTENSIONS
               ========================================================================== */

            /* 1. Reports & Analytics */
            body.dark-theme .report-filter-panel,
            body.dark-theme .report-table-card,
            body.dark-theme .summary-card {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25) !important;
            }
            body.dark-theme .form-group-cl label,
            body.dark-theme .summary-card .info p {
                color: #94a3b8 !important;
            }
            body.dark-theme .summary-card .info h4,
            body.dark-theme .table-header-title h3,
            body.dark-theme .page-header-content h2 {
                color: #f8fafc !important;
            }
            body.dark-theme .form-control-cl {
                background-color: #252b44 !important;
                border: 1.5px solid #363d5e !important;
                color: #f8fafc !important;
            }
            body.dark-theme .form-control-cl:focus {
                border-color: var(--admin-btn-color, #B37812) !important;
                background-color: #252b44 !important;
                box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.25) !important;
            }
            body.dark-theme .filter-presets {
                border-top-color: #282e48 !important;
            }
            body.dark-theme .preset-btn {
                background-color: #252b44 !important;
                border-color: #363d5e !important;
                color: #cbd5e1 !important;
            }
            body.dark-theme .preset-btn:hover {
                background-color: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
                border-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .btn-reset {
                background-color: #252b44 !important;
                border-color: #363d5e !important;
                color: #94a3b8 !important;
            }
            body.dark-theme .btn-reset:hover {
                background-color: #31395b !important;
                color: #ffffff !important;
            }
            body.dark-theme .summary-card.gold .icon-box {
                background: rgba(179, 120, 18, 0.22) !important;
                color: #f59e0b !important;
            }
            body.dark-theme .summary-card.green .icon-box {
                background: rgba(22, 163, 74, 0.22) !important;
                color: #4ade80 !important;
            }
            body.dark-theme .summary-card.blue .icon-box {
                background: rgba(37, 99, 235, 0.22) !important;
                color: #93c5fd !important;
            }
            body.dark-theme .summary-card.purple .icon-box {
                background: rgba(124, 58, 237, 0.22) !important;
                color: #c084fc !important;
            }
            body.dark-theme .summary-card.red .icon-box {
                background: rgba(239, 68, 68, 0.22) !important;
                color: #f87171 !important;
            }

            /* 2. Payment Methods */
            body.dark-theme .payment-card,
            body.dark-theme .gateway-panel {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25) !important;
            }
            body.dark-theme .payment-card:hover,
            body.dark-theme .gateway-panel:hover {
                border-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .payment-card-info h3,
            body.dark-theme .gateway-panel h3,
            body.dark-theme .section-title {
                color: #f8fafc !important;
            }
            body.dark-theme .payment-card-info p,
            body.dark-theme .gateway-panel .gateway-desc,
            body.dark-theme .form-help {
                color: #94a3b8 !important;
            }
            body.dark-theme .payment-card-icon.cod {
                background: rgba(234, 88, 12, 0.22) !important;
                color: #fb923c !important;
            }
            body.dark-theme .payment-card-icon.card {
                background: rgba(37, 99, 235, 0.22) !important;
                color: #93c5fd !important;
            }
            body.dark-theme .payment-status.enabled {
                background: rgba(22, 163, 74, 0.22) !important;
                color: #4ade80 !important;
            }
            body.dark-theme .payment-status.disabled {
                background: rgba(239, 68, 68, 0.22) !important;
                color: #f87171 !important;
            }
            body.dark-theme .toggle-slider {
                background-color: #363d5e !important;
            }
            body.dark-theme .toggle-switch input:checked + .toggle-slider {
                background-color: #16a34a !important;
            }
            body.dark-theme .callback-box {
                background-color: #161928 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
            }
            body.dark-theme .gateway-panel .form-group label {
                color: #94a3b8 !important;
            }

            /* 3. Ordering Process */
            body.dark-theme .ordering-card,
            body.dark-theme .shipping-rates-card {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25) !important;
            }
            body.dark-theme .ordering-card:hover {
                border-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .ordering-card-info h3,
            body.dark-theme .shipping-rates-card h3 {
                color: #f8fafc !important;
            }
            body.dark-theme .ordering-card-info p,
            body.dark-theme .shipping-rates-card .card-desc {
                color: #94a3b8 !important;
            }
            body.dark-theme .ordering-card-icon.order {
                background: rgba(37, 99, 235, 0.22) !important;
                color: #93c5fd !important;
            }
            body.dark-theme .ordering-card-icon.whatsapp {
                background: rgba(37, 211, 102, 0.22) !important;
                color: #4ade80 !important;
            }
            body.dark-theme .ordering-note {
                background-color: rgba(180, 83, 9, 0.2) !important;
                border-color: #b45309 !important;
                color: #fde047 !important;
            }
            body.dark-theme .shipping-rates-table {
                color: #cbd5e1 !important;
            }
            body.dark-theme .shipping-rates-table th {
                color: #94a3b8 !important;
                border-bottom: 1.5px solid #282e48 !important;
            }
            body.dark-theme .shipping-rates-table td {
                border-bottom: 1px solid #24293f !important;
            }
            body.dark-theme .shipping-rates-table input[type="text"],
            body.dark-theme .shipping-rates-table input[type="number"] {
                background-color: #252b44 !important;
                border: 1.5px solid #363d5e !important;
                color: #f8fafc !important;
            }

            /* 4. Invoice Template */
            body.dark-theme .preview-frame-wrap {
                background-color: #161928 !important;
                border-color: #282e48 !important;
            }
            body.dark-theme .preview-toolbar {
                background-color: #1c2033 !important;
                border-bottom: 1px solid #282e48 !important;
            }
            body.dark-theme .preview-toolbar h4 {
                color: #f8fafc !important;
            }
            body.dark-theme .preview-frame {
                background-color: #161928 !important;
            }
            body.dark-theme .btn-preview {
                background-color: #252b44 !important;
                color: var(--admin-btn-color, #B37812) !important;
                border: 1px solid #363d5e !important;
            }
            body.dark-theme .btn-preview:hover {
                background-color: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
            }
            body.dark-theme .toggle-row {
                border-bottom-color: #282e48 !important;
            }
            body.dark-theme .toggle-row span {
                color: #f8fafc !important;
            }
            body.dark-theme .slider {
                background-color: #363d5e !important;
            }
            body.dark-theme .switch input:checked + .slider {
                background-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .token-hint {
                color: #94a3b8 !important;
            }

            /* 5. Manage Admins */
            body.dark-theme .admin-card,
            body.dark-theme .add-admin-form {
                background-color: #1c2033 !important;
                border-color: #282e48 !important;
                color: #cbd5e1 !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25) !important;
            }
            body.dark-theme .admin-card:hover {
                border-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .admin-card-avatar {
                background: linear-gradient(135deg, #252b44, #363d5e) !important;
                color: #f8fafc !important;
            }
            body.dark-theme .admin-card-info h4,
            body.dark-theme .add-admin-form h3 {
                color: #f8fafc !important;
            }
            body.dark-theme .admin-card-info p {
                color: #94a3b8 !important;
            }
            body.dark-theme .admin-card-info .admin-date {
                color: #7982a9 !important;
            }
            body.dark-theme .btn-delete-admin {
                background-color: rgba(239, 68, 68, 0.2) !important;
                color: #f87171 !important;
                border: 1px solid rgba(239, 68, 68, 0.35) !important;
            }
            body.dark-theme .btn-delete-admin:hover {
                background-color: #dc2626 !important;
                color: #ffffff !important;
            }
            body.dark-theme .admin-you-badge {
                background: rgba(22, 163, 74, 0.22) !important;
                color: #4ade80 !important;
            }
            body.dark-theme .form-grid .form-group label {
                color: #94a3b8 !important;
            }
            body.dark-theme .form-grid .form-group input {
                background-color: #252b44 !important;
                border: 1.5px solid #363d5e !important;
                color: #f8fafc !important;
            }
            body.dark-theme .form-grid .form-group input:focus {
                border-color: var(--admin-btn-color, #B37812) !important;
            }
            body.dark-theme .btn-add-admin {
                background: var(--admin-btn-color, #B37812) !important;
                color: #ffffff !important;
            }
            body.dark-theme .btn-add-admin:hover {
                background: var(--admin-btn-hover, #96600A) !important;
            }
            </style>

            <script>
            // ---- Mobile Sidebar Toggle & Close Handlers ----
            window.toggleAdminSidebar = function(e) {
                if (e) {
                    if (typeof e.preventDefault === 'function') e.preventDefault();
                    if (typeof e.stopPropagation === 'function') e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                }
                var layout = document.querySelector('.admin-layout');
                if (layout) {
                    layout.classList.toggle('sidebar-collapsed');
                }
            };

            window.closeAdminSidebar = function(e) {
                if (e) {
                    if (typeof e.preventDefault === 'function') e.preventDefault();
                    if (typeof e.stopPropagation === 'function') e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                }
                var layout = document.querySelector('.admin-layout');
                if (layout) {
                    layout.classList.remove('sidebar-collapsed');
                }
            };

            // ---- Mobile Sidebar Close on Outside / Backdrop Click ----
            document.addEventListener('click', function(e) {
                var layout = document.querySelector('.admin-layout');
                var sidebar = document.getElementById('sidebar');
                if (layout && layout.classList.contains('sidebar-collapsed') && window.innerWidth <= 768) {
                    if (sidebar && !sidebar.contains(e.target) && !e.target.closest('#menuToggle') && !e.target.closest('#sidebarCloseBtn')) {
                        layout.classList.remove('sidebar-collapsed');
                    }
                }
            });

            // ---- Admin Theme (Button Color & Sidebar Color) Live Switchers ----
            window.setAdminButtonColor = function(color) {
                if (!color) return;
                document.documentElement.style.setProperty('--admin-btn-color', color);
                var el = document.getElementById('adminDynamicThemeStyles');
                var currentSidebar = localStorage.getItem('admin_sidebar_color') || '<?php echo htmlspecialchars($currentSidebarColor); ?>';
                if (el) {
                    el.innerHTML = ':root { --admin-btn-color: ' + color + ' !important; --admin-sidebar-bg: ' + currentSidebar + ' !important; }';
                }
                localStorage.setItem('admin_btn_color', color);
                var picker = document.getElementById('customBtnColorInput');
                if (picker && color.startsWith('#') && color.length === 7) picker.value = color;

                saveThemeSettingsToServer(color, null);
            };

            window.setAdminSidebarColor = function(color) {
                if (!color) return;
                document.documentElement.style.setProperty('--admin-sidebar-bg', color);
                var el = document.getElementById('adminDynamicThemeStyles');
                var currentBtn = localStorage.getItem('admin_btn_color') || '<?php echo htmlspecialchars($currentBtnColor); ?>';
                if (el) {
                    el.innerHTML = ':root { --admin-btn-color: ' + currentBtn + ' !important; --admin-sidebar-bg: ' + color + ' !important; }';
                }
                localStorage.setItem('admin_sidebar_color', color);
                var picker = document.getElementById('customSidebarColorInput');
                if (picker && color.startsWith('#') && color.length === 7) picker.value = color;

                saveThemeSettingsToServer(null, color);
            };

            window.resetAdminTheme = function(e) {
                if (e) {
                    e.stopPropagation();
                    e.preventDefault();
                }
                fetch('<?php echo BASE_URL; ?>controllers/AdminThemeController.php?action=reset_theme', {
                    method: 'POST'
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    localStorage.removeItem('admin_btn_color');
                    localStorage.removeItem('admin_sidebar_color');
                    var el = document.getElementById('adminDynamicThemeStyles');
                    if (el) {
                        el.innerHTML = ':root { --admin-btn-color: ' + data.button_color + ' !important; --admin-sidebar-bg: ' + data.sidebar_color + ' !important; }';
                    }
                    var btnPicker = document.getElementById('customBtnColorInput');
                    if (btnPicker) btnPicker.value = data.button_color;
                    showLiveToast('Dashboard colors reset to default', 'success');
                })
                .catch(function(err) {});
            };

            var saveThemeTimeout = null;
            function saveThemeSettingsToServer(btnColor, sidebarColor) {
                clearTimeout(saveThemeTimeout);
                saveThemeTimeout = setTimeout(function() {
                    var formData = new FormData();
                    if (btnColor) formData.append('button_color', btnColor);
                    if (sidebarColor) formData.append('sidebar_color', sidebarColor);

                    fetch('<?php echo BASE_URL; ?>controllers/AdminThemeController.php?action=save_theme', {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (res.success) {
                            var statusEl = document.getElementById('themeSaveStatus');
                            if (statusEl) {
                                statusEl.style.display = 'inline';
                                setTimeout(function() { statusEl.style.display = 'none'; }, 2500);
                            }
                        }
                    })
                    .catch(function(err) {});
                }, 200);
            }

            // ---- Dropdown Toggle ----
            function toggleDropdown(id, e) {
                e.stopPropagation();
                var dropdown = document.getElementById(id);
                var isOpen = dropdown.classList.contains('show');
                // Close all dropdowns first
                document.querySelectorAll('.topbar-dropdown').forEach(function(d) { d.classList.remove('show'); });
                if (!isOpen) dropdown.classList.add('show');
            }
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.topbar-dropdown-wrap')) {
                    document.querySelectorAll('.topbar-dropdown').forEach(function(d) { d.classList.remove('show'); });
                }
            });

            // ---- Notifications ----
            function loadNotifications() {
                fetch('<?php echo BASE_URL; ?>controllers/NotificationController.php?action=get_recent')
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var list = document.getElementById('notificationList');
                    if (data.notifications && data.notifications.length > 0) {
                        var html = '';
                        data.notifications.forEach(function(n) {
                            var iconClass = 'order';
                            if (n.type === 'whatsapp') iconClass = 'whatsapp';
                            else if (n.type === 'payment') iconClass = 'payment';
                            else if (n.type === 'cancelled') iconClass = 'cancelled';
                            
                            var icon = 'fa-shopping-bag';
                            if (n.type === 'whatsapp') icon = 'fa-whatsapp';
                            else if (n.type === 'payment') icon = 'fa-credit-card';
                            else if (n.type === 'cancelled') icon = 'fa-times-circle';

                            html += '<div class="notification-item" onclick="window.location.href=\'' + (n.url || '#') + '\'">';
                            html += '<div class="notif-icon ' + iconClass + '"><i class="fas ' + icon + '"></i></div>';
                            html += '<div class="notif-content">';
                            html += '<div class="notif-title">' + n.title + '</div>';
                            html += '<div class="notif-desc">' + n.message + '</div>';
                            html += '<div class="notif-time">' + n.time_ago + '</div>';
                            html += '</div></div>';
                        });
                        list.innerHTML = html;
                        // Show/hide dot
                        if (data.unread_count > 0) {
                            document.getElementById('notifDot').style.display = 'block';
                        } else {
                            document.getElementById('notifDot').style.display = 'none';
                        }
                    } else {
                        list.innerHTML = '<div class="notification-empty"><i class="fas fa-bell-slash"></i>No notifications yet</div>';
                        document.getElementById('notifDot').style.display = 'none';
                    }
                })
                .catch(function() {
                    document.getElementById('notificationList').innerHTML = '<div class="notification-empty"><i class="fas fa-bell-slash"></i>No notifications yet</div>';
                });
            }

            function markNotificationsRead() {
                fetch('<?php echo BASE_URL; ?>controllers/NotificationController.php?action=mark_read');
                document.getElementById('notifDot').style.display = 'none';
            }

            function clearAllNotifications(e) {
                e.preventDefault();
                fetch('<?php echo BASE_URL; ?>controllers/NotificationController.php?action=clear_all')
                .then(function() {
                    document.getElementById('notificationList').innerHTML = '<div class="notification-empty"><i class="fas fa-bell-slash"></i>No notifications yet</div>';
                    document.getElementById('notifDot').style.display = 'none';
                });
            }

            // Load notifications on page load
            loadNotifications();
            // Refresh every 30 seconds
            setInterval(loadNotifications, 30000);

            // ---- Dark Theme ----
            function syncDarkThemeUI(isDark) {
                var toggle = document.getElementById('darkThemeToggle');
                if (toggle) toggle.checked = isDark;

                var quickIcon = document.getElementById('themeQuickToggleIcon');
                var quickBtn = document.getElementById('themeQuickToggleBtn');
                if (quickIcon) {
                    if (isDark) {
                        quickIcon.className = 'fas fa-sun';
                        quickIcon.style.color = '#f59e0b';
                    } else {
                        quickIcon.className = 'fas fa-moon';
                        quickIcon.style.color = '';
                    }
                }
                if (quickBtn) {
                    quickBtn.title = isDark ? 'Switch to Light Theme' : 'Switch to Dark Theme';
                    quickBtn.setAttribute('aria-label', quickBtn.title);
                }
            }

            function toggleDarkTheme(enabled) {
                if (enabled) {
                    document.documentElement.classList.add('dark-theme');
                    document.body.classList.add('dark-theme');
                    localStorage.setItem('admin_dark_theme', '1');
                } else {
                    document.documentElement.classList.remove('dark-theme');
                    document.body.classList.remove('dark-theme');
                    localStorage.setItem('admin_dark_theme', '0');
                }
                syncDarkThemeUI(!!enabled);
            }

            window.toggleDarkThemeQuick = function(e) {
                if (e) {
                    if (typeof e.preventDefault === 'function') e.preventDefault();
                    if (typeof e.stopPropagation === 'function') e.stopPropagation();
                }
                var currentIsDark = document.documentElement.classList.contains('dark-theme') || document.body.classList.contains('dark-theme');
                toggleDarkTheme(!currentIsDark);
            };

            // Apply saved theme on load
            (function() {
                try {
                    var saved = localStorage.getItem('admin_dark_theme');
                    var isDark = (saved === '1');
                    if (isDark) {
                        document.documentElement.classList.add('dark-theme');
                        document.body.classList.add('dark-theme');
                    }
                    syncDarkThemeUI(isDark);
                } catch(e) {}
            })();

            // ---- Logout Confirmation ----
            function showAdminLogoutConfirm(e) {
                if (e) {
                    if (typeof e.preventDefault === 'function') e.preventDefault();
                    if (typeof e.stopPropagation === 'function') e.stopPropagation();
                }
                document.querySelectorAll('.topbar-dropdown').forEach(function(d) { d.classList.remove('show'); });
                document.getElementById('adminLogoutOverlay').classList.add('show');
            }
            function hideAdminLogoutConfirm() {
                document.getElementById('adminLogoutOverlay').classList.remove('show');
            }
            document.getElementById('adminLogoutOverlay').addEventListener('click', function(e) {
                if (e.target === this) hideAdminLogoutConfirm();
            });

            // ---- Admin Profile Overlay Handlers ----
            window.openAdminProfileOverlay = function(e) {
                if (e) {
                    if (typeof e.preventDefault === 'function') e.preventDefault();
                    if (typeof e.stopPropagation === 'function') e.stopPropagation();
                }
                document.querySelectorAll('.topbar-dropdown').forEach(function(d) { d.classList.remove('show'); });
                var overlay = document.getElementById('adminProfileOverlay');
                if (overlay) overlay.style.display = 'flex';

                // Fetch latest profile details
                fetch('<?php echo BASE_URL; ?>controllers/AdminProfileController.php?action=get')
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success && data.admin) {
                        var nameInput = document.getElementById('adminEditName');
                        var emailInput = document.getElementById('adminEditEmail');
                        if (nameInput) nameInput.value = data.admin.name || '';
                        if (emailInput) emailInput.value = data.admin.email || '';
                    }
                })
                .catch(function(err) {});
            };

            window.closeAdminProfileOverlay = function() {
                var overlay = document.getElementById('adminProfileOverlay');
                if (overlay) overlay.style.display = 'none';
                var feedback = document.getElementById('adminProfileFeedback');
                if (feedback) feedback.style.display = 'none';
                var curPass = document.getElementById('adminEditCurrentPassword');
                var newPass = document.getElementById('adminEditNewPassword');
                var confPass = document.getElementById('adminEditConfirmPassword');
                if (curPass) curPass.value = '';
                if (newPass) newPass.value = '';
                if (confPass) confPass.value = '';
                var strEl = document.getElementById('passwordStrengthText');
                var matchEl = document.getElementById('passwordMatchText');
                if (strEl) strEl.style.display = 'none';
                if (matchEl) matchEl.style.display = 'none';
            };

            document.getElementById('adminProfileOverlay').addEventListener('click', function(e) {
                if (e.target === this) closeAdminProfileOverlay();
            });

            window.togglePasswordVisibility = function(inputId, btn) {
                var input = document.getElementById(inputId);
                if (!input) return;
                var icon = btn.querySelector('i');
                if (input.type === 'password') {
                    input.type = 'text';
                    if (icon) { icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
                } else {
                    input.type = 'password';
                    if (icon) { icon.classList.remove('fa-eye-slash'); icon.classList.add('fa-eye'); }
                }
            };

            window.checkAdminPasswordStrength = function() {
                var newPass = document.getElementById('adminEditNewPassword').value;
                var confirmPass = document.getElementById('adminEditConfirmPassword').value;
                var strengthEl = document.getElementById('passwordStrengthText');
                var matchEl = document.getElementById('passwordMatchText');

                if (newPass.length > 0) {
                    strengthEl.style.display = 'block';
                    if (newPass.length < 6) {
                        strengthEl.style.color = '#dc2626';
                        strengthEl.innerText = 'Password must be at least 6 characters.';
                    } else {
                        strengthEl.style.color = '#16a34a';
                        strengthEl.innerText = 'Password length looks good ✓';
                    }
                } else {
                    strengthEl.style.display = 'none';
                }

                if (confirmPass.length > 0) {
                    matchEl.style.display = 'block';
                    if (newPass === confirmPass) {
                        matchEl.style.color = '#16a34a';
                        matchEl.innerText = 'Passwords match ✓';
                    } else {
                        matchEl.style.color = '#dc2626';
                        matchEl.innerText = 'Passwords do not match.';
                    }
                } else {
                    matchEl.style.display = 'none';
                }
            };

            window.handleAdminProfileSubmit = function(e) {
                e.preventDefault();
                var form = document.getElementById('adminProfileEditForm');
                var btn = document.getElementById('adminProfileSubmitBtn');
                var feedback = document.getElementById('adminProfileFeedback');
                var formData = new FormData(form);
                formData.append('action', 'update');

                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

                fetch('<?php echo BASE_URL; ?>controllers/AdminProfileController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check"></i> Save Profile Changes';
                    feedback.style.display = 'block';
                    if (res.success) {
                        feedback.style.background = '#f0fdf4';
                        feedback.style.border = '1px solid #bbf7d0';
                        feedback.style.color = '#166534';
                        feedback.innerText = res.message;
                        if (res.user_name) {
                            var topbarName = document.getElementById('topbarAdminName');
                            if (topbarName) topbarName.innerText = res.user_name;
                            var dropName = document.getElementById('dropdownAdminName');
                            if (dropName) dropName.innerText = res.user_name;
                        }
                        if (res.user_email) {
                            var dropEmail = document.getElementById('dropdownAdminEmail');
                            if (dropEmail) dropEmail.innerText = res.user_email;
                        }
                        var curPass = document.getElementById('adminEditCurrentPassword');
                        var newPass = document.getElementById('adminEditNewPassword');
                        var confPass = document.getElementById('adminEditConfirmPassword');
                        if (curPass) curPass.value = '';
                        if (newPass) newPass.value = '';
                        if (confPass) confPass.value = '';
                        setTimeout(function() {
                            closeAdminProfileOverlay();
                        }, 1200);
                    } else {
                        feedback.style.background = '#fef2f2';
                        feedback.style.border = '1px solid #fecaca';
                        feedback.style.color = '#991b1b';
                        feedback.innerText = res.message || 'Failed to update profile.';
                    }
                })
                .catch(function(err) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check"></i> Save Profile Changes';
                    feedback.style.display = 'block';
                    feedback.style.background = '#fef2f2';
                    feedback.style.border = '1px solid #fecaca';
                    feedback.style.color = '#991b1b';
                    feedback.innerText = 'Network error. Please try again.';
                });
            };

            // ---- Admin Search ----
            var adminPages = [
                { name: 'Dashboard', icon: 'fa-th-large', url: '<?php echo BASE_URL; ?>admin/index.php', category: 'Main' },
                { name: 'Products', icon: 'fa-box', url: '<?php echo BASE_URL; ?>admin/products.php', category: 'Manage' },
                { name: 'Add Product', icon: 'fa-plus-circle', url: '<?php echo BASE_URL; ?>admin/add-product.php', category: 'Manage' },
                { name: 'Categories', icon: 'fa-layer-group', url: '<?php echo BASE_URL; ?>admin/categories.php', category: 'Manage' },
                { name: 'Orders', icon: 'fa-shopping-bag', url: '<?php echo BASE_URL; ?>admin/orders.php', category: 'Manage' },
                { name: 'WhatsApp Orders', icon: 'fa-whatsapp', url: '<?php echo BASE_URL; ?>admin/whatsapp-orders.php', category: 'Manage' },
                { name: 'Customers', icon: 'fa-users', url: '<?php echo BASE_URL; ?>admin/customers.php', category: 'Manage' },
                { name: 'Reviews', icon: 'fa-star', url: '<?php echo BASE_URL; ?>admin/reviews.php', category: 'Manage' },
                { name: 'Coupons', icon: 'fa-ticket-alt', url: '<?php echo BASE_URL; ?>admin/coupons.php', category: 'Manage' },
                { name: 'Chat Support', icon: 'fa-headset', url: '<?php echo BASE_URL; ?>admin/chats.php', category: 'Manage' },
                { name: 'Banners', icon: 'fa-images', url: '<?php echo BASE_URL; ?>admin/banners.php', category: 'Content' },
                { name: 'Testimonials', icon: 'fa-quote-left', url: '<?php echo BASE_URL; ?>admin/testimonials.php', category: 'Content' },
                { name: 'Subscribers', icon: 'fa-envelope-open-text', url: '<?php echo BASE_URL; ?>admin/subscribers.php', category: 'Content' },
                { name: 'Site Settings', icon: 'fa-cog', url: '<?php echo BASE_URL; ?>admin/site-settings.php', category: 'Settings' },
                { name: 'Payment Methods', icon: 'fa-credit-card', url: '<?php echo BASE_URL; ?>admin/payment-methods.php', category: 'Settings' },
                { name: 'Shipping & Courier API', icon: 'fa-plane', url: '<?php echo BASE_URL; ?>admin/shipping-settings.php', category: 'Settings' },
                { name: 'Courier / Postal Providers', icon: 'fa-truck', url: '<?php echo BASE_URL; ?>admin/courier-providers.php', category: 'Settings' },
                { name: 'Ordering Process', icon: 'fa-clipboard-list', url: '<?php echo BASE_URL; ?>admin/ordering-process.php', category: 'Settings' },
                { name: 'Manage Admins', icon: 'fa-user-shield', url: '<?php echo BASE_URL; ?>admin/admins.php', category: 'Settings' }
            ];
            var searchHighlightIndex = -1;

            function handleAdminSearch(query) {
                var results = document.getElementById('adminSearchResults');
                searchHighlightIndex = -1;
                if (query.length < 1) {
                    results.classList.remove('show');
                    results.innerHTML = '';
                    return;
                }
                var q = query.toLowerCase();
                var matches = adminPages.filter(function(p) {
                    return p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q);
                });
                if (matches.length > 0) {
                    var html = '';
                    matches.forEach(function(m, i) {
                        html += '<a href="' + m.url + '" class="admin-search-item" data-index="' + i + '">';
                        html += '<i class="fas ' + m.icon + '"></i>';
                        html += '<span>' + m.name + '</span>';
                        html += '<small>' + m.category + '</small>';
                        html += '</a>';
                    });
                    results.innerHTML = html;
                    results.classList.add('show');
                } else {
                    results.innerHTML = '<div class="admin-search-empty">No results found</div>';
                    results.classList.add('show');
                }
            }

            function handleAdminSearchKey(e) {
                var results = document.getElementById('adminSearchResults');
                var items = results.querySelectorAll('.admin-search-item');
                if (!items.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    searchHighlightIndex = Math.min(searchHighlightIndex + 1, items.length - 1);
                    items.forEach(function(el) { el.classList.remove('highlighted'); });
                    items[searchHighlightIndex].classList.add('highlighted');
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    searchHighlightIndex = Math.max(searchHighlightIndex - 1, 0);
                    items.forEach(function(el) { el.classList.remove('highlighted'); });
                    items[searchHighlightIndex].classList.add('highlighted');
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (searchHighlightIndex >= 0 && items[searchHighlightIndex]) {
                        window.location.href = items[searchHighlightIndex].href;
                    } else if (items.length > 0) {
                        window.location.href = items[0].href;
                    }
                } else if (e.key === 'Escape') {
                    results.classList.remove('show');
                    document.getElementById('adminSearchInput').blur();
                }
            }

            // Close search on click outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.search-box')) {
                    document.getElementById('adminSearchResults').classList.remove('show');
                }
            });
            </script>

<!-- Auto-Refresh Polling for New Orders -->
<script>
(function() {
    var pollInterval = 15000; // 15 seconds
    var knownOrderCount = null;

    function checkForNewOrders() {
        fetch('<?php echo BASE_URL; ?>controllers/AdminPollController.php?action=check_new_orders&since=' + encodeURIComponent(new Date().toISOString()))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (knownOrderCount === null) {
                // First load - just store the count, don't notify
                knownOrderCount = data.total_orders;
            } else if (data.total_orders > knownOrderCount) {
                var newCount = data.total_orders - knownOrderCount;
                showAdminNotification('New Order Received! (' + newCount + ' new)', 'success');
                playNotificationSound();
                updateDashboardStats(data);
                knownOrderCount = data.total_orders;
            }
        })
        .catch(function() {});
    }

    function showAdminNotification(message, type) {
        if (window.AdminPopup) {
            return window.AdminPopup.show(message, type);
        }
    }

    function playNotificationSound() {
        try {
            var audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdH2JkZmPfG1jaXOAi5OXko2DfH2Ah4yQkZCMiIWEhYiLjo+PjYuJh4aGh4mLjI2NjIuKiYiIiImKi4yMjIuLioqJiYmKioqLi4uLi4qKiomKiomKiouLi4qLioqKi4qKi4uKi4uLiouKi4qKi4uLi4uLi4uKi4qLioqLi4uLi4uLi4uLi4qKi4uKi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4s=');
            audio.volume = 0.3;
            audio.play();
        } catch(e) {}
    }

    function updateDashboardStats(data) {
        var statElements = document.querySelectorAll('.stat-value');
        if (statElements.length > 0) {
            statElements.forEach(function(el) {
                var label = el.closest('.stat-card');
                if (label) {
                    var labelText = label.querySelector('.stat-label');
                    if (labelText) {
                        if (labelText.textContent.toLowerCase().includes('order')) {
                            el.textContent = data.total_orders;
                        }
                        if (labelText.textContent.toLowerCase().includes('revenue')) {
                            el.textContent = 'LKR ' + Number(data.total_revenue).toLocaleString();
                        }
                        if (labelText.textContent.toLowerCase().includes('pending')) {
                            el.textContent = data.pending_orders;
                        }
                    }
                }
            });
        }
        
        // If on orders page or products page, reload after a short delay
        var ordersTable = document.getElementById('ordersTable');
        var productsTable = document.getElementById('productsTable');
        if (ordersTable || productsTable) {
            setTimeout(function() { location.reload(); }, 2000);
        }
    }

    // Start polling after page loads
    setTimeout(function() {
        checkForNewOrders(); // Initial check - just stores count
        setInterval(checkForNewOrders, pollInterval);
    }, 3000);
})();

// ==========================================
// Universal Admin Popup Notifications System
// ==========================================
window.AdminPopup = (function() {
    var container = null;
    var activePopups = new Set();
    var lastShownText = '';
    var lastShownTime = 0;

    function getContainer() {
        if (!container || !document.body.contains(container)) {
            container = document.getElementById('clAdminPopupContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'clAdminPopupContainer';
                container.className = 'cl-popup-container';
                document.body.appendChild(container);
            }
        }
        return container;
    }

    function show(message, type, title, duration) {
        if (!message) return;

        // Clean message string for comparison
        var cleanMsg = String(message).trim();
        var now = Date.now();

        // Prevent duplicate popup if same message was shown within the last 2.5 seconds or currently active
        if ((lastShownText === cleanMsg && (now - lastShownTime) < 2500) || activePopups.has(cleanMsg)) {
            return;
        }

        lastShownText = cleanMsg;
        lastShownTime = now;
        activePopups.add(cleanMsg);

        type = type ? String(type).toLowerCase() : 'success';
        if (type === 'danger') type = 'error';
        if (!['success', 'error', 'warning', 'info'].includes(type)) {
            type = 'info';
        }

        if (!title) {
            if (type === 'success') title = 'Success';
            else if (type === 'error') title = 'Action Notice';
            else if (type === 'warning') title = 'Warning';
            else title = 'Information';
        }

        duration = duration || (type === 'error' ? 6500 : 4500);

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
                    '<div class="cl-popup-message">' + cleanMsg + '</div>' +
                '</div>' +
            '</div>' +
            '<div class="cl-popup-progress-track">' +
                '<div class="cl-popup-progress-fill" style="transform: scaleX(1); transition-duration: ' + duration + 'ms;"></div>' +
            '</div>';

        c.appendChild(toast);

        // Play gentle audio tone
        try {
            var audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdH2JkZmPfG1jaXOAi5OXko2DfH2Ah4yQkZCMiIWEhYiLjo+PjYuJh4aGh4mLjI2NjIuKiYiIiImKi4yMjIuLioqJiYmKioqLi4uLi4qKiomKiomKiouLi4qLioqKi4qKi4uKi4uLiouKi4qKi4uLi4uLi4uKi4qLioqLi4uLi4uLi4uLi4qKi4uKi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4s=');
            audio.volume = 0.2;
            audio.play();
        } catch(e) {}

        requestAnimationFrame(function() {
            toast.classList.add('show');
            var fill = toast.querySelector('.cl-popup-progress-fill');
            if (fill) {
                requestAnimationFrame(function() {
                    fill.style.transform = 'scaleX(0)';
                });
            }
        });

        var timer = null;

        function startTimer() {
            timer = setTimeout(dismiss, duration);
        }

        function dismiss() {
            if (toast.dataset.dismissed) return;
            toast.dataset.dismissed = 'true';
            activePopups.delete(cleanMsg);
            toast.classList.remove('show');
            toast.classList.add('hide');
            setTimeout(function() {
                toast.remove();
            }, 360);
        }

        startTimer();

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
            startTimer();
        });

        return { dismiss: dismiss };
    }

    return {
        show: show,
        success: function(msg, title, duration) { return show(msg, 'success', title || 'Success', duration); },
        error: function(msg, title, duration) { return show(msg, 'error', title || 'Action Notice', duration); },
        warning: function(msg, title, duration) { return show(msg, 'warning', title || 'Warning', duration); },
        info: function(msg, title, duration) { return show(msg, 'info', title || 'Information', duration); }
    };
})();

window.adminPopup = window.AdminPopup;
window.showAdminNotification = function(msg, type) {
    return window.AdminPopup.show(msg, type);
};

// Global deduplication registry
window.__clShownPopups = window.__clShownPopups || {};

// Auto show on page load if PHP passed a message
<?php if (!empty($adminPopupMsg)): ?>
document.addEventListener('DOMContentLoaded', function() {
    var initialMsg = <?php echo json_encode(trim($adminPopupMsg)); ?>;
    var initialType = <?php echo json_encode($adminPopupType); ?>;
    if (initialMsg) {
        window.__clShownPopups[initialMsg] = true;
        setTimeout(function() {
            window.AdminPopup.show(initialMsg, initialType);
        }, 150);
    }
});
<?php endif; ?>

// Auto-scan for genuine static inline alert banners and convert them to popups (only if not already shown)
document.addEventListener('DOMContentLoaded', function() {
    var inlineAlerts = document.querySelectorAll('.admin-flash-toast, .admin-alert-banner, div.alert:not(.status-badge):not(.cl-badge):not(.badge)');
    inlineAlerts.forEach(function(el) {
        // Strictly ignore non-alert elements like buttons, links, badges, status pills, tables, stat cards, etc.
        if (
            el.tagName === 'A' || 
            el.tagName === 'BUTTON' || 
            el.tagName === 'SPAN' || 
            el.closest('a') || 
            el.closest('button') || 
            el.closest('table') || 
            el.closest('.kpi-card') || 
            el.closest('.stat-card') || 
            el.closest('.stats-grid') || 
            el.closest('.order-stats') || 
            el.closest('.status-badge') || 
            el.closest('.cl-badge') || 
            el.closest('[class*="badge"]') || 
            el.closest('[class*="pill"]') || 
            el.closest('.feature-auth-overlay') || 
            el.closest('.modal')
        ) {
            return;
        }

        // Hide legacy inline container
        el.style.display = 'none';

        var text = el.textContent.trim();
        var isMsg = false;
        var type = 'info';
        
        if (el.classList.contains('alert-success') || el.classList.contains('success')) {
            isMsg = true;
            type = 'success';
        } else if (el.classList.contains('alert-danger') || el.classList.contains('alert-error') || el.classList.contains('error')) {
            isMsg = true;
            type = 'error';
        } else if (el.classList.contains('alert-warning') || el.classList.contains('warning')) {
            isMsg = true;
            type = 'warning';
        } else if (el.classList.contains('alert-info') || el.classList.contains('alert')) {
            isMsg = true;
            type = 'info';
        }

        if (isMsg && text && text.length > 0 && text.length < 300) {
            // Only trigger popup if not already triggered by PHP or prior scanner
            if (!window.__clShownPopups[text]) {
                window.__clShownPopups[text] = true;
                window.AdminPopup.show(text, type);
            }
        }
    });

    // Intercept native alert() calls in admin
    var origAlert = window.alert;
    window.alert = function(msg) {
        if (typeof msg === 'string' && msg.length > 0) {
            var lower = msg.toLowerCase();
            var t = (lower.includes('error') || lower.includes('fail') || lower.includes('invalid') || lower.includes('required') || lower.includes('not')) ? 'error' : 'success';
            window.AdminPopup.show(msg, t);
        } else {
            origAlert(msg);
        }
    };
});
</script>
