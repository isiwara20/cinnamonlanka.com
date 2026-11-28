<?php
/**
 * Verified Sri Lankan Brands & Suppliers Directory
 */
$pageTitle = 'Verified Sri Lankan Brands & Suppliers - Cinnamon Lanka';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/dal/SupplierDAL.php';
require_once __DIR__ . '/dal/ProductDAL.php';
require_once __DIR__ . '/views/partials/header.php';
require_once __DIR__ . '/views/partials/category-nav.php';

$supplierDAL = new SupplierDAL();
$productDAL = new ProductDAL();
$suppliers = $supplierDAL->getAll('verified');
?>

<div style="background:linear-gradient(135deg, #1E1510 0%, #2A1D16 100%); color:#fff; padding:45px 20px; text-align:center;">
    <div style="max-width:800px; margin:0 auto;">
        <span style="font-size:12px; text-transform:uppercase; letter-spacing:2px; color:var(--cl-gold); font-weight:700;">
            🇱🇰 Authentic Ceylon Producers
        </span>
        <h1 style="font-size:32px; font-weight:800; color:#ffffff; margin:10px 0 12px;">
            Verified Sri Lankan Suppliers & Brands
        </h1>
        <p style="font-size:15px; color:#D6C8B4; line-height:1.6;">
            Every seller on Cinnamon Lanka is verified with valid business credentials, estate origin, and Ceylon quality guarantees. Every purchase supports a Sri Lankan entrepreneur.
        </p>
    </div>
</div>

<div class="container" style="max-width:1140px; margin:40px auto; padding:0 20px;">
    <?php if (empty($suppliers)): ?>
        <div style="text-align:center; padding:60px 20px; color:#94a3b8;">
            <p>No verified brands listed currently.</p>
        </div>
    <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:24px;">
            <?php foreach ($suppliers as $s): 
                $supplierProducts = $productDAL->getBySupplier($s['id']);
                $approvedProducts = array_filter($supplierProducts, fn($p) => ($p['approval_status'] ?? '') === 'approved');
            ?>
                <div style="background:#fff; border-radius:14px; border:1px solid #e2e8f0; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.04); display:flex; flex-direction:column; justify-content:space-between;">
                    <div style="padding:24px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px;">
                            <div>
                                <span style="font-size:11px; background:#dcfce7; color:#15803d; padding:3px 8px; border-radius:12px; font-weight:600;">
                                    <i class="fas fa-check-circle"></i> Verified Supplier
                                </span>
                                <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:8px 0 2px;">
                                    <?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?>
                                </h3>
                                <span style="font-size:11px; color:var(--cl-gold); font-family:monospace;"><?php echo htmlspecialchars($s['supplier_code']); ?></span>
                            </div>
                            <div style="width:48px; height:48px; border-radius:10px; background:var(--cl-gold); color:#fff; display:flex; align-items:center; justify-content:center; font-size:20px; font-weight:700;">
                                <?php echo strtoupper(substr($s['business_name'] ?: $s['full_name'], 0, 1)); ?>
                            </div>
                        </div>

                        <div style="font-size:13px; color:#64748b; margin-bottom:16px;">
                            <i class="fas fa-map-marker-alt" style="color:var(--cl-gold); margin-right:6px;"></i>
                            <span><?php echo htmlspecialchars($s['district'] ?? 'Sri Lanka'); ?>, Sri Lanka</span>
                        </div>

                        <div style="background:#f8fafc; border-radius:8px; padding:12px; font-size:12.5px; color:#475569; margin-bottom:16px;">
                            <div><strong>Products in Catalog:</strong> <?php echo count($approvedProducts); ?> items</div>
                            <div style="margin-top:2px;"><strong>Specialty:</strong> Pure Ceylon Alba & Continental Cinnamon, Spices</div>
                        </div>
                    </div>

                    <div style="padding:16px 24px; background:#fafafa; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                        <a href="shop.php?supplier=<?php echo $s['id']; ?>" style="color:var(--cl-gold); font-size:13px; font-weight:600; text-decoration:none;">
                            View Products &rarr;
                        </a>
                        <a href="rfq.php?supplier_id=<?php echo $s['id']; ?>" style="background:var(--cl-gold); color:#fff; padding:6px 14px; border-radius:6px; font-size:12px; font-weight:600; text-decoration:none;">
                            Request Wholesale Quote
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
