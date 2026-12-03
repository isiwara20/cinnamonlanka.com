<?php
/**
 * One-time idempotent catalog taxonomy sync (Categories & Subcategories v2).
 * Safely remaps existing products before updating categories and subcategories.
 */

if (!function_exists('ezymart_catalog_taxonomy_v2_spec')) {
    function ezymart_catalog_taxonomy_v2_spec(): array
    {
        return [
            [
                'name' => 'Ceylon Cinnamon',
                'slug' => 'ceylon-cinnamon',
                'sort_order' => 1,
                'subcategories' => [
                    ['name' => 'Cinnamon Quills', 'slug' => 'cinnamon-quills', 'sort_order' => 1],
                    ['name' => 'Cinnamon Powder', 'slug' => 'cinnamon-powder', 'sort_order' => 2],
                    ['name' => 'Cinnamon Tea', 'slug' => 'cinnamon-tea', 'sort_order' => 3],
                    ['name' => 'Cinnamon Oil', 'slug' => 'cinnamon-oil', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Ceylon Tea',
                'slug' => 'ceylon-tea',
                'sort_order' => 2,
                'subcategories' => [
                    ['name' => 'Black Tea', 'slug' => 'black-tea', 'sort_order' => 1],
                    ['name' => 'Green Tea', 'slug' => 'green-tea', 'sort_order' => 2],
                    ['name' => 'Flavored Tea', 'slug' => 'flavored-tea', 'sort_order' => 3],
                    ['name' => 'Herbal Tea', 'slug' => 'herbal-tea', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Ceylon Spices',
                'slug' => 'ceylon-spices',
                'sort_order' => 3,
                'subcategories' => [
                    ['name' => 'Pepper', 'slug' => 'pepper', 'sort_order' => 1],
                    ['name' => 'Cloves', 'slug' => 'cloves', 'sort_order' => 2],
                    ['name' => 'Cardamom', 'slug' => 'cardamom', 'sort_order' => 3],
                    ['name' => 'Nutmeg', 'slug' => 'nutmeg', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Dehydrated Food',
                'slug' => 'dehydrated-food',
                'sort_order' => 4,
                'subcategories' => [
                    ['name' => 'Fruit', 'slug' => 'dehydrated-fruit', 'sort_order' => 1],
                    ['name' => 'Coconut', 'slug' => 'dehydrated-coconut', 'sort_order' => 2],
                    ['name' => 'Vegetables', 'slug' => 'dehydrated-vegetables', 'sort_order' => 3],
                    ['name' => 'Herbs', 'slug' => 'dehydrated-herbs', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Herbal Care',
                'slug' => 'herbal-care',
                'sort_order' => 5,
                'subcategories' => [
                    ['name' => 'Soaps', 'slug' => 'herbal-soaps', 'sort_order' => 1],
                    ['name' => 'Oils', 'slug' => 'herbal-oils', 'sort_order' => 2],
                    ['name' => 'Skin Care', 'slug' => 'skin-care', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'Gift Packs & Hampers',
                'slug' => 'gift-packs-hampers',
                'sort_order' => 6,
                'subcategories' => [
                    ['name' => 'Cinnamon Gift Pack', 'slug' => 'cinnamon-gift-pack', 'sort_order' => 1],
                    ['name' => 'Herbal Care Gift Pack', 'slug' => 'herbal-care-gift-pack', 'sort_order' => 2],
                ],
            ],
        ];
    }
}

if (!function_exists('ezymart_ensure_catalog_taxonomy_v2')) {
    function ezymart_ensure_catalog_taxonomy_v2(PDO $conn): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            // Check one-time flag in site_settings (if site_settings table exists)
            $flagStmt = $conn->prepare("SELECT value FROM site_settings WHERE setting_key = 'catalog_taxonomy_v2_applied' LIMIT 1");
            $flagStmt->execute();
            if ($flagStmt->fetchColumn() === '1') {
                return;
            }
        } catch (\Throwable $e) {
            // site_settings might not exist during initial setup
        }

        try {
            // Ensure required tables/columns exist first
            $conn->exec("CREATE TABLE IF NOT EXISTS subcategories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                category_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                description TEXT NULL,
                image VARCHAR(255) NULL,
                sort_order INT DEFAULT 0,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            try {
                $conn->exec("ALTER TABLE subcategories ADD COLUMN sort_order INT DEFAULT 0 AFTER image");
            } catch (\Throwable $e) {}
            try {
                $conn->exec("ALTER TABLE products ADD COLUMN subcategory_id INT NULL DEFAULT NULL AFTER category_id");
            } catch (\Throwable $e) {}

            $spec = ezymart_catalog_taxonomy_v2_spec();

            // Capture old category slugs -> ids before altering anything
            $oldCatBySlug = [];
            foreach ($conn->query("SELECT id, slug FROM categories")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $oldCatBySlug[strtolower((string)$row['slug'])] = (int)$row['id'];
            }

            $conn->beginTransaction();

            $newCatIds = [];
            $newSubIds = [];

            // Upsert categories and subcategories cleanly
            $findCat = $conn->prepare("SELECT id FROM categories WHERE slug = :slug LIMIT 1");
            $insCat = $conn->prepare("INSERT INTO categories (name, slug, sort_order, status) VALUES (:name, :slug, :sort, 'active')");
            $updCat = $conn->prepare("UPDATE categories SET name = :name, sort_order = :sort, status = 'active' WHERE id = :id");

            $findSub = $conn->prepare("SELECT id FROM subcategories WHERE slug = :slug LIMIT 1");
            $insSub = $conn->prepare("INSERT INTO subcategories (category_id, name, slug, sort_order, status) VALUES (:cid, :name, :slug, :sort, 'active')");
            $updSub = $conn->prepare("UPDATE subcategories SET category_id = :cid, name = :name, sort_order = :sort, status = 'active' WHERE id = :id");

            foreach ($spec as $cat) {
                $findCat->execute([':slug' => $cat['slug']]);
                $catId = $findCat->fetchColumn();
                if ($catId) {
                    $catId = (int)$catId;
                    $updCat->execute([':name' => $cat['name'], ':sort' => $cat['sort_order'], ':id' => $catId]);
                } else {
                    $insCat->execute([':name' => $cat['name'], ':slug' => $cat['slug'], ':sort' => $cat['sort_order']]);
                    $catId = (int)$conn->lastInsertId();
                }
                $newCatIds[$cat['slug']] = $catId;

                foreach ($cat['subcategories'] as $sub) {
                    $findSub->execute([':slug' => $sub['slug']]);
                    $subId = $findSub->fetchColumn();
                    if ($subId) {
                        $subId = (int)$subId;
                        $updSub->execute([':cid' => $catId, ':name' => $sub['name'], ':sort' => $sub['sort_order'], ':id' => $subId]);
                    } else {
                        $insSub->execute([':cid' => $catId, ':name' => $sub['name'], ':slug' => $sub['slug'], ':sort' => $sub['sort_order']]);
                        $subId = (int)$conn->lastInsertId();
                    }
                    $newSubIds[$sub['slug']] = $subId;
                }
            }

            // Remap products from legacy categories BEFORE cleaning obsolete categories
            $legacyMap = [
                'ceylon-cinnamon-quills'  => ['cat' => 'ceylon-cinnamon', 'sub' => 'cinnamon-quills'],
                'pure-cinnamon-powder'    => ['cat' => 'ceylon-cinnamon', 'sub' => 'cinnamon-powder'],
                'cinnamon-essential-oils' => ['cat' => 'ceylon-cinnamon', 'sub' => 'cinnamon-oil'],
                'cinnamon-tea-infusions'  => ['cat' => 'ceylon-cinnamon', 'sub' => 'cinnamon-tea'],
                'ceylon-spices-blends'    => ['cat' => 'ceylon-spices',   'sub' => null],
                'gift-packs-hampers'      => ['cat' => 'gift-packs-hampers', 'sub' => 'cinnamon-gift-pack'],
            ];
            $remapProd = $conn->prepare("UPDATE products SET category_id = :new_cat, subcategory_id = :new_sub WHERE category_id = :old_cat");
            foreach ($legacyMap as $oldSlug => $target) {
                if (isset($oldCatBySlug[$oldSlug], $newCatIds[$target['cat']])) {
                    $oldId = $oldCatBySlug[$oldSlug];
                    $targetCatId = $newCatIds[$target['cat']];
                    $targetSubId = $target['sub'] ? ($newSubIds[$target['sub']] ?? null) : null;
                    if ($oldId !== $targetCatId || $targetSubId !== null) {
                        $remapProd->execute([
                            ':new_cat' => $targetCatId,
                            ':new_sub' => $targetSubId,
                            ':old_cat' => $oldId,
                        ]);
                    }
                }
            }

            // Any remaining product pointing to a non-v2 category falls back to Ceylon Cinnamon
            $keepCatIdList = implode(',', array_map('intval', array_values($newCatIds)));
            $keepSubIdList = implode(',', array_map('intval', array_values($newSubIds)));
            if ($keepCatIdList !== '') {
                $fallbackCatId = $newCatIds['ceylon-cinnamon'];
                $conn->exec("UPDATE products SET category_id = {$fallbackCatId}, subcategory_id = NULL WHERE category_id NOT IN ({$keepCatIdList})");
                $conn->exec("DELETE FROM subcategories WHERE id NOT IN ({$keepSubIdList})");
                $conn->exec("DELETE FROM categories WHERE id NOT IN ({$keepCatIdList})");
            }

            // Persist flag in site_settings so admin customizations afterwards are preserved
            try {
                $flagUpsert = $conn->prepare(
                    "INSERT INTO site_settings (setting_key, value) VALUES ('catalog_taxonomy_v2_applied', '1')
                     ON DUPLICATE KEY UPDATE value = '1'"
                );
                $flagUpsert->execute();
            } catch (\Throwable $e) {}

            $conn->commit();
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('Catalog taxonomy v2 sync error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('ezymart_sample_products_v2_spec')) {
    function ezymart_sample_products_v2_spec(): array
    {
        return [
            // 1. Ceylon Cinnamon
            [
                'cat_slug' => 'ceylon-cinnamon',
                'sub_slug' => 'cinnamon-quills',
                'name' => 'Alba Grade Pure Ceylon Cinnamon Quills (100g)',
                'slug' => 'alba-grade-ceylon-cinnamon-quills-100g',
                'description' => 'The highest prize grade of Ceylon Cinnamon. Slender pencil-thin quills with smooth golden-brown layers, delicate sweet taste, and exceptionally low coumarin levels.',
                'price' => 1850.00,
                'original_price' => 2200.00,
                'stock' => 60,
                'image' => 'assets/uploads/products/sample_cinnamon_quills.png',
                'featured' => 1,
                'sort_order' => 1,
                'hs_code' => '0906.11.00',
                'weight_kg' => 0.120,
                'origin_district' => 'Galle',
                'certifications' => 'Ceylon Cinnamon GI, ISO 22000, GMP',
                'wholesale_price' => 1450.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-cinnamon',
                'sub_slug' => 'cinnamon-powder',
                'name' => 'Pure Organic Ceylon Cinnamon Powder (200g)',
                'slug' => 'pure-organic-ceylon-cinnamon-powder-200g',
                'description' => '100% pure authentic Ceylon cinnamon finely ground from freshly harvested bark. Free from cassia, artificial colors, and chemical additives.',
                'price' => 1250.00,
                'original_price' => 1500.00,
                'stock' => 120,
                'image' => 'assets/uploads/products/sample_cinnamon_powder.png',
                'featured' => 1,
                'sort_order' => 2,
                'hs_code' => '0906.20.00',
                'weight_kg' => 0.220,
                'origin_district' => 'Galle',
                'certifications' => 'USDA Organic, EU Organic, ISO 22000',
                'wholesale_price' => 920.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-cinnamon',
                'sub_slug' => 'cinnamon-tea',
                'name' => 'Ceylon Cinnamon Wellness Herbal Tea (25 Bags)',
                'slug' => 'ceylon-cinnamon-wellness-herbal-tea-25-bags',
                'description' => 'Naturally soothing herbal cinnamon infusion crafted from sweet Batapola Ceylon cinnamon bark. Ideal for daily warmth and metabolism support.',
                'price' => 950.00,
                'original_price' => 1150.00,
                'stock' => 85,
                'image' => 'assets/uploads/products/sample_cinnamon_tea.png',
                'featured' => 1,
                'sort_order' => 3,
                'hs_code' => '0902.30.00',
                'weight_kg' => 0.150,
                'origin_district' => 'Matara',
                'certifications' => 'Ceylon Cinnamon GI, HACCP',
                'wholesale_price' => 720.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-cinnamon',
                'sub_slug' => 'cinnamon-oil',
                'name' => 'Pure Ceylon Cinnamon Bark Essential Oil (15ml)',
                'slug' => 'pure-ceylon-cinnamon-bark-essential-oil-15ml',
                'description' => 'Concentrated steam-distilled essential oil from true Ceylon cinnamon bark. Warm spicy notes and therapeutic-grade purity.',
                'price' => 3500.00,
                'original_price' => 4000.00,
                'stock' => 35,
                'image' => 'assets/uploads/products/sample_cinnamon_oil.png',
                'featured' => 1,
                'sort_order' => 4,
                'hs_code' => '3301.29.10',
                'weight_kg' => 0.080,
                'origin_district' => 'Galle',
                'certifications' => 'ISO 22000, Pure Essential Oil',
                'wholesale_price' => 2750.00,
                'wholesale_moq' => 30,
            ],
            // 2. Ceylon Tea
            [
                'cat_slug' => 'ceylon-tea',
                'sub_slug' => 'black-tea',
                'name' => 'Pure Ceylon Orange Pekoe Black Tea (200g)',
                'slug' => 'pure-ceylon-orange-pekoe-black-tea-200g',
                'description' => 'Single-origin whole-leaf Ceylon Orange Pekoe black tea hand-plucked from misty highland estates. Crisp bright liquor with brisk floral aroma.',
                'price' => 1650.00,
                'original_price' => 1950.00,
                'stock' => 75,
                'image' => 'assets/uploads/products/sample_black_tea.png',
                'featured' => 1,
                'sort_order' => 5,
                'hs_code' => '0902.30.00',
                'weight_kg' => 0.250,
                'origin_district' => 'Nuwara Eliya',
                'certifications' => 'Lion Logo Ceylon Tea, ISO 22000',
                'wholesale_price' => 1280.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-tea',
                'sub_slug' => 'green-tea',
                'name' => 'Uva Highlands Pure Ceylon Green Tea (100g)',
                'slug' => 'uva-highlands-pure-ceylon-green-tea-100g',
                'description' => 'Gently steamed antioxidant-rich whole leaf green tea grown in the scenic Uva hills. Smooth refreshing taste with delicate herbaceous sweetness.',
                'price' => 1450.00,
                'original_price' => 1700.00,
                'stock' => 65,
                'image' => 'assets/uploads/products/sample_green_tea.png',
                'featured' => 0,
                'sort_order' => 6,
                'hs_code' => '0902.10.00',
                'weight_kg' => 0.140,
                'origin_district' => 'Badulla',
                'certifications' => 'Ceylon Tea Certified, Organic',
                'wholesale_price' => 1120.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-tea',
                'sub_slug' => 'flavored-tea',
                'name' => 'Ceylon Cinnamon & Vanilla Flavored Tea (100g)',
                'slug' => 'ceylon-cinnamon-vanilla-flavored-tea-100g',
                'description' => 'Artisanal loose-leaf Ceylon black tea blended with genuine Ceylon cinnamon bark chips and natural Madagascar-style aromatic vanilla notes.',
                'price' => 1550.00,
                'original_price' => 1850.00,
                'stock' => 55,
                'image' => 'assets/uploads/products/sample_flavored_tea.png',
                'featured' => 0,
                'sort_order' => 7,
                'hs_code' => '0902.30.00',
                'weight_kg' => 0.150,
                'origin_district' => 'Kandy',
                'certifications' => 'Ceylon Tea Certified, HACCP',
                'wholesale_price' => 1190.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-tea',
                'sub_slug' => 'herbal-tea',
                'name' => 'Ceylon Lemongrass & Ginger Herbal Tea (20 Bags)',
                'slug' => 'ceylon-lemongrass-ginger-herbal-tea-20-bags',
                'description' => 'Caffeine-free botanical infusion combining sun-dried Sri Lankan lemongrass and spicy heirloom ginger for immunity and relaxation.',
                'price' => 1100.00,
                'original_price' => 1350.00,
                'stock' => 90,
                'image' => 'assets/uploads/products/sample_herbal_tea.png',
                'featured' => 0,
                'sort_order' => 8,
                'hs_code' => '2106.90.90',
                'weight_kg' => 0.120,
                'origin_district' => 'Kurunegala',
                'certifications' => '100% Natural, Caffeine Free',
                'wholesale_price' => 850.00,
                'wholesale_moq' => 50,
            ],
            // 3. Ceylon Spices
            [
                'cat_slug' => 'ceylon-spices',
                'sub_slug' => 'pepper',
                'name' => 'Kandy Whole Organic Ceylon Black Peppercorns (150g)',
                'slug' => 'kandy-whole-organic-ceylon-black-peppercorns-150g',
                'description' => 'High-piperine Sri Lankan whole black peppercorns harvested in Kandy and Matale spice gardens. Bold pungency and rich essential oil content.',
                'price' => 1380.00,
                'original_price' => 1650.00,
                'stock' => 95,
                'image' => 'assets/uploads/products/sample_black_pepper.png',
                'featured' => 1,
                'sort_order' => 9,
                'hs_code' => '0904.11.00',
                'weight_kg' => 0.180,
                'origin_district' => 'Kandy',
                'certifications' => 'Export Grade 1, Organic',
                'wholesale_price' => 1050.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-spices',
                'sub_slug' => 'cloves',
                'name' => 'Matale Hand-Picked Whole Ceylon Cloves (100g)',
                'slug' => 'matale-hand-picked-whole-ceylon-cloves-100g',
                'description' => 'Sun-cured intact Ceylon clove buds rich in natural eugenol oil. Deep warm aroma perfect for curries, mulled beverages, and spice blends.',
                'price' => 1490.00,
                'original_price' => 1750.00,
                'stock' => 70,
                'image' => 'assets/uploads/products/sample_cloves.png',
                'featured' => 0,
                'sort_order' => 10,
                'hs_code' => '0907.10.00',
                'weight_kg' => 0.130,
                'origin_district' => 'Matale',
                'certifications' => 'Pure Ceylon Spice, ISO 22000',
                'wholesale_price' => 1150.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'ceylon-spices',
                'sub_slug' => 'cardamom',
                'name' => 'Knuckles Mountain Green Ceylon Cardamom Pods (50g)',
                'slug' => 'knuckles-mountain-green-ceylon-cardamom-pods-50g',
                'description' => 'Shade-grown whole green cardamom pods from the Knuckles forest reserve. Intensely fragrant seeds prized in gourmet tea, baking, and rice dishes.',
                'price' => 1950.00,
                'original_price' => 2300.00,
                'stock' => 45,
                'image' => 'assets/uploads/products/sample_cardamom.png',
                'featured' => 0,
                'sort_order' => 11,
                'hs_code' => '0908.31.00',
                'weight_kg' => 0.080,
                'origin_district' => 'Matale',
                'certifications' => 'Hand-Selected Bold Grade',
                'wholesale_price' => 1550.00,
                'wholesale_moq' => 40,
            ],
            [
                'cat_slug' => 'ceylon-spices',
                'sub_slug' => 'nutmeg',
                'name' => 'Ceylon Sun-Dried Whole Nutmeg & Mace (100g)',
                'slug' => 'ceylon-sun-dried-whole-nutmeg-mace-100g',
                'description' => 'Naturally sun-dried Ceylon whole nutmeg kernels paired with vibrant crimson mace blades for warming sweet and savory recipes.',
                'price' => 1290.00,
                'original_price' => 1550.00,
                'stock' => 60,
                'image' => 'assets/uploads/products/sample_nutmeg.png',
                'featured' => 0,
                'sort_order' => 12,
                'hs_code' => '0908.11.00',
                'weight_kg' => 0.130,
                'origin_district' => 'Kandy',
                'certifications' => '100% Pure, Chemical Free',
                'wholesale_price' => 980.00,
                'wholesale_moq' => 50,
            ],
            // 4. Dehydrated Food
            [
                'cat_slug' => 'dehydrated-food',
                'sub_slug' => 'dehydrated-fruit',
                'name' => 'Dehydrated Ceylon Pineapple & Mango Slices (150g)',
                'slug' => 'dehydrated-ceylon-pineapple-mango-slices-150g',
                'description' => 'Slowly solar-dehydrated sweet Sri Lankan Mauritius pineapple rings and Karthakolomban mango strips with zero added sugar or preservatives.',
                'price' => 1350.00,
                'original_price' => 1600.00,
                'stock' => 80,
                'image' => 'assets/uploads/products/sample_dehydrated_fruit.png',
                'featured' => 1,
                'sort_order' => 13,
                'hs_code' => '0804.50.00',
                'weight_kg' => 0.180,
                'origin_district' => 'Gampaha',
                'certifications' => 'No Added Sugar, GMP',
                'wholesale_price' => 1020.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'dehydrated-food',
                'sub_slug' => 'dehydrated-coconut',
                'name' => 'Crispy Organic Toasted Coconut Chips (200g)',
                'slug' => 'crispy-organic-toasted-coconut-chips-200g',
                'description' => 'Lightly toasted fresh Ceylon coconut kernel flakes from Sri Lanka’s Coconut Triangle. Crunchy, wholesome snacking or smoothie topper.',
                'price' => 1150.00,
                'original_price' => 1400.00,
                'stock' => 95,
                'image' => 'assets/uploads/products/sample_dehydrated_coconut.png',
                'featured' => 0,
                'sort_order' => 14,
                'hs_code' => '0801.11.00',
                'weight_kg' => 0.230,
                'origin_district' => 'Kurunegala',
                'certifications' => 'Organic Coconut, Vegan',
                'wholesale_price' => 860.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'dehydrated-food',
                'sub_slug' => 'dehydrated-vegetables',
                'name' => 'Sun-Dried Ceylon Jackfruit & Vegetable Crisps (150g)',
                'slug' => 'sun-dried-ceylon-jackfruit-vegetable-crisps-150g',
                'description' => 'Crunchy dehydrated young jackfruit, carrot, and farm vegetable medallions prepared in low-temperature air dryers to lock in nutrients.',
                'price' => 1280.00,
                'original_price' => 1500.00,
                'stock' => 55,
                'image' => 'assets/uploads/products/sample_dehydrated_vegetables.png',
                'featured' => 0,
                'sort_order' => 15,
                'hs_code' => '0712.90.00',
                'weight_kg' => 0.180,
                'origin_district' => 'Ratnapura',
                'certifications' => 'HACCP, 100% Natural',
                'wholesale_price' => 960.00,
                'wholesale_moq' => 50,
            ],
            [
                'cat_slug' => 'dehydrated-food',
                'sub_slug' => 'dehydrated-herbs',
                'name' => 'Dehydrated Organic Curry Leaves & Moringa (75g)',
                'slug' => 'dehydrated-organic-curry-leaves-moringa-75g',
                'description' => 'Vibrant gently dried organic Ceylon curry leaves and moringa flakes preserving essential aroma, chlorophyll, and kitchen convenience.',
                'price' => 890.00,
                'original_price' => 1050.00,
                'stock' => 110,
                'image' => 'assets/uploads/products/sample_dehydrated_herbs.png',
                'featured' => 0,
                'sort_order' => 16,
                'hs_code' => '1211.90.90',
                'weight_kg' => 0.110,
                'origin_district' => 'Matale',
                'certifications' => 'Organic Grown, GMP',
                'wholesale_price' => 680.00,
                'wholesale_moq' => 50,
            ],
            // 5. Herbal Care
            [
                'cat_slug' => 'herbal-care',
                'sub_slug' => 'herbal-soaps',
                'name' => 'Handcrafted Ceylon Cinnamon & Coconut Herbal Soap (100g)',
                'slug' => 'handcrafted-ceylon-cinnamon-coconut-herbal-soap-100g',
                'description' => 'Cold-process artisan herbal soap crafted with virgin Ceylon coconut oil, cinnamon leaf extract, and natural botanical clay for gentle cleansing.',
                'price' => 780.00,
                'original_price' => 950.00,
                'stock' => 140,
                'image' => 'assets/uploads/products/sample_herbal_soaps.png',
                'featured' => 1,
                'sort_order' => 17,
                'hs_code' => '3401.11.00',
                'weight_kg' => 0.120,
                'origin_district' => 'Galle',
                'certifications' => 'Ayurvedic Herbal, Paraben Free',
                'wholesale_price' => 560.00,
                'wholesale_moq' => 60,
            ],
            [
                'cat_slug' => 'herbal-care',
                'sub_slug' => 'herbal-oils',
                'name' => 'Cold-Pressed King Coconut & Cinnamon Body Oil (100ml)',
                'slug' => 'cold-pressed-king-coconut-cinnamon-body-oil-100ml',
                'description' => 'Traditional Sri Lankan Ayurvedic nourishing body oil infused with golden king coconut oil, true cinnamon bark warmth, and vetiver roots.',
                'price' => 2450.00,
                'original_price' => 2900.00,
                'stock' => 50,
                'image' => 'assets/uploads/products/sample_herbal_oils.png',
                'featured' => 0,
                'sort_order' => 18,
                'hs_code' => '3304.99.00',
                'weight_kg' => 0.200,
                'origin_district' => 'Colombo',
                'certifications' => 'Ayurveda Registered, Vegan',
                'wholesale_price' => 1850.00,
                'wholesale_moq' => 40,
            ],
            [
                'cat_slug' => 'herbal-care',
                'sub_slug' => 'skin-care',
                'name' => 'Ayurvedic Ceylon Sandalwood & Cinnamon Face Scrub (120g)',
                'slug' => 'ayurvedic-ceylon-sandalwood-cinnamon-face-scrub-120g',
                'description' => 'Creamy exfoliating botanical scrub combining pure sandalwood powder, gentle Ceylon cinnamon essence, and wild honey moisture.',
                'price' => 2150.00,
                'original_price' => 2550.00,
                'stock' => 45,
                'image' => 'assets/uploads/products/sample_skin_care.png',
                'featured' => 0,
                'sort_order' => 19,
                'hs_code' => '3304.99.00',
                'weight_kg' => 0.180,
                'origin_district' => 'Colombo',
                'certifications' => 'Cruelty Free, Herbal Formula',
                'wholesale_price' => 1650.00,
                'wholesale_moq' => 40,
            ],
            // 6. Gift Packs & Hampers
            [
                'cat_slug' => 'gift-packs-hampers',
                'sub_slug' => 'cinnamon-gift-pack',
                'name' => 'Ceylon Cinnamon Connoisseur Gift Hamper',
                'slug' => 'ceylon-cinnamon-connoisseur-gift-hamper',
                'description' => 'A luxury handcrafted Sri Lankan gift box featuring Alba cinnamon quills, pure ground cinnamon, cinnamon leaf oil, and spiced wellness tea.',
                'price' => 5800.00,
                'original_price' => 6500.00,
                'stock' => 30,
                'image' => 'assets/uploads/products/sample_cinnamon_gift_pack.png',
                'featured' => 1,
                'sort_order' => 20,
                'hs_code' => '0906.11.00',
                'weight_kg' => 0.850,
                'origin_district' => 'Galle',
                'certifications' => 'Ceylon Cinnamon GI, Export Gift Box',
                'wholesale_price' => 4500.00,
                'wholesale_moq' => 20,
            ],
            [
                'cat_slug' => 'gift-packs-hampers',
                'sub_slug' => 'herbal-care-gift-pack',
                'name' => 'Sri Lankan Ayurvedic Herbal Care Gift Pack',
                'slug' => 'sri-lankan-ayurvedic-herbal-care-gift-pack',
                'description' => 'Signature wellness gift hamper curated with handcrafted cinnamon coconut soap, cold-pressed herbal body oil, and sandalwood facial scrub.',
                'price' => 4950.00,
                'original_price' => 5600.00,
                'stock' => 25,
                'image' => 'assets/uploads/products/sample_herbal_gift_pack.png',
                'featured' => 1,
                'sort_order' => 21,
                'hs_code' => '3304.99.00',
                'weight_kg' => 0.750,
                'origin_district' => 'Colombo',
                'certifications' => 'Ayurveda Certified, Eco Gift Box',
                'wholesale_price' => 3850.00,
                'wholesale_moq' => 20,
            ],
        ];
    }
}

if (!function_exists('ezymart_ensure_sample_products_v2')) {
    function ezymart_ensure_sample_products_v2(PDO $conn): void
    {
        static $seeded = false;
        if ($seeded) {
            return;
        }
        $seeded = true;

        try {
            $flagStmt = $conn->prepare("SELECT value FROM site_settings WHERE setting_key = 'sample_products_v2_seeded' LIMIT 1");
            $flagStmt->execute();
            if ($flagStmt->fetchColumn() === '1') {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }

        try {
            ezymart_ensure_catalog_taxonomy_v2($conn);

            $catMap = [];
            foreach ($conn->query("SELECT id, slug FROM categories")->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $catMap[strtolower((string)$c['slug'])] = (int)$c['id'];
            }
            $subMap = [];
            foreach ($conn->query("SELECT id, slug FROM subcategories")->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $subMap[strtolower((string)$s['slug'])] = (int)$s['id'];
            }

            $findBySlug = $conn->prepare("SELECT id, image FROM products WHERE slug = :slug LIMIT 1");
            $updExisting = $conn->prepare(
                "UPDATE products SET category_id = :cid, subcategory_id = :sid,
                 image = COALESCE(NULLIF(image, ''), :image),
                 status = 'active', approval_status = 'approved'
                 WHERE id = :id"
            );
            $insertStmt = $conn->prepare(
                "INSERT INTO products (
                    category_id, subcategory_id, name, slug, description, price, original_price,
                    stock, image, author, status, approval_status, featured, sort_order,
                    made_in_sri_lanka, export_ready, quality_verified, hs_code, weight_kg,
                    origin_district, certifications, wholesale_price, wholesale_moq
                ) VALUES (
                    :cid, :sid, :name, :slug, :description, :price, :original_price,
                    :stock, :image, 'Cinnamon Lanka', 'active', 'approved', :featured, :sort_order,
                    1, 1, 1, :hs_code, :weight_kg,
                    :origin_district, :certifications, :wholesale_price, :wholesale_moq
                )"
            );

            foreach (ezymart_sample_products_v2_spec() as $p) {
                $cid = $catMap[$p['cat_slug']] ?? null;
                $sid = $subMap[$p['sub_slug']] ?? null;
                if (!$cid) {
                    continue;
                }

                $findBySlug->execute([':slug' => $p['slug']]);
                $existing = $findBySlug->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    $updExisting->execute([
                        ':cid' => $cid,
                        ':sid' => $sid,
                        ':image' => $p['image'],
                        ':id' => (int)$existing['id'],
                    ]);
                } else {
                    $insertStmt->execute([
                        ':cid' => $cid,
                        ':sid' => $sid,
                        ':name' => $p['name'],
                        ':slug' => $p['slug'],
                        ':description' => $p['description'],
                        ':price' => $p['price'],
                        ':original_price' => $p['original_price'],
                        ':stock' => $p['stock'],
                        ':image' => $p['image'],
                        ':featured' => $p['featured'],
                        ':sort_order' => $p['sort_order'],
                        ':hs_code' => $p['hs_code'],
                        ':weight_kg' => $p['weight_kg'],
                        ':origin_district' => $p['origin_district'],
                        ':certifications' => $p['certifications'],
                        ':wholesale_price' => $p['wholesale_price'],
                        ':wholesale_moq' => $p['wholesale_moq'],
                    ]);
                }
            }

            // Fill NULL/empty images on any leftover legacy products with a sensible matching category image
            $conn->exec(
                "UPDATE products p
                 LEFT JOIN categories c ON p.category_id = c.id
                 SET p.image = CASE c.slug
                     WHEN 'ceylon-cinnamon' THEN 'assets/uploads/products/sample_cinnamon_quills.png'
                     WHEN 'ceylon-tea' THEN 'assets/uploads/products/sample_black_tea.png'
                     WHEN 'ceylon-spices' THEN 'assets/uploads/products/sample_black_pepper.png'
                     WHEN 'dehydrated-food' THEN 'assets/uploads/products/sample_dehydrated_fruit.png'
                     WHEN 'herbal-care' THEN 'assets/uploads/products/sample_herbal_soaps.png'
                     WHEN 'gift-packs-hampers' THEN 'assets/uploads/products/sample_cinnamon_gift_pack.png'
                     ELSE 'assets/uploads/products/sample_cinnamon_quills.png'
                 END
                 WHERE p.image IS NULL OR p.image = ''"
            );

            $flagUpsert = $conn->prepare(
                "INSERT INTO site_settings (setting_key, value) VALUES ('sample_products_v2_seeded', '1')
                 ON DUPLICATE KEY UPDATE value = '1'"
            );
            $flagUpsert->execute();
        } catch (\Throwable $e) {
            error_log('Sample products v2 seed error: ' . $e->getMessage());
        }
    }
}
