<?php
/**
 * Admin Courier Receipts Review & Verification
 * Mandatory Order Courier Flow (SRS Section 8.2):
 * Orders cannot transition to Shipped without Courier Receipt Verification by Admin.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/CourierDAL.php';
require_once __DIR__ . '/../dal/OrderDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$courierDAL = new CourierDAL();
$orderDAL = new OrderDAL();
$currentPage = 'courier-receipts';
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

// Fetch all orders with courier receipts uploaded
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT o.*, 
        s.business_name, 
        s.full_name as supplier_full_name, 
        s.supplier_code 
    FROM orders o 
    LEFT JOIN suppliers s ON s.id = COALESCE(
        o.courier_uploaded_by_supplier_id, 
        (SELECT oi.supplier_id FROM order_items oi WHERE oi.order_id = o.id AND oi.supplier_id IS NOT NULL LIMIT 1)
    )
    WHERE o.courier_receipt_path IS NOT NULL AND o.courier_receipt_path != '' 
    ORDER BY o.updated_at DESC");
$ordersWithReceipts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pending receipt orders count
$pendingStmt = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE (courier_receipt_path IS NULL OR courier_receipt_path = '') AND order_status = 'pending'");
$pendingWithoutReceipt = (int)$pendingStmt->fetch()['cnt'];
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
    <title>Courier Receipts Verification - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .cl-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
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
                        <h2 style="font-size:22px; font-weight:700; color:#1E1510; margin:0;">Courier Receipts & Waybill Verification</h2>
                        <p style="font-size:13px; color:#64748b; margin-top:2px;">Verify international consignment notes before advancing status to Shipped or In-Transit</p>
                    </div>
                    <?php if ($pendingWithoutReceipt > 0): ?>
                        <div style="background:#fee2e2; color:#b91c1c; padding:8px 16px; border-radius:8px; font-size:13px; font-weight:600;">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $pendingWithoutReceipt; ?> Pending Order(s) Missing Courier Receipt
                        </div>
                    <?php endif; ?>
                </div>

                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                    <table id="courierTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">Order No</th>
                                    <th style="padding:14px 18px;">Supplier</th>
                                    <th style="padding:14px 18px;">Courier Service</th>
                                    <th style="padding:14px 18px;">Tracking / Waybill</th>
                                    <th style="padding:14px 18px;">Receipt Document</th>
                                    <th style="padding:14px 18px;">Current Status</th>
                                    <th style="padding:14px 18px; text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($ordersWithReceipts)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center; padding:50px; color:#94a3b8;">
                                            <i class="fas fa-receipt" style="font-size:40px; margin-bottom:12px;"></i>
                                            <p style="font-size:15px; font-weight:600;">No courier receipts submitted yet.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($ordersWithReceipts as $o): ?>
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <a href="order-detail.php?id=<?php echo $o['id']; ?>" style="font-weight:700; color:var(--admin-btn-color, #B37812); text-decoration:none;">
                                                    #<?php echo htmlspecialchars($o['order_number']); ?>
                                                </a>
                                                <div style="font-size:11px; color:#64748b;"><?php echo date('M d, Y', strtotime($o['created_at'])); ?></div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($o['business_name'] ?: $o['supplier_full_name'] ?: 'Cinnamon Lanka Estate'); ?></div>
                                                <span style="font-size:11px; color:var(--admin-btn-color, #B37812); font-family:monospace;"><?php echo htmlspecialchars($o['supplier_code'] ?? 'SL-SUP-1001'); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <strong style="color:#1E1510;"><?php echo htmlspecialchars($o['courier_company'] ?? 'DHL Express'); ?></strong>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <span style="font-family:monospace; font-weight:600; color:#3b82f6;">
                                                    <?php echo htmlspecialchars(!empty($o['tracking_id']) ? $o['tracking_id'] : ($o['courier_tracking_number'] ?? '—')); ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php if (!empty($o['courier_receipt_path'])): ?>
                                                    <a href="<?php echo BASE_URL . $o['courier_receipt_path']; ?>" target="_blank" style="color:var(--admin-btn-color, #B37812); font-weight:600; text-decoration:none; font-size:12.5px;">
                                                        <i class="fas fa-file-pdf"></i> View Receipt File
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color:#94a3b8;">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php
                                                $st = strtolower($o['order_status'] ?? $o['status'] ?? 'pending');
                                                $cls = match($st) {
                                                    'delivered', 'completed' => 'badge-success',
                                                    'shipped', 'in_transit' => 'badge-info',
                                                    default => 'badge-warning'
                                                };
                                                ?>
                                                <span class="cl-badge <?php echo $cls; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $st)); ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                            <td style="padding:14px 18px; text-align:right; white-space:nowrap;">
                                                <a href="print-packing-slip.php?id=<?php echo (int)$o['id']; ?>" target="_blank" style="background:#1E1510; color:#fff; padding:6px 10px; border-radius:6px; font-size:11.5px; text-decoration:none; font-weight:600; display:inline-flex; align-items:center; gap:4px; margin-right:4px;" title="Print Packing Slip">
                                                    <i class="fas fa-file-invoice"></i> Slip
                                                </a>
                                                <a href="print-label.php?id=<?php echo (int)$o['id']; ?>" target="_blank" style="background:#fff; color:#1E1510; border:1px solid #cbd5e1; padding:5px 10px; border-radius:6px; font-size:11.5px; text-decoration:none; font-weight:600; display:inline-flex; align-items:center; gap:4px; margin-right:4px;" title="Print Shipping Label">
                                                    <i class="fas fa-tag"></i> Label
                                                </a>
                                                <?php if (!empty($o['tracking_id']) || !empty($o['courier_tracking_number'])): ?>
                                                <button type="button" onclick="openLiveTrackModal(<?php echo (int)$o['id']; ?>, <?php echo htmlspecialchars(json_encode($o['order_number'])); ?>)" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:5px 10px; border-radius:6px; font-size:11.5px; cursor:pointer; font-weight:600; margin-right:4px;" title="Live Tracking API">
                                                    <i class="fas fa-satellite-dish"></i> Live Track
                                                </button>
                                                <?php endif; ?>
                                                <button onclick="openVerifyModal(<?php echo htmlspecialchars(json_encode($o)); ?>)" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:600;">
                                                    <i class="fas fa-check-circle"></i> Verify / Update Status
                                                    <i class="fas fa-check-circle"></i> Inspect / Dispatch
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

    <!-- VERIFY MODAL -->
    <div id="verifyModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:500px; width:100%; padding:24px; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="verifyModalTitle">Verify Shipment</h3>
                <button onclick="document.getElementById('verifyModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <form method="POST" action="<?php echo BASE_URL; ?>controllers/CourierController.php?action=admin_verify">
                <input type="hidden" name="order_id" id="verifyOrderId">

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Update Order Fulfillment Status</label>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Hub Inspection &amp; Customer Dispatch Status</label>
                    <select name="order_status" id="verifyStatus" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                        <option value="shipped">Shipped (Verified waybill handed to carrier)</option>
                        <option value="in_transit">In Transit (International flight / customs transit)</option>
                        <option value="delivered">Delivered (Customer receipt verified)</option>
                        <option value="processing">Received &amp; Inspected at Hub (Ready for Packing Slip &amp; Label)</option>
                        <option value="shipped">Dispatched to Customer (Attach Packing Slip &amp; Label)</option>
                        <option value="in_transit">In Transit to Customer</option>
                        <option value="delivered">Delivered to Customer</option>
                    </select>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#334155; margin-bottom:5px;">Outbound Customer Courier (Optional override)</label>
                        <input type="text" name="courier_company" id="verifyCourierCompany" placeholder="e.g. DHL Express" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#334155; margin-bottom:5px;">Outbound Tracking Number (Optional override)</label>
                        <input type="text" name="tracking_id" id="verifyTrackingId" placeholder="Customer tracking AWB" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;">
                    </div>
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Verification Notes (Logged to Audit Trail)</label>
                    <textarea name="notes" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;" placeholder="e.g. Waybill verified on DHL online tracking portal"></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="document.getElementById('verifyModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Confirm Verification</button>
                </div>
            </form>
        </div>
    </div>

    <!-- LIVE TRACKING MODAL -->
    <div id="liveTrackModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:560px; width:100%; padding:24px; box-shadow:0 20px 40px rgba(0,0,0,0.2); max-height:85vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;" id="liveTrackModalTitle">Live Shipment Tracking</h3>
                <button onclick="document.getElementById('liveTrackModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>
            <div id="liveTrackModalBody" style="font-size:13px; color:#334155;">Loading carrier status...</div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        if ($('#courierTable tbody tr').length > 1 || ($('#courierTable tbody tr').length === 1 && !$('#courierTable tbody tr td').hasClass('text-center') && $('#courierTable tbody tr td').attr('colspan') === undefined)) {
            $('#courierTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                ordering: true,
                scrollX: true,
                columnDefs: [
                    { orderable: false, targets: [4, 6] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search receipts...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ receipts",
                    infoEmpty: "Showing 0 to 0 of 0 receipts",
                    infoFiltered: "(filtered from _MAX_ total receipts)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });

    function openVerifyModal(order) {
        document.getElementById('verifyOrderId').value = order.id;
        document.getElementById('verifyModalTitle').innerText = 'Verify Shipment #' + order.order_number;
        document.getElementById('verifyModalTitle').innerText = 'Hub Inspection & Dispatch #' + order.order_number;
        var st = order.order_status || order.status || '';
        document.getElementById('verifyStatus').value = (st === 'delivered' ? 'delivered' : 'shipped');
        document.getElementById('verifyStatus').value = ['processing', 'shipped', 'in_transit', 'delivered'].includes(st) ? st : 'processing';
        if (document.getElementById('verifyCourierCompany')) {
            document.getElementById('verifyCourierCompany').value = order.courier_company || '';
        }
        if (document.getElementById('verifyTrackingId')) {
            document.getElementById('verifyTrackingId').value = order.tracking_id || order.courier_tracking_number || '';
        }
        document.getElementById('verifyModal').style.display = 'flex';
    }

    function openLiveTrackModal(orderId, orderNumber) {
        document.getElementById('liveTrackModalTitle').innerText = 'Live Carrier Tracking — Order #' + orderNumber;
        var bodyEl = document.getElementById('liveTrackModalBody');
        bodyEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Querying courier tracking API...';
        document.getElementById('liveTrackModal').style.display = 'flex';
        fetch('<?php echo BASE_URL; ?>controllers/CourierController.php?action=live_track&order_id=' + orderId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data || !data.success) {
                    bodyEl.textContent = 'Unable to load live tracking info.';
                    return;
                }
                var html = '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;margin-bottom:14px;">'
                    + '<div><strong>Carrier:</strong> ' + String(data.carrier || '—').replace(/</g, '&lt;') + '</div>'
                    + '<div><strong>Tracking No:</strong> <code>' + String(data.tracking_number || '—').replace(/</g, '&lt;') + '</code></div>'
                    + '<div><strong>Current Status:</strong> ' + String(data.status || 'Processing').replace(/</g, '&lt;') + '</div>'
                    + '<div><strong>Location:</strong> ' + String(data.location || '—').replace(/</g, '&lt;') + '</div>';
                if (data.carrier_url && data.tracking_number) {
                    html += '<div style="margin-top:8px;"><a href="' + data.carrier_url + '" target="_blank" rel="noopener" style="color:#B37812;font-weight:600;">Open Official Carrier Tracking &rarr;</a></div>';
                }
                html += '</div>';
                var events = Array.isArray(data.events) ? data.events : [];
                if (events.length) {
                    html += events.map(function(ev) {
                        return '<div style="padding:8px 0;border-bottom:1px solid #f1f5f9;">'
                            + '<div style="font-size:11px;color:#64748b;">' + String(ev.timestamp || '').replace(/</g, '&lt;') + (ev.location ? ' • ' + String(ev.location).replace(/</g, '&lt;') : '') + '</div>'
                            + '<div style="font-weight:600;color:#1E1510;">' + String(ev.status || '').replace(/</g, '&lt;') + '</div>'
                            + (ev.description ? '<div style="font-size:12px;color:#475569;">' + String(ev.description).replace(/</g, '&lt;') + '</div>' : '')
                            + '</div>';
                    }).join('');
                } else {
                    html += '<p style="color:#64748b;">No scan events recorded yet.</p>';
                }
                bodyEl.innerHTML = html;
            })
            .catch(function() { bodyEl.textContent = 'Tracking lookup failed.'; });
    }
    </script>
</body>
</html>
