<?php
declare(strict_types=1);

/**
 * Миграция CRM (SPEC решение 28, crm.md).
 *
 * Идемпотентна: создаёт таблицы crm_* (адреса, заметки, теги, задачи) и гостевые
 * корзины sales_guest_* (домен Sales — хранилище, список «брошенных» показывает Crm),
 * если их ещё нет. Данные не трогает. Запуск: php scripts/migrate-crm.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Database;

$pdo = Database::getConnection();

$tables = [
    'crm_addresses' => '
        CREATE TABLE IF NOT EXISTS crm_addresses (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            customer_id INT UNSIGNED NOT NULL,
            recipient VARCHAR(255) NOT NULL DEFAULT \'\',
            phone VARCHAR(50) NOT NULL DEFAULT \'\',
            city VARCHAR(255) NOT NULL DEFAULT \'\',
            street VARCHAR(500) NOT NULL DEFAULT \'\',
            postal_code VARCHAR(20) NOT NULL DEFAULT \'\',
            is_default TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_crm_addr_cust (customer_id),
            CONSTRAINT fk_crm_addr_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'crm_notes' => '
        CREATE TABLE IF NOT EXISTS crm_notes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            customer_id INT UNSIGNED NOT NULL,
            author_id INT UNSIGNED NOT NULL DEFAULT 0,
            text TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_crm_notes_cust (customer_id),
            CONSTRAINT fk_crm_notes_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'crm_tags' => '
        CREATE TABLE IF NOT EXISTS crm_tags (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            UNIQUE KEY uq_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'crm_tag_link' => '
        CREATE TABLE IF NOT EXISTS crm_tag_link (
            customer_id INT UNSIGNED NOT NULL,
            tag_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (customer_id, tag_id),
            KEY idx_crm_tl_tag (tag_id),
            CONSTRAINT fk_crm_tl_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE,
            CONSTRAINT fk_crm_tl_tag FOREIGN KEY (tag_id) REFERENCES crm_tags (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'crm_tasks' => '
        CREATE TABLE IF NOT EXISTS crm_tasks (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            customer_id INT UNSIGNED NULL,
            order_id INT UNSIGNED NULL,
            text TEXT NOT NULL,
            due_at DATETIME NULL,
            done_at DATETIME NULL,
            created_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_crm_tasks_cust (customer_id),
            KEY idx_crm_tasks_ord (order_id),
            KEY idx_crm_tasks_state (done_at, due_at),
            CONSTRAINT fk_crm_tasks_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE,
            CONSTRAINT fk_crm_tasks_ord FOREIGN KEY (order_id) REFERENCES sales_orders (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'sales_guest_carts' => '
        CREATE TABLE IF NOT EXISTS sales_guest_carts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            token VARCHAR(32) NOT NULL,
            email VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            converted_order_id INT UNSIGNED NULL,
            UNIQUE KEY uq_sales_gc_token (token),
            KEY idx_sales_gc_state (converted_order_id, updated_at),
            CONSTRAINT fk_sales_gc_ord FOREIGN KEY (converted_order_id) REFERENCES sales_orders (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'sales_guest_cart_items' => '
        CREATE TABLE IF NOT EXISTS sales_guest_cart_items (
            cart_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            qty INT NOT NULL DEFAULT 1,
            PRIMARY KEY (cart_id, product_id),
            CONSTRAINT fk_sales_gci_cart FOREIGN KEY (cart_id) REFERENCES sales_guest_carts (id) ON DELETE CASCADE,
            CONSTRAINT fk_sales_gci_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];

foreach ($tables as $name => $sql) {
    $pdo->exec($sql);
    echo "таблица {$name}: ok\n";
}

echo "Миграция Crm завершена.\n";
