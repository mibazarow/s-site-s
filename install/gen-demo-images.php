<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

/**
 * Генератор SVG-заглушек для демо-игрушек (одноразовый скрипт).
 * Цвета — по свойству «Цвет» товара; верхушки — звезда, остальное — шар.
 */

$dir = __DIR__ . '/../public/assets/img/demo';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    fwrite(STDERR, "Не удалось создать каталог: $dir\n");
    exit(1);
}

$colors = [
    1 => ['#c62828', '#8e0000'], 2 => ['#1565c0', '#0d47a1'], 3 => ['#eceff1', '#b0bec5'],
    4 => ['#f9a825', '#f57f17'], 5 => ['#6d4c41', '#3e2723'], 6 => ['#a1887f', '#6d4c41'],
    7 => ['#8d6e63', '#4e342e'], 8 => ['#a1887f', '#5d4037'], 9 => ['#bcaaa4', '#795548'],
    10 => ['#c62828', '#7f0000'], 11 => ['#d32f2f', '#8e0000'], 12 => ['#8d6e63', '#4e342e'],
    13 => ['#d7ccc8', '#a1887f'], 14 => ['#fff59d', '#fbc02d'], 15 => ['#ce93d8', '#7b1fa2'],
    16 => ['#ffe082', '#ffa000'], 17 => ['#fdd835', '#f9a825'], 18 => ['#fffde7', '#d7ccc8'],
    19 => ['#b3e5fc', '#4fc3f7'], 20 => ['#cfd8dc', '#90a4ae'], 21 => ['#ffd54f', '#ff8f00'],
    22 => ['#2e7d32', '#1b5e20'], 23 => ['#c62828', '#8e0000'], 24 => ['#1976d2', '#0d47a1'],
    25 => ['#e1f5fe', '#b3e5fc'], 26 => ['#ffb300', '#ff6f00'], 27 => ['#90a4ae', '#546e7a'],
    28 => ['#bcaaa4', '#8d6e63'], 29 => ['#a1887f', '#6d4c41'], 30 => ['#d7ccc8', '#a1887f'],
];

$stars = [17, 19]; // верхушки — звезда

$sql = [];
foreach ($colors as $id => [$light, $dark]) {
    $file = "$dir/product-$id.svg";
    if (in_array($id, $stars, true)) {
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200">
  <defs><radialGradient id="g" cx="35%" cy="30%"><stop offset="0%" stop-color="$light"/><stop offset="100%" stop-color="$dark"/></radialGradient></defs>
  <polygon points="100,15 122,72 185,72 134,108 153,168 100,132 47,168 66,108 15,72 78,72" fill="url(#g)" stroke="$dark" stroke-width="2"/>
  <circle cx="100" cy="95" r="6" fill="#fff" opacity="0.8"/>
</svg>
SVG;
    } else {
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200">
  <defs><radialGradient id="g" cx="35%" cy="30%"><stop offset="0%" stop-color="$light"/><stop offset="100%" stop-color="$dark"/></radialGradient></defs>
  <rect x="92" y="18" width="16" height="14" rx="3" fill="#bdbdbd"/>
  <path d="M100 18 q10 -12 0 -16 q-10 4 0 16" fill="none" stroke="#9e9e9e" stroke-width="3"/>
  <circle cx="100" cy="112" r="78" fill="url(#g)"/>
  <ellipse cx="74" cy="82" rx="20" ry="12" fill="#fff" opacity="0.35" transform="rotate(-25 74 82)"/>
</svg>
SVG;
    }
    file_put_contents($file, $svg);
    $sql[] = "($id, '/assets/img/demo/product-$id.svg', 0)";
}

file_put_contents(__DIR__ . '/demo-images.sql', implode(",\n", $sql));
echo "Сгенерировано " . count($colors) . " SVG\n";