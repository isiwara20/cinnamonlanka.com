<?php
/**
 * Admin Product Approvals Queue
 * Multi-vendor product review before publishing to live marketplace catalog
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ProductDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$productDAL = new ProductDAL();
$currentPage = 'product-approvals';
$adminName = $_SESSION['user_name'] ?? 'Admin';

$message = '';
$messageType = '';
if (function_exists('admin_flash_consume')) {
    $flash = admin_flash_consume();
    if ($flash['message'] !== '') {
        $message = $flash['message'];
        $messageType = $flash['type'];
    }
}

// Handle approval / rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $status = $_POST['action'] === 'approve' ? 'approved' : ($_POST['action'] === 'reject' ? 'rejected' : 'pending');
    $rejectionReason = trim($_POST['rejection_reason'] ?? '');

    if ($productId > 0) {
        $ok = $productDAL->updateApprovalStatus($productId, $status, $rejectionReason);
        if ($ok) {
            $message = "Product #{$productId} status changed to " . strtoupper($status);
            $messageType = 'success';
        } else {
            $message = "Failed to update product approval.";
            $messageType = 'error';
        }
    }

    if (function_exists('admin_redirect_after_post')) {
        admin_redirect_after_post('admin/product-approvals.php', $messageType, $message);
    }
}

$pendingProducts = $productDAL->getPendingApprovals();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Approvals - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .btn-approve { background: #16a34a; color: #fff; padding: 6px 12px; border-radius: 6px; border: none; font-size: 12px; cursor: pointer; font-weight: 600; }
        .btn-reject { background: #dc2626; color: #fff; padding: 6px 12px; border-radius: 6px; border: none; font-size: 12px; cursor: pointer; font-weight: 600; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php require_once __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content" style="padding: 24px;">
                <?php if ($message): ?>
                    <div style="background:<?php echo $messageType === 'success' ? '#f0fdf4' : '#fef2f2'; ?>; border:1px solid <?php echo $messageType === 'success' ? '#bbf7d0' : '#fecaca'; ?>; color:<?php echo $messageType === 'success' ? '#166534' : '#991b1b'; ?>; padding:12px 18px; border-radius:8px; margin-bottom:20px;">
                        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="page-header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <div>
                        <h2 style="font-size:22px; font-weight:700; color:#1E1510; margin:0;">Supplier Product Approval Queue</h2>
                        <p style="font-size:13px; color:#64748b; margin-top:2px;">Verify export specifications, HS codes, and Ceylon authenticity before publishing</p>
                    </div>
                    <span style="background:#fef3c7; color:#b45309; padding:6px 14px; border-radius:20px; font-size:13px; font-weight:600;">
                        <?php echo count($pendingProducts); ?> Product(s) Pending Review
                    </span>
                </div>

                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                    <table id="approvalsTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">Product</th>
                                    <th style="padding:14px 18px;">Supplier</th>
                                    <th style="padding:14px 18px;">Category</th>
                                    <th style="padding:14px 18px;">Retail / Wholesale Price</th>
                                    <th style="padding:14px 18px;">Export Attributes</th>
                                    <th style="padding:14px 18px; text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendingProducts)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; padding:50px; color:#94a3b8;">
                                            <i class="fas fa-check-circle" style="font-size:40px; color:#16a34a; margin-bottom:12px;"></i>
                                            <p style="font-size:15px; font-weight:600; color:#16a34a;">Product queue is empty!</p>
                                            <p style="font-size:13px; color:#64748b;">All supplier product submissions have been reviewed and approved.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pendingProducts as $p): ?>
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <div style="display:flex; align-items:center; gap:12px;">
                                                    <img src="<?php echo !empty($p['image']) ? BASE_URL . $p['image'] : BASE_URL . 'assets/images/placeholder.png'; ?>" alt="" style="width:50px; height:50px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0;">
                                                    <div>
                                                        <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($p['name']); ?></div>
                                                        <span style="font-size:11px; color:#64748b;">Stock: <?php echo (int)$p['stock']; ?> units</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:var(--admin-btn-color, #B37812);"><?php echo htmlspecialchars($p['supplier_store_name'] ?? $p['business_name'] ?? 'Supplier #' . $p['supplier_id']); ?></div>
                                                <span style="font-size:11px; color:#64748b; font-family:monospace;"><?php echo htmlspecialchars($p['supplier_code'] ?? ''); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php echo htmlspecialchars($p['category_name'] ?? 'Spices'); ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:700; color:#1E1510;">LKR <?php echo number_format($p['price'], 2); ?></div>
                                                <?php if (!empty($p['wholesale_price'])): ?>
                                                    <span style="font-size:11.5px; color:#059669;">Wholesale: LKR <?php echo number_format($p['wholesale_price'], 2); ?> (MOQ: <?php echo (int)($p['wholesale_moq'] ?? 10); ?>)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="display:flex; flex-direction:column; gap:2px; font-size:11.5px;">
                                                    <?php if (!empty($p['hs_code'])): ?>
                                                        <span><strong>HS:</strong> <?php echo htmlspecialchars($p['hs_code']); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($p['weight_kg'])): ?>
                                                        <span><strong>Weight:</strong> <?php echo number_format($p['weight_kg'], 2); ?> kg</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($p['certifications'])): ?>
                                                        <span style="color:var(--admin-btn-color, #B37812);"><strong>Cert:</strong> <?php echo htmlspecialchars($p['certifications']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                                <div style="display:flex; justify-content:flex-end; gap:8px;">
                                                    <form method="POST" action="product-approvals.php" onsubmit="return confirm('Approve this product for the live marketplace?');">
                                                        <input type="hidden" name="action" value="approve">
                                                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                                        <button type="submit" class="btn-approve">
                                                            <i class="fas fa-check"></i> Approve & Publish
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="product-approvals.php" onsubmit="return confirm('Reject this product submission?');">
                                                        <input type="hidden" name="action" value="reject">
                                                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                                        <button type="submit" class="btn-reject">
                                                            <i class="fas fa-times"></i> Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        if ($('#approvalsTable tbody tr').length > 1 || ($('#approvalsTable tbody tr').length === 1 && !$('#approvalsTable tbody tr td').hasClass('text-center') && $('#approvalsTable tbody tr td').attr('colspan') === undefined)) {
            $('#approvalsTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                ordering: true,
                scrollX: true,
                columnDefs: [
                    { orderable: false, targets: [4, 5] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search queue...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ products",
                    infoEmpty: "Showing 0 to 0 of 0 products",
                    infoFiltered: "(filtered from _MAX_ total products)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });
    </script>
</body>
</html>
