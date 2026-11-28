<?php
/**
 * Admin Authentication, Roles & Permissions Helper (SRS 15.2 & 15.3)
 */

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/app.php';
}
if (!class_exists('Database', false)) {
    require_once __DIR__ . '/../config/database.php';
}

/**
 * Return all 7 SRS 15.3 Admin Roles
 */
function admin_get_all_roles(): array
{
    return [
        'super_admin' => [
            'id' => 'super_admin',
            'label' => 'Super Admin',
            'description' => 'Complete full system access across all modules, settings, and administrator controls',
            'color' => '#7c3aed',
            'bg' => '#f5f3ff',
            'border' => '#ddd6fe',
            'icon' => 'fa-crown',
            'badge_class' => 'role-super'
        ],
        'finance_admin' => [
            'id' => 'finance_admin',
            'label' => 'Finance Admin',
            'description' => 'Oversees financial settlements, commission reports, supplier payouts, and billing records',
            'color' => '#059669',
            'bg' => '#ecfdf5',
            'border' => '#a7f3d0',
            'icon' => 'fa-file-invoice-dollar',
            'badge_class' => 'role-finance'
        ],
        'supplier_admin' => [
            'id' => 'supplier_admin',
            'label' => 'Supplier Management Admin',
            'description' => 'Handles supplier onboarding, verification, bank details, payouts, and compliance',
            'color' => '#d97706',
            'bg' => '#fffbeb',
            'border' => '#fde68a',
            'icon' => 'fa-handshake',
            'badge_class' => 'role-supplier'
        ],
        'product_admin' => [
            'id' => 'product_admin',
            'label' => 'Product Management Admin',
            'description' => 'Curates catalog, approves supplier products, manages categories and subcategories',
            'color' => '#2563eb',
            'bg' => '#eff6ff',
            'border' => '#bfdbfe',
            'icon' => 'fa-box-open',
            'badge_class' => 'role-product'
        ],
        'order_admin' => [
            'id' => 'order_admin',
            'label' => 'Order Management Admin',
            'description' => 'Processes customer orders, manages 12 order statuses, courier receipts and shipping tracking',
            'color' => '#0d9488',
            'bg' => '#f0fdfa',
            'border' => '#99f6e4',
            'icon' => 'fa-truck-loading',
            'badge_class' => 'role-order'
        ],
        'support_admin' => [
            'id' => 'support_admin',
            'label' => 'Customer Support Admin',
            'description' => 'Resolves 8 complaint categories, handles 9 dispute statuses, live chat and reviews',
            'color' => '#db2777',
            'bg' => '#fdf2f8',
            'border' => '#fbcfe8',
            'icon' => 'fa-headset',
            'badge_class' => 'role-support'
        ],
        'marketing_admin' => [
            'id' => 'marketing_admin',
            'label' => 'Marketing Admin',
            'description' => 'Oversees promotional mega deals, coupons, banners, SMS campaigns and subscribers',
            'color' => '#4f46e5',
            'bg' => '#eef2ff',
            'border' => '#c7d2fe',
            'icon' => 'fa-bullhorn',
            'badge_class' => 'role-marketing'
        ]
    ];
}

/**
 * Return role metadata
 */
function admin_get_role_info(string $role): array
{
    $roles = admin_get_all_roles();
    return $roles[$role] ?? [
        'id' => $role,
        'label' => ucwords(str_replace('_', ' ', $role)),
        'description' => 'Custom role',
        'color' => '#64748b',
        'bg' => '#f8fafc',
        'border' => '#e2e8f0',
        'icon' => 'fa-user-shield',
        'badge_class' => 'role-default'
    ];
}

/**
 * Return all permissions
 */
function admin_get_all_permissions(): array
{
    return [
        'dashboard_view' => [
            'category' => 'General',
            'label' => 'Dashboard Overview',
            'description' => 'View high-level revenue, order statistics, supplier counts, and executive graphs'
        ],
        'suppliers_manage' => [
            'category' => 'Suppliers',
            'label' => 'Supplier Management',
            'description' => 'Approve, reject, suspend suppliers, review business documents and verify bank details'
        ],
        'products_manage' => [
            'category' => 'Catalog',
            'label' => 'Products & Approvals',
            'description' => 'Manage inventory, categories, subcategories, and approve/reject supplier product submissions'
        ],
        'orders_manage' => [
            'category' => 'Orders',
            'label' => 'Orders & Shipping',
            'description' => 'Update 12 order statuses, view and verify international courier receipts and print shipping labels'
        ],
        'rfq_manage' => [
            'category' => 'Wholesale',
            'label' => 'Wholesale RFQs',
            'description' => 'Review and manage wholesale quotation requests from international B2B buyers'
        ],
        'finance_manage' => [
            'category' => 'Finance',
            'label' => 'Settlements & Commission',
            'description' => 'Process supplier payouts, view commission reports, net payable statements and payment receipts'
        ],
        'complaints_manage' => [
            'category' => 'Support',
            'label' => 'Complaints & Disputes',
            'description' => 'Investigate 8 complaint categories, manage 9 dispute statuses and place supplier payment holds'
        ],
        'support_manage' => [
            'category' => 'Support',
            'label' => 'Live Chat & Reviews',
            'description' => 'Engage in live chat support with buyers, moderate customer ratings, and manage testimonials'
        ],
        'marketing_manage' => [
            'category' => 'Marketing',
            'label' => 'Marketing & Campaigns',
            'description' => 'Create coupons, mega deals, banner sliders, SMS marketing broadcasts and view subscribers'
        ],
        'customers_manage' => [
            'category' => 'Users',
            'label' => 'Customer Accounts',
            'description' => 'View registered customers, order history, contact details, and account states'
        ],
        'settings_manage' => [
            'category' => 'System',
            'label' => 'System & Site Settings',
            'description' => 'Configure platform settings, payment gateways, commission rates, and invoice designs'
        ],
        'admins_manage' => [
            'category' => 'System',
            'label' => 'Admin Users & Roles',
            'description' => 'Manage administrator accounts, assign roles, configure role permissions, and toggle 2FA'
        ]
    ];
}

/**
 * Get granted permissions for a specific role
 */
function admin_get_role_permissions(string $role): array
{
    static $cache = [];
    if (isset($cache[$role])) {
        return $cache[$role];
    }

    if ($role === 'super_admin') {
        $all = array_keys(admin_get_all_permissions());
        $cache[$role] = $all;
        return $all;
    }

    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn) {
            $stmt = $conn->prepare("SELECT permissions FROM admin_role_permissions WHERE role = :role LIMIT 1");
            $stmt->execute([':role' => $role]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['permissions'])) {
                $decoded = json_decode($row['permissions'], true);
                if (is_array($decoded)) {
                    $cache[$role] = $decoded;
                    return $decoded;
                }
            }
        }
    } catch (Throwable $e) {
        // Fallback to defaults
    }

    // Default fallback mappings
    $defaults = [
        'finance_admin' => ['dashboard_view', 'finance_manage', 'orders_manage', 'suppliers_manage'],
        'supplier_admin' => ['dashboard_view', 'suppliers_manage', 'products_manage', 'complaints_manage', 'rfq_manage'],
        'product_admin' => ['dashboard_view', 'products_manage'],
        'order_admin' => ['dashboard_view', 'orders_manage', 'rfq_manage'],
        'support_admin' => ['dashboard_view', 'complaints_manage', 'support_manage', 'customers_manage'],
        'marketing_admin' => ['dashboard_view', 'marketing_manage']
    ];

    $res = $defaults[$role] ?? ['dashboard_view'];
    $cache[$role] = $res;
    return $res;
}

/**
 * Save role permissions
 */
function admin_save_role_permissions(string $role, array $permissions): bool
{
    if ($role === 'super_admin') {
        // Super admin always retains all permissions
        return true;
    }

    try {
        $db = new Database();
        $conn = $db->getConnection();
        if (!$conn) {
            return false;
        }

        $allKeys = array_keys(admin_get_all_permissions());
        $sanitized = array_values(array_intersect($allKeys, $permissions));
        $json = json_encode($sanitized);

        $stmt = $conn->prepare("INSERT INTO admin_role_permissions (role, permissions) VALUES (:role, :permissions) 
                                ON DUPLICATE KEY UPDATE permissions = :permissions_up");
        return $stmt->execute([
            ':role' => $role,
            ':permissions' => $json,
            ':permissions_up' => $json
        ]);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Check if the currently logged-in admin has a specific permission
 */
function admin_has_permission(string $permission, ?string $role = null): bool
{
    if ($role === null) {
        $role = $_SESSION['user_role'] ?? 'super_admin';
    }

    if ($role === 'super_admin') {
        return true;
    }

    $perms = admin_get_role_permissions($role);
    return in_array($permission, $perms, true);
}

/**
 * Require a specific permission; aborts with 403 or redirects if unauthorized
 */
function admin_require_permission(string $permission): void
{
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }

    if (!admin_has_permission($permission)) {
        if (function_exists('admin_redirect_after_post')) {
            admin_redirect_after_post('admin/index.php', 'error', 'Access Denied: Your assigned role does not have permission to access that section.');
        } else {
            $_SESSION['admin_flash_message'] = 'Access Denied: Your assigned role does not have permission to access that section.';
            $_SESSION['admin_flash_type'] = 'error';
            header('Location: ' . BASE_URL . 'admin/index.php');
            exit;
        }
    }
}

/**
 * Send 2FA verification email to administrator
 */
function admin_send_2fa_email(string $email, string $name, string $code): bool
{
    $subject = "Admin 2FA Security Code: {$code} - Cinnamon Lanka";
    $safeName = htmlspecialchars($name ?: 'Administrator');
    $safeCode = htmlspecialchars($code);

    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Two-Factor Authentication</title>
</head>
<body style="margin:0; padding:0; background:#f4f6fa; font-family:Arial, sans-serif; color:#333;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 10px;">
        <tr>
            <td align="center">
                <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; box-shadow:0 4px 16px rgba(0,0,0,0.06);">
                    <tr>
                        <td style="background:#0d1137; padding:24px 32px; text-align:center;">
                            <h1 style="color:#ffffff; margin:0; font-size:20px; font-weight:700; letter-spacing:0.5px;">Cinnamon Lanka Admin Security</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="font-size:15px; margin:0 0 16px 0; color:#111827;">Hello <strong>' . $safeName . '</strong>,</p>
                            <p style="font-size:14px; line-height:1.6; margin:0 0 24px 0; color:#4b5563;">
                                A login attempt to the Cinnamon Lanka Administrator Portal requires two-factor verification.
                                Use the verification code below to complete your sign-in:
                            </p>
                            <div style="background:#f8fafc; border:2px dashed #B37812; border-radius:10px; padding:20px; text-align:center; margin-bottom:24px;">
                                <span style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#6b7280; display:block; margin-bottom:8px;">Your Verification Code</span>
                                <span style="font-size:32px; font-weight:800; letter-spacing:6px; color:#B37812; font-family:Courier New, monospace;">' . $safeCode . '</span>
                            </div>
                            <p style="font-size:12px; color:#6b7280; line-height:1.5; margin:0 0 16px 0;">
                                This security code is valid for <strong>10 minutes</strong>. If you did not initiate this login request, please change your administrator password immediately.
                            </p>
                            <hr style="border:none; border-top:1px solid #f3f4f6; margin:24px 0;">
                            <p style="font-size:11px; color:#9ca3af; margin:0; text-align:center;">
                                Cinnamon Lanka (Pvt) Ltd. | High Security Multi-Vendor Export Marketplace
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

    try {
        if (!function_exists('lumak_send_html_mail')) {
            require_once __DIR__ . '/email.php';
        }
        $sent = lumak_send_html_mail($email, $name, $subject, $html);
        if ($sent) {
            return true;
        }
    } catch (Throwable $e) {
        error_log('Admin 2FA email send error: ' . $e->getMessage());
    }

    // Secondary fallback: native mail()
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Cinnamon Lanka Security <info@cinnamonlanka.com>\r\n";
    return @mail($email, $subject, $html, $headers);
}
