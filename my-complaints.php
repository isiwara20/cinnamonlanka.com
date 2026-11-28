<?php
/**
 * Customer Support & Complaint Dispute Center
 * Allows buyers to file order disputes, upload proof photos, and track resolution.
 */
$pageTitle = 'Dispute Center & Complaints - Cinnamon Lanka';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/dal/OrderDAL.php';
require_once __DIR__ . '/dal/ComplaintDAL.php';
require_once __DIR__ . '/helpers/complaint.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php?redirect=my-complaints.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$complaintDAL = new ComplaintDAL();
$orderDAL = new OrderDAL();

$userOrders = $orderDAL->getByUser($userId);
$userComplaints = $complaintDAL->getByCustomer($userId);

// Preselected order from URL query
$preselectedOrderId = !empty($_GET['order_id']) ? (int)$_GET['order_id'] : null;

require_once __DIR__ . '/views/partials/header.php';
require_once __DIR__ . '/views/partials/category-nav.php';
?>

<div style="background:linear-gradient(135deg, #1E1510 0%, #2A1D16 100%); color:#fff; padding:35px 20px; text-align:center;">
    <div style="max-width:800px; margin:0 auto;">
        <h1 style="font-size:28px; font-weight:700; color:#fff; margin:0 0 6px;">
            Buyer Protection & Dispute Resolution
        </h1>
        <p style="font-size:14px; color:#D6C8B4; margin:0;">
            100% Quality Guaranteed. File complaints or report damaged/missing items directly to our export resolution team.
        </p>
    </div>
</div>

<div class="container" style="max-width:960px; margin:40px auto; padding:0 20px;">
    <?php if (isset($_SESSION['complaint_flash'])): ?>
        <div style="padding:14px 20px; border-radius:8px; margin-bottom:24px; font-size:14px; <?php echo $_SESSION['complaint_flash']['type'] === 'success' ? 'background:#f0fdf4; border:1px solid #bbf7d0; color:#166534;' : 'background:#fee2e2; border:1px solid #fecaca; color:#991b1b'; ?>">
            <i class="fas <?php echo $_SESSION['complaint_flash']['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($_SESSION['complaint_flash']['message']); unset($_SESSION['complaint_flash']); ?>
        </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:30px;">
        <!-- FILE NEW COMPLAINT FORM -->
        <div style="background:#fff; border-radius:14px; padding:28px; box-shadow:0 2px 10px rgba(0,0,0,0.05); border:1px solid #e2e8f0;">
            <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                <i class="fas fa-edit" style="color:var(--cl-gold); margin-right:8px;"></i> File a Complaint or Issue
            </h3>

            <form method="POST" action="<?php echo BASE_URL; ?>controllers/ComplaintController.php?action=customer_submit" enctype="multipart/form-data">
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Select Affected Order <span style="color:#ef4444;">*</span></label>
                    <select name="order_id" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff; font-size:13px;">
                        <option value="">Select your order</option>
                        <?php foreach ($userOrders as $ord): ?>
                            <option value="<?php echo $ord['id']; ?>" <?php echo ($preselectedOrderId === (int)$ord['id']) ? 'selected' : ''; ?>>
                                Order #<?php echo htmlspecialchars($ord['order_number']); ?> (<?php echo date('M d, Y', strtotime($ord['created_at'])); ?>) - LKR <?php echo number_format($ord['total'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Issue Category <span style="color:#ef4444;">*</span></label>
                    <select name="category" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff; font-size:13px;">
                        <?php foreach (lumak_complaint_categories() as $catKey => $catCfg): ?>
                            <option value="<?php echo $catKey; ?>"><?php echo htmlspecialchars($catCfg['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Subject Title <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="subject" required placeholder="e.g. Broken cinnamon bottle seal on arrival" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13.5px;">
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Detailed Description of Issue <span style="color:#ef4444;">*</span></label>
                    <textarea name="description" rows="4" required placeholder="Please describe what happened, package condition upon arrival, and desired resolution..." style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13.5px;"></textarea>
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Upload Proof Photo 1 (Box/Product)</label>
                    <input type="file" name="proof_image_1" accept="image/*" style="width:100%; padding:8px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:12px;">
                </div>

                <button type="submit" style="width:100%; background:#B37812 !important; color:#ffffff !important; border:none; padding:14px; border-radius:8px; font-size:15px; font-weight:700; cursor:pointer; box-shadow:0 4px 12px rgba(179,120,18,0.3);">
                    <i class="fas fa-paper-plane" style="margin-right:6px;"></i> Submit Complaint for Investigation
                </button>
            </form>
        </div>

        <!-- PAST DISPUTES & STATUS -->
        <div>
            <div style="background:#fff; border-radius:14px; padding:28px; box-shadow:0 2px 10px rgba(0,0,0,0.05); border:1px solid #e2e8f0;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                    <i class="fas fa-history" style="color:var(--cl-gold); margin-right:8px;"></i> My Dispute Tickets
                </h3>

                <?php if (empty($userComplaints)): ?>
                    <div style="text-align:center; padding:40px 10px; color:#94a3b8;">
                        <i class="fas fa-shield-alt" style="font-size:36px; color:#10b981; margin-bottom:10px;"></i>
                        <p style="font-size:14px; color:#1E1510; font-weight:600;">No disputes filed.</p>
                        <p style="font-size:12.5px; color:#64748b;">All your previous orders are in good standing.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($userComplaints as $tc): ?>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <strong style="font-size:13.5px; color:#1E1510;"><?php echo htmlspecialchars($tc['complaint_number'] ?? 'CLM-' . $tc['id']); ?></strong>
                                <?php
                                $st = $tc['status'] ?? 'new';
                                $stInfo = lumak_get_complaint_status_info($st);
                                ?>
                                <span style="font-size:11px; font-weight:700; padding:3px 10px; border-radius:12px; background:<?php echo $stInfo['badge_bg']; ?>; color:<?php echo $stInfo['badge_color']; ?>;">
                                    <?php echo htmlspecialchars($stInfo['label']); ?>
                                </span>
                            </div>
                            <div style="font-weight:600; font-size:13px; color:#334155;"><?php echo htmlspecialchars($tc['subject']); ?></div>
                            <div style="font-size:11.5px; color:#64748b; margin-top:4px;">
                                Order #<?php echo htmlspecialchars($tc['order_number'] ?? $tc['order_id']); ?> • <?php echo date('M d, Y', strtotime($tc['created_at'])); ?>
                            </div>

                            <?php if (!empty($tc['supplier_response'])): ?>
                                <div style="margin-top:10px; background:#eff6ff; border-radius:6px; padding:10px; font-size:12.5px; color:#1e3a8a; border-left:3px solid #3b82f6;">
                                    <strong>Supplier Response:</strong>
                                    <p style="margin:2px 0 0;"><?php echo htmlspecialchars($tc['supplier_response']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
