<?php
declare(strict_types=1);

/**
 * Миграция БД под модульную структуру (решение 19.12): переименование таблиц
 * с префиксами модулей-владельцев. Запуск один раз: php scripts/migrate-tables.php
 *
 * Идемпотентно: переименовывает только таблицы, которые ещё со старым именем.
 * MariaDB/MySQL при RENAME TABLE автоматически правит внешние ключи в других таблицах.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Database;

$map = [
    // Catalog
    'categories'         => 'catalog_categories',
    'products'           => 'catalog_products',
    'product_images'     => 'catalog_product_images',
    'properties_dict'    => 'catalog_properties_dict',
    'product_properties' => 'catalog_product_properties',
    'tags'               => 'catalog_tags',
    'product_tags'       => 'catalog_product_tags',
    'home_sections'      => 'catalog_home_sections',
    // Content
    'pages'              => 'content_pages',
    'media'              => 'content_media',
    // Main
    'users'              => 'main_users',
    'settings'           => 'main_settings',
    // Customers
    'customers'          => 'customers_accounts',
    // Sales
    'user_carts'         => 'sales_cart_items',
    'orders'             => 'sales_orders',
    'order_items'        => 'sales_order_items',
];

$pdo = Database::getConnection();
$existing = array_map('strval', $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN));

$renamed = 0;
foreach ($map as $old => $new) {
    if (in_array($new, $existing, true)) {
        echo "skip (уже переименована): $new\n";
        continue;
    }
    if (!in_array($old, $existing, true)) {
        echo "skip (нет источника): $old\n";
        continue;
    }
    $pdo->exec("RENAME TABLE `$old` TO `$new`");
    echo "ok: $old → $new\n";
    $renamed++;
}

echo "Готово. Переименовано таблиц: $renamed\n";