<?php
if (!isset($activeNav)) {
    $currentNavScript = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));
    $currentNavPath = strtolower(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    $activeNav = '';
    if ($currentNavScript === 'shop.php' || strpos($currentNavPath, '/shop.php') !== false || $currentNavScript === 'category.php' || $currentNavScript === 'product.php') {
        $activeNav = 'shop';
    } elseif ($currentNavScript === 'brands.php' || strpos($currentNavPath, '/brands.php') !== false) {
        $activeNav = 'brands';
    } elseif ($currentNavScript === 'about.php' || strpos($currentNavPath, '/about.php') !== false) {
        $activeNav = 'about';
    } elseif ($currentNavScript === 'contact.php' || strpos($currentNavPath, '/contact.php') !== false) {
        $activeNav = 'contact';
    } elseif ($currentNavScript === 'faq.php' || strpos($currentNavPath, '/faq.php') !== false) {
        $activeNav = 'faq';
    } elseif ($currentNavScript === 'rfq.php' || strpos($currentNavPath, '/rfq.php') !== false) {
        $activeNav = 'rfq';
    } elseif ($currentNavScript === 'become-a-supplier.php' || strpos($currentNavPath, '/become-a-supplier.php') !== false || strpos($currentNavPath, '/supplier/register.php') !== false) {
        $activeNav = 'become-supplier';
    } elseif ($currentNavScript === 'track-order.php' || strpos($currentNavPath, '/track-order.php') !== false) {
        $activeNav = 'track-order';
    } elseif (strpos($currentNavPath, '/supplier') !== false) {
        $activeNav = 'supplier';
    } elseif (($currentNavScript === 'index.php' || $currentNavScript === '') && strpos($currentNavPath, '/admin') === false && strpos($currentNavPath, '/supplier') === false) {
        $activeNav = 'home';
    }
}

// Fetch categories and subcategories for nav bar
if (!class_exists('CategoryDAL')) {
    require_once __DIR__ . '/../../dal/CategoryDAL.php';
}
if (!class_exists('SubcategoryDAL')) {
    require_once __DIR__ . '/../../dal/SubcategoryDAL.php';
}
if (!class_exists('ProductDAL')) {
    require_once __DIR__ . '/../../dal/ProductDAL.php';
}
try {
    $navCategoryDAL = new CategoryDAL();
    $navSubcategoryDAL = new SubcategoryDAL();
    $navProductDAL = new ProductDAL();
    $navCategories = $navCategoryDAL->getActive();
    
    // Get subcategories for each category, fallback to products if none
    $navCatProducts = [];
    foreach ($navCategories as $navCat) {
        $subs = $navSubcategoryDAL->getByCategory($navCat['id']);
        if (!empty($subs)) {
            $navCatProducts[$navCat['id']] = ['type' => 'subcategories', 'items' => $subs];
        } else {
            $navCatProducts[$navCat['id']] = ['type' => 'products', 'items' => $navProductDAL->getByCategory($navCat['id'])];
        }
    }
} catch (Exception $e) {
    $navCategories = [];
    $navCatProducts = [];
}
$firstFive = array_slice($navCategories, 0, 5);
?>
<!-- Category Navigation Bar -->
<div class="category-nav">
    <div class="container category-nav-content">
        <div class="all-categories-wrapper">
            <button class="all-categories-btn" id="allCatBtn" type="button" aria-expanded="false" aria-haspopup="true">
                <i class="fas fa-bars"></i> <span>All Categories</span> <i class="fas fa-chevron-down cat-arrow"></i>
            </button>
            <!-- Mega Dropdown -->
            <div class="all-categories-dropdown" id="allCatDropdown">
                <div class="cat-mega-menu">
                    <!-- Left: Categories -->
                    <ul class="cat-dropdown-list" id="catList">
                        <?php foreach ($navCategories as $index => $navCat): ?>
                        <li data-cat-id="<?php echo $navCat['id']; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>">
                            <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($navCat['slug']); ?>">
                                <span><?php echo htmlspecialchars($navCat['name']); ?></span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <!-- Right: Subcategories/Products of hovered category -->
                    <div class="cat-products-panel" id="catProductsPanel">
                        <?php foreach ($navCategories as $index => $navCat): ?>
                        <ul class="cat-product-list" data-for-cat="<?php echo $navCat['id']; ?>" style="<?php echo $index === 0 ? '' : 'display:none;'; ?>">
                            <?php if (!empty($navCatProducts[$navCat['id']]['items'])): ?>
                                <?php $data = $navCatProducts[$navCat['id']]; ?>
                                <?php if ($data['type'] === 'subcategories'): ?>
                                     <?php foreach ($data['items'] as $sub): ?>
                                    <li>
                                        <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($navCat['slug']); ?>&subcategory=<?php echo htmlspecialchars($sub['slug']); ?>">
                                            <span><?php echo htmlspecialchars($sub['name']); ?></span>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <?php foreach ($data['items'] as $navProd): ?>
                                    <li>
                                        <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($navProd['slug']); ?>">
                                            <span><?php echo htmlspecialchars($navProd['name']); ?></span>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <li class="no-products"><span>No items in this category</span></li>
                            <?php endif; ?>
                        </ul>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <nav class="category-links">
            <a href="<?php echo BASE_URL; ?>" class="cat-link <?php echo ($activeNav ?? '') === 'home' ? 'active' : ''; ?>">Home</a>
            <a href="<?php echo BASE_URL; ?>about.php" class="cat-link <?php echo ($activeNav ?? '') === 'about' ? 'active' : ''; ?>">About Us</a>
            <a href="<?php echo BASE_URL; ?>shop.php" class="cat-link <?php echo ($activeNav ?? '') === 'shop' ? 'active' : ''; ?>">Shop</a>
            <a href="<?php echo BASE_URL; ?>about.php" class="cat-link <?php echo ($activeNav ?? '') === 'about' ? 'active' : ''; ?>">About Us</a>
            <a href="<?php echo BASE_URL; ?>contact.php" class="cat-link <?php echo ($activeNav ?? '') === 'contact' ? 'active' : ''; ?>">Contact Us</a>
            <a href="<?php echo BASE_URL; ?>faq.php" class="cat-link <?php echo ($activeNav ?? '') === 'faq' ? 'active' : ''; ?>">FAQ</a>
            <?php if (function_exists('is_feature_rfq_enabled') ? is_feature_rfq_enabled() : true): ?>
            <a href="<?php echo BASE_URL; ?>rfq.php" class="cat-link <?php echo ($activeNav ?? '') === 'rfq' ? 'active' : ''; ?>"><i class="fas fa-file-contract" style="color:#B37812;"></i> <span>Wholesale RFQ</span></a>
            <?php endif; ?>
            <?php if (function_exists('is_feature_become_supplier_enabled') ? is_feature_become_supplier_enabled() : true): ?>
            <a href="<?php echo BASE_URL; ?>become-a-supplier.php" class="cat-link <?php echo ($activeNav ?? '') === 'become-supplier' ? 'active' : ''; ?>"><i class="fas fa-handshake" style="color:#B37812;"></i> <span>Become a Supplier</span></a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>faq.php" class="cat-link <?php echo ($activeNav ?? '') === 'faq' ? 'active' : ''; ?>">FAQ</a>
            <a href="<?php echo BASE_URL; ?>contact.php" class="cat-link <?php echo ($activeNav ?? '') === 'contact' ? 'active' : ''; ?>">Contact Us</a>
        </nav>
    </div>
</div>

<script>
(function() {
    function initCategoryNav() {
        var btn = document.getElementById('allCatBtn');
        var dropdown = document.getElementById('allCatDropdown');
        var catItems = document.querySelectorAll('#catList li');
        var productLists = document.querySelectorAll('.cat-product-list');

        if (btn && dropdown) {
            btn.onclick = function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('show');
                btn.classList.toggle('active');
                btn.setAttribute('aria-expanded', dropdown.classList.contains('show') ? 'true' : 'false');
            };
        }

        document.onclick = function(e) {
            if (dropdown && btn && !dropdown.contains(e.target) && !btn.contains(e.target)) {
                dropdown.classList.remove('show');
                btn.classList.remove('active');
                btn.setAttribute('aria-expanded', 'false');
            }
        };

        // Hover on category shows its products
        catItems.forEach(function(item) {
            item.onmouseenter = function() {
                var catId = this.getAttribute('data-cat-id');
                catItems.forEach(function(i) { i.classList.remove('active'); });
                this.classList.add('active');
                productLists.forEach(function(list) { list.style.display = 'none'; });
                var target = document.querySelector('.cat-product-list[data-for-cat="' + catId + '"]');
                if (target) target.style.display = 'block';
            };
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCategoryNav);
    } else {
        initCategoryNav();
    }
    document.addEventListener('turbo:load', initCategoryNav);
})();
</script>
