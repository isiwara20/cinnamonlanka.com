<?php
/**
 * Admin B2B Wholesale RFQ Management
 * Facilitates international export inquiries, quote requests, and supplier matching.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/RfqDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$rfqDAL = new RfqDAL();
$supplierDAL = new SupplierDAL();
$currentPage = 'rfq';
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

// Handle admin RFQ update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../controllers/RfqController.php';
    $controller = new RfqController();
    $controller->updateAdminRfq();
}

$rfqs = $rfqDAL->getAll();
$suppliers = $supplierDAL->getAll('verified');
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
    <title>Wholesale RFQs - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .cl-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-accepted { background: #dcfce7; color: #15803d; }
        .badge-quoted { background: #e0f2fe; color: #0369a1; }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-declined { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php require_once __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content" style="padding: 24px;">
                <?php if (isset($_SESSION['admin_success'])): ?>
                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 18px; border-radius:8px; margin-bottom:20px;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_success']); unset($_SESSION['admin_success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['admin_error'])): ?>
                    <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:12px 18px; border-radius:8px; margin-bottom:20px;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_error']); unset($_SESSION['admin_error']); ?>
                    </div>
                <?php endif; ?>

                <div class="page-header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <div>
                        <h2 style="font-size:22px; font-weight:700; color:#1E1510; margin:0;">B2B Wholesale RFQ Requests</h2>
                        <p style="font-size:13px; color:#64748b; margin-top:2px;">International commercial inquiries, container orders & verified supplier matching</p>
                    </div>
                </div>

                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                    <table id="rfqTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">RFQ Number</th>
                                    <th style="padding:14px 18px;">Buyer & Country</th>
                                    <th style="padding:14px 18px;">Product & Volume</th>
                                    <th style="padding:14px 18px;">Assigned Supplier</th>
                                    <th style="padding:14px 18px;">Quoted Price</th>
                                    <th style="padding:14px 18px;">Status</th>
                                    <th style="padding:14px 18px; text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rfqs)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center; padding:50px; color:#94a3b8;">
                                            <i class="fas fa-file-contract" style="font-size:40px; margin-bottom:12px;"></i>
                                            <p style="font-size:15px; font-weight:600;">No wholesale quote requests received yet.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($rfqs as $rfq): 
                                        $rfqNumber = $rfq['rfq_number'] ?? ('RFQ-' . ($rfq['id'] ?? ''));
                                        $buyerName = $rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer Inquiry';
                                        $companyName = !empty($rfq['company_name']) ? $rfq['company_name'] : (!empty($rfq['email']) ? $rfq['email'] : '');
                                        $country = $rfq['country'] ?? 'Global';
                                        $productInterest = $rfq['product_name'] ?? $rfq['product_interest'] ?? $rfq['catalog_product_name'] ?? 'Ceylon Cinnamon Product';
                                        $qty = $rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk';
                                        $unit = (!empty($rfq['unit']) && !str_contains((string)$qty, (string)$rfq['unit'])) ? ' ' . $rfq['unit'] : '';
                                        $st = strtolower($rfq['status'] ?? 'submitted');
                                        $cls = match($st) {
                                            'accepted', 'ordered' => 'badge-accepted',
                                            'quoted' => 'badge-quoted',
                                            'declined', 'rejected' => 'badge-declined',
                                            default => 'badge-pending'
                                        };
                                        $statusLabel = match($st) {
                                            'under_review' => 'Under Review',
                                            'submitted' => 'Pending',
                                            'rejected' => 'Declined',
                                            default => ucfirst($st)
                                        };
                                    ?>
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <strong><?php echo htmlspecialchars($rfqNumber); ?></strong>
                                                <div style="font-size:11px; color:#64748b;"><?php echo !empty($rfq['created_at']) ? date('M d, Y', strtotime($rfq['created_at'])) : ''; ?></div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($buyerName); ?></div>
                                                <?php if ($companyName !== ''): ?>
                                                    <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($companyName); ?></div>
                                                <?php endif; ?>
                                                <span style="font-size:11px; color:var(--admin-btn-color, #B37812);"><i class="fas fa-globe"></i> <?php echo htmlspecialchars($country); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600;"><?php echo htmlspecialchars($productInterest); ?></div>
                                                <span style="font-size:12px; color:#1E1510;"><?php echo htmlspecialchars($qty . $unit); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php if (!empty($rfq['supplier_name'])): ?>
                                                    <div style="font-weight:600; color:var(--admin-btn-color, #B37812);"><?php echo htmlspecialchars($rfq['supplier_name']); ?></div>
                                                    <span style="font-size:11px; color:#64748b; font-family:monospace;"><?php echo htmlspecialchars($rfq['supplier_code'] ?? ''); ?></span>
                                                <?php else: ?>
                                                    <span style="color:#94a3b8; font-style:italic;">Unassigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php if (!empty($rfq['quoted_price'])): ?>
                                                    <strong style="color:#059669; font-size:13.5px;"><?php echo htmlspecialchars($rfq['currency'] ?? 'USD'); ?> <?php echo number_format((float)$rfq['quoted_price'], 2); ?></strong>
                                                    <div style="font-size:11px; color:#64748b;">Lead: <?php echo htmlspecialchars($rfq['quoted_lead_time'] ?? '14 days'); ?></div>
                                                <?php else: ?>
                                                    <span style="color:#d97706; font-size:12px;">Awaiting Quote</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <span class="cl-badge <?php echo $cls; ?>">
                                                    <?php echo $statusLabel; ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                                <button onclick="openRfqModal(<?php echo htmlspecialchars(json_encode($rfq), ENT_QUOTES, 'UTF-8'); ?>)" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:600;">
                                                    <i class="fas fa-edit"></i> Manage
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

    <!-- RFQ MANAGE MODAL -->
    <div id="rfqModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:600px; width:100%; padding:24px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="rfqModalTitle">Manage RFQ</h3>
                <button onclick="document.getElementById('rfqModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <div style="background:#f8fafc; border-radius:8px; padding:14px; margin-bottom:16px; font-size:13.5px; line-height:1.6;">
                <div><strong>Buyer:</strong> <span id="rfqModalBuyer"></span></div>
                <div><strong>Product Interest:</strong> <span id="rfqModalProduct"></span></div>
                <div><strong>Target Volume:</strong> <span id="rfqModalVolume"></span></div>
                <div><strong>Destination Port:</strong> <span id="rfqModalPort"></span></div>
                <div style="margin-top:6px;"><strong>Buyer Notes:</strong> <span id="rfqModalNotes"></span></div>
            </div>

            <form method="POST" action="rfq.php">
                <input type="hidden" name="rfq_id" id="rfqModalId">

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Assign to Verified Sri Lankan Supplier</label>
                    <select name="supplier_id" id="rfqModalSupplier" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                        <option value="">Direct Export Desk (Unassigned)</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?> (<?php echo htmlspecialchars($s['supplier_code']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">RFQ Status</label>
                    <select name="status" id="rfqModalStatus" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                        <option value="submitted">Submitted (New Inquiry)</option>
                        <option value="under_review">Under Review / Assigned</option>
                        <option value="quoted">Quoted (Official Proforma Pricing Sent)</option>
                        <option value="accepted">Accepted (Commercial Order Confirmed)</option>
                        <option value="rejected">Rejected / Declined</option>
                        <option value="ordered">Ordered / Closed</option>
                    </select>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Quoted Price (Optional / Proforma)</label>
                    <input type="number" step="0.01" name="quoted_price" id="rfqModalQuotedPrice" placeholder="e.g. 24.50" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Admin Notes & Terms</label>
                    <textarea name="admin_notes" id="rfqModalAdminNotes" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;" placeholder="Export desk comments or logistics coordination notes..."></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('rfqModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Update RFQ</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        if ($('#rfqTable tbody tr').length > 1 || ($('#rfqTable tbody tr').length === 1 && !$('#rfqTable tbody tr td').hasClass('text-center') && $('#rfqTable tbody tr td').attr('colspan') === undefined)) {
            $('#rfqTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                ordering: true,
                scrollX: true,
                columnDefs: [
                    { orderable: false, targets: [6] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search RFQs...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ inquiries",
                    infoEmpty: "Showing 0 to 0 of 0 inquiries",
                    infoFiltered: "(filtered from _MAX_ total inquiries)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });

    function openRfqModal(rfq) {
        document.getElementById('rfqModalId').value = rfq.id || '';
        document.getElementById('rfqModalTitle').innerText = 'Manage: ' + (rfq.rfq_number || '');
        var buyer = (rfq.buyer_name || rfq.full_name || 'Buyer') + ' (' + (rfq.company_name || rfq.country || 'Global') + ')';
        document.getElementById('rfqModalBuyer').innerText = buyer;
        document.getElementById('rfqModalProduct').innerText = rfq.product_name || rfq.product_interest || rfq.catalog_product_name || 'Ceylon Cinnamon';
        var qty = rfq.target_quantity || rfq.estimated_quantity || 'Bulk';
        var unit = (rfq.unit && !qty.includes(rfq.unit)) ? ' ' + rfq.unit : '';
        document.getElementById('rfqModalVolume').innerText = qty + unit;
        document.getElementById('rfqModalPort').innerText = rfq.destination_port || 'Standard CIF / FOB';
        document.getElementById('rfqModalNotes').innerText = rfq.specifications || rfq.quoted_notes || 'None';
        document.getElementById('rfqModalSupplier').value = rfq.supplier_id || '';

        var st = rfq.status || 'submitted';
        if (st === 'pending') st = 'submitted';
        if (st === 'assigned') st = 'under_review';
        if (st === 'declined') st = 'rejected';
        if (st === 'closed') st = 'ordered';
        document.getElementById('rfqModalStatus').value = st;
        document.getElementById('rfqModalQuotedPrice').value = rfq.quoted_price || '';
        document.getElementById('rfqModalAdminNotes').value = rfq.admin_notes || rfq.quoted_notes || '';
        document.getElementById('rfqModal').style.display = 'flex';
    }
    </script>
</body>
</html>
