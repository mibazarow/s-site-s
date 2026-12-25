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

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Text\Slug;

$manifestPath = $argv[1] ?? '';
$manifest = json_decode((string)file_get_contents($manifestPath), true);
if (!is_array($manifest) || empty($manifest['sections'])) {
    fwrite(STDERR, "Манифест не найден или пуст\n");
    exit(1);
}

$pdo = Database::getConnection();
$used = [];
$pdo->beginTransaction();
try {
    $pdo->exec('DELETE FROM catalog_products');
    $pdo->exec('DELETE FROM catalog_categories');
    $pdo->exec('DELETE FROM catalog_tags');

    $insCat = $pdo->prepare('INSERT INTO catalog_categories (parent_id, name, slug, sort, is_active) VALUES (NULL, ?, ?, ?, 1)');
    $insProd = $pdo->prepare(
        'INSERT INTO catalog_products (category_id, name, slug, price, quantity, description_short, description_full, show_on_tree, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $insImg = $pdo->prepare('INSERT INTO catalog_product_images (product_id, path, sort) VALUES (?, ?, ?)');

    $sortCat = 0;
    $nProd = 0;
    $nImg = 0;
    foreach ($manifest['sections'] as $section) {
        $insCat->execute([$section['title'], Slug::make($section['title']), ++$sortCat]);
        $catId = (int)$pdo->lastInsertId();

        foreach ($section['products'] as $product) {
            $base = Slug::make($product['title']);
            $slug = $base;
            $i = 2;
            while (isset($used[$slug])) {
                $slug = $base . '-' . $i++;
            }
            $used[$slug] = true;

            $insProd->execute([
                $catId,
                $product['title'],
                $slug,
                (float)$product['price'],
                (int)$product['qty'],
                $product['desc'],
                $product['desc'],
                (int)($section['tree'] ?? 0),
            ]);
            $prodId = (int)$pdo->lastInsertId();
            $nProd++;

            foreach ($product['images'] as $sort => $file) {
                $insImg->execute([$prodId, '/assets/img/catalog/' . $file, (int)$sort]);
                $nImg++;
            }
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Ошибка импорта: ' . $e->getMessage() . "\n");
    exit(1);
}

echo 'Импортировано: разделов ' . count($manifest['sections'])
    . ', товаров ' . $nProd . ', фото ' . $nImg . "\n";