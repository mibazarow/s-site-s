<?php
declare(strict_types=1);

/**
 * Пять демо-брошенных корзин: три за существующими демо-клиентами (по email)
 * и две полностью анонимные. Запуск после seed-crm-demo.php:
 * php scripts/seed-demo-carts.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Database;

$pdo = Database::getConnection();
$tokens = [];
for ($i = 1; $i <= 5; $i++) {
    $tokens[] = md5('site-s-demo-cart-' . $i);
}
$placeholders = implode(',', array_fill(0, count($tokens), '?'));
$exists = $pdo->prepare("SELECT COUNT(*) FROM sales_guest_carts WHERE token IN ($placeholders)");
$exists->execute($tokens);
if ((int)$exists->fetchColumn() > 0) {
    echo "Демо-корзины уже созданы — повторный запуск отменён.\n";
    exit(1);
}

$customers = $pdo->query(
    "SELECT id, email FROM customers_accounts WHERE email LIKE '%@fairytale.invalid' ORDER BY id LIMIT 3"
)->fetchAll(PDO::FETCH_ASSOC);
if (count($customers) < 3) {
    echo "Нужны три демо-клиента — сначала запустите seed-crm-demo.php.\n";
    exit(1);
}
$products = $pdo->query('SELECT id FROM catalog_products WHERE is_active = 1 ORDER BY id LIMIT 5')->fetchAll(PDO::FETCH_COLUMN);
if (count($products) < 5) {
    echo "В каталоге недостаточно активных товаров.\n";
    exit(1);
}

$emails = [$customers[0]['email'], $customers[1]['email'], $customers[2]['email'], null, null];
$hoursAgo = [30, 50, 26, 72, 48];
$cartStmt = $pdo->prepare('INSERT INTO sales_guest_carts (token, email, created_at, updated_at) VALUES (?, ?, ?, ?)');
$itemStmt = $pdo->prepare('INSERT INTO sales_guest_cart_items (cart_id, product_id, qty) VALUES (?, ?, ?)');

$pdo->beginTransaction();
try {
    for ($i = 0; $i < 5; $i++) {
        $date = date('Y-m-d H:i:s', time() - $hoursAgo[$i] * 3600);
        $cartStmt->execute([$tokens[$i], $emails[$i], $date, $date]);
        $cartId = (int)$pdo->lastInsertId();
        $itemStmt->execute([$cartId, (int)$products[$i], ($i % 2) + 1]);
        if ($i === 1 || $i === 4) {
            $itemStmt->execute([$cartId, (int)$products[($i + 1) % 5], 1]);
        }
    }
    $pdo->commit();
} catch (Throwable $ex) {
    $pdo->rollBack();
    fwrite(STDERR, 'Ошибка: ' . $ex->getMessage() . "\n");
    exit(1);
}

echo "Создано 5 брошенных корзин: 3 за демо-клиентами, 2 анонимные.\n";
