<?php
/**
 * Admin Portal — Official Order Packing Slip
 * Printed by Cinnamon Lanka Admin after receiving and inspecting supplier shipments before dispatch to customer.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../services/CourierApiService.php';
require_once __DIR__ . '/../helpers/images.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    exit('Unauthorized access.');
}

$orderDAL = new OrderDAL();
$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    exit('Invalid order ID.');
}

$order = $orderDAL->getById($orderId);
if (!$order) {
    exit('Order not found.');
}

$items = $orderDAL->getOrderItems($orderId);
$totalQty = (int)array_sum(array_column($items, 'quantity'));
$hubAddress = (new CourierApiService())->getHubDispatchAddress();

$shippingName = $order['shipping_name'] ?? $order['full_name'] ?? 'Customer';
$shippingAddr = trim(($order['address_1'] ?? '') . (!empty($order['address_2']) ? ', ' . $order['address_2'] : ''));
$shippingCity = $order['city'] ?? '';
$shippingDistrict = $order['district'] ?? '';
$shippingPostal = $order['postal_code'] ?? '';
$shippingCountry = $order['shipping_country'] ?? 'Sri Lanka';
$shippingPhone = $order['phone'] ?? '';

$logoUrl = asset_image_url('assets/images/logo.png');
$barcodeValue = preg_replace('/\s+/', '', (string)$order['order_number']);

function admin_packing_slip_barcode_svg(string $value): string
{
    $value = preg_replace('/\s+/', '', $value);
    if ($value === '') {
        $value = '0';
    }
    $height = 42;
    $quiet = 6;
    $x = $quiet;
    $bars = '';
    $appendBar = static function (int $width, bool $draw) use (&$bars, &$x, $height): void {
        if ($draw) {
            $bars .= '<rect x="' . $x . '" y="0" width="' . $width . '" height="' . $height . '" fill="#000"/>';
        }
        $x += $width + 1;
    };
    foreach ([2, 1, 1, 2, 1, 3] as $width) { $appendBar($width, true); }
    $appendBar(2, false);
    foreach (str_split($value) as $char) {
        $code = ord($char);
        for ($bit = 0; $bit < 6; $bit++) {
            $appendBar((($code + $bit) % 3) + 1, ($code + $bit) % 2 === 0);
        }
    }
    foreach ([2, 1, 1, 1, 2] as $width) { $appendBar($width, true); }
    $width = $x + $quiet;
    return '<svg viewBox="0 0 ' . $width . ' ' . $height . '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Barcode">' . $bars . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Packing Slip — #<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', Arial, sans-serif; background: #f1f5f9; color: #1e293b; padding: 24px; font-size: 13px; line-height: 1.5; }
        .slip-controls { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn-action { display: inline-flex; align-items: center; gap: 8px; padding: 9px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; border: none; font-family: inherit; }
        .btn-print { background: #B37812; color: #fff; }
        .btn-close { background: #fff; color: #475569; border: 1px solid #cbd5e1; }
        .slip-sheet { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 12px; border: 1px solid #cbd5e1; padding: 36px 40px; }
        .slip-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #1E1510; padding-bottom: 20px; margin-bottom: 24px; }
        .brand-logo { max-height: 52px; width: auto; object-fit: contain; margin-bottom: 6px; }
        .doc-title { font-size: 24px; font-weight: 800; color: #1E1510; text-transform: uppercase; letter-spacing: 0.5px; text-align: right; }
        .address-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 26px; }
        .address-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 20px; }
        .address-label { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #B37812; margin-bottom: 8px; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        .items-table th { background: #1E1510; color: #fff; padding: 10px 14px; font-size: 11px; text-transform: uppercase; text-align: left; }
        .items-table td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .qc-box { border: 1.5px dashed #B37812; background: #FFFDF8; border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .barcode-block { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 18px; }
        .barcode-wrap svg { width: 220px; height: 42px; display: block; }
        @media print { body { background: #fff; padding: 0; } .slip-controls { display: none !important; } .slip-sheet { border: none; border-radius: 0; padding: 16px; max-width: 100%; } }
    </style>
</head>
<body>
    <div class="slip-controls">
        <span style="font-size:12px; color:#64748b; font-weight:600;"><i class="fas fa-clipboard-check" style="color:#B37812;"></i> Cinnamon Lanka Hub Inspection &amp; Dispatch Packing Slip</span>
        <div style="display:flex; gap:10px;">
            <a href="<?php echo BASE_URL; ?>admin/print-label.php?id=<?php echo (int)$order['id']; ?>" target="_blank" class="btn-action" style="background:#1E1510; color:#fff;"><i class="fas fa-tag"></i> Open Shipping Label</a>
            <button onclick="window.print()" class="btn-action btn-print"><i class="fas fa-print"></i> Print Packing Slip</button>
            <button onclick="window.close()" class="btn-action btn-close"><i class="fas fa-times"></i> Close</button>
        </div>
    </div>

    <div class="slip-sheet">
        <div class="slip-header">
            <div>
                <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Cinnamon Lanka" class="brand-logo">
                <div style="font-size:12px; color:#475569;">
                    <strong><?php echo htmlspecialchars($hubAddress['name']); ?></strong><br>
                    <?php echo htmlspecialchars($hubAddress['address']); ?><?php echo !empty($hubAddress['city']) ? ', ' . htmlspecialchars($hubAddress['city']) : ''; ?><br>
                    Tel: <?php echo htmlspecialchars($hubAddress['phone']); ?>
                </div>
            </div>
            <div style="text-align:right;">
                <div class="doc-title">PACKING SLIP</div>
                <div style="font-size:13px; color:#475569;">
                    Order: <strong>#<?php echo htmlspecialchars($order['order_number']); ?></strong><br>
                    Date: <?php echo date('M d, Y', strtotime($order['created_at'])); ?><br>
                    Dispatch Mode: <?php echo htmlspecialchars(ucfirst($order['delivery_method'] ?? 'Standard')); ?>
                </div>
            </div>
        </div>

        <div class="address-grid">
            <div class="address-box">
                <div class="address-label"><i class="fas fa-warehouse"></i> Inspected &amp; Dispatched By</div>
                <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($hubAddress['name']); ?></div>
                <div style="font-size:12.5px; color:#475569;">
                    <?php echo htmlspecialchars($hubAddress['address']); ?><?php echo !empty($hubAddress['city']) ? ', ' . htmlspecialchars($hubAddress['city']) : ''; ?><br>
                    Courier: <?php echo htmlspecialchars($order['courier_company'] ?: 'To be assigned'); ?><br>
                    <?php if (!empty($order['tracking_id'])): ?>Tracking: <strong><?php echo htmlspecialchars($order['tracking_id']); ?></strong><?php endif; ?>
                </div>
            </div>

            <div class="address-box">
                <div class="address-label"><i class="fas fa-user"></i> Ship To (Customer)</div>
                <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($shippingName); ?></div>
                <div style="font-size:12.5px; color:#475569;">
                    <?php echo htmlspecialchars($shippingAddr); ?><br>
                    <?php echo htmlspecialchars(implode(', ', array_filter([$shippingCity, $shippingDistrict, $shippingPostal]))); ?><br>
                    <strong><?php echo htmlspecialchars($shippingCountry); ?></strong><br>
                    Tel: <?php echo htmlspecialchars($shippingPhone); ?>
                </div>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:45px; text-align:center;">QC</th>
                    <th>Product Description</th>
                    <th>Supplier Origin</th>
                    <th style="width:90px; text-align:center;">Qty</th>
                    <th style="width:120px; text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="text-align:center;"><span style="display:inline-block; width:16px; height:16px; border:1.5px solid #64748b; border-radius:3px;"></span></td>
                    <td>
                        <strong><?php echo htmlspecialchars($it['product_name']); ?></strong>
                        <?php if (!empty($it['variation_label'])): ?>
                            <div style="font-size:11.5px; color:#64748b;"><?php echo htmlspecialchars($it['variation_label']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:12px; color:#475569;">
                        <?php echo htmlspecialchars($it['supplier_name'] ?? 'Cinnamon Lanka'); ?>
                        <?php if (!empty($it['supplier_code'])): ?><div style="font-size:11px; color:#94a3b8; font-family:monospace;"><?php echo htmlspecialchars($it['supplier_code']); ?></div><?php endif; ?>
                    </td>
                    <td style="text-align:center; font-weight:700;"><?php echo (int)$it['quantity']; ?></td>
                    <td style="text-align:right; font-weight:600;">LKR <?php echo number_format((float)$it['total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="qc-box">
            <div>
                <strong style="color:#1E1510; font-size:13px;">Hub Quality Inspection &amp; Packing Verification</strong>
                <div style="font-size:12px; color:#64748b;">Verify item count (<strong><?php echo $totalQty; ?> unit(s)</strong>), packaging integrity, and export labeling prior to customer dispatch.</div>
            </div>
            <div style="font-size:12px; color:#475569;">
                Inspected By: _______________________ &nbsp; Date: ____/____/20____
            </div>
        </div>

        <div class="barcode-block">
            <div style="font-size:11.5px; color:#64748b;">Thank you for supporting authentic Sri Lankan producers with <?php echo htmlspecialchars(SITE_NAME); ?>.</div>
            <div class="barcode-wrap">
                <?php echo admin_packing_slip_barcode_svg($barcodeValue); ?>
                <div style="text-align:center; font-family:monospace; font-size:11px; font-weight:700; letter-spacing:2px; margin-top:4px;">#<?php echo htmlspecialchars($order['order_number']); ?></div>
            </div>
        </div>
    </div>
</body>
</html>
