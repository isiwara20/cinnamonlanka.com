<?php
/**
 * Supplier Portal - Wholesale B2B Request for Quotation (RFQ)
 * Supplier Portal - Wholesale RFQs are managed exclusively in the Admin Portal.
 */
$pageTitle = 'Wholesale RFQ Requests';
$currentPage = 'rfq';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/RfqDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$rfqDAL = new RfqDAL();
$rfqs = $rfqDAL->getBySupplier($supplierId);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/app.php';
$_SESSION['supplier_flash'] = [
    'type' => 'info',
    'message' => 'Wholesale RFQ inquiries are managed centrally by Cinnamon Lanka Administration.'
];
header('Location: ' . BASE_URL . 'supplier/index.php');
exit;
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">B2B Wholesale RFQ Requests</h3>
        <p style="font-size:13px; color:#64748b; margin-top:2px;">International commercial inquiries and container/bulk quote requests</p>
    </div>
</div>

<div class="supplier-filter-bar">
    <button type="button" class="table-filter-btn active" data-filter=""><i class="fas fa-list"></i> All RFQs</button>
    <button type="button" class="table-filter-btn" data-filter="Pending"><i class="fas fa-clock" style="color:#f59e0b;"></i> Pending Quote</button>
    <button type="button" class="table-filter-btn" data-filter="Quoted"><i class="fas fa-paper-plane" style="color:#3b82f6;"></i> Quoted</button>
    <button type="button" class="table-filter-btn" data-filter="Accepted"><i class="fas fa-check-circle" style="color:#10b981;"></i> Accepted</button>
    <button type="button" class="table-filter-btn" data-filter="Rejected"><i class="fas fa-times-circle" style="color:#ef4444;"></i> Rejected</button>
</div>

<div class="table-responsive">
    <table class="cl-table">
        <thead>
            <tr>
                <th>RFQ Number</th>
                <th>Buyer & Company</th>
                <th>Product Interest</th>
                <th>Est. Quantity</th>
                <th>Destination Port</th>
                <th>Quoted Price</th>
                <th>Status</th>
                <th style="text-align:right;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rfqs)): ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:40px; color:#94a3b8;">
                        <i class="fas fa-file-contract" style="font-size:36px; margin-bottom:10px;"></i>
                        <p style="font-size:14px;">No wholesale inquiries assigned yet.</p>
                        <p style="font-size:12.5px; color:#64748b;">When international buyers request bulk quotations for your products, they will appear here.</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rfqs as $rfq): 
                    $buyerName = $rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer Inquiry';
                    $productName = $rfq['product_name'] ?? $rfq['product_interest'] ?? $rfq['catalog_product_name'] ?? 'Ceylon Cinnamon Product';
                    $volume = $rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk';
                    $unit = (!empty($rfq['unit']) && !str_contains((string)$volume, (string)$rfq['unit'])) ? ' ' . $rfq['unit'] : '';
                ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($rfq['rfq_number'] ?? ''); ?></strong>
                            <div style="font-size:11px; color:#64748b;"><?php echo !empty($rfq['created_at']) ? date('M d, Y', strtotime($rfq['created_at'])) : ''; ?></div>
                        </td>
                        <td>
                            <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($buyerName); ?></div>
                            <?php if (!empty($rfq['company_name'])): ?>
                                <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($rfq['company_name']); ?></div>
                            <?php endif; ?>
                            <span style="font-size:11px; color:var(--cl-gold);"><i class="fas fa-globe"></i> <?php echo htmlspecialchars($rfq['country'] ?? 'Global'); ?></span>
                        </td>
                        <td>
                            <div style="font-weight:600;"><?php echo htmlspecialchars($productName); ?></div>
                        </td>
                        <td>
                            <strong style="color:#1E1510;"><?php echo htmlspecialchars($volume . $unit); ?></strong>
                            <?php if (!empty($rfq['target_price'])): ?>
                                <div style="font-size:11px; color:#64748b;">Target: <?php echo htmlspecialchars($rfq['currency'] ?? 'USD'); ?> <?php echo number_format((float)$rfq['target_price'], 2); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-size:12.5px;"><?php echo htmlspecialchars(!empty($rfq['destination_port']) ? $rfq['destination_port'] : 'Standard CIF/FOB'); ?></span>
                        </td>
                        <td>
                            <?php if (!empty($rfq['quoted_price'])): ?>
                                <strong style="color:#059669; font-size:13.5px;">
                                    <?php echo htmlspecialchars($rfq['currency'] ?? 'USD'); ?> <?php echo number_format((float)$rfq['quoted_price'], 2); ?>
                                </strong>
                                <div style="font-size:11px; color:#64748b;">Lead: <?php echo htmlspecialchars($rfq['quoted_lead_time'] ?? '14 days'); ?></div>
                            <?php else: ?>
                                <span style="font-size:12px; color:#d97706; font-weight:600;">Pending Quote</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $st = strtolower($rfq['status'] ?? 'submitted');
                            $badgeClass = 'badge-secondary';
                            if ($st === 'accepted' || $st === 'ordered') $badgeClass = 'badge-success';
                            elseif ($st === 'quoted') $badgeClass = 'badge-info';
                            elseif ($st === 'pending' || $st === 'submitted' || $st === 'under_review') $badgeClass = 'badge-warning';
                            elseif ($st === 'declined' || $st === 'rejected') $badgeClass = 'badge-danger';
                            ?>
                            <span class="supplier-badge <?php echo $badgeClass; ?>">
                                <?php echo ucfirst($st); ?>
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <button onclick="document.getElementById('rfq-modal-<?php echo $rfq['id']; ?>').style.display='flex'" class="btn-gold" style="font-size:12px; padding:6px 12px;">
                                <i class="fas fa-handshake"></i> <?php echo !empty($rfq['quoted_price']) ? 'Update Quote' : 'Submit Quote'; ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- QUOTE MODALS (Rendered outside table for valid HTML & DataTables compatibility) -->
<?php if (!empty($rfqs)): ?>
    <?php foreach ($rfqs as $rfq): 
        $buyerName = $rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer Inquiry';
        $productName = $rfq['product_name'] ?? $rfq['product_interest'] ?? $rfq['catalog_product_name'] ?? 'Ceylon Cinnamon Product';
        $volume = $rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk';
        $unitLabel = !empty($rfq['unit']) ? $rfq['unit'] : 'kg';
        $unit = (!empty($rfq['unit']) && !str_contains((string)$volume, (string)$rfq['unit'])) ? ' ' . $rfq['unit'] : '';
    ?>
        <div id="rfq-modal-<?php echo $rfq['id']; ?>" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
            <div style="background:#fff; border-radius:12px; max-width:600px; width:100%; padding:24px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                    <h4 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;">
                        Wholesale Inquiry: <?php echo htmlspecialchars($rfq['rfq_number'] ?? ''); ?>
                    </h4>
                    <button onclick="document.getElementById('rfq-modal-<?php echo $rfq['id']; ?>').style.display='none'" style="background:none; border:none; font-size:18px; cursor:pointer; color:#64748b;">&times;</button>
                </div>

                <div style="background:#f8fafc; border-radius:8px; padding:16px; margin-bottom:20px; font-size:13.5px; line-height:1.6;">
                    <div><strong>Buyer:</strong> <?php echo htmlspecialchars($buyerName); ?><?php echo !empty($rfq['company_name']) ? ' (' . htmlspecialchars($rfq['company_name']) . ')' : ''; ?></div>
                    <div><strong>Product:</strong> <?php echo htmlspecialchars($productName); ?></div>
                    <div><strong>Required Volume:</strong> <?php echo htmlspecialchars($volume . $unit); ?></div>
                    <?php if (!empty($rfq['destination_port'])): ?>
                        <div><strong>Destination Port / Delivery:</strong> <?php echo htmlspecialchars($rfq['destination_port']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($rfq['packaging_requirements'])): ?>
                        <div><strong>Packaging Specs:</strong> <?php echo htmlspecialchars($rfq['packaging_requirements']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($rfq['specifications'])): ?>
                        <div style="margin-top:6px;"><strong>Buyer Notes:</strong> <?php echo nl2br(htmlspecialchars($rfq['specifications'])); ?></div>
                    <?php endif; ?>
                </div>

                <form method="POST" action="<?php echo BASE_URL; ?>controllers/RfqController.php?action=supplier_quote">
                    <input type="hidden" name="rfq_id" value="<?php echo $rfq['id']; ?>">

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Quoted Price (per <?php echo htmlspecialchars($unitLabel); ?>) <span style="color:#ef4444;">*</span></label>
                            <input type="number" step="0.01" name="quoted_price" value="<?php echo htmlspecialchars((string)($rfq['quoted_price'] ?? '')); ?>" required placeholder="e.g. 24.50" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Lead / Dispatch Time</label>
                            <input type="text" name="quoted_lead_time" value="<?php echo htmlspecialchars((string)($rfq['quoted_lead_time'] ?? '14 Business Days')); ?>" placeholder="e.g. 10-14 business days" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                        </div>
                    </div>

                    <div style="margin-bottom:20px;">
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Terms, Grade Confirmation & Export Packing Notes</label>
                        <textarea name="supplier_notes" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13.5px;" placeholder="Mention moisture level, packaging grade, certificate of origin readiness..."><?php echo htmlspecialchars((string)($rfq['supplier_notes'] ?? '')); ?></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" onclick="document.getElementById('rfq-modal-<?php echo $rfq['id']; ?>').style.display='none'" style="padding:10px 16px; border:1px solid #cbd5e1; background:#fff; border-radius:6px; cursor:pointer;">Cancel</button>
                        <button type="submit" class="btn-gold" style="padding:10px 20px;">Submit Wholesale Quote</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
