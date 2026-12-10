<?php
$queries = [
    'cinnamon powder' => 'cinnamon powder spice',
    'cinnamon tea' => 'cinnamon tea cup',
    'cinnamon oil' => 'cinnamon essential oil bottle',
    'green tea' => 'green tea leaves',
    'pepper' => 'black peppercorns',
    'cloves' => 'clove spice',
    'cardamom' => 'green cardamom pods',
    'nutmeg' => 'nutmeg spice',
    'dried fruit' => 'dried fruit slices',
    'coconut' => 'desiccated coconut flakes',
    'dried vegetables' => 'dried vegetables',
    'dried herbs' => 'dried herbs',
    'herbal oil' => 'essential oil bottles',
    'skin care' => 'face cream skincare jar',
    'gift hamper' => 'gift hamper basket',
    'spice gift' => 'spice gift box',
    'herbal soap' => 'handmade herbal soap',
    'black tea' => 'ceylon black tea',
    'spices mix' => 'mixed spices bowls',
];

function commonsSearch(string $q): array
{
    $url = 'https://commons.wikimedia.org/w/api.php?action=query&format=json&generator=search'
        . '&gsrnamespace=6&gsrlimit=6&prop=imageinfo&iiprop=url|mime|size'
        . '&iiurlwidth=1400&gsrsearch=' . rawurlencode('filetype:bitmap ' . $q);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_USERAGENT => 'CinnamonLankaCatalog/1.0 (local catalog; info@cinnamonlanka.com)',
    ]);
    $body = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string)$body, true);
    $pages = $data['query']['pages'] ?? [];
    $out = [];
    foreach ($pages as $page) {
        $info = $page['imageinfo'][0] ?? null;
        if (!$info) continue;
        $mime = $info['mime'] ?? '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) continue;
        $title = $page['title'] ?? '';
        $low = strtolower($title);
        if (preg_match('/logo|icon|flag|map|diagram|svg|coat of arms|stamp|coin/', $low)) continue;
        $out[] = $title . ' | ' . ($info['thumburl'] ?? $info['url']);
    }
    return $out;
}

foreach ($queries as $key => $q) {
    echo "=== $key ===\n";
    foreach (commonsSearch($q) as $line) {
        echo $line . "\n";
    }
    echo "\n";
}
