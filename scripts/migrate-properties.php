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

$pdo = Database::getConnection();

$pdo->exec(
    "ALTER TABLE catalog_properties_dict
     ADD COLUMN IF NOT EXISTS prop_type ENUM('string','number','checkbox') NOT NULL DEFAULT 'string' AFTER prop_key,
     ADD COLUMN IF NOT EXISTS options_json TEXT NULL AFTER prop_type"
);

$added = $pdo->exec(
    'INSERT IGNORE INTO catalog_properties_dict (prop_key, prop_type)
     SELECT DISTINCT prop_key, \'string\' FROM catalog_product_properties'
);

echo "Миграция готова: справочник свойств расширен, добавлено ключей: " . (int)$added . "\n";
