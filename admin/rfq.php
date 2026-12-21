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

// Handle admin RFQ update / quotation creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../controllers/RfqController.php';
    $controller = new RfqController();
    if (($_POST['action'] ?? '') === 'create_quotation') {
        $controller->createQuotation();
    } else {
        $controller->updateAdminRfq();
    }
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
                                                <?php if (!empty($rfq['quotation_number'])): ?>
                                                    <div style="font-size:11px; font-weight:700; color:#059669;"><i class="fas fa-file-invoice-dollar"></i> <?php echo htmlspecialchars($rfq['quotation_number']); ?></div>
                                                <?php endif; ?>
                                                <div style="font-size:11px; color:#64748b;"><?php echo !empty($rfq['created_at']) ? date('M d, Y', strtotime($rfq['created_at'])) : ''; ?></div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($buyerName); ?></div>
                                                <?php if ($companyName !== ''): ?>
                                                    <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($companyName); ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($rfq['email']) || !empty($rfq['phone'])): ?>
                                                    <div style="font-size:11px; color:#475569; margin-top:2px;">
                                                        <?php echo htmlspecialchars($rfq['email'] ?? ''); ?>
                                                        <?php if (!empty($rfq['phone'])): ?> &bull; <?php echo htmlspecialchars($rfq['phone']); ?><?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                <span style="font-size:11px; color:var(--admin-btn-color, #B37812);"><i class="fas fa-globe"></i> <?php echo htmlspecialchars($country); ?><?php echo !empty($rfq['destination_port']) ? ' (' . htmlspecialchars($rfq['destination_port']) . ')' : ''; ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600;"><?php echo htmlspecialchars($productInterest); ?></div>
                                                <span style="font-size:12px; color:#1E1510;"><?php echo htmlspecialchars($qty . $unit); ?></span>
                                                <?php if (!empty($rfq['target_price'])): ?>
                                                    <div style="font-size:11px; color:#64748b;">Target: <?php echo htmlspecialchars(($rfq['currency'] ?? 'USD') . ' ' . number_format((float)$rfq['target_price'], 2)); ?></div>
                                                <?php endif; ?>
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
                                                    <strong style="color:#059669; font-size:13.5px;"><?php echo htmlspecialchars($rfq['quoted_currency'] ?? $rfq['currency'] ?? 'USD'); ?> <?php echo number_format((float)$rfq['quoted_price'], 2); ?></strong>
                                                    <div style="font-size:11px; color:#64748b;">/ <?php echo htmlspecialchars($rfq['quoted_unit'] ?? ($rfq['unit'] ?? 'kg')); ?> &bull; <?php echo htmlspecialchars($rfq['quoted_lead_time'] ?? '14 days'); ?></div>
                                                <?php else: ?>
                                                    <span style="color:#d97706; font-size:12px;">Awaiting Quote</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <span class="cl-badge <?php echo $cls; ?>">
                                                    <?php echo $statusLabel; ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right; white-space:nowrap;">
                                                <button onclick="openRfqModal(<?php echo htmlspecialchars(json_encode($rfq), ENT_QUOTES, 'UTF-8'); ?>)" style="background:#1E1510; color:#fff; border:none; padding:6px 10px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:600; margin-right:4px;">
                                                    <i class="fas fa-eye"></i> Details
                                                </button>
                                                <button onclick="openQuotationModal(<?php echo htmlspecialchars(json_encode($rfq), ENT_QUOTES, 'UTF-8'); ?>)" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:6px 10px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:600;">
                                                    <i class="fas fa-file-invoice-dollar"></i> <?php echo !empty($rfq['quotation_number']) ? 'Edit Quote' : 'Quote'; ?>
                                                </button>
                                                <?php if (!empty($rfq['quoted_price'])): ?>
                                                <a href="rfq-quotation.php?id=<?php echo (int)$rfq['id']; ?>" target="_blank" style="background:#f1f5f9; color:#334155; padding:6px 9px; border-radius:6px; font-size:12px; text-decoration:none; font-weight:600; margin-left:4px;" title="Print Proforma Quotation">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <?php endif; ?>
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

    <!-- RFQ DETAILS & STATUS MODAL -->
    <div id="rfqModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:680px; width:100%; padding:24px; max-height:92vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="rfqModalTitle">Manage RFQ</h3>
                <button onclick="document.getElementById('rfqModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:18px; font-size:13px; line-height:1.6;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px 18px;">
                    <div><strong>Full Name:</strong> <span id="rfqModalBuyerName"></span></div>
                    <div><strong>Company Name:</strong> <span id="rfqModalCompany"></span></div>
                    <div><strong>Business Email:</strong> <span id="rfqModalEmail"></span></div>
                    <div><strong>Phone / WhatsApp:</strong> <span id="rfqModalPhone"></span></div>
                    <div><strong>Destination Country:</strong> <span id="rfqModalCountry"></span></div>
                    <div><strong>Destination Port / Airport:</strong> <span id="rfqModalPort"></span></div>
                    <div><strong>Product Interest:</strong> <span id="rfqModalProduct"></span></div>
                    <div><strong>Estimated Volume &amp; Unit:</strong> <span id="rfqModalVolume"></span></div>
                    <div><strong>Buyer Target Price:</strong> <span id="rfqModalTargetPrice"></span></div>
                    <div><strong>Preferred Currency:</strong> <span id="rfqModalCurrency"></span></div>
                    <div style="grid-column:1 / -1;"><strong>Packaging Preferences:</strong> <span id="rfqModalPackaging"></span></div>
                    <div style="grid-column:1 / -1;"><strong>Technical Specs &amp; Certifications:</strong><div id="rfqModalNotes" style="margin-top:4px; white-space:pre-wrap; background:#fff; padding:8px 10px; border-radius:6px; border:1px solid #e2e8f0;"></div></div>
                </div>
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

                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <button type="button" onclick="switchRfqToQuotation()" style="background:#059669; color:#fff; border:none; padding:10px 16px; border-radius:6px; font-weight:600; cursor:pointer;">
                        <i class="fas fa-file-invoice-dollar"></i> Create Official Quotation
                    </button>
                    <div style="display:flex; gap:10px;">
                        <button type="button" onclick="document.getElementById('rfqModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Update RFQ</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- CREATE / SEND QUOTATION MODAL -->
    <div id="quotationModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:10000; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:12px; max-width:640px; width:100%; padding:24px; max-height:92vh; overflow-y:auto; box-shadow:0 20px 45px rgba(0,0,0,0.22);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;" id="qtModalTitle"><i class="fas fa-file-invoice-dollar" style="color:#059669; margin-right:6px;"></i> Create Wholesale Quotation</h3>
                <button onclick="document.getElementById('quotationModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <div style="background:#FFFDF8; border:1px solid #ead7b7; border-radius:8px; padding:12px 14px; margin-bottom:16px; font-size:12.5px; color:#334155;">
                <strong id="qtSummaryHeader"></strong>
                <div id="qtSummarySub" style="color:#64748b; margin-top:2px;"></div>
            </div>

            <form method="POST" action="rfq.php">
                <input type="hidden" name="action" value="create_quotation">
                <input type="hidden" name="rfq_id" id="qtModalRfqId">

                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Assign Verified Supplier (Optional)</label>
                    <select name="supplier_id" id="qtModalSupplier" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                        <option value="">Direct Export Desk (Cinnamon Lanka)</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?> (<?php echo htmlspecialchars($s['supplier_code']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:grid; grid-template-columns:1.2fr 0.9fr 1fr; gap:12px; margin-bottom:14px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Quoted Price <span style="color:#ef4444;">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="quoted_price" id="qtModalPrice" required placeholder="e.g. 24.50" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Currency</label>
                        <select name="quoted_currency" id="qtModalCurrency" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="AUD">AUD (A$)</option>
                            <option value="LKR">LKR (Rs)</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Pricing Unit</label>
                        <select name="quoted_unit" id="qtModalUnit" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                            <option value="kg">per kg</option>
                            <option value="MT">per MT</option>
                            <option value="cartons">per carton</option>
                            <option value="liters">per liter</option>
                            <option value="total lot">Total Order Lot</option>
                        </select>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; margin-bottom:14px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Incoterms / Delivery</label>
                        <input type="text" name="delivery_terms" id="qtModalTerms" placeholder="e.g. FOB Colombo / CIF" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Lead Time</label>
                        <input type="text" name="quoted_lead_time" id="qtModalLeadTime" placeholder="e.g. 10-14 business days" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Valid Until</label>
                        <input type="date" name="valid_until" id="qtModalValidUntil" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                </div>

                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Quotation Terms, Banking &amp; Inspection Notes</label>
                    <textarea name="admin_notes" id="qtModalNotes" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px;" placeholder="Include payment terms (TT / LC), phytosanitary certificate details, packaging confirmation..."></textarea>
                </div>

                <div style="margin-bottom:18px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:#1E1510; cursor:pointer;">
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" value="1" checked>
                        Send Official Proforma Quotation Email to Buyer Immediately
                    </label>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <a id="qtPrintLink" href="#" target="_blank" style="display:none; padding:10px 14px; background:#f1f5f9; color:#334155; border-radius:6px; font-size:12.5px; font-weight:600; text-decoration:none;"><i class="fas fa-print"></i> Print Slip</a>
                    <div style="display:flex; gap:10px; margin-left:auto;">
                        <button type="button" onclick="document.getElementById('quotationModal').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:#059669; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;"><i class="fas fa-paper-plane"></i> Save &amp; Issue Quotation</button>
                    </div>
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

    var currentRfqObj = null;

    function openRfqModal(rfq) {
        currentRfqObj = rfq;
        document.getElementById('rfqModalId').value = rfq.id || '';
        document.getElementById('rfqModalTitle').innerText = 'RFQ Details: ' + (rfq.rfq_number || '') + (rfq.quotation_number ? (' (' + rfq.quotation_number + ')') : '');
        document.getElementById('rfqModalBuyerName').innerText = rfq.buyer_name || rfq.full_name || '-';
        document.getElementById('rfqModalCompany').innerText = rfq.company_name || 'Not Specified';
        document.getElementById('rfqModalEmail').innerText = rfq.email || '-';
        document.getElementById('rfqModalPhone').innerText = rfq.phone || 'Not Provided';
        document.getElementById('rfqModalCountry').innerText = rfq.country || 'Global';
        document.getElementById('rfqModalPort').innerText = rfq.destination_port || 'Standard CIF / FOB';
        document.getElementById('rfqModalProduct').innerText = rfq.product_name || rfq.product_interest || rfq.catalog_product_name || 'Ceylon Cinnamon';
        var qty = rfq.target_quantity || rfq.estimated_quantity || 'Bulk';
        var unit = (rfq.unit && !String(qty).includes(rfq.unit)) ? ' ' + rfq.unit : '';
        document.getElementById('rfqModalVolume').innerText = qty + unit;
        var curr = rfq.currency || 'USD';
        document.getElementById('rfqModalTargetPrice').innerText = rfq.target_price ? (curr + ' ' + Number(rfq.target_price).toFixed(2)) : 'Open / Best Offer';
        document.getElementById('rfqModalCurrency').innerText = curr;
        document.getElementById('rfqModalPackaging').innerText = rfq.packaging_requirements || 'Standard Export Packaging';
        document.getElementById('rfqModalNotes').innerText = rfq.specifications || 'No additional technical specifications provided.';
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

    function switchRfqToQuotation() {
        document.getElementById('rfqModal').style.display = 'none';
        if (currentRfqObj) openQuotationModal(currentRfqObj);
    }

    function openQuotationModal(rfq) {
        currentRfqObj = rfq;
        document.getElementById('qtModalRfqId').value = rfq.id || '';
        document.getElementById('qtModalTitle').innerHTML = '<i class="fas fa-file-invoice-dollar" style="color:#059669; margin-right:6px;"></i> '
            + (rfq.quotation_number ? ('Edit Quotation ' + rfq.quotation_number) : ('Create Quotation for ' + (rfq.rfq_number || 'RFQ')));
        var qty = rfq.target_quantity || rfq.estimated_quantity || 'Bulk';
        var unit = (rfq.unit && !String(qty).includes(rfq.unit)) ? ' ' + rfq.unit : '';
        document.getElementById('qtSummaryHeader').innerText = (rfq.buyer_name || rfq.full_name || 'Buyer')
            + (rfq.company_name ? (' — ' + rfq.company_name) : '') + ' (' + (rfq.country || 'Global') + ')';
        document.getElementById('qtSummarySub').innerText = (rfq.product_name || rfq.product_interest || 'Export Product')
            + ' • Volume: ' + qty + unit
            + (rfq.destination_port ? (' • Port: ' + rfq.destination_port) : '')
            + (rfq.target_price ? (' • Target Price: ' + (rfq.currency || 'USD') + ' ' + rfq.target_price) : '');

        document.getElementById('qtModalSupplier').value = rfq.supplier_id || '';
        document.getElementById('qtModalPrice').value = rfq.quoted_price || rfq.target_price || '';
        document.getElementById('qtModalCurrency').value = rfq.quoted_currency || rfq.currency || 'USD';
        document.getElementById('qtModalUnit').value = rfq.quoted_unit || rfq.unit || 'kg';
        document.getElementById('qtModalTerms').value = rfq.delivery_terms || (rfq.destination_port ? ('CIF ' + rfq.destination_port) : 'FOB Colombo');
        document.getElementById('qtModalLeadTime').value = rfq.quoted_lead_time || '10-14 business days';
        if (rfq.valid_until) document.getElementById('qtModalValidUntil').value = rfq.valid_until;
        document.getElementById('qtModalNotes').value = rfq.quoted_notes || rfq.admin_notes || '';

        var pLink = document.getElementById('qtPrintLink');
        if (pLink) {
            if (rfq.quoted_price && rfq.id) {
                pLink.href = 'rfq-quotation.php?id=' + rfq.id;
                pLink.style.display = 'inline-flex';
            } else {
                pLink.style.display = 'none';
            }
        }
        document.getElementById('quotationModal').style.display = 'flex';
    }
    </script>
</body>
</html>
