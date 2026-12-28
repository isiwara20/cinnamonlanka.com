<?php
/**
 * Supplier Portal — Orders & Fulfillment Management
 * Features stats counter cards, DataTables pagination & search, inline status & payment selectors, and printable shipping labels.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/CourierDAL.php';
require_once __DIR__ . '/../helpers/order_notifications.php';

if (empty($_SESSION['supplier_id'])) {
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

$supplierId = (int)$_SESSION['supplier_id'];
$orderDAL = new OrderDAL();
$courierDAL = new CourierDAL();

// Handle AJAX Status / Payment Updates
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    // Verify order contains items belonging to this supplier
    $orderItems = $orderDAL->getOrderItems($orderId);
    $ownsOrder = false;
    foreach ($orderItems as $it) {
        if ((int)($it['supplier_id'] ?? 0) === $supplierId) {
            $ownsOrder = true;
            break;
        }
    }

    if ($action === 'update_payment' && $ownsOrder) {
        $newPayment = $_POST['payment_status'] ?? '';
        if (in_array($newPayment, ['pending', 'paid', 'failed'], true)) {
            $orderDAL->updatePaymentStatus($orderId, $newPayment);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Payment status updated to ' . ucfirst($newPayment)
            ]);
            exit;
        }
    } elseif ($action === 'update_status' && $ownsOrder) {
        $newStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));
        $validStatuses = lumak_order_statuses();
        if (array_key_exists($newStatus, $validStatuses)) {
            $order = $orderDAL->getById($orderId);
            
            // Mandatory Export Courier Receipt Policy
            if (in_array($newStatus, ['shipped', 'in_transit', 'delivered', 'completed'], true) && empty($order['courier_receipt_path'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Cannot mark as ' . $validStatuses[$newStatus]['label'] . ' without an official courier receipt! Please upload receipt in order details.'
                ]);
                exit;
            }

            $oldStatus = $order['order_status'] ?? $order['status'] ?? 'pending';
            $orderDAL->updateOrderStatus($orderId, $newStatus);
            $courierDAL->logStatusHistory(
                $orderId,
                $oldStatus,
                $newStatus,
                'supplier',
                $supplierId,
                'Supplier fulfillment update (Hub-bound)'
            );

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Order status updated to ' . $validStatuses[$newStatus]['label'] . '.'
            ]);
            exit;
        }
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action or permission denied.']);
        exit;
    }
}

$pageTitle = 'Orders & Fulfillment - Supplier Portal';
$currentPage = 'orders';
require_once __DIR__ . '/partials/supplier-header.php';

$orders = $orderDAL->getBySupplier($supplierId, 100);

// Order Stats Counters
$totalOrders = count($orders);
$pendingOrders = count(array_filter($orders, function($o) {
    $st = strtolower((string)($o['order_status'] ?? $o['status'] ?? 'pending'));
    return in_array($st, ['pending', 'unfulfilled'], true);
}));
$processingOrders = count(array_filter($orders, function($o) {
    $st = strtolower((string)($o['order_status'] ?? $o['status'] ?? ''));
    return $st === 'processing';
}));
$deliveredOrders = count(array_filter($orders, function($o) {
    $st = strtolower((string)($o['order_status'] ?? $o['status'] ?? ''));
    return $st === 'delivered';
}));
?>

<style>
/* Orders Stats Grid */
.order-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
.order-stat-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    text-align: center;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.order-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
.order-stat-card h4 {
    font-size: 26px;
    font-weight: 700;
    color: #1E1510;
    margin: 0;
    line-height: 1.2;
}
.order-stat-card p {
    font-size: 11.5px;
    font-weight: 600;
    color: #64748b;
    margin: 6px 0 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.order-stat-card.pending h4 { color: #ea580c; }
.order-stat-card.processing h4 { color: #2563eb; }
.order-stat-card.delivered h4 { color: #10b981; }

/* Dark Theme Overrides for Stats */
html.dark-theme .order-stat-card,
body.dark-theme .order-stat-card {
    background: #1e1b18;
    border-color: #382c24;
}
html.dark-theme .order-stat-card h4,
body.dark-theme .order-stat-card h4 {
    color: #f1ede8;
}
html.dark-theme .order-stat-card p,
body.dark-theme .order-stat-card p {
    color: #a89f91;
}

/* Status & Payment Dropdown Selects */
.order-status-select, .payment-status-select {
    padding: 6px 10px;
    border: 1.5px solid #cbd5e1;
    border-radius: 8px;
    font-size: 11.5px;
    font-family: 'Poppins', sans-serif;
    background: #ffffff;
    color: #1e293b;
    cursor: pointer;
    outline: none;
    transition: border-color 0.2s;
}
.order-status-select:focus, .payment-status-select:focus {
    border-color: var(--cl-gold, #B37812);
}
html.dark-theme .order-status-select,
html.dark-theme .payment-status-select,
body.dark-theme .order-status-select,
body.dark-theme .payment-status-select {
    background: #241e1a;
    color: #e2dcd5;
    border-color: #4a3b30;
}

/* Badge Count */
.badge-count {
    display: inline-block;
    padding: 3px 9px;
    background: #f1f5f9;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}
html.dark-theme .badge-count,
body.dark-theme .badge-count {
    background: #332720;
    color: #f1ede8;
}

/* Action Buttons */
.btn-view-order {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    background: #eff6ff;
    color: #2563eb !important;
    border: none;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-view-order:hover {
    background: #2563eb;
    color: #ffffff !important;
}

.btn-print-label {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    background: #f8fafc;
    color: #1E1510;
    border: 1.5px solid #cbd5e1;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    font-family: 'Poppins', sans-serif;
}
.btn-print-label:hover {
    background: #1E1510;
    color: #ffffff;
    border-color: #1E1510;
}
html.dark-theme .btn-print-label,
body.dark-theme .btn-print-label {
    background: #2a221d;
    color: #e2dcd5;
    border-color: #4a3b30;
}
html.dark-theme .btn-print-label:hover,
body.dark-theme .btn-print-label:hover {
    background: var(--cl-gold);
    color: #ffffff;
    border-color: var(--cl-gold);
}

.order-number-link {
    font-weight: 700;
    color: var(--cl-gold, #B37812);
    text-decoration: none;
    font-size: 13px;
}
.order-number-link:hover {
    text-decoration: underline;
}

@media (max-width: 820px) {
    .order-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<!-- Page Header -->
<div class="page-header" style="margin-bottom:20px;">
    <div>
        <h1 class="page-title" style="font-size:22px; font-weight:700; color:#1E1510; margin:0 0 4px 0;">Orders</h1>
        <p class="page-subtitle" style="font-size:13px; color:#64748b; margin:0;">Manage customer orders</p>
    </div>
</div>

<!-- Order Stats Cards -->
<div class="order-stats">
    <div class="order-stat-card">
        <h4><?php echo $totalOrders; ?></h4>
        <p>Total Orders</p>
    </div>
    <div class="order-stat-card pending">
        <h4><?php echo $pendingOrders; ?></h4>
        <p>Pending</p>
    </div>
    <div class="order-stat-card processing">
        <h4><?php echo $processingOrders; ?></h4>
        <p>Processing</p>
    </div>
    <div class="order-stat-card delivered">
        <h4><?php echo $deliveredOrders; ?></h4>
        <p>Delivered</p>
    </div>
</div>

<!-- Orders Table Card with DataTables -->
<div class="table-card" style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,0.05); border:1px solid #e2e8f0;">
    <div class="table-responsive">
        <table class="cl-table" id="supplierOrdersTable" style="width:100%;">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Dispatch To</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): 
                    $orderId = (int)$o['id'];
                    $itemsTotal = (float)($o['supplier_items_total'] ?? $o['supplier_subtotal'] ?? $o['total'] ?? 0);
                    $netPayable = isset($o['supplier_net_payable']) && $o['supplier_net_payable'] !== null
                        ? (float)$o['supplier_net_payable']
                        : (isset($o['supplier_net_total']) && $o['supplier_net_total'] !== null
                            ? (float)$o['supplier_net_total']
                            : ($itemsTotal * 0.965));
                    $itemCount = (int)($o['item_count'] ?? 1);
                    $paymentStatus = strtolower((string)($o['payment_status'] ?? 'pending'));
                    $orderStatus = strtolower((string)($o['order_status'] ?? $o['status'] ?? 'pending'));
                    $orderDate = !empty($o['created_at']) ? date('M d, Y', strtotime($o['created_at'])) : '—';
                    $hasReceipt = !empty($o['courier_receipt_path']);
                ?>
                <tr>
                    <!-- 1. Order ID -->
                    <td>
                        <a href="order-detail.php?id=<?php echo $orderId; ?>" class="order-number-link">
                            #<?php echo htmlspecialchars($o['order_number']); ?>
                        </a>
                        <?php if ($hasReceipt): ?>
                            <div style="font-size:10.5px; color:#16a34a; margin-top:2px;" title="Courier Receipt Uploaded">
                                <i class="fas fa-check-circle"></i> Hub Waybill Filed
                            </div>
                        <?php else: ?>
                            <div style="font-size:10.5px; color:#ea580c; margin-top:2px;" title="Action Required: Courier Items to Cinnamon Lanka">
                                <i class="fas fa-exclamation-circle"></i> Courier to Hub Required
                            </div>
                        <?php endif; ?>
                    </td>

                    <!-- 2. Dispatch Hub (Customer details kept private) -->
                    <td>
                        <strong style="font-size:12.5px; display:block; color:#1E1510;"><i class="fas fa-warehouse" style="color:var(--cl-gold); margin-right:4px;"></i> Cinnamon Lanka Hub</strong>
                        <small style="color:#64748b; font-size:11px;">For QC &amp; customer dispatch</small>
                    </td>

                    <!-- 3. Items -->
                    <td>
                        <span class="badge-count"><?php echo $itemCount; ?></span>
                    </td>

                    <!-- 4. Total -->
                    <td>
                        <strong style="font-size:13px; color:#1E1510;">LKR <?php echo number_format($itemsTotal, 0); ?></strong>
                        <small style="display:block; font-size:11px; color:#059669; font-weight:600;">
                            Net: LKR <?php echo number_format($netPayable, 0); ?>
                        </small>
                    </td>

                    <!-- 5. Payment (Read-only badge; editable in Order Detail) -->
                    <td>
                        <?php
                            $payBg = $paymentStatus === 'paid' ? '#ecfdf5' : ($paymentStatus === 'failed' ? '#fef2f2' : '#fff7ed');
                            $payClr = $paymentStatus === 'paid' ? '#059669' : ($paymentStatus === 'failed' ? '#dc2626' : '#ea580c');
                        ?>
                        <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:<?php echo $payBg; ?>; color:<?php echo $payClr; ?>;">
                            <?php echo ucfirst($paymentStatus); ?>
                        </span>
                    </td>

                    <!-- 6. Status (Read-only badge; update via Order Detail) -->
                    <td>
                        <?php $stMeta = lumak_get_order_status_info($orderStatus); ?>
                        <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:<?php echo $stMeta['badge_bg']; ?>; color:<?php echo $stMeta['badge_color']; ?>;">
                            <?php echo htmlspecialchars($stMeta['label']); ?>
                        </span>
                    </td>

                    <!-- 7. Date -->
                    <td>
                        <small style="color:#64748b; font-size:11.5px;"><?php echo $orderDate; ?></small>
                    </td>

                    <!-- 8. Actions -->
                    <td style="text-align:right; white-space:nowrap;">
                        <?php
                            $ordCountry = strtoupper(trim((string)($o['shipping_country'] ?? 'LK')));
                            $isLkOrder = ($ordCountry === '' || $ordCountry === 'LK' || strcasecmp($ordCountry, 'Sri Lanka') === 0);
                        ?>
                        <a href="order-detail.php?id=<?php echo $orderId; ?>" class="btn-view-order" title="View Order & Courier to Hub">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <?php if ($isLkOrder): ?>
                            <button type="button" onclick="printPackingSlip(<?php echo $orderId; ?>)" class="btn-view-order" style="margin-left:4px; cursor:pointer; background:#f8fafc; color:#1E1510; border:1px solid #cbd5e1;" title="Print Packing Slip (Sri Lanka)">
                                <i class="fas fa-file-alt" style="color:#B37812;"></i>
                            </button>
                            <button type="button" onclick="printLabel(<?php echo $orderId; ?>)" class="btn-view-order" style="margin-left:4px; cursor:pointer; background:#FAF6EE; color:#96600A; border:1px solid #ead7b7;" title="Print Shipping Label (Sri Lanka)">
                                <i class="fas fa-tag"></i>
                            </button>
                        <?php endif; ?>
                        <?php if (!$hasReceipt): ?>
                            <a href="order-detail.php?id=<?php echo $orderId; ?>#courierUpload" class="btn-gold" style="font-size:11px; padding:5px 8px; margin-left:4px;" title="Upload Courier Waybill">
                                <i class="fas fa-upload"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Print Packing Slip Popup
function printPackingSlip(orderId) {
    window.open('<?php echo BASE_URL; ?>supplier/print-packing-slip.php?id=' + orderId, '_blank', 'width=800,height=960');
}

// Print Shipping Label Popup
function printLabel(orderId) {
    window.open('<?php echo BASE_URL; ?>supplier/print-label.php?id=' + orderId, '_blank', 'width=520,height=760');
}

// Live AJAX Payment Status Update
function updatePaymentStatus(orderId, value) {
    var formData = new FormData();
    formData.append('action', 'update_payment');
    formData.append('order_id', orderId);
    formData.append('payment_status', value);

    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        showToast(result.success, result.message || 'Payment status updated!');
    })
    .catch(function() {
        showToast(false, 'Network error. Please try again.');
    });
}

// Live AJAX Fulfillment Status Update
function updateOrderStatus(selectEl, orderId) {
    var prevStatus = selectEl.getAttribute('data-prev-status') || 'pending';
    var newStatus = selectEl.value;

    var formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('order_id', orderId);
    formData.append('new_status', newStatus);

    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result.success) {
            selectEl.setAttribute('data-prev-status', newStatus);
            showToast(true, result.message || 'Order status updated!');
        } else {
            // Revert dropdown if policy blocked (e.g. Missing Courier Receipt)
            selectEl.value = prevStatus;
            showToast(false, result.message || 'Status update blocked.');
            if (result.message && result.message.indexOf('courier receipt') !== -1) {
                if (confirm(result.message + "\n\nWould you like to open the order upload page now?")) {
                    window.location.href = 'order-detail.php?id=' + orderId + '#courierUpload';
                }
            }
        }
    })
    .catch(function() {
        selectEl.value = prevStatus;
        showToast(false, 'Network error. Please try again.');
    });
}

// Toast Notification
function showToast(isSuccess, message) {
    var toast = document.createElement('div');
    toast.style.cssText = 'position:fixed; bottom:30px; right:30px; z-index:99999; background:#fff; color:' + 
        (isSuccess ? '#16a34a' : '#dc2626') + 
        '; padding:14px 20px; border-radius:12px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:10px; box-shadow:0 8px 30px rgba(0,0,0,0.14); border-left:4px solid ' + 
        (isSuccess ? '#16a34a' : '#dc2626') + 
        '; font-family:Poppins,sans-serif; animation:toastIn 0.35s ease;';
    toast.innerHTML = '<i class="fas fa-' + (isSuccess ? 'check-circle' : 'exclamation-circle') + '"></i> ' + message;
    document.body.appendChild(toast);
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.4s ease';
        setTimeout(function() { toast.remove(); }, 400);
    }, 3500);
}

// DataTables Initialization
$(document).ready(function() {
    if ($.fn.DataTable.isDataTable('#supplierOrdersTable')) {
        $('#supplierOrdersTable').DataTable().destroy();
    }
    $('#supplierOrdersTable').DataTable({
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[6, 'desc']],
        columnDefs: [{ orderable: false, targets: [7] }],
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ orders",
            paginate: { previous: "‹", next: "›" }
        }
    });
});
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
