<?php
declare(strict_types=1);

/**
 * Миграция «типизированные свойства товаров» (SPEC решение 27).
 *
 * Идемпотентна: добавляет в catalog_properties_dict колонки prop_type и options_json
 * (если их нет) и регистрирует в справочнике существующие свободные ключи свойств
 * товаров типом «строка». Запуск: php scripts/migrate-properties.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Query;

Database::executeSql(
    "ALTER TABLE catalog_properties_dict
     ADD COLUMN IF NOT EXISTS prop_type ENUM('string','number','checkbox') NOT NULL DEFAULT 'string' AFTER prop_key,
     ADD COLUMN IF NOT EXISTS options_json TEXT NULL AFTER prop_type"
);

$keys = Query::table('catalog_product_properties')
    ->distinct()
    ->select(['prop_key'])
    ->pluck('prop_key');

$added = 0;
foreach ($keys as $key) {
    $added += Query::table('catalog_properties_dict')->insertIgnore([
        'prop_key' => (string)$key,
        'prop_type' => 'string',
    ]);
}

echo "Миграция готова: справочник свойств расширен, добавлено ключей: " . $added . "\n";
