<?php
/**
 * Supplier Portal - Add / Edit Product
 * Integrates Export & Quality compliance, HS codes, wholesale quotes, dimensions and certifications
 */
$productId = !empty($_GET['id']) ? (int)$_GET['id'] : null;
$pageTitle = $productId ? 'Edit Product' : 'Add Export Product';
$currentPage = 'add-product';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/SubcategoryDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$productDAL = new ProductDAL();
$categoryDAL = new CategoryDAL();
$subcategoryDAL = new SubcategoryDAL();

$product = null;
if ($productId) {
    $product = $productDAL->getById($productId);
    if (!$product || (int)($product['supplier_id'] ?? 0) !== $supplierId) {
        echo "<script>location.href='products.php';</script>";
        exit;
    }
}

$categories = $categoryDAL->getActive();
$selectedCategoryId = (int)($product['category_id'] ?? 0);
$selectedSubcategoryId = (int)($product['subcategory_id'] ?? 0);

// Keep the product's current category visible when editing even if it was later marked inactive
if ($selectedCategoryId > 0) {
    $hasSelected = false;
    foreach ($categories as $cat) {
        if ((int)($cat['id'] ?? 0) === $selectedCategoryId) {
            $hasSelected = true;
            break;
        }
    }
    if (!$hasSelected) {
        $selectedCategory = $categoryDAL->getById($selectedCategoryId);
        if ($selectedCategory) {
            array_unshift($categories, $selectedCategory);
        }
    }
}

$allSubcategories = $subcategoryDAL->getActive();
$subcategoriesByCategory = [];
foreach ($allSubcategories as $sub) {
    $cid = (int)($sub['category_id'] ?? 0);
    if ($cid > 0) {
        $subcategoriesByCategory[$cid][] = [
            'id' => (int)$sub['id'],
            'name' => (string)$sub['name'],
        ];
    }
}
?>

<div style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">
                <?php echo $productId ? 'Edit Product Listing' : 'Submit New Export Product'; ?>
            </h3>
            <p style="font-size:13px; color:#64748b; margin-top:2px;">
                Products submitted are reviewed by Cinnamon Lanka export compliance desk before going live worldwide.
            </p>
        </div>
        <a href="products.php" style="color:#64748b; text-decoration:none; font-size:13px;">
            <i class="fas fa-arrow-left"></i> Back to Products
        </a>
    </div>

    <form method="POST" action="<?php echo BASE_URL; ?>controllers/SupplierProductController.php?action=save" enctype="multipart/form-data" style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
        <input type="hidden" name="product_id" value="<?php echo $productId ?? ''; ?>">
        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($product['image'] ?? ''); ?>">

        <!-- BASIC DETAILS -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-tag" style="color:var(--cl-gold); margin-right:8px;"></i> 1. Product Identity & Category
        </h4>

        <div style="margin-bottom:18px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Product Title <span style="color:#ef4444;">*</span></label>
            <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" placeholder="e.g. Pure Ceylon Alba Cinnamon Sticks 200g" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Category <span style="color:#ef4444;">*</span></label>
                <select name="category_id" id="supplierProductCategory" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int)$cat['id']; ?>" <?php echo ($selectedCategoryId === (int)$cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Subcategory</label>
                <select name="subcategory_id" id="supplierProductSubcategory" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                    <option value="">Select Subcategory (Optional)</option>
                    <?php if ($selectedCategoryId > 0 && !empty($subcategoriesByCategory[$selectedCategoryId])): ?>
                        <?php foreach ($subcategoriesByCategory[$selectedCategoryId] as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>" <?php echo ($selectedSubcategoryId === $sub['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sub['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div style="margin-bottom:18px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Short Description</label>
            <textarea name="description" rows="2" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;" placeholder="Brief highlight of grade, aroma, origin and packing..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
        </div>

        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Full Product Story & Specifications</label>
            <textarea name="details" rows="4" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;" placeholder="Detailed processing method, organic certification, flavor notes, health benefits..."><?php echo htmlspecialchars($product['details'] ?? ''); ?></textarea>
        </div>

        <!-- PRICING & INVENTORY -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-coins" style="color:var(--cl-gold); margin-right:8px;"></i> 2. Retail & Wholesale Pricing (LKR)
        </h4>

        <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:16px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Retail Price (LKR) <span style="color:#ef4444;">*</span></label>
                <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price'] ?? ''); ?>" required placeholder="3500.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Original/Compare Price</label>
                <input type="number" step="0.01" name="original_price" value="<?php echo htmlspecialchars($product['original_price'] ?? ''); ?>" placeholder="4000.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Wholesale Price (LKR)</label>
                <input type="number" step="0.01" name="wholesale_price" value="<?php echo htmlspecialchars($product['wholesale_price'] ?? ''); ?>" placeholder="2800.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Wholesale MOQ (Units)</label>
                <input type="number" name="wholesale_moq" value="<?php echo htmlspecialchars($product['wholesale_moq'] ?? '10'); ?>" placeholder="10" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Available Inventory Stock <span style="color:#ef4444;">*</span></label>
                <input type="number" name="stock" value="<?php echo htmlspecialchars($product['stock'] ?? '50'); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Minimum Order Qty (Retail)</label>
                <input type="number" name="min_order_qty" value="<?php echo htmlspecialchars($product['min_order_qty'] ?? '1'); ?>" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <!-- EXPORT COMPLIANCE & SPECIFICATIONS -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-globe-americas" style="color:var(--cl-gold); margin-right:8px;"></i> 3. Export Compliance & Customs Info
        </h4>

        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:16px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Harmonized System (HS) Code</label>
                <input type="text" name="hs_code" value="<?php echo htmlspecialchars($product['hs_code'] ?? '0906.11.00'); ?>" placeholder="e.g. 0906.11.00 (Cinnamon)" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Package Gross Weight (KG)</label>
                <input type="number" step="0.001" name="weight_kg" value="<?php echo htmlspecialchars($product['weight_kg'] ?? '0.25'); ?>" placeholder="0.250" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Dimensions (L x W x H cm)</label>
                <input type="text" name="package_dimensions" value="<?php echo htmlspecialchars($product['package_dimensions'] ?? ''); ?>" placeholder="e.g. 20 x 8 x 5 cm" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Sri Lankan Origin District</label>
                <input type="text" name="origin_district" value="<?php echo htmlspecialchars($product['origin_district'] ?? 'Galle District'); ?>" placeholder="e.g. Galle, Matara, Ratnapura" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Certifications (Comma separated)</label>
                <input type="text" name="certifications" value="<?php echo htmlspecialchars($product['certifications'] ?? 'Ceylon Cinnamon GI, ISO 22000, Organic'); ?>" placeholder="e.g. USDA Organic, EU Organic, GMP, ISO 22000" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <!-- BADGES -->
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-bottom:24px;">
            <p style="font-size:13px; font-weight:600; color:#1E1510; margin-bottom:12px;">Marketplace Verification Badges:</p>
            <div style="display:flex; flex-wrap:wrap; gap:20px; font-size:13.5px;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="made_in_sri_lanka" value="1" <?php echo !empty($product['made_in_sri_lanka']) || !$productId ? 'checked' : ''; ?>>
                    <span>🇱🇰 <strong>Made in Sri Lanka</strong> (Authentic Ceylon Origin)</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="export_ready" value="1" <?php echo !empty($product['export_ready']) || !$productId ? 'checked' : ''; ?>>
                    <span>✈️ <strong>Export Ready</strong> (Packaged for international courier/freight)</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="quality_verified" value="1" <?php echo !empty($product['quality_verified']) || !$productId ? 'checked' : ''; ?>>
                    <span>✓ <strong>Quality Verified</strong> (Cinnamon Ceylon Grade Guaranteed)</span>
                </label>
            </div>
        </div>

        <!-- IMAGE UPLOAD -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-image" style="color:var(--cl-gold); margin-right:8px;"></i> 4. Primary Product Photo
        </h4>

        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Upload High-Resolution Photo (JPG, PNG, WebP)</label>
            <input type="file" name="image" accept="image/*" style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box;">
            <span style="display:block; font-size:11.5px; color:#64748b; margin-top:6px;">Images are automatically normalized to uniform square product dimensions (800 &times; 800 px) across storefront listings.</span>
            <?php if (!empty($product['image'])): ?>
                <div style="margin-top:10px; display:flex; align-items:center; gap:10px;">
                    <img src="<?php echo BASE_URL . $product['image']; ?>" alt="Current" style="height:60px; width:60px; object-fit:cover; border-radius:6px; border:1px solid #e2e8f0;">
                    <span style="font-size:12px; color:#64748b;">Current image: <?php echo htmlspecialchars(basename($product['image'])); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn-gold" style="width:100%; justify-content:center; padding:14px; font-size:15px;">
            <i class="fas fa-save"></i> <?php echo $productId ? 'Save & Submit Product Updates' : 'Publish Product for Export Review'; ?>
        </button>
    </form>
</div>

<script>
(function() {
    var subcatsByCategory = <?php echo json_encode($subcategoriesByCategory); ?>;
    var catSelect = document.getElementById('supplierProductCategory');
    var subSelect = document.getElementById('supplierProductSubcategory');
    var initialSubId = <?php echo (int)$selectedSubcategoryId; ?>;

    function populateSubcategories(preserveSelection) {
        if (!catSelect || !subSelect) return;
        var cid = catSelect.value;
        var list = subcatsByCategory[cid] || [];
        var currentVal = preserveSelection ? initialSubId : parseInt(subSelect.value || '0', 10);

        subSelect.innerHTML = '';
        var defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = list.length ? 'Select Subcategory (Optional)' : 'No Subcategories for This Category';
        subSelect.appendChild(defaultOpt);

        list.forEach(function(item) {
            var opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.name;
            if (currentVal && item.id === currentVal) {
                opt.selected = true;
            }
            subSelect.appendChild(opt);
        });
        subSelect.disabled = list.length === 0;
    }

    if (catSelect) {
        catSelect.addEventListener('change', function() {
            populateSubcategories(false);
        });
        populateSubcategories(true);
    }
})();
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
