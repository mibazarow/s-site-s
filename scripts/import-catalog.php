<?php
declare(strict_types=1);

/**
 * Импорт каталога из манифеста JSON.
 * Запуск: php scripts/import-catalog.php /путь/к/manifest.json
 * Сносит товары, категории и теги, вставляет разделы и товары с фотографиями.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Text\Slug;

$manifestPath = $argv[1] ?? '';
$manifest = json_decode((string)file_get_contents($manifestPath), true);
if (!is_array($manifest) || empty($manifest['sections'])) {
    fwrite(STDERR, "Манифест не найден или пуст\n");
    exit(1);
}

$used = [];
try {
    [$nProd, $nImg] = Model::transaction(static function () use ($manifest, $used): array {
        Query::table('catalog_products')->delete();
        Query::table('catalog_categories')->delete();
        Query::table('catalog_tags')->delete();

        $sortCat = 0;
        $nProd = 0;
        $nImg = 0;
        foreach ($manifest['sections'] as $section) {
            $catId = Query::table('catalog_categories')->insert([
                'parent_id' => null,
                'name' => $section['title'],
                'slug' => Slug::make($section['title']),
                'sort' => ++$sortCat,
                'is_active' => 1,
            ]);

            foreach ($section['products'] as $product) {
                $base = Slug::make($product['title']);
                $slug = $base;
                $i = 2;
                while (isset($used[$slug])) {
                    $slug = $base . '-' . $i++;
                }
                $used[$slug] = true;

                $prodId = Query::table('catalog_products')->insert([
                    'category_id' => $catId,
                    'name' => $product['title'],
                    'slug' => $slug,
                    'price' => (float)$product['price'],
                    'quantity' => (int)$product['qty'],
                    'description_short' => $product['desc'],
                    'description_full' => $product['desc'],
                    'show_on_tree' => (int)($section['tree'] ?? 0),
                    'is_active' => 1,
                ]);
                $nProd++;

                foreach ($product['images'] as $sort => $file) {
                    Query::table('catalog_product_images')->insert([
                        'product_id' => $prodId,
                        'path' => '/assets/img/catalog/' . $file,
                        'sort' => (int)$sort,
                    ]);
                    $nImg++;
                }
            }
        }
        return [$nProd, $nImg];
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'Ошибка импорта: ' . $e->getMessage() . "\n");
    exit(1);
}

echo 'Импортировано: разделов ' . count($manifest['sections'])
    . ', товаров ' . $nProd . ', фото ' . $nImg . "\n";
