<?php
/**
 * Administrator & User Management (SRS 15.2, 15.3 & Two-Factor Authentication)
 * Handles Admin Users, 7 SRS Roles, Configurable Permissions Matrix, and 2FA Security
 */

$currentPage = 'admins';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/AdminDAL.php';
require_once __DIR__ . '/../helpers/admin_auth.php';

// Verify admin login and require admins_manage permission
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}
admin_require_permission('admins_manage');

$adminDAL = new AdminDAL();
$adminName = $_SESSION['user_name'] ?? 'Admin';
$currentAdminEmail = $_SESSION['user_email'] ?? '';
$currentAdminId = (int)($_SESSION['user_id'] ?? 0);

$flash = admin_flash_consume();
$message = $flash['message'];
$messageType = $flash['type'];
$error = $messageType === 'error' ? $message : '';

// 7 SRS Roles & All Permissions
$allRoles = admin_get_all_roles();
$allPermissions = admin_get_all_permissions();

// Active tab ('users', 'permissions', 'twofa')
$activeTab = $_GET['tab'] ?? 'users';
if (!in_array($activeTab, ['users', 'permissions', 'twofa'], true)) {
    $activeTab = 'users';
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add New Administrator (SRS 15.2)
    if ($action === 'add_admin') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = trim($_POST['role'] ?? 'super_admin');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $twoFactor = isset($_POST['two_factor_enabled']) ? 1 : 0;

        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Name, email, and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif (!isset($allRoles[$role])) {
            $error = 'Invalid admin role selected.';
        } elseif ($adminDAL->findByEmail($email)) {
            $error = 'An administrator with this email address already exists.';
        } else {
            $adminDAL->create($name, $email, $password, $role, $isActive, $twoFactor);
            $message = "Administrator {$name} created successfully with {$allRoles[$role]['label']} role.";
            $messageType = 'success';
        }
    }

    // 2. Edit Administrator (SRS 15.2)
    elseif ($action === 'edit_admin') {
        $editId = (int)($_POST['admin_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'super_admin');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $twoFactor = isset($_POST['two_factor_enabled']) ? 1 : 0;

        $targetAdmin = $adminDAL->getById($editId);
        if (!$targetAdmin) {
            $error = 'Administrator not found.';
        } elseif (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!isset($allRoles[$role])) {
            $error = 'Invalid admin role selected.';
        } else {
            // Check email uniqueness if changed
            $existing = $adminDAL->findByEmail($email);
            if ($existing && (int)$existing['id'] !== $editId) {
                $error = 'Another administrator is already using this email.';
            } else {
                // Safeguard: Cannot deactivate yourself
                if ($editId === $currentAdminId && $isActive === 0) {
                    $error = 'You cannot deactivate your own logged-in administrator account.';
                } else {
                    $adminDAL->update($editId, $name, $email, $role, $isActive, $twoFactor);
                    $message = "Administrator {$name} updated successfully.";
                    $messageType = 'success';
                }
            }
        }
    }

    // 3. Toggle Account Status (Activate/Deactivate) (SRS 15.2)
    elseif ($action === 'toggle_status') {
        $toggleId = (int)($_POST['admin_id'] ?? 0);
        $newStatus = (int)($_POST['status'] ?? 0);

        if ($toggleId === $currentAdminId) {
            $error = 'You cannot deactivate your own account while logged in.';
        } else {
            $adminDAL->updateStatus($toggleId, $newStatus);
            $statusText = $newStatus === 1 ? 'activated' : 'deactivated';
            $message = "Administrator account has been {$statusText}.";
            $messageType = 'success';
        }
    }

    // 4. Reset Administrator Password (SRS 15.2)
    elseif ($action === 'reset_password') {
        $resetId = (int)($_POST['admin_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';

        if (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            $adminDAL->updatePassword($resetId, $newPassword);
            $message = 'Administrator password has been reset successfully.';
            $messageType = 'success';
        }
    }

    // 5. Delete Administrator (SRS 15.2)
    elseif ($action === 'delete_admin') {
        $deleteId = (int)($_POST['admin_id'] ?? 0);
        if ($deleteId === $currentAdminId) {
            $error = 'You cannot delete your own account.';
        } elseif ($adminDAL->getCount() <= 1) {
            $error = 'Cannot delete the only remaining administrator account.';
        } else {
            $adminDAL->delete($deleteId);
            $message = 'Administrator removed successfully.';
            $messageType = 'success';
        }
    }

    // 6. Save Role Permissions Configuration (SRS 15.3)
    elseif ($action === 'save_permissions') {
        $roleKey = trim($_POST['role_key'] ?? '');
        $submittedPerms = $_POST['perms'] ?? [];
        if (!is_array($submittedPerms)) {
            $submittedPerms = [];
        }

        if ($roleKey === 'super_admin') {
            $message = 'Super Admin inherently maintains full access to all permissions.';
            $messageType = 'info';
        } elseif (isset($allRoles[$roleKey])) {
            admin_save_role_permissions($roleKey, $submittedPerms);
            $message = "Configurable permissions for {$allRoles[$roleKey]['label']} have been updated.";
            $messageType = 'success';
        } else {
            $error = 'Invalid role specified.';
        }
        $activeTab = 'permissions';
    }

    // 7. Toggle Global 2FA Requirement
    elseif ($action === 'save_2fa_policy') {
        $global2fa = isset($_POST['require_admin_2fa_global']) ? 1 : 0;
        $adminDAL->setGlobal2FAEnabled((bool)$global2fa);
        $message = 'Global Two-Factor Authentication policy updated.';
        $messageType = 'success';
        $activeTab = 'twofa';
    }

    // 8. Test 2FA Email Dispatch
    elseif ($action === 'test_2fa_email') {
        $testEmail = trim($_POST['test_email'] ?? $currentAdminEmail);
        if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address for 2FA test.';
        } else {
            $testCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $sent = admin_send_2fa_email($testEmail, $adminName, $testCode);
            if ($sent) {
                $message = "Test 2FA security code [{$testCode}] successfully sent to {$testEmail} via configured SMTP server!";
                $messageType = 'success';
            } else {
                $error = "Failed to send 2FA test email to {$testEmail}. Please verify your SMTP settings in Site Settings or config/mail.php.";
            }
        }
        $activeTab = 'twofa';
    }

    admin_redirect_after_post(
        'admin/admins.php?tab=' . urlencode($activeTab),
        $error !== '' ? 'error' : ($messageType ?: 'success'),
        $error !== '' ? $error : ($message ?: 'Done.')
    );
}

// Fetch admin accounts
$admins = $adminDAL->getAll();
$totalAdmins = count($admins);
$activeAdminsCount = 0;
$twoFactorCount = 0;
foreach ($admins as $a) {
    if (!empty($a['is_active'])) {
        $activeAdminsCount++;
    }
    if (!empty($a['two_factor_enabled'])) {
        $twoFactorCount++;
    }
}
$isGlobal2FA = $adminDAL->isGlobal2FAEnabled();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin &amp; User Management - <?php echo ADMIN_BRAND; ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-pill.active { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
        .status-pill.inactive { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
        .twofa-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .twofa-pill.on { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
        .twofa-pill.off { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }

        /* Tabs */
        .admin-nav-tabs {
            display: flex;
            gap: 10px;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 24px;
            padding-bottom: 0;
        }
        .admin-tab-btn {
            padding: 12px 20px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-family: 'Poppins', sans-serif;
            font-size: 13.5px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: -2px;
            transition: all 0.2s;
            text-decoration: none;
        }
        .admin-tab-btn:hover { color: #0d1137; }
        .admin-tab-btn.active {
            color: #B37812;
            border-bottom-color: #B37812;
        }

        /* Stats Cards */
        .stats-grid-top {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-mini-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .stat-mini-info h4 { font-size: 22px; font-weight: 700; color: #0d1137; margin-bottom: 2px; }
        .stat-mini-info p { font-size: 12px; color: #64748b; font-weight: 500; margin: 0; }
        .stat-mini-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        /* Admins Table */
        .admin-table-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            margin-bottom: 24px;
        }
        .table-responsive { width: 100%; overflow-x: auto; }
        .admin-users-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }
        .admin-users-table th {
            background: #f8fafc;
            padding: 14px 18px;
            color: #475569;
            font-weight: 600;
            font-size: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .admin-users-table td {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .admin-users-table tr:hover { background: #fafbfc; }

        .btn-action-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #475569;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            transition: all 0.15s;
        }
        .btn-action-icon:hover {
            background: #f1f5f9;
            color: #0d1137;
        }
        .btn-action-icon.danger:hover {
            background: #fef2f2;
            border-color: #fecaca;
            color: #ef4444;
        }

        /* Modal Overlay */
        .custom-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(4px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .custom-modal-card {
            background: #fff;
            border-radius: 16px;
            max-width: 540px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
            font-family: 'Poppins', sans-serif;
        }

        /* Permissions Matrix */
        .perms-role-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 20px;
        }
        .perms-role-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .perms-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 18px;
        }
        .perm-check-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            font-size: 12px;
            transition: all 0.15s;
        }
        .perm-check-item:hover {
            background: #f1f5f9;
        }
        .perm-check-item input[type="checkbox"] {
            margin-top: 2px;
            accent-color: #B37812;
            cursor: pointer;
        }

        /* Form elements */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 6px; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #B37812;
        }

        @media (max-width: 992px) {
            .stats-grid-top { grid-template-columns: 1fr 1fr; }
            .perms-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 600px) {
            .stats-grid-top { grid-template-columns: 1fr; }
            .perms-grid { grid-template-columns: 1fr; }
        }

        /* Dark Theme Support */
        body.dark-theme .stat-mini-card,
        body.dark-theme .admin-table-card,
        body.dark-theme .perms-role-card,
        body.dark-theme .custom-modal-card {
            background: #1c2033 !important;
            border-color: #282e48 !important;
            color: #cbd5e1 !important;
        }
        body.dark-theme .admin-users-table th { background: #252b44 !important; color: #94a3b8 !important; border-color: #282e48 !important; }
        body.dark-theme .admin-users-table td { border-color: #282e48 !important; color: #e2e8f0 !important; }
        body.dark-theme .admin-users-table tr:hover { background: #252b44 !important; }
        body.dark-theme .stat-mini-info h4 { color: #f8fafc !important; }
        body.dark-theme .admin-tab-btn { color: #94a3b8 !important; }
        body.dark-theme .admin-tab-btn.active { color: #B37812 !important; border-bottom-color: #B37812 !important; }
        body.dark-theme .form-group input, body.dark-theme .form-group select { background: #252b44 !important; border-color: #363d5e !important; color: #fff !important; }
        body.dark-theme .perm-check-item { background: #252b44 !important; border-color: #363d5e !important; color: #cbd5e1 !important; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <!-- Page Header -->
                <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px;">
                    <div>
                        <h1 class="page-title">Admin &amp; User Management</h1>
                        <p class="page-subtitle">Configure 15.2 Administrators, 15.3 Roles, Permissions Matrix &amp; Two-Factor Authentication</p>
                    </div>
                    <?php if ($activeTab === 'users'): ?>
                    <button type="button" onclick="openAddAdminModal()" class="btn-primary" style="background:#B37812; color:#fff; border:none; padding:10px 18px; border-radius:10px; font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                        <i class="fas fa-user-plus"></i> Add Administrator
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Toast Notifications -->
                <?php if ($message): ?>
                <div class="admin-toast success" style="margin-bottom:20px;">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="admin-toast error" style="margin-bottom:20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <!-- Metrics Top Grid -->
                <div class="stats-grid-top">
                    <div class="stat-mini-card">
                        <div class="stat-mini-info">
                            <h4><?php echo $totalAdmins; ?></h4>
                            <p>Total Administrators</p>
                        </div>
                        <div class="stat-mini-icon" style="background:#eff6ff; color:#2563eb;">
                            <i class="fas fa-user-shield"></i>
                        </div>
                    </div>
                    <div class="stat-mini-card">
                        <div class="stat-mini-info">
                            <h4><?php echo $activeAdminsCount; ?></h4>
                            <p>Active Accounts</p>
                        </div>
                        <div class="stat-mini-icon" style="background:#ecfdf5; color:#059669;">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="stat-mini-card">
                        <div class="stat-mini-info">
                            <h4><?php echo $twoFactorCount; ?> / <?php echo $totalAdmins; ?></h4>
                            <p>2FA Enabled Users</p>
                        </div>
                        <div class="stat-mini-icon" style="background:#fef3c7; color:#d97706;">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                    </div>
                    <div class="stat-mini-card">
                        <div class="stat-mini-info">
                            <h4><?php echo count($allRoles); ?> Roles</h4>
                            <p>SRS 15.3 Admin Roles</p>
                        </div>
                        <div class="stat-mini-icon" style="background:#f3e8ff; color:#7c3aed;">
                            <i class="fas fa-crown"></i>
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="admin-nav-tabs">
                    <a href="?tab=users" class="admin-tab-btn <?php echo $activeTab === 'users' ? 'active' : ''; ?>">
                        <i class="fas fa-users-cog"></i> 15.2 User Management
                    </a>
                    <a href="?tab=permissions" class="admin-tab-btn <?php echo $activeTab === 'permissions' ? 'active' : ''; ?>">
                        <i class="fas fa-key"></i> 15.3 Roles &amp; Configurable Permissions
                    </a>
                    <a href="?tab=twofa" class="admin-tab-btn <?php echo $activeTab === 'twofa' ? 'active' : ''; ?>">
                        <i class="fas fa-shield-alt"></i> Two-Factor Authentication (2FA)
                    </a>
                </div>

                <!-- ==================== TAB 1: USER MANAGEMENT (SRS 15.2) ==================== -->
                <?php if ($activeTab === 'users'): ?>
                <div class="admin-table-card">
                    <div class="table-responsive">
                        <table class="admin-users-table">
                            <thead>
                                <tr>
                                    <th>Administrator</th>
                                    <th>Assigned Role (SRS 15.3)</th>
                                    <th>Status (15.2)</th>
                                    <th>Two-Factor (2FA)</th>
                                    <th>Created Date</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admins as $admin): ?>
                                <?php
                                $roleKey = $admin['role'] ?? 'super_admin';
                                $roleMeta = admin_get_role_info($roleKey);
                                $isActive = !empty($admin['is_active']);
                                $has2fa = !empty($admin['two_factor_enabled']);
                                $isYou = ($admin['id'] == $currentAdminId) || ($admin['email'] === $currentAdminEmail);
                                ?>
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:12px;">
                                            <div style="width:38px; height:38px; border-radius:10px; background:<?php echo $roleMeta['bg']; ?>; color:<?php echo $roleMeta['color']; ?>; border:1px solid <?php echo $roleMeta['border']; ?>; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px;">
                                                <?php echo strtoupper(substr($admin['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600; color:#0d1137; display:flex; align-items:center; gap:6px;">
                                                    <?php echo htmlspecialchars($admin['name']); ?>
                                                    <?php if ($isYou): ?>
                                                    <span style="font-size:9.5px; padding:2px 6px; background:#ecfdf5; color:#059669; border-radius:6px; font-weight:700;">YOU</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="font-size:11.5px; color:#64748b;"><?php echo htmlspecialchars($admin['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge" style="background:<?php echo $roleMeta['bg']; ?>; color:<?php echo $roleMeta['color']; ?>; border:1px solid <?php echo $roleMeta['border']; ?>;">
                                            <i class="fas <?php echo $roleMeta['icon']; ?>"></i> <?php echo htmlspecialchars($roleMeta['label']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($isActive): ?>
                                        <span class="status-pill active"><i class="fas fa-check-circle"></i> Active</span>
                                        <?php else: ?>
                                        <span class="status-pill inactive"><i class="fas fa-ban"></i> Deactivated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($has2fa): ?>
                                        <span class="twofa-pill on"><i class="fas fa-shield-alt"></i> 2FA Enabled</span>
                                        <?php else: ?>
                                        <span class="twofa-pill off"><i class="far fa-shield"></i> Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:#64748b; font-size:12px;">
                                        <?php echo date('M d, Y', strtotime($admin['created_at'])); ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <div style="display:inline-flex; align-items:center; gap:6px;">
                                            <!-- Edit User Button -->
                                            <button 
                                                type="button" 
                                                class="btn-action-icon" 
                                                title="Edit Administrator"
                                                onclick='openEditAdminModal(<?php echo json_encode($admin); ?>)'
                                            >
                                                <i class="fas fa-edit"></i>
                                            </button>

                                            <!-- Reset Password Button -->
                                            <button 
                                                type="button" 
                                                class="btn-action-icon" 
                                                title="Reset Password"
                                                onclick='openResetPasswordModal(<?php echo (int)$admin["id"]; ?>, "<?php echo htmlspecialchars($admin["name"]); ?>")'
                                            >
                                                <i class="fas fa-key"></i>
                                            </button>

                                            <!-- Activate / Deactivate Toggle Button -->
                                            <?php if (!$isYou): ?>
                                            <form method="POST" style="margin:0; display:inline;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                <input type="hidden" name="status" value="<?php echo $isActive ? 0 : 1; ?>">
                                                <button 
                                                    type="submit" 
                                                    class="btn-action-icon" 
                                                    title="<?php echo $isActive ? 'Deactivate Account' : 'Activate Account'; ?>"
                                                    onclick="return confirm('Are you sure you want to <?php echo $isActive ? 'deactivate' : 'activate'; ?> this administrator account?');"
                                                >
                                                    <i class="fas <?php echo $isActive ? 'fa-user-slash' : 'fa-user-check'; ?>" style="color:<?php echo $isActive ? '#ef4444' : '#10b981'; ?>;"></i>
                                                </button>
                                            </form>

                                            <!-- Delete Button -->
                                            <form method="POST" style="margin:0; display:inline;" onsubmit="return confirm('Permanently remove this administrator account?');">
                                                <input type="hidden" name="action" value="delete_admin">
                                                <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                <button type="submit" class="btn-action-icon danger" title="Delete Administrator">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ==================== TAB 2: ROLES & CONFIGURABLE PERMISSIONS (SRS 15.3) ==================== -->
                <?php elseif ($activeTab === 'permissions'): ?>
                <div style="margin-bottom:20px;">
                    <p style="font-size:13px; color:#64748b; line-height:1.6;">
                        SRS Section 15.3 mandates that each administrator role has <strong>configurable permissions</strong>.
                        Toggle granular access capabilities for each role and click <strong>Save Role Permissions</strong> to update immediate enforcement across the dashboard and sidebars.
                    </p>
                </div>

                <?php foreach ($allRoles as $roleKey => $roleMeta): ?>
                <?php
                $rolePerms = admin_get_role_permissions($roleKey);
                $isSuperAdmin = ($roleKey === 'super_admin');
                ?>
                <div class="perms-role-card">
                    <form method="POST">
                        <input type="hidden" name="action" value="save_permissions">
                        <input type="hidden" name="role_key" value="<?php echo htmlspecialchars($roleKey); ?>">

                        <div class="perms-role-header">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div style="width:42px; height:42px; border-radius:10px; background:<?php echo $roleMeta['bg']; ?>; color:<?php echo $roleMeta['color']; ?>; border:1px solid <?php echo $roleMeta['border']; ?>; display:flex; align-items:center; justify-content:center; font-size:18px;">
                                    <i class="fas <?php echo $roleMeta['icon']; ?>"></i>
                                </div>
                                <div>
                                    <h3 style="font-size:16px; font-weight:700; color:#0d1137; margin-bottom:2px;">
                                        <?php echo htmlspecialchars($roleMeta['label']); ?>
                                        <span style="font-size:11px; font-weight:500; color:#64748b; margin-left:8px;">(<code><?php echo $roleKey; ?></code>)</span>
                                    </h3>
                                    <p style="font-size:12px; color:#64748b; margin:0;"><?php echo htmlspecialchars($roleMeta['description']); ?></p>
                                </div>
                            </div>
                            <?php if (!$isSuperAdmin): ?>
                            <button type="submit" class="btn-primary" style="background:#B37812; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="fas fa-save"></i> Save Permissions
                            </button>
                            <?php else: ?>
                            <span style="font-size:11.5px; font-weight:700; color:#7c3aed; background:#f5f3ff; border:1px solid #ddd6fe; padding:4px 10px; border-radius:8px;">
                                <i class="fas fa-lock"></i> All Permissions Granted (Full Root)
                            </span>
                            <?php endif; ?>
                        </div>

                        <!-- Permissions Grid -->
                        <div class="perms-grid">
                            <?php foreach ($allPermissions as $permKey => $permMeta): ?>
                            <?php
                            $checked = $isSuperAdmin || in_array($permKey, $rolePerms, true);
                            ?>
                            <label class="perm-check-item">
                                <input 
                                    type="checkbox" 
                                    name="perms[]" 
                                    value="<?php echo htmlspecialchars($permKey); ?>"
                                    <?php echo $checked ? 'checked' : ''; ?>
                                    <?php echo $isSuperAdmin ? 'disabled' : ''; ?>
                                >
                                <div>
                                    <div style="font-weight:600; color:#1e293b;"><?php echo htmlspecialchars($permMeta['label']); ?></div>
                                    <div style="font-size:11px; color:#64748b; line-height:1.3; margin-top:2px;"><?php echo htmlspecialchars($permMeta['description']); ?></div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </form>
                </div>
                <?php endforeach; ?>

                <!-- ==================== TAB 3: TWO-FACTOR AUTHENTICATION ==================== -->
                <?php elseif ($activeTab === 'twofa'): ?>
                <div class="perms-role-card">
                    <h3 style="font-size:16px; font-weight:700; color:#0d1137; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                        <i class="fas fa-shield-alt" style="color:#B37812;"></i> Two-Factor Authentication (2FA) Policy
                    </h3>
                    <p style="font-size:13px; color:#64748b; line-height:1.6; margin-bottom:24px;">
                        Enhance marketplace security by requiring administrators to enter a single-use 6-digit verification code sent to their registered email before gaining dashboard access.
                    </p>

                    <form method="POST">
                        <input type="hidden" name="action" value="save_2fa_policy">
                        
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-bottom:20px;">
                            <label style="display:flex; align-items:center; gap:12px; cursor:pointer;">
                                <input 
                                    type="checkbox" 
                                    name="require_admin_2fa_global" 
                                    value="1" 
                                    <?php echo $isGlobal2FA ? 'checked' : ''; ?>
                                    style="width:20px; height:20px; accent-color:#B37812;"
                                >
                                <div>
                                    <div style="font-weight:700; font-size:14px; color:#0d1137;">Enforce Global 2FA for ALL Administrators</div>
                                    <div style="font-size:12px; color:#64748b; margin-top:2px;">
                                        When checked, all administrators (regardless of individual toggle) will be prompted for 6-digit email OTP verification upon password validation.
                                    </div>
                                </div>
                            </label>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px;">
                            <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:18px;">
                                <h4 style="font-size:13px; font-weight:700; color:#0d1137; margin-bottom:6px;"><i class="fas fa-clock" style="color:#B37812;"></i> Code Validity</h4>
                                <p style="font-size:12px; color:#64748b; margin:0;">Each security code is valid for <strong>10 minutes</strong> with up to 5 verification attempts.</p>
                            </div>
                            <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:18px;">
                                <h4 style="font-size:13px; font-weight:700; color:#0d1137; margin-bottom:6px;"><i class="fas fa-envelope-open" style="color:#B37812;"></i> Email Dispatch</h4>
                                <?php
                                if (!function_exists('lumak_get_mail_config')) {
                                    require_once __DIR__ . '/../helpers/email.php';
                                }
                                $mailCfg = lumak_get_mail_config();
                                ?>
                                <p style="font-size:12px; color:#64748b; margin:0 0 6px 0;">
                                    Host: <strong><?php echo htmlspecialchars($mailCfg['host'] . ':' . $mailCfg['port']); ?></strong> | From: <strong><?php echo htmlspecialchars($mailCfg['from_email']); ?></strong>
                                </p>
                                <a href="site-settings.php#smtp-settings" style="font-size:11.5px; color:#B37812; font-weight:600; text-decoration:none;">
                                    <i class="fas fa-cog"></i> Configure SMTP Settings &rarr;
                                </a>
                            </div>
                        </div>

                        <button type="submit" class="btn-primary" style="background:#B37812; color:#fff; border:none; padding:12px 24px; border-radius:10px; font-size:13px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-save"></i> Save 2FA Policy
                        </button>
                    </form>

                    <!-- Send Test 2FA Code Form -->
                    <form method="POST" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-top:24px;">
                        <input type="hidden" name="action" value="test_2fa_email">
                        <h4 style="font-size:14px; font-weight:700; color:#0d1137; margin-bottom:4px; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-paper-plane" style="color:#B37812;"></i> Test 2FA Email Delivery
                        </h4>
                        <p style="font-size:12px; color:#64748b; margin-bottom:14px;">
                            Verify that 6-digit 2FA verification codes successfully reach your email inbox through your configured SMTP mail server.
                        </p>
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                            <input 
                                type="email" 
                                name="test_email" 
                                required 
                                value="<?php echo htmlspecialchars($currentAdminEmail); ?>" 
                                placeholder="your-email@example.com"
                                style="flex:1; min-width:240px; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px;"
                            >
                            <button type="submit" style="background:#0d1137; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-paper-plane"></i> Send Test 2FA Code
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <!-- ==================== MODAL: ADD ADMINISTRATOR ==================== -->
    <div class="custom-modal-overlay" id="addAdminModal">
        <div class="custom-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid #f1f5f9;">
                <h3 style="font-size:16px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-user-plus" style="color:#B37812;"></i> Add New Administrator
                </h3>
                <button type="button" onclick="closeModal('addAdminModal')" style="background:none; border:none; font-size:20px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>
            <form method="POST" style="padding:24px;">
                <input type="hidden" name="action" value="add_admin">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" placeholder="e.g. Priyantha Silva" required>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" placeholder="admin@cinnamonlanka.com" required>
                </div>

                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" placeholder="Minimum 6 characters" minlength="6" required>
                </div>

                <div class="form-group">
                    <label>Admin Role (SRS 15.3) *</label>
                    <select name="role" required>
                        <?php foreach ($allRoles as $rKey => $rMeta): ?>
                        <option value="<?php echo htmlspecialchars($rKey); ?>">
                            <?php echo htmlspecialchars($rMeta['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; margin-bottom:18px;">
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer; margin-bottom:10px;">
                        <input type="checkbox" name="is_active" value="1" checked style="width:16px; height:16px; accent-color:#B37812;">
                        <span style="font-size:12.5px; font-weight:600; color:#1e293b;">Account Status: Active</span>
                    </label>
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer; margin:0;">
                        <input type="checkbox" name="two_factor_enabled" value="1" style="width:16px; height:16px; accent-color:#B37812;">
                        <span style="font-size:12.5px; font-weight:600; color:#1e293b;">Enable Two-Factor Authentication (2FA)</span>
                    </label>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeModal('addAdminModal')" style="padding:10px 18px; border:1px solid #e2e8f0; background:#fff; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Cancel</button>
                    <button type="submit" style="padding:10px 22px; background:#B37812; color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Create Administrator</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== MODAL: EDIT ADMINISTRATOR ==================== -->
    <div class="custom-modal-overlay" id="editAdminModal">
        <div class="custom-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid #f1f5f9;">
                <h3 style="font-size:16px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-user-edit" style="color:#B37812;"></i> Edit Administrator
                </h3>
                <button type="button" onclick="closeModal('editAdminModal')" style="background:none; border:none; font-size:20px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>
            <form method="POST" style="padding:24px;">
                <input type="hidden" name="action" value="edit_admin">
                <input type="hidden" name="admin_id" id="editAdminId">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" id="editAdminName" required>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" id="editAdminEmail" required>
                </div>

                <div class="form-group">
                    <label>Admin Role (SRS 15.3) *</label>
                    <select name="role" id="editAdminRole" required>
                        <?php foreach ($allRoles as $rKey => $rMeta): ?>
                        <option value="<?php echo htmlspecialchars($rKey); ?>">
                            <?php echo htmlspecialchars($rMeta['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; margin-bottom:18px;">
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer; margin-bottom:10px;">
                        <input type="checkbox" name="is_active" id="editAdminActive" value="1" style="width:16px; height:16px; accent-color:#B37812;">
                        <span style="font-size:12.5px; font-weight:600; color:#1e293b;">Account Status: Active</span>
                    </label>
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer; margin:0;">
                        <input type="checkbox" name="two_factor_enabled" id="editAdmin2FA" value="1" style="width:16px; height:16px; accent-color:#B37812;">
                        <span style="font-size:12.5px; font-weight:600; color:#1e293b;">Enable Two-Factor Authentication (2FA)</span>
                    </label>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeModal('editAdminModal')" style="padding:10px 18px; border:1px solid #e2e8f0; background:#fff; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Cancel</button>
                    <button type="submit" style="padding:10px 22px; background:#B37812; color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== MODAL: RESET PASSWORD ==================== -->
    <div class="custom-modal-overlay" id="resetPasswordModal">
        <div class="custom-modal-card" style="max-width:440px;">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid #f1f5f9;">
                <h3 style="font-size:16px; font-weight:700; color:#0d1137; margin:0; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-key" style="color:#B37812;"></i> Reset Password
                </h3>
                <button type="button" onclick="closeModal('resetPasswordModal')" style="background:none; border:none; font-size:20px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>
            <form method="POST" style="padding:24px;">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="admin_id" id="resetAdminId">

                <p style="font-size:13px; color:#64748b; margin-bottom:16px;">
                    Setting new password for: <strong id="resetAdminNameText" style="color:#0d1137;"></strong>
                </p>

                <div class="form-group">
                    <label>New Password (min 6 chars) *</label>
                    <input type="password" name="new_password" placeholder="Enter new secure password" minlength="6" required>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeModal('resetPasswordModal')" style="padding:10px 18px; border:1px solid #e2e8f0; background:#fff; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Cancel</button>
                    <button type="submit" style="padding:10px 22px; background:#B37812; color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddAdminModal() {
            document.getElementById('addAdminModal').style.display = 'flex';
        }

        function openEditAdminModal(admin) {
            document.getElementById('editAdminId').value = admin.id;
            document.getElementById('editAdminName').value = admin.name;
            document.getElementById('editAdminEmail').value = admin.email;
            document.getElementById('editAdminRole').value = admin.role;
            document.getElementById('editAdminActive').checked = parseInt(admin.is_active) === 1;
            document.getElementById('editAdmin2FA').checked = parseInt(admin.two_factor_enabled) === 1;
            document.getElementById('editAdminModal').style.display = 'flex';
        }

        function openResetPasswordModal(id, name) {
            document.getElementById('resetAdminId').value = id;
            document.getElementById('resetAdminNameText').textContent = name;
            document.getElementById('resetPasswordModal').style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Close modal when clicking outside card
        document.querySelectorAll('.custom-modal-overlay').forEach(function(overlay) {
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) {
                    overlay.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
