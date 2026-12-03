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
