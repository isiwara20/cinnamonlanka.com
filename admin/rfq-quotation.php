<?php
/**
 * Admin Portal — Printable B2B Wholesale Proforma Quotation (Feature 44)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/RfqDAL.php';
require_once __DIR__ . '/../services/CourierApiService.php';
require_once __DIR__ . '/../helpers/images.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    exit('Unauthorized');
}

$rfqId = (int)($_GET['id'] ?? 0);
if ($rfqId <= 0) {
    exit('Invalid RFQ ID.');
}

$rfqDAL = new RfqDAL();
$rfq = $rfqDAL->getById($rfqId);
if (!$rfq) {
    exit('Wholesale RFQ record not found.');
}

$hub = (new CourierApiService())->getHubDispatchAddress();
$logoUrl = asset_image_url('assets/images/logo.png');

$qtNum = !empty($rfq['quotation_number']) ? $rfq['quotation_number'] : ('QT-' . date('Y') . '-' . str_pad((string)$rfq['id'], 4, '0', STR_PAD_LEFT));
$rfqNum = $rfq['rfq_number'] ?? ('RFQ-' . $rfq['id']);
$currency = $rfq['quoted_currency'] ?: ($rfq['currency'] ?: 'USD');
$unit = $rfq['quoted_unit'] ?: ($rfq['unit'] ?: 'kg');
$quotedPrice = isset($rfq['quoted_price']) ? (float)$rfq['quoted_price'] : 0.0;
$qtyRaw = trim((string)($rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk'));
$qtyNumeric = is_numeric($qtyRaw) ? (float)$qtyRaw : 0.0;
$estLineTotal = ($quotedPrice > 0 && $qtyNumeric > 0 && stripos($unit, 'total') === false) ? ($quotedPrice * $qtyNumeric) : $quotedPrice;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proforma Quotation <?php echo htmlspecialchars($qtNum); ?> — Cinnamon Lanka</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', Arial, sans-serif; background: #f1f5f9; color: #1e293b; padding: 24px; font-size: 13px; line-height: 1.55; }
        .controls { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; font-family: inherit; }
        .btn-print { background: #B37812; color: #fff; }
        .btn-close { background: #fff; color: #475569; border: 1px solid #cbd5e1; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 12px; border: 1px solid #cbd5e1; padding: 36px 40px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #B37812; padding-bottom: 20px; margin-bottom: 24px; }
        .brand-logo { max-height: 52px; width: auto; object-fit: contain; margin-bottom: 6px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 18px; }
        .box h4 { font-size: 11px; text-transform: uppercase; letter-spacing: 0.7px; color: #B37812; margin-bottom: 8px; }
        table.quote-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        table.quote-table th { background: #1E1510; color: #fff; padding: 10px 14px; font-size: 11px; text-transform: uppercase; text-align: left; }
        table.quote-table td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; }
        .terms-box { background: #FFFDF8; border: 1px solid #ead7b7; border-radius: 10px; padding: 16px 18px; margin-bottom: 20px; }
        @media print { body { background: #fff; padding: 0; } .controls { display: none !important; } .sheet { border: none; border-radius: 0; padding: 18px; max-width: 100%; } }
    </style>
</head>
<body>
    <div class="controls">
        <span style="font-size:12px; color:#64748b; font-weight:600;"><i class="fas fa-file-invoice-dollar" style="color:#B37812;"></i> Cinnamon Lanka B2B Export Quotation</span>
        <div style="display:flex; gap:10px;">
            <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> Print / Save PDF</button>
            <button onclick="window.close()" class="btn btn-close"><i class="fas fa-times"></i> Close</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Cinnamon Lanka" class="brand-logo">
                <div style="font-size:12px; color:#475569;">
                    <strong><?php echo htmlspecialchars($hub['name']); ?></strong><br>
                    <?php echo htmlspecialchars($hub['address']); ?><br>
                    Tel: <?php echo htmlspecialchars($hub['phone']); ?> &bull; <?php echo htmlspecialchars($hub['email']); ?>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:22px; font-weight:800; color:#1E1510;">PROFORMA QUOTATION</div>
                <div style="font-size:13px; color:#475569; margin-top:4px;">
                    Quotation #: <strong style="color:#B37812;"><?php echo htmlspecialchars($qtNum); ?></strong><br>
                    RFQ Ref: <strong><?php echo htmlspecialchars($rfqNum); ?></strong><br>
                    Issued: <?php echo !empty($rfq['quoted_at']) ? date('M d, Y', strtotime($rfq['quoted_at'])) : date('M d, Y'); ?><br>
                    <?php if (!empty($rfq['valid_until'])): ?>
                        Valid Until: <strong><?php echo date('M d, Y', strtotime($rfq['valid_until'])); ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="box">
                <h4><i class="fas fa-building"></i> Prepared For (Buyer)</h4>
                <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer'); ?></div>
                <?php if (!empty($rfq['company_name'])): ?>
                    <div style="font-weight:600; color:#334155;"><?php echo htmlspecialchars($rfq['company_name']); ?></div>
                <?php endif; ?>
                <div style="font-size:12.5px; color:#475569; margin-top:4px;">
                    Email: <?php echo htmlspecialchars($rfq['email'] ?? ''); ?><br>
                    Phone / WhatsApp: <?php echo htmlspecialchars($rfq['phone'] ?: 'N/A'); ?><br>
                    Destination Country: <strong><?php echo htmlspecialchars($rfq['country'] ?? 'International'); ?></strong>
                </div>
            </div>
            <div class="box">
                <h4><i class="fas fa-ship"></i> Commercial &amp; Logistics Terms</h4>
                <div style="font-size:12.5px; color:#475569; line-height:1.7;">
                    Destination Port / Airport: <strong><?php echo htmlspecialchars($rfq['destination_port'] ?: 'Standard CIF / FOB'); ?></strong><br>
                    Delivery Terms: <strong><?php echo htmlspecialchars($rfq['delivery_terms'] ?: 'FOB Colombo'); ?></strong><br>
                    Estimated Lead Time: <strong><?php echo htmlspecialchars($rfq['quoted_lead_time'] ?: '10-14 business days'); ?></strong><br>
                    <?php if (!empty($rfq['supplier_name'])): ?>
                        Source Producer: <strong><?php echo htmlspecialchars($rfq['supplier_name']); ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <table class="quote-table">
            <thead>
                <tr>
                    <th>Product Description</th>
                    <th>Requested Volume</th>
                    <th>Quoted Unit Price</th>
                    <th style="text-align:right;">Estimated Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong style="color:#0f172a;"><?php echo htmlspecialchars($rfq['product_name'] ?? $rfq['catalog_product_name'] ?? 'Ceylon Export Product'); ?></strong>
                        <?php if (!empty($rfq['packaging_requirements'])): ?>
                            <div style="font-size:11.5px; color:#64748b; margin-top:3px;"><strong>Packaging:</strong> <?php echo htmlspecialchars($rfq['packaging_requirements']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($rfq['specifications'])): ?>
                            <div style="font-size:11.5px; color:#64748b; margin-top:2px;"><strong>Specs:</strong> <?php echo htmlspecialchars($rfq['specifications']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars(trim($qtyRaw . (!empty($rfq['unit']) && !str_contains($qtyRaw, (string)$rfq['unit']) ? ' ' . $rfq['unit'] : ''))); ?></td>
                    <td><strong><?php echo $quotedPrice > 0 ? htmlspecialchars($currency . ' ' . number_format($quotedPrice, 2) . ' / ' . $unit) : 'TBD'; ?></strong></td>
                    <td style="text-align:right;"><strong style="color:#059669; font-size:14px;"><?php echo $estLineTotal > 0 ? htmlspecialchars($currency . ' ' . number_format($estLineTotal, 2)) : 'TBD'; ?></strong></td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($rfq['quoted_notes']) || !empty($rfq['admin_notes'])): ?>
        <div class="terms-box">
            <h4 style="font-size:11px; text-transform:uppercase; color:#96600A; margin-bottom:6px;">Quotation Notes &amp; Export Terms</h4>
            <div style="font-size:12.5px; color:#334155; white-space:pre-wrap;"><?php echo htmlspecialchars($rfq['quoted_notes'] ?: $rfq['admin_notes']); ?></div>
        </div>
        <?php endif; ?>

        <div style="font-size:11.5px; color:#64748b; border-top:1px solid #e2e8f0; padding-top:14px; text-align:center;">
            Generated by Cinnamon Lanka B2B Export Desk &bull; Document Reference <?php echo htmlspecialchars($qtNum); ?>
        </div>
    </div>
</body>
</html>
