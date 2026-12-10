<?php
require_once __DIR__ . '/../config/database.php';
$db = new Database();
$c = $db->getConnection();
if (!$c) {
    fwrite(STDERR, "NO DB\n");
    exit(1);
}
foreach ($c->query('SELECT id, name, slug, image, status FROM categories ORDER BY sort_order, id') as $r) {
    echo 'CAT ' . $r['id'] . ' | ' . $r['name'] . ' | ' . $r['slug'] . ' | ' . ($r['image'] ?: '(none)') . PHP_EOL;
}
echo "---SUBS---\n";
foreach ($c->query('SELECT s.id, s.name, s.slug, s.image, c.name AS cat FROM subcategories s LEFT JOIN categories c ON c.id = s.category_id ORDER BY s.category_id, s.sort_order, s.id') as $r) {
    echo 'SUB ' . $r['id'] . ' | ' . $r['cat'] . ' > ' . $r['name'] . ' | ' . $r['slug'] . ' | ' . ($r['image'] ?: '(none)') . PHP_EOL;
}
