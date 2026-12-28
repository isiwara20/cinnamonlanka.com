<?php
/**
 * Supplier Portal - Products Listing
 */
$pageTitle = 'My Products';
$currentPage = 'products';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/ProductDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$productDAL = new ProductDAL();
$products = $productDAL->getBySupplier($supplierId);
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <div>
        <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">Export Product Catalog</h3>
        <p style="font-size:13px; color:#64748b; margin-top:2px;">Manage your listed products, export readiness & approval status</p>
    </div>
    <a href="add-product.php" class="btn-gold">
        <i class="fas fa-plus"></i> Add New Product
    </a>
</div>

<?php if (isset($_SESSION['supplier_flash'])): ?>
    <div style="padding:12px 18px; border-radius:8px; margin-bottom:20px; font-size:13.5px; <?php echo $_SESSION['supplier_flash']['type'] === 'success' ? 'background:#f0fdf4; border:1px solid #bbf7d0; color:#166534;' : 'background:#fee2e2; border:1px solid #fecaca; color:#991b1b;'; ?>">
        <i class="fas <?php echo $_SESSION['supplier_flash']['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($_SESSION['supplier_flash']['message']); unset($_SESSION['supplier_flash']); ?>
    </div>
<?php endif; ?>

<div class="supplier-filter-bar">
    <button type="button" class="table-filter-btn active" data-filter=""><i class="fas fa-boxes"></i> All Products</button>
    <button type="button" class="table-filter-btn" data-filter="Approved"><i class="fas fa-check-circle" style="color:#10b981;"></i> Approved</button>
    <button type="button" class="table-filter-btn" data-filter="Pending"><i class="fas fa-clock" style="color:#f59e0b;"></i> Pending Review</button>
    <button type="button" class="table-filter-btn" data-filter="Rejected"><i class="fas fa-times-circle" style="color:#ef4444;"></i> Rejected</button>
</div>

<div class="table-responsive">
    <table class="cl-table">
        <thead>
            <tr>
                <th style="width:70px;">Image</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Retail Price</th>
                <th>Wholesale / MOQ</th>
                <th>Stock</th>
                <th>Export Badges</th>
                <th>Approval</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="9" style="text-align:center; padding:40px; color:#94a3b8;">
                        <i class="fas fa-box-open" style="font-size:32px; margin-bottom:10px;"></i>
                        <p>No products listed yet. Click <strong>"Add New Product"</strong> to publish your first Sri Lankan spice or export item.</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <?php 
                            $imgSrc = !empty($p['image']) ? BASE_URL . $p['image'] : BASE_URL . 'assets/images/placeholder.png';
                            ?>
                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" style="width:48px; height:48px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0;">
                        </td>
                        <td>
                            <div style="font-weight:600; color:#1E1510;">
                                <?php echo htmlspecialchars($p['name']); ?>
                            </div>
                            <?php if (!empty($p['hs_code'])): ?>
                                <span style="font-size:11px; color:#64748b;">HS: <?php echo htmlspecialchars($p['hs_code']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($p['category_name'] ?? 'Cinnamon & Spices'); ?></td>
                        <td>
                            <div style="font-weight:600; color:var(--cl-gold);">
                                LKR <?php echo number_format($p['price'], 2); ?>
                            </div>
                            <?php if (!empty($p['original_price'])): ?>
                                <span style="font-size:11px; text-decoration:line-through; color:#94a3b8;">
                                    LKR <?php echo number_format($p['original_price'], 2); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($p['wholesale_price'])): ?>
                                <span style="font-size:12px; font-weight:600; color:#059669;">LKR <?php echo number_format($p['wholesale_price'], 2); ?></span>
                                <div style="font-size:11px; color:#64748b;">Min <?php echo (int)($p['wholesale_moq'] ?? 10); ?> units</div>
                            <?php else: ?>
                                <span style="font-size:12px; color:#94a3b8;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$p['stock'] > 10): ?>
                                <span style="color:#16a34a; font-weight:600;"><?php echo (int)$p['stock']; ?></span>
                            <?php elseif ((int)$p['stock'] > 0): ?>
                                <span style="color:#d97706; font-weight:600;"><?php echo (int)$p['stock']; ?> (Low)</span>
                            <?php else: ?>
                                <span style="color:#dc2626; font-weight:600;">Out of Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; flex-wrap:wrap; gap:4px;">
                                <?php if (!empty($p['made_in_sri_lanka'])): ?>
                                    <span style="font-size:10px; background:#fef3c7; color:#b45309; padding:2px 6px; border-radius:4px; font-weight:600;" title="Made in Sri Lanka">🇱🇰 Made in SL</span>
                                <?php endif; ?>
                                <?php if (!empty($p['export_ready'])): ?>
                                    <span style="font-size:10px; background:#dcfce7; color:#15803d; padding:2px 6px; border-radius:4px; font-weight:600;" title="Export Ready">✈️ Export Ready</span>
                                <?php endif; ?>
                                <?php if (!empty($p['quality_verified'])): ?>
                                    <span style="font-size:10px; background:#e0f2fe; color:#0369a1; padding:2px 6px; border-radius:4px; font-weight:600;" title="Quality Verified">✓ Verified Quality</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php
                            $appr = strtolower(trim($p['approval_status'] ?? 'pending_approval'));
                            if ($appr === 'approved'):
                            ?>
                                <span class="supplier-badge badge-success" title="Approved and live on export catalog"><i class="fas fa-check"></i> Approved</span>
                            <?php elseif ($appr === 'rejected'): ?>
                                <span class="supplier-badge badge-danger" title="<?php echo htmlspecialchars($p['approval_notes'] ?? 'Product rejected during review'); ?>"><i class="fas fa-times"></i> Rejected</span>
                            <?php else: ?>
                                <span class="supplier-badge badge-warning" title="Awaiting admin approval"><i class="fas fa-clock"></i> Pending Review</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <a href="add-product.php?id=<?php echo $p['id']; ?>" style="color:var(--cl-gold); font-size:13px; text-decoration:none; margin-right:12px; font-weight:500;">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <?php $previewQuery = !empty($p['slug']) ? ('slug=' . urlencode($p['slug']) . '&preview=1') : ('id=' . (int)$p['id'] . '&preview=1'); ?>
                            <a href="<?php echo BASE_URL; ?>product.php?<?php echo $previewQuery; ?>" target="_blank" style="color:#64748b; font-size:13px; text-decoration:none;">
                                <i class="fas fa-external-link-alt"></i> Preview
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
