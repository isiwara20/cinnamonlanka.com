<?php
/**
 * Download Wikimedia Commons photos for catalog categories and subcategories.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/ImageOptimizer.php';

$files = [
    'categories' => [
        'ceylon-cinnamon' => 'File:CinnamonQuills.JPG',
        'ceylon-tea' => 'File:Ceylon tea Leafs.JPG',
        'ceylon-spices' => 'File:Spices in an Indian market.jpg',
        'dehydrated-food' => 'File:Dried fruits.jpg',
        'herbal-care' => 'File:Handmade soap.jpg',
        'gift-packs-hampers' => 'File:Gift baskets.jpg',
    ],
    'subcategories' => [
        'cinnamon-quills' => 'File:CinnamonQuills.JPG',
        'cinnamon-powder' => 'File:Ground Cinnamon Powder and a Cinnamon Stick.jpg',
        'cinnamon-tea' => 'File:Cinnamon tea.jpg',
        'cinnamon-oil' => 'File:Cinnamon bark oil.jpg',
        'black-tea' => 'File:Ceylon tea Leafs.JPG',
        'green-tea' => 'File:Green tea leaves.jpg',
        'flavored-tea' => 'File:Masala chai.jpg',
        'herbal-tea' => 'File:Mixture for herbal tea 02.jpg',
        'pepper' => 'File:Black peppercorns.jpg',
        'cloves' => 'File:ClovesDried.jpg',
        'cardamom' => 'File:Green cardamom pods.jpg',
        'nutmeg' => 'File:Nutmeg.jpg',
        'dehydrated-fruit' => 'File:Dried mango.jpg',
        'dehydrated-coconut' => 'File:Coconut flakes.jpg',
        'dehydrated-vegetables' => 'File:Dried vegetables.jpg',
        'dehydrated-herbs' => 'File:Dried herbs.jpg',
        'herbal-soaps' => 'File:Handmade soap.jpg',
        'herbal-oils' => 'File:Essential oil bottles.jpg',
        'skin-care' => 'File:Natural cosmetics.jpg',
        'cinnamon-gift-pack' => 'File:Spice gift.jpg',
        'herbal-care-gift-pack' => 'File:Soap gift set.jpg',
    ],
];

$fallbacks = [
    'ceylon-spices' => 'assorted spices bowls pepper',
    'dehydrated-food' => 'dried fruit slices',
    'herbal-care' => 'handmade soap bars',
    'gift-packs-hampers' => 'gift basket food',
    'cinnamon-tea' => 'cup of tea cinnamon',
    'cinnamon-oil' => 'essential oil bottle amber',
    'green-tea' => 'dried green tea leaves',
    'flavored-tea' => 'masala chai tea spices',
    'pepper' => 'black peppercorns close up',
    'cloves' => 'dried cloves spice',
    'cardamom' => 'cardamom pods green',
    'nutmeg' => 'whole nutmeg spice',
    'dehydrated-fruit' => 'dried mango slices',
    'dehydrated-coconut' => 'desiccated coconut flakes',
    'dehydrated-vegetables' => 'sun dried tomato slices',
    'dehydrated-herbs' => 'dried basil oregano herbs',
    'herbal-soaps' => 'handmade soap bars',
    'herbal-oils' => 'glass bottles of oil',
    'skin-care' => 'face cream jar natural',
    'cinnamon-gift-pack' => 'wooden gift box spices',
    'herbal-care-gift-pack' => 'gift box soap',
];

function httpGet(string $url): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_USERAGENT => 'CinnamonLankaCatalog/1.0 (local catalog images; cinnamonlanka.com)',
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($body) || $code >= 400) {
        return '';
    }
    return $body;
}

function thumbForTitle(string $title): string
{
    $url = 'https://commons.wikimedia.org/w/api.php?action=query&titles=' . rawurlencode($title)
        . '&prop=imageinfo&iiprop=url|mime&iiurlwidth=1400&format=json';
    $raw = httpGet($url);
    $data = json_decode($raw, true);
    $pages = $data['query']['pages'] ?? [];
    foreach ($pages as $page) {
        if (isset($page['missing'])) {
            return '';
        }
        $info = $page['imageinfo'][0] ?? null;
        if (!$info) {
            return '';
        }
        $mime = (string)($info['mime'] ?? '');
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return '';
        }
        return (string)($info['thumburl'] ?? $info['url'] ?? '');
    }
    return '';
}

function thumbForSearch(string $query): string
{
    $url = 'https://commons.wikimedia.org/w/api.php?action=query&list=search&srsearch='
        . rawurlencode($query) . '&srnamespace=6&srlimit=6&format=json';
    $raw = httpGet($url);
    $data = json_decode($raw, true);
    foreach ($data['query']['search'] ?? [] as $hit) {
        $title = (string)($hit['title'] ?? '');
        if ($title === '' || preg_match('/\.(svg|gif|pdf|ogv|webm)$/i', $title)) {
            continue;
        }
        $thumb = thumbForTitle($title);
        if ($thumb !== '') {
            echo "    search hit {$title}\n";
            return $thumb;
        }
    }
    return '';
}

$db = new Database();
$conn = $db->getConnection();
if (!$conn) {
    fwrite(STDERR, "Database connection failed\n");
    exit(1);
}

$root = dirname(__DIR__);
$replace = ['flavored-tea', 'ceylon-cinnamon'];

foreach (['categories' => 'categories', 'subcategories' => 'subcategories'] as $key => $folder) {
    $dir = $root . '/assets/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $rows = $conn->query("SELECT id, slug, name, image FROM {$key}")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $slug = $row['slug'];
        $hasFile = !empty($row['image']) && is_file($root . '/' . $row['image']);
        if ($hasFile && !in_array($slug, $replace, true)) {
            echo "SKIP {$slug}\n";
            continue;
        }
        $title = $files[$key][$slug] ?? '';
        echo "GET {$slug}\n";
        $thumb = $title !== '' ? thumbForTitle($title) : '';
        if ($thumb === '') {
            $q = $fallbacks[$slug] ?? $row['name'];
            echo "    title miss, searching: {$q}\n";
            $thumb = thumbForSearch($q);
        }
        if ($thumb === '') {
            echo "  FAIL no image\n";
            continue;
        }
        $tmp = $dir . '/' . $slug . '.jpg';
        $bin = httpGet($thumb);
        if (strlen($bin) < 4000) {
            echo "  FAIL download (" . strlen($bin) . ")\n";
            continue;
        }
        file_put_contents($tmp, $bin);
        $optimized = ImageOptimizer::optimizeCategory($tmp);
        $final = is_string($optimized) && is_file($optimized) ? $optimized : $tmp;
        $relative = 'assets/uploads/' . $folder . '/' . basename($final);
        $stmt = $conn->prepare("UPDATE {$key} SET image = :image WHERE id = :id");
        $stmt->execute([':image' => $relative, ':id' => $row['id']]);
        echo "  SAVED {$relative} " . filesize($root . '/' . $relative) . " bytes\n";
    }
}
echo "DONE\n";
