<?php
/**
 * Supplier Portal — Official Order Packing Slip
 * Printable warehouse & dispatch packing slip for orders containing supplier products.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../helpers/images.php';

if (empty($_SESSION['supplier_id'])) {
    http_response_code(403);
    exit('Unauthorized access.');
}

http_response_code(403);
exit('Packing slips containing customer details are printed exclusively from the Cinnamon Lanka Admin Portal after hub inspection. Please courier items directly to Cinnamon Lanka Central Hub.');

$supplierId = (int)$_SESSION['supplier_id'];
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    exit('Invalid order ID.');
}

$orderDAL = new OrderDAL();
$order = $orderDAL->getById($orderId);

if (!$order) {
    exit('Order not found.');
}

$supplierDAL = new SupplierDAL();
$currentSupplier = $supplierDAL->getById($supplierId);

$items = $orderDAL->getOrderItems($orderId);

// Filter items belonging to this supplier (or check product ownership fallback)
$supplierItems = array_filter($items, fn($it) => (int)($it['supplier_id'] ?? 0) === $supplierId);

if (empty($supplierItems)) {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("SELECT oi.* FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = :oid AND p.supplier_id = :sid");
    $stmt->execute([':oid' => $orderId, ':sid' => $supplierId]);
    $supplierItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (empty($supplierItems)) {
    exit('Access denied: No items in this order belong to your supplier account.');
}

$totalQty = (int)array_sum(array_column($supplierItems, 'quantity'));

$shippingName = $order['shipping_name'] ?? $order['full_name'] ?? 'Valued Customer';
$shippingAddr = $order['shipping_address'] ?? trim(($order['address_1'] ?? '') . ' ' . ($order['address_2'] ?? ''));
$shippingCity = $order['shipping_city'] ?? $order['city'] ?? '';
$shippingDistrict = $order['district'] ?? '';
$shippingPostal = $order['shipping_postal_code'] ?? $order['postal_code'] ?? '';
$shippingCountry = $order['shipping_country'] ?? 'Sri Lanka';
$shippingPhone = $order['shipping_phone'] ?? $order['phone'] ?? '';

$supplierBusinessName = !empty($currentSupplier['business_name']) ? $currentSupplier['business_name'] : (!empty($currentSupplier['full_name']) ? $currentSupplier['full_name'] : 'Verified Supplier');
$supplierCode = $currentSupplier['supplier_code'] ?? 'SL-SUP-0000';

$logoUrl = asset_image_url('assets/images/logo.png');
$barcodeValue = preg_replace('/\s+/', '', (string)$order['order_number']);

function packing_slip_barcode_svg(string $value): string
{
    $value = preg_replace('/\s+/', '', $value);
    if ($value === '') $value = '0';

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
    <title>Packing Slip — #<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            padding: 24px;
            font-size: 13px;
            line-height: 1.5;
        }

        .slip-controls {
            max-width: 800px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
            font-family: inherit;
        }
        .btn-print { background: #B37812; color: #fff; box-shadow: 0 2px 8px rgba(179,120,18,0.3); }
        .btn-print:hover { background: #96600A; }
        .btn-close { background: #e2e8f0; color: #334155; }
        .btn-close:hover { background: #cbd5e1; }

        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 40px 44px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }

        /* Header */
        .slip-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 24px;
            border-bottom: 2px solid #1E1510;
            margin-bottom: 24px;
        }

        .slip-brand {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .slip-logo {
            max-height: 60px;
            max-width: 140px;
            object-fit: contain;
        }

        .slip-company-info h2 {
            font-size: 18px;
            font-weight: 700;
            color: #1E1510;
            margin-bottom: 2px;
        }

        .slip-company-info p {
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.4;
        }

        .slip-title-box {
            text-align: right;
        }

        .slip-main-title {
            font-size: 26px;
            font-weight: 800;
            color: #B37812;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .slip-meta-line {
            font-size: 12px;
            color: #475569;
        }
        .slip-meta-line strong {
            color: #1E1510;
        }

        /* Address Grid */
        .address-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 28px;
        }

        .address-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px 18px;
        }

        .address-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #B37812;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .address-name {
            font-size: 14px;
            font-weight: 700;
            color: #1E1510;
            margin-bottom: 4px;
        }

        .address-body {
            font-size: 12px;
            color: #475569;
            line-height: 1.5;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        .items-table th {
            background: #1E1510;
            color: #ffffff;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 12px;
            text-align: left;
        }

        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12.5px;
        }

        .items-table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .item-check-box {
            width: 18px;
            height: 18px;
            border: 1.5px solid #94a3b8;
            border-radius: 4px;
            display: inline-block;
        }

        /* Summary & Sign-off */
        .slip-footer-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 24px;
            margin-top: 10px;
            padding-top: 18px;
            border-top: 1px dashed #cbd5e1;
        }

        .notes-box {
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.5;
        }

        .notes-box strong {
            color: #1E1510;
        }

        .sign-box {
            display: flex;
            flex-direction: column;
            gap: 16px;
            text-align: right;
        }

        .sign-line {
            border-bottom: 1px solid #94a3b8;
            height: 24px;
            margin-top: 10px;
        }

        .barcode-section {
            margin-top: 26px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .barcode-svg {
            max-width: 200px;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .slip-controls {
                display: none !important;
            }
            .slip-container {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            @page {
                margin: 15mm;
                size: portrait;
            }
        }
    </style>
</head>
<body>

    <div class="slip-controls">
        <a href="javascript:window.close()" class="btn-action btn-close">
            <i class="fas fa-times"></i> Close Window
        </a>
        <button type="button" onclick="window.print()" class="btn-action btn-print">
            <i class="fas fa-print"></i> Print Packing Slip
        </button>
    </div>

    <div class="slip-container">
        <!-- Header -->
        <div class="slip-header">
            <div class="slip-brand">
                <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="<?php echo htmlspecialchars(SITE_NAME); ?>" class="slip-logo">
                <div class="slip-company-info">
                    <h2><?php echo htmlspecialchars(STORE_OWNER); ?></h2>
                    <p>
                        Ceylon Spice Plantation Hub<br>
                        <?php echo htmlspecialchars(STORE_LOCATION); ?><br>
                        Hotline: <?php echo htmlspecialchars(STORE_PHONE_1); ?> &bull; Web: cinnamonlanka.com
                    </p>
                </div>
            </div>
            <div class="slip-title-box">
                <div class="slip-main-title">Packing Slip</div>
                <div class="slip-meta-line">Order Reference: <strong>#<?php echo htmlspecialchars($order['order_number']); ?></strong></div>
                <div class="slip-meta-line">Date Placed: <strong><?php echo date('M d, Y', strtotime($order['created_at'])); ?></strong></div>
                <div class="slip-meta-line">Shipping Method: <strong><?php echo strtoupper((string)($order['delivery_method'] ?? 'Standard Courier')); ?></strong></div>
            </div>
        </div>

        <!-- Addresses -->
        <div class="address-grid">
            <!-- Ship To -->
            <div class="address-card">
                <div class="address-title">
                    <i class="fas fa-map-marker-alt"></i> Ship To Destination
                </div>
                <div class="address-name"><?php echo htmlspecialchars($shippingName); ?></div>
                <div class="address-body">
                    <?php if (!empty($shippingAddr)): ?>
                        <?php echo htmlspecialchars($shippingAddr); ?><br>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($shippingCity); ?><?php echo !empty($shippingDistrict) ? ', ' . htmlspecialchars($shippingDistrict) : ''; ?> <?php echo htmlspecialchars($shippingPostal); ?><br>
                    <strong><?php echo htmlspecialchars($shippingCountry); ?></strong><br>
                    <?php if (!empty($shippingPhone)): ?>
                        <span>Phone: <?php echo htmlspecialchars($shippingPhone); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dispatched From -->
            <div class="address-card">
                <div class="address-title">
                    <i class="fas fa-warehouse"></i> Dispatch &amp; Supplier Origin
                </div>
                <div class="address-name"><?php echo htmlspecialchars($supplierBusinessName); ?></div>
                <div class="address-body">
                    Registered Supplier Code: <strong><?php echo htmlspecialchars($supplierCode); ?></strong><br>
                    Inspection Origin: Batapola Plantation Hub<br>
                    Country: Sri Lanka (Origin of True Ceylon Cinnamon)<br>
                    Total Packed Quantity: <strong><?php echo $totalQty; ?> unit(s)</strong>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:40px; text-align:center;">Packed</th>
                    <th>Product &amp; Specification</th>
                    <th>Variant / Grade</th>
                    <th style="width:90px; text-align:center;">Qty Ordered</th>
                    <th style="width:90px; text-align:center;">Qty Packed</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($supplierItems as $item): ?>
                <tr>
                    <td style="text-align:center;">
                        <span class="item-check-box"></span>
                    </td>
                    <td>
                        <strong style="color:#1E1510;"><?php echo htmlspecialchars($item['product_name']); ?></strong>
                        <?php if (!empty($item['product_id'])): ?>
                            <div style="font-size:11px; color:#64748b;">Item SKU/ID: CL-PROD-<?php echo (int)$item['product_id']; ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo !empty($item['variation_label']) ? htmlspecialchars($item['variation_label']) : 'Standard Export Grade'; ?>
                    </td>
                    <td style="text-align:center; font-weight:700;">
                        <?php echo (int)$item['quantity']; ?>
                    </td>
                    <td style="text-align:center; font-weight:700; color:#10b981;">
                        <?php echo (int)$item['quantity']; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Footer / Instructions -->
        <div class="slip-footer-grid">
            <div class="notes-box">
                <p><strong>Packing &amp; Handling Instructions:</strong></p>
                <p>1. Ensure moisture-barrier foil seal is 100% intact before packaging.<br>
                   2. Handle with care. Genuine Ceylon Cinnamon quills are delicate and brittle.<br>
                   3. Verify courier waybill barcode matches order reference before handover.</p>
                <?php if (!empty($order['notes'])): ?>
                    <p style="margin-top:8px; padding:6px 10px; background:#fffbeb; border:1px solid #fde68a; border-radius:6px;">
                        <strong>Customer Order Notes:</strong> &ldquo;<?php echo htmlspecialchars($order['notes']); ?>&rdquo;
                    </p>
                <?php endif; ?>
            </div>

            <div class="sign-box">
                <div>
                    <span style="font-size:11px; color:#64748b;">Warehouse Inspector:</span>
                    <div class="sign-line"></div>
                </div>
                <div>
                    <span style="font-size:11px; color:#64748b;">Quality Verification Date:</span>
                    <div class="sign-line"></div>
                </div>
            </div>
        </div>

        <!-- Barcode & Stamp -->
        <div class="barcode-section">
            <div style="font-size:11px; color:#64748b;">
                <i class="fas fa-certificate" style="color:#B37812;"></i> Certified Pure Ceylon Cinnamon &bull; Ultra-Low Coumarin (&lt;0.004%)
            </div>
            <div style="text-align:right;">
                <div class="barcode-svg">
                    <?php echo packing_slip_barcode_svg($barcodeValue); ?>
                </div>
                <div style="font-size:10px; font-weight:700; letter-spacing:1px; margin-top:2px;">
                    *<?php echo htmlspecialchars($barcodeValue); ?>*
                </div>
            </div>
        </div>
    </div>

</body>
</html>
