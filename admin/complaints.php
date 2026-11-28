<?php
/**
 * Admin Complaints & Dispute Resolution Center
 * Implements SRS dispute escalation, hold supplier payout toggle, resolutions and refunds.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ComplaintDAL.php';
require_once __DIR__ . '/../helpers/complaint.php';
require_once __DIR__ . '/../helpers/email.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$complaintDAL = new ComplaintDAL();
$currentPage = 'complaints';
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

// Handle update from ComplaintController
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complaintId = (int)($_POST['complaint_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'under_review');
    $holdPayout = isset($_POST['hold_supplier_payout']) ? (int)$_POST['hold_supplier_payout'] : 0;
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    if ($complaintId > 0) {
        $complaintDAL->updateStatus($complaintId, $status, $adminNotes, $holdPayout);
        
        // Notify customer via email on complaint status update
        $cRecord = $complaintDAL->getById($complaintId);
        if ($cRecord && !empty($cRecord['customer_email'])) {
            lumak_send_complaint_status_email(
                $cRecord['customer_email'],
                $cRecord['customer_name'] ?? 'Valued Customer',
                $cRecord['complaint_id'] ?? ('CLM-' . $complaintId),
                $cRecord['order_number'] ?? (string)$cRecord['order_id'],
                $status,
                $adminNotes !== '' ? $adminNotes : null
            );
        }

        $stInfo = lumak_get_complaint_status_info($status);
        $message = "Complaint #{$complaintId} status updated to '{$stInfo['label']}' and customer notified.";
        $messageType = 'success';
    }

    if (function_exists('admin_redirect_after_post')) {
        admin_redirect_after_post('admin/complaints.php', $messageType, $message);
    }
}

$complaints = $complaintDAL->getAll();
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
    <title>Customer Complaints & Holds - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .cl-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-new { background: #fef3c7; color: #d97706; }
        .badge-under_review { background: #e0f2fe; color: #0284c7; }
        .badge-waiting_supplier { background: #fef9c3; color: #854d0e; }
        .badge-waiting_customer { background: #f3e8ff; color: #7e22ce; }
        .badge-investigation { background: #ffedd5; color: #c2410c; }
        .badge-refund_processing { background: #ccfbf1; color: #0f766e; }
        .badge-resolved { background: #dcfce7; color: #15803d; }
        .badge-rejected { background: #fee2e2; color: #b91c1c; }
        .badge-closed { background: #f1f5f9; color: #475569; }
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
                        <h2 style="font-size:22px; font-weight:700; color:#1E1510; margin:0;">Dispute & Complaint Center</h2>
                        <p style="font-size:13px; color:#64748b; margin-top:2px;">Protect global buyers, enforce quality standards and manage seller payout holds</p>
                    </div>
                </div>

                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                    <table id="complaintsTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">Ticket No</th>
                                    <th style="padding:14px 18px;">Order No</th>
                                    <th style="padding:14px 18px;">Customer</th>
                                    <th style="padding:14px 18px;">Supplier</th>
                                    <th style="padding:14px 18px;">Subject & Issue</th>
                                    <th style="padding:14px 18px;">Payout Hold</th>
                                    <th style="padding:14px 18px;">Status</th>
                                    <th style="padding:14px 18px; text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($complaints)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align:center; padding:50px; color:#94a3b8;">
                                            <i class="fas fa-shield-alt" style="font-size:40px; color:#10b981; margin-bottom:12px;"></i>
                                            <p style="font-size:15px; font-weight:600; color:#10b981;">Zero open customer disputes!</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($complaints as $c): ?>
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <strong><?php echo htmlspecialchars($c['complaint_number'] ?? 'CLM-' . $c['id']); ?></strong>
                                                <div style="font-size:11px; color:#64748b;"><?php echo date('M d, Y', strtotime($c['created_at'])); ?></div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <a href="order-detail.php?id=<?php echo $c['order_id']; ?>" style="color:var(--admin-btn-color, #B37812); font-weight:600; text-decoration:none;">
                                                    #<?php echo htmlspecialchars($c['order_number'] ?? $c['order_id']); ?>
                                                </a>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($c['customer_name'] ?? 'Buyer'); ?></div>
                                                <span style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($c['customer_email'] ?? ''); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($c['supplier_name'] ?? 'Cinnamon Lanka'); ?></div>
                                                <span style="font-size:11px; color:var(--admin-btn-color, #B37812); font-family:monospace;"><?php echo htmlspecialchars($c['supplier_code'] ?? ''); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($c['subject']); ?></div>
                                                <span style="font-size:11px; text-transform:uppercase; color:#64748b;"><?php echo htmlspecialchars(str_replace('_', ' ', $c['category'])); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php if (!empty($c['hold_supplier_payout'])): ?>
                                                    <span class="cl-badge" style="background:#fee2e2; color:#b91c1c;">
                                                        <i class="fas fa-lock"></i> Payout Held
                                                    </span>
                                                <?php else: ?>
                                                    <span class="cl-badge" style="background:#f1f5f9; color:#475569;">Normal</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php
                                                $st = $c['status'] ?? 'new';
                                                $stInfo = lumak_get_complaint_status_info($st);
                                                ?>
                                                <span class="cl-badge badge-<?php echo htmlspecialchars($st); ?>">
                                                    <?php echo htmlspecialchars($stInfo['label']); ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                                <button onclick="openComplaintModal(<?php echo htmlspecialchars(json_encode($c)); ?>)" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:600;">
                                                    <i class="fas fa-search"></i> Inspect / Resolve
                                                </button>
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

    <!-- COMPLAINT RESOLUTION MODAL -->
    <div id="complaintModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:600px; width:100%; padding:24px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="complaintModalTitle">Resolve Ticket</h3>
                <button onclick="document.getElementById('complaintModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <div style="background:#f8fafc; border-radius:8px; padding:14px; margin-bottom:16px; font-size:13.5px;">
                <div style="font-weight:700; color:#1E1510;" id="modalSubject"></div>
                <div style="margin-top:6px; color:#475569;" id="modalDesc"></div>
            </div>

            <div id="modalSupplierResponseBox" style="display:none; background:#eff6ff; border-radius:8px; padding:14px; margin-bottom:16px; font-size:13.5px; border-left:3px solid #3b82f6;">
                <strong style="color:#1e40af;">Supplier Statement:</strong>
                <div style="margin-top:4px; color:#1e3a8a;" id="modalSupplierResponse"></div>
            </div>

            <form method="POST" action="complaints.php">
                <input type="hidden" name="complaint_id" id="modalComplaintId">

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Investigation Status (SRS 11.3)</label>
                    <select name="status" id="modalStatus" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff; font-size:13px; font-weight:500;">
                        <?php foreach (lumak_complaint_statuses() as $stKey => $stCfg): ?>
                            <option value="<?php echo $stKey; ?>">
                                <?php echo htmlspecialchars($stCfg['label']); ?> — <?php echo htmlspecialchars($stCfg['desc']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:16px; background:#fffbeb; padding:12px; border-radius:8px; border:1px solid #fde68a;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13.5px; color:#92400e; font-weight:600;">
                        <input type="checkbox" name="hold_supplier_payout" value="1" id="modalHold">
                        <span>Hold Supplier Settlement Payout until resolved</span>
                    </label>
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Admin Resolution Notes</label>
                    <textarea name="admin_notes" id="modalAdminNotes" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;" placeholder="Document resolution, refund decision or replacement authorization..."></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('complaintModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Save Resolution</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        if ($('#complaintsTable tbody tr').length > 1 || ($('#complaintsTable tbody tr').length === 1 && !$('#complaintsTable tbody tr td').hasClass('text-center') && $('#complaintsTable tbody tr td').attr('colspan') === undefined)) {
            $('#complaintsTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                ordering: true,
                scrollX: true,
                columnDefs: [
                    { orderable: false, targets: [4, 7] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search complaints...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ tickets",
                    infoEmpty: "Showing 0 to 0 of 0 tickets",
                    infoFiltered: "(filtered from _MAX_ total tickets)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });

    function openComplaintModal(c) {
        document.getElementById('modalComplaintId').value = c.id;
        document.getElementById('complaintModalTitle').innerText = 'Ticket: ' + (c.complaint_number || ('CLM-' + c.id));
        document.getElementById('modalSubject').innerText = c.subject;
        document.getElementById('modalDesc').innerText = c.description;
        document.getElementById('modalStatus').value = c.status;
        document.getElementById('modalHold').checked = (c.hold_supplier_payout == 1);
        document.getElementById('modalAdminNotes').value = c.admin_notes || '';

        if (c.supplier_response) {
            document.getElementById('modalSupplierResponseBox').style.display = 'block';
            document.getElementById('modalSupplierResponse').innerText = c.supplier_response;
        } else {
            document.getElementById('modalSupplierResponseBox').style.display = 'none';
        }

        document.getElementById('complaintModal').style.display = 'flex';
    }
    </script>
</body>
</html>
