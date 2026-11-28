<?php
/**
 * Supplier Portal - Complaints & Dispute Center
 */
$pageTitle = 'Complaints & Holds';
$currentPage = 'complaints';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/ComplaintDAL.php';
require_once __DIR__ . '/../helpers/complaint.php';

$supplierId = (int)$_SESSION['supplier_id'];
$complaintDAL = new ComplaintDAL();
$complaints = $complaintDAL->getBySupplier($supplierId);
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">Customer Complaints & Dispute Resolution</h3>
        <p style="font-size:13px; color:#64748b; margin-top:2px;">Respond promptly to customer issues to prevent or release payout holds</p>
    </div>
</div>

<?php if (isset($_SESSION['supplier_flash'])): ?>
    <div style="padding:12px 18px; border-radius:8px; margin-bottom:20px; font-size:13.5px; <?php echo $_SESSION['supplier_flash']['type'] === 'success' ? 'background:#f0fdf4; border:1px solid #bbf7d0; color:#166534;' : 'background:#fee2e2; border:1px solid #fecaca; color:#991b1b;'; ?>">
        <i class="fas <?php echo $_SESSION['supplier_flash']['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($_SESSION['supplier_flash']['message']); unset($_SESSION['supplier_flash']); ?>
    </div>
<?php endif; ?>

<div class="supplier-filter-bar">
    <button type="button" class="table-filter-btn active" data-filter=""><i class="fas fa-list"></i> All Tickets</button>
    <button type="button" class="table-filter-btn" data-filter="Open"><i class="fas fa-exclamation-circle" style="color:#f59e0b;"></i> Open</button>
    <button type="button" class="table-filter-btn" data-filter="Under Review"><i class="fas fa-clock" style="color:#3b82f6;"></i> Under Review</button>
    <button type="button" class="table-filter-btn" data-filter="Resolved"><i class="fas fa-check-circle" style="color:#10b981;"></i> Resolved</button>
    <button type="button" class="table-filter-btn" data-filter="Payout Held"><i class="fas fa-pause-circle" style="color:#ef4444;"></i> Payout Held</button>
</div>

<div class="table-responsive">
    <table class="cl-table">
        <thead>
            <tr>
                <th>Ticket ID</th>
                <th>Order Number</th>
                <th>Subject & Category</th>
                <th>Filed Date</th>
                <th>Payout Hold</th>
                <th>Status</th>
                <th style="text-align:right;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($complaints)): ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:40px; color:#94a3b8;">
                        <i class="fas fa-check-double" style="font-size:36px; color:#10b981; margin-bottom:10px;"></i>
                        <p style="font-size:14px; color:#10b981; font-weight:600;">No active complaints!</p>
                        <p style="font-size:12.5px; color:#64748b;">Your customer satisfaction record is clean with zero active disputes.</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($complaints as $c): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($c['complaint_number'] ?? 'CLM-' . $c['id']); ?></strong>
                        </td>
                        <td>
                            <a href="order-detail.php?id=<?php echo $c['order_id']; ?>" style="color:var(--cl-gold); font-weight:600; text-decoration:none;">
                                #<?php echo htmlspecialchars($c['order_number'] ?? $c['order_id']); ?>
                            </a>
                        </td>
                        <td>
                            <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($c['subject']); ?></div>
                            <span style="font-size:11px; text-transform:uppercase; color:#64748b;"><?php echo htmlspecialchars(str_replace('_', ' ', $c['category'])); ?></span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
                        <td>
                            <?php if (!empty($c['hold_supplier_payout'])): ?>
                                <span class="supplier-badge badge-danger">
                                    <i class="fas fa-pause-circle"></i> Payout Held
                                </span>
                            <?php else: ?>
                                <span class="supplier-badge badge-success">Normal</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $st = $c['status'] ?? 'new';
                            $stInfo = lumak_get_complaint_status_info($st);
                            ?>
                            <span style="display:inline-block; font-size:11px; font-weight:700; padding:3px 10px; border-radius:12px; background:<?php echo $stInfo['badge_bg']; ?>; color:<?php echo $stInfo['badge_color']; ?>;">
                                <?php echo htmlspecialchars($stInfo['label']); ?>
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <button onclick="document.getElementById('modal-<?php echo $c['id']; ?>').style.display='flex'" class="btn-gold" style="font-size:12px; padding:6px 12px;">
                                <i class="fas fa-reply"></i> View / Reply
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- RESPONSE MODALS (Rendered outside table for valid HTML & DataTables compatibility) -->
<?php if (!empty($complaints)): ?>
    <?php foreach ($complaints as $c): ?>
        <div id="modal-<?php echo $c['id']; ?>" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
            <div style="background:#fff; border-radius:12px; max-width:600px; width:100%; padding:24px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                    <h4 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;">
                        Ticket #<?php echo htmlspecialchars($c['complaint_number'] ?? 'CLM-' . $c['id']); ?>
                    </h4>
                    <button onclick="document.getElementById('modal-<?php echo $c['id']; ?>').style.display='none'" style="background:none; border:none; font-size:18px; cursor:pointer; color:#64748b;">&times;</button>
                </div>

                <div style="margin-bottom:16px; background:#f8fafc; padding:14px; border-radius:8px; font-size:13.5px;">
                    <strong style="color:#1E1510;">Customer Description:</strong>
                    <p style="margin-top:6px; color:#475569;"><?php echo nl2br(htmlspecialchars($c['description'])); ?></p>
                </div>

                <?php if (!empty($c['proof_image_1'])): ?>
                    <div style="margin-bottom:16px;">
                        <strong style="font-size:13px; color:#1E1510;">Customer Attached Proof:</strong>
                        <div style="margin-top:6px;">
                            <a href="<?php echo BASE_URL . $c['proof_image_1']; ?>" target="_blank">
                                <img src="<?php echo BASE_URL . $c['proof_image_1']; ?>" alt="Proof" style="max-height:100px; border-radius:6px; border:1px solid #e2e8f0;">
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($c['supplier_response'])): ?>
                    <div style="margin-bottom:16px; background:#eff6ff; padding:14px; border-radius:8px; font-size:13.5px; border-left:3px solid #3b82f6;">
                        <strong style="color:#1e40af;">Your Previous Response:</strong>
                        <p style="margin-top:4px; color:#1e3a8a;"><?php echo nl2br(htmlspecialchars($c['supplier_response'])); ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo BASE_URL; ?>controllers/ComplaintController.php?action=supplier_respond">
                    <input type="hidden" name="complaint_id" value="<?php echo $c['id']; ?>">
                    <div style="margin-bottom:16px;">
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Submit Supplier Statement / Resolution</label>
                        <textarea name="supplier_response" rows="4" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13.5px;" placeholder="Explain batch inspection details, tracking confirmation, or replacement offer..."></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" onclick="document.getElementById('modal-<?php echo $c['id']; ?>').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                        <button type="submit" class="btn-gold" style="padding:10px 20px;">Submit Response</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
