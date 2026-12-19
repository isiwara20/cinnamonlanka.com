<?php
/**
 * Admin — Courier / Postal Providers for supplier waybill uploads
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/CourierProviderDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$dal = new CourierProviderDAL();
$currentPage = 'courier-providers';
$adminName = $_SESSION['user_name'] ?? 'Admin';
$message = '';
$messageType = '';
$editRow = null;

if (isset($_SESSION['courier_provider_flash'])) {
    $message = $_SESSION['courier_provider_flash']['message'] ?? '';
    $messageType = $_SESSION['courier_provider_flash']['type'] ?? 'success';
    unset($_SESSION['courier_provider_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'create' || $action === 'update') {
        if ($name === '') {
            $_SESSION['courier_provider_flash'] = ['type' => 'error', 'message' => 'Provider name is required.'];
        } elseif ($action === 'create') {
            $ok = $dal->create($name, $code, $sortOrder, $status);
            $_SESSION['courier_provider_flash'] = [
                'type' => $ok ? 'success' : 'error',
                'message' => $ok ? 'Courier / postal provider added.' : 'Failed to add provider.',
            ];
        } else {
            $ok = $id > 0 && $dal->update($id, $name, $code, $sortOrder, $status);
            $_SESSION['courier_provider_flash'] = [
                'type' => $ok ? 'success' : 'error',
                'message' => $ok ? 'Provider updated.' : 'Failed to update provider.',
            ];
        }
        header('Location: courier-providers.php');
        exit;
    }

    if ($action === 'delete') {
        $ok = $id > 0 && $dal->delete($id);
        $_SESSION['courier_provider_flash'] = [
            'type' => $ok ? 'success' : 'error',
            'message' => $ok ? 'Provider removed.' : 'Failed to remove provider.',
        ];
        header('Location: courier-providers.php');
        exit;
    }
}

if (!empty($_GET['edit'])) {
    $editRow = $dal->getById((int)$_GET['edit']);
}

$providers = $dal->getAll();
$inputStyle = 'width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:Poppins,sans-serif; font-size:13px; box-sizing:border-box;';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier / Postal Providers - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/partials/topbar.php'; ?>
        <div class="dashboard-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Courier / Postal Providers</h1>
                    <p class="page-subtitle">Manage the courier and postal options suppliers can select when uploading waybills</p>
                </div>
            </div>

            <?php if ($message !== ''): ?>
            <div style="background:<?php echo $messageType === 'error' ? '#fee2e2' : '#dcfce7'; ?>; color:<?php echo $messageType === 'error' ? '#991b1b' : '#166534'; ?>; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px;">
                <i class="fas fa-<?php echo $messageType === 'error' ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div style="display:grid; grid-template-columns:360px 1fr; gap:20px; align-items:start;">
                <div style="background:#fff; border:1px solid #eee; border-radius:14px; padding:22px;">
                    <h3 style="font-size:15px; font-weight:700; margin:0 0 14px; color:#0d1137;">
                        <i class="fas fa-<?php echo $editRow ? 'edit' : 'plus-circle'; ?>" style="color:#B37812;"></i>
                        <?php echo $editRow ? 'Edit Provider' : 'Add Provider'; ?>
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editRow ? 'update' : 'create'; ?>">
                        <?php if ($editRow): ?>
                        <input type="hidden" name="id" value="<?php echo (int)$editRow['id']; ?>">
                        <?php endif; ?>
                        <div style="margin-bottom:12px;">
                            <label style="display:block; font-size:12px; font-weight:600; margin-bottom:6px;">Provider Name *</label>
                            <input type="text" name="name" required value="<?php echo htmlspecialchars($editRow['name'] ?? ''); ?>" placeholder="e.g. Domex Courier" style="<?php echo $inputStyle; ?>">
                        </div>
                        <div style="margin-bottom:12px;">
                            <label style="display:block; font-size:12px; font-weight:600; margin-bottom:6px;">Code (optional)</label>
                            <input type="text" name="code" value="<?php echo htmlspecialchars($editRow['code'] ?? ''); ?>" placeholder="e.g. domex" style="<?php echo $inputStyle; ?>">
                        </div>
                        <div style="margin-bottom:12px;">
                            <label style="display:block; font-size:12px; font-weight:600; margin-bottom:6px;">Sort Order</label>
                            <input type="number" name="sort_order" value="<?php echo (int)($editRow['sort_order'] ?? 0); ?>" style="<?php echo $inputStyle; ?>">
                        </div>
                        <div style="margin-bottom:16px;">
                            <label style="display:block; font-size:12px; font-weight:600; margin-bottom:6px;">Status</label>
                            <select name="status" style="<?php echo $inputStyle; ?>">
                                <option value="active" <?php echo (($editRow['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo (($editRow['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <button type="submit" style="padding:10px 18px; background:linear-gradient(135deg,#0d1137,#1a1f4e); color:#fff; border:none; border-radius:8px; font-weight:600; cursor:pointer;">
                                <?php echo $editRow ? 'Update' : 'Add Provider'; ?>
                            </button>
                            <?php if ($editRow): ?>
                            <a href="courier-providers.php" style="padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; text-decoration:none; color:#475569; font-size:13px;">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div style="background:#fff; border:1px solid #eee; border-radius:14px; overflow:hidden;">
                    <table style="width:100%; border-collapse:collapse; font-size:13px;">
                        <thead>
                            <tr style="background:#f8fafc; text-align:left;">
                                <th style="padding:12px 16px;">Name</th>
                                <th style="padding:12px 16px;">Code</th>
                                <th style="padding:12px 16px;">Order</th>
                                <th style="padding:12px 16px;">Status</th>
                                <th style="padding:12px 16px; text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($providers)): ?>
                            <tr><td colspan="5" style="padding:28px; text-align:center; color:#94a3b8;">No providers yet.</td></tr>
                            <?php else: ?>
                            <?php foreach ($providers as $p): ?>
                            <tr style="border-top:1px solid #f1f5f9;">
                                <td style="padding:12px 16px; font-weight:600;"><?php echo htmlspecialchars($p['name']); ?></td>
                                <td style="padding:12px 16px; color:#64748b; font-family:monospace;"><?php echo htmlspecialchars($p['code'] ?? '—'); ?></td>
                                <td style="padding:12px 16px;"><?php echo (int)$p['sort_order']; ?></td>
                                <td style="padding:12px 16px;">
                                    <span style="padding:3px 8px; border-radius:999px; font-size:11px; font-weight:600; background:<?php echo $p['status'] === 'active' ? '#dcfce7' : '#f1f5f9'; ?>; color:<?php echo $p['status'] === 'active' ? '#166534' : '#64748b'; ?>;">
                                        <?php echo strtoupper($p['status']); ?>
                                    </span>
                                </td>
                                <td style="padding:12px 16px; text-align:right; white-space:nowrap;">
                                    <a href="courier-providers.php?edit=<?php echo (int)$p['id']; ?>" style="color:#2563eb; font-weight:600; text-decoration:none; margin-right:10px;"><i class="fas fa-edit"></i> Edit</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this provider?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                                        <button type="submit" style="background:none; border:none; color:#dc2626; font-weight:600; cursor:pointer; font-family:Poppins,sans-serif; font-size:13px;"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php include __DIR__ . '/partials/admin-footer.php'; ?>
        </div>
    </main>
</div>
</body>
</html>
