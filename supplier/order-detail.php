<?php
/**
 * Supplier Portal - Order Detail & Courier Receipt Upload
 */
$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

$pageTitle = "Order #$orderId Details";
$currentPage = 'orders';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/CourierDAL.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';
require_once __DIR__ . '/../dal/CourierProviderDAL.php';
require_once __DIR__ . '/../helpers/order_notifications.php';

$supplierId = (int)$_SESSION['supplier_id'];
$orderDAL = new OrderDAL();
$courierDAL = new CourierDAL();
$settlementDAL = new SettlementDAL();
$defaultCommRate = $settlementDAL->getDefaultCommissionRate();
$defaultFeeRate = $settlementDAL->getDefaultPaymentProcessingFeeRate();
$defaultFixedFee = $settlementDAL->getDefaultPaymentProcessingFixedFee();
$commRateLabel = SettlementDAL::formatRateLabel($defaultCommRate);
$feeRateLabel = SettlementDAL::formatRateLabel($defaultFeeRate);
$fixedFeeSuffix = $defaultFixedFee > 0 ? ' + LKR ' . number_format($defaultFixedFee, 2) : '';

// Handle status change from supplier order detail
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_order_status'])) {
    $newStatus = strtolower(trim((string)($_POST['order_status'] ?? '')));
    $validStatuses = lumak_order_statuses();
    if (array_key_exists($newStatus, $validStatuses)) {
        $curOrder = $orderDAL->getById($orderId);
        if (in_array($newStatus, ['shipped', 'in_transit', 'delivered', 'completed'], true) && empty($curOrder['courier_receipt_path'])) {
            $_SESSION['supplier_flash'] = [
                'type' => 'error',
                'message' => 'Cannot advance to ' . $validStatuses[$newStatus]['label'] . ' without an uploaded courier receipt! Please upload receipt below.'
            ];
        } else {
            $oldStatus = $curOrder['order_status'] ?? 'pending';
            $orderDAL->updateOrderStatus($orderId, $newStatus);
            $courierDAL->logStatusHistory($orderId, $oldStatus, $newStatus, 'supplier', $supplierId, 'Supplier order detail status update');
            lumak_dispatch_order_status_notifications($orderId, $newStatus);
            $courierDAL->logStatusHistory($orderId, $oldStatus, $newStatus, 'supplier', $supplierId, 'Supplier order detail hub update');
            $_SESSION['supplier_flash'] = [
                'type' => 'success',
                'message' => 'Order status updated to ' . $validStatuses[$newStatus]['label'] . '.'
            ];
        }
        header("Location: order-detail.php?id=$orderId");
        exit;
    }
}

$order = $orderDAL->getById($orderId);
if (!$order) {
    echo "<div class='alert-error'>Order not found.</div>";
    require_once __DIR__ . '/partials/supplier-footer.php';
    exit;
}

// International orders are fulfilled via Admin Portal — suppliers only handle Sri Lanka deliveries
require_once __DIR__ . '/../helpers/store.php';
if (!store_is_sri_lanka_country($order['shipping_country'] ?? 'LK')) {
    $_SESSION['supplier_flash'] = [
        'type' => 'error',
        'message' => 'International orders are managed in the Admin Portal. Only Sri Lanka deliveries appear in your supplier orders.',
    ];
    header('Location: orders.php');
    exit;
}

$items = $orderDAL->getOrderItems($orderId);
// Filter only items belonging to this supplier
$supplierItems = array_filter($items, fn($it) => (int)($it['supplier_id'] ?? 0) === $supplierId);

// If multi-vendor without item supplier tag, fallback to checking product ownership
if (empty($supplierItems)) {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("SELECT oi.* FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = :oid AND p.supplier_id = :sid");
    $stmt->execute([':oid' => $orderId, ':sid' => $supplierId]);
    $supplierItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Order status trail
$history = $courierDAL->getStatusHistory($orderId);

$courierProviders = [];
try {
    $courierProviders = (new CourierProviderDAL())->getActive();
} catch (Throwable $e) {
    $courierProviders = [];
}

// Calculate supplier breakdown
$supplierGross = 0;
$supplierComm = 0;
$supplierFee = 0;
$supplierNet = 0;

foreach ($supplierItems as $item) {
    $itemGross = (float)($item['total'] ?? ($item['price'] * $item['quantity']));
    $ded = $settlementDAL->calculateDeductions($itemGross);
    $itemComm = (float)($item['commission_amount'] ?? $item['marketplace_commission'] ?? $ded['comm_amount']);
    $itemFee = (float)($item['payment_fee_amount'] ?? $item['payment_processing_fee'] ?? $ded['fee_amount']);
    $itemNet = (float)($item['supplier_net_payable'] ?? max(0.00, round($itemGross - $itemComm - $itemFee, 2)));

    $supplierGross += $itemGross;
    $supplierComm += $itemComm;
    $supplierFee += $itemFee;
    $supplierNet += $itemNet;
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <a href="orders.php" style="color:#64748b; font-size:13px; text-decoration:none;">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
        <h3 style="font-size:20px; font-weight:700; color:#1E1510; margin-top:6px;">
            Order #<?php echo htmlspecialchars($order['order_number']); ?>
        </h3>
        <p style="font-size:13px; color:#64748b; margin-top:2px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <span>Placed on <?php echo date('F d, Y \a\t h:i A', strtotime($order['created_at'])); ?> • Status:</span>
            <?php 
                $curStatusKey = strtolower((string)($order['order_status'] ?? $order['status'] ?? 'pending'));
                $curStatusInfo = lumak_get_order_status_info($curStatusKey);
            ?>
            <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:<?php echo $curStatusInfo['badge_bg']; ?>; color:<?php echo $curStatusInfo['badge_color']; ?>;">
                <?php echo htmlspecialchars($curStatusInfo['label']); ?>
            </span>
            <form method="POST" style="display:inline-flex; align-items:center; gap:6px; margin:0;">
                <input type="hidden" name="update_order_status" value="1">
                <select name="order_status" onchange="this.form.submit()" style="padding:4px 10px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:12px; font-weight:600; background:#fff; color:#1E1510; cursor:pointer;">
                    <?php foreach (lumak_order_statuses() as $stKey => $stCfg): ?>
                        <option value="<?php echo $stKey; ?>" <?php echo $curStatusKey === $stKey ? 'selected' : ''; ?>>
                            Update to: <?php echo htmlspecialchars($stCfg['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" onclick="printPackingSlip(<?php echo $orderId; ?>)" class="btn-gold" style="background:#1E1510; border-color:#1E1510;">
            <i class="fas fa-file-invoice"></i> Print Packing Slip
        </button>
        <button type="button" onclick="printShippingLabel(<?php echo $orderId; ?>)" class="btn-gold" style="background:#B37812; border-color:#B37812;">
            <i class="fas fa-print"></i> Shipping Label
        </button>
        <span style="display:inline-flex; align-items:center; gap:6px; background:#FAF6EE; border:1px solid #ead7b7; color:#96600A; padding:8px 14px; border-radius:8px; font-size:12px; font-weight:600;">
            <i class="fas fa-warehouse"></i> Courier Items to Cinnamon Lanka Hub
        </span>
    </div>
</div>

<?php if (isset($_SESSION['supplier_flash'])): ?>
    <div style="padding:14px 20px; border-radius:8px; margin-bottom:24px; font-size:14px; <?php echo $_SESSION['supplier_flash']['type'] === 'success' ? 'background:#f0fdf4; border:1px solid #bbf7d0; color:#166534;' : 'background:#fee2e2; border:1px solid #fecaca; color:#991b1b;'; ?>">
        <i class="fas <?php echo $_SESSION['supplier_flash']['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($_SESSION['supplier_flash']['message']); unset($_SESSION['supplier_flash']); ?>
    </div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 2fr 1fr; gap:24px;">
    <!-- LEFT COLUMN: ITEMS & COURIER UPLOAD FORM -->
    <div>
        <!-- ORDERED ITEMS TABLE -->
        <div style="background:#fff; border-radius:12px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.06); margin-bottom:24px;">
            <h4 style="font-size:16px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                <i class="fas fa-box" style="color:var(--cl-gold); margin-right:8px;"></i> Products to Dispatch
            </h4>
            <div class="table-responsive">
                <table class="cl-table no-datatable">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>1% Comm</th>
                            <th>Net Payable</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($supplierItems)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:20px; color:#94a3b8;">
                                    No item records matched for this supplier.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($supplierItems as $it): 
                                $itTotal = (float)($it['total'] ?? ($it['price'] * $it['quantity']));
                                $itComm = (float)($it['marketplace_commission'] ?? ($itTotal * 0.01));
                                $itNet = (float)($it['supplier_net_payable'] ?? ($itTotal - ($itTotal * 0.035)));
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($it['product_name']); ?></div>
                                        <?php if (!empty($it['hs_code'])): ?>
                                            <span style="font-size:11px; color:#64748b;">HS: <?php echo htmlspecialchars($it['hs_code']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>LKR <?php echo number_format($it['price'], 2); ?></td>
                                    <td><strong><?php echo (int)$it['quantity']; ?></strong></td>
                                    <td>LKR <?php echo number_format($itTotal, 2); ?></td>
                                    <td style="color:var(--cl-gold);">-LKR <?php echo number_format($itComm, 2); ?></td>
                                    <td style="font-weight:700; color:#059669;">LKR <?php echo number_format($itNet, 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- FINANCIAL BREAKDOWN SUMMARY -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-top:20px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13.5px;">
                    <span style="color:#64748b;">Supplier Gross Sales:</span>
                    <strong>LKR <?php echo number_format($supplierGross, 2); ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13.5px;">
                    <span style="color:#64748b;">Marketplace Commission (<?php echo $commRateLabel; ?>%):</span>
                    <strong style="color:var(--cl-gold);">-LKR <?php echo number_format($supplierComm, 2); ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13.5px;">
                    <span style="color:#64748b;">Payment Processing Fee (<?php echo $feeRateLabel; ?>%<?php echo htmlspecialchars($fixedFeeSuffix); ?>):</span>
                    <strong style="color:#64748b;">-LKR <?php echo number_format($supplierFee, 2); ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding-top:10px; border-top:1px dashed #cbd5e1; font-size:15px;">
                    <span style="font-weight:700; color:#1E1510;">Estimated Net Payable:</span>
                    <strong style="font-weight:800; color:#059669;">LKR <?php echo number_format($supplierNet, 2); ?></strong>
                </div>
            </div>
        </div>

        <!-- COURIER RECEIPT UPLOAD SECTION -->
        <div id="courierUpload" style="background:#fff; border-radius:12px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.06); border-top:4px solid var(--cl-gold);">
            <h4 style="font-size:16px; font-weight:700; color:#1E1510; margin-bottom:8px;">
                <i class="fas fa-file-invoice" style="color:var(--cl-gold); margin-right:8px;"></i> Mandatory Courier Waybill / Receipt Upload
                <i class="fas fa-file-invoice" style="color:var(--cl-gold); margin-right:8px;"></i> Courier Waybill / Receipt Upload (Send to Cinnamon Lanka Hub)
            </h4>
            <p style="font-size:13px; color:#64748b; margin-bottom:20px;">
                As mandated by Cinnamon Lanka marketplace export policy, order status cannot advance to <strong>"Shipped"</strong> without an official courier receipt or consignment note.
                Package the ordered items securely and courier them directly to the Cinnamon Lanka Receiving &amp; Inspection Hub. Upload your courier receipt/waybill below so our team can receive, inspect, attach official packing slips/labels, and dispatch to the customer.
            </p>

            <?php if (!empty($order['courier_receipt_path'])): ?>
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:16px; margin-bottom:20px;">
                    <div style="display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <span style="font-weight:700; color:#166534; font-size:14px;">
                                <i class="fas fa-check-circle"></i> Official Courier Receipt on File
                            </span>
                            <div style="font-size:13px; color:#15803d; margin-top:4px;">
                                Service: <strong><?php echo htmlspecialchars($order['courier_company'] ?? ''); ?></strong> | 
                                Tracking: <strong><?php echo htmlspecialchars($order['courier_tracking_number'] ?? $order['tracking_id'] ?? ''); ?></strong>
                            </div>
                        </div>
                        <a href="<?php echo BASE_URL . $order['courier_receipt_path']; ?>" target="_blank" class="btn-gold" style="font-size:12px; padding:6px 14px;">
                            <i class="fas fa-external-link-alt"></i> View Receipt File
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo BASE_URL; ?>controllers/CourierController.php?action=supplier_upload" enctype="multipart/form-data">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Courier / Postal Provider <span style="color:#ef4444;">*</span></label>
                        <select name="courier_company" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                            <option value="">Select Carrier</option>
                            <?php
                            $selectedCourier = (string)($order['courier_company'] ?? '');
                            $matchedProvider = false;
                            foreach ($courierProviders as $provider):
                                $pname = (string)($provider['name'] ?? '');
                                if ($pname === '') continue;
                                $isSelected = ($selectedCourier === $pname);
                                if ($isSelected) $matchedProvider = true;
                            ?>
                            <option value="<?php echo htmlspecialchars($pname); ?>" <?php echo $isSelected ? 'selected' : ''; ?>><?php echo htmlspecialchars($pname); ?></option>
                            <?php endforeach; ?>
                            <?php if ($selectedCourier !== '' && !$matchedProvider): ?>
                            <option value="<?php echo htmlspecialchars($selectedCourier); ?>" selected><?php echo htmlspecialchars($selectedCourier); ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Waybill / Tracking Number <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="tracking_number" value="<?php echo htmlspecialchars($order['courier_tracking_number'] ?? $order['tracking_id'] ?? ''); ?>" required placeholder="e.g. 1234567890" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Shipment Handover Date</label>
                        <input type="date" name="shipment_date" value="<?php echo date('Y-m-d'); ?>" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Package Weight (KG)</label>
                        <input type="number" step="0.01" name="package_weight" placeholder="e.g. 0.50" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                    </div>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Upload Official Receipt / Waybill Slip (PDF, JPG, PNG) <span style="color:#ef4444;">*</span></label>
                    <input type="file" name="receipt_file" accept=".pdf,.jpg,.jpeg,.png" <?php echo empty($order['courier_receipt_path']) ? 'required' : ''; ?> style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Dispatch Notes</label>
                    <input type="text" name="notes" placeholder="e.g. Packed in airtight foil pouch with export batch seal" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
                </div>

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-bottom:18px; display:flex; align-items:center; gap:10px;">
                    <i class="fas fa-paper-plane" style="color:var(--cl-gold); font-size:16px;"></i>
                    <i class="fas fa-shield-alt" style="color:var(--cl-gold); font-size:16px;"></i>
                    <span style="font-size:12.5px; color:#475569;">
                        <strong>Automatic Customer Notification:</strong> The courier provider name and tracking ID will be automatically dispatched via email to the customer upon submission.
                        <strong>Cinnamon Lanka Hub Inspection:</strong> Once received and inspected at our hub, Cinnamon Lanka prints the customer packing slip and shipping label and handles final dispatch.
                    </span>
                </div>

                <button type="submit" class="btn-gold" style="width:100%; justify-content:center; padding:12px; font-size:14px;">
                    <i class="fas fa-upload"></i> <?php echo !empty($order['courier_receipt_path']) ? 'Submit Hub Courier Receipt & Tracking ID' : 'Update Hub Courier Waybill'; ?>
                </button>
            </form>
        </div>
    </div>

    <!-- RIGHT COLUMN: HUB DISPATCH DESTINATION & STATUS HISTORY -->
    <div>
        <?php $hubDispatch = store_hub_dispatch(); ?>
        <!-- CINNAMON LANKA HUB DESTINATION CARD (Customer details kept confidential) -->
        <div style="background:#fff; border-radius:12px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.06); margin-bottom:24px; border-top:3px solid var(--cl-gold);">
            <h4 style="font-size:15px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                <i class="fas fa-warehouse" style="color:var(--cl-gold); margin-right:8px;"></i> Dispatch Destination (Cinnamon Lanka Hub)
            </h4>
            <div style="font-size:13.5px; line-height:1.65; color:#334155;">
                <div style="font-weight:700; font-size:14px; color:#1E1510;"><?php echo htmlspecialchars($hubDispatch['name']); ?></div>
                <?php if ($hubDispatch['address'] !== ''): ?>
                <div><?php echo nl2br(htmlspecialchars($hubDispatch['address'])); ?></div>
                <?php endif; ?>
                <div>
                    <?php
                    $hubLocality = trim($hubDispatch['city'] . ($hubDispatch['postal'] !== '' ? ' ' . $hubDispatch['postal'] : ''));
                    echo htmlspecialchars($hubLocality);
                    ?>
                </div>
                <div style="font-weight:600; color:var(--cl-gold); margin-top:4px;"><?php echo htmlspecialchars($hubDispatch['country']); ?></div>
                <div style="margin-top:8px; padding-top:8px; border-top:1px dashed #e2e8f0; font-size:12.5px; color:#64748b;">
                    <?php if ($hubDispatch['phone'] !== ''): ?>
                    <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($hubDispatch['phone']); ?></div>
                    <?php endif; ?>
                    <?php if ($hubDispatch['email'] !== ''): ?>
                    <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($hubDispatch['email']); ?></div>
                    <?php endif; ?>
                </div>
                <div style="margin-top:12px; background:#FAF6EE; border:1px solid #ead7b7; border-radius:8px; padding:10px 12px; font-size:12px; color:#78350f;">
                    <i class="fas fa-user-shield" style="margin-right:4px;"></i> Customer contact details are kept confidential. Label your parcel with Order <strong>#<?php echo htmlspecialchars($order['order_number']); ?></strong> and send to Cinnamon Lanka Hub.
                </div>
            </div>
        </div>

        <!-- TRACKING TIMELINE / STATUS TRAIL -->
        <div style="background:#fff; border-radius:12px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
            <h4 style="font-size:15px; font-weight:700; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                <i class="fas fa-stream" style="color:var(--cl-gold); margin-right:8px;"></i> Shipment Status Trail
            </h4>

            <?php if (empty($history)): ?>
                <p style="font-size:13px; color:#94a3b8;">No status updates logged yet.</p>
            <?php else: ?>
                <div style="border-left:2px solid #e2e8f0; padding-left:16px; margin-left:8px;">
                    <?php foreach ($history as $h): 
                        $statusText = $h['new_status'] ?? $h['status'] ?? 'Updated';
                        $changer = !empty($h['changed_by_type']) ? ucfirst($h['changed_by_type']) : (!empty($h['changed_by_name']) ? $h['changed_by_name'] : 'System');
                        $comment = $h['comment'] ?? $h['notes'] ?? '';
                    ?>
                        <div style="position:relative; margin-bottom:18px;">
                            <div style="position:absolute; left:-23px; top:2px; width:12px; height:12px; border-radius:50%; background:var(--cl-gold); border:2px solid #fff;"></div>
                            <div style="font-size:13px; font-weight:700; color:#1E1510;">
                                <?php echo strtoupper(str_replace('_', ' ', (string)$statusText)); ?>
                            </div>
                            <div style="font-size:11.5px; color:#64748b;">
                                <?php echo !empty($h['created_at']) ? date('M d, Y h:i A', strtotime($h['created_at'])) : ''; ?> • By <?php echo htmlspecialchars($changer); ?>
                            </div>
                            <?php if (!empty($comment)): ?>
                                <div style="font-size:12.5px; color:#475569; margin-top:4px; background:#f8fafc; padding:6px 10px; border-radius:6px;">
                                    <?php echo htmlspecialchars($comment); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function printPackingSlip(orderId) {
    window.open('print-packing-slip.php?id=' + orderId, '_blank', 'width=800,height=960');
}
function printShippingLabel(orderId) {
    window.open('print-label.php?id=' + orderId, '_blank', 'width=520,height=760');
}
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
