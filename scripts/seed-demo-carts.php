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

use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Main\Database\Model;

$tokens = [];
for ($i = 1; $i <= 5; $i++) {
    $tokens[] = md5('site-s-demo-cart-' . $i);
}
$exists = Query::table('sales_guest_carts')->whereIn('token', $tokens)->count();
if ($exists > 0) {
    echo "Демо-корзины уже созданы — повторный запуск отменён.\n";
    exit(1);
}

$customers = Query::table('customers_accounts')
    ->select(['id', 'email'])
    ->where('email', 'LIKE', '%@fairytale.invalid')
    ->orderBy('id')
    ->limit(3)
    ->get();
if (count($customers) < 3) {
    echo "Нужны три демо-клиента — сначала запустите seed-crm-demo.php.\n";
    exit(1);
}
$products = Query::table('catalog_products')
    ->where('is_active', 1)
    ->orderBy('id')
    ->limit(5)
    ->pluck('id');
if (count($products) < 5) {
    echo "В каталоге недостаточно активных товаров.\n";
    exit(1);
}

$emails = [$customers[0]['email'], $customers[1]['email'], $customers[2]['email'], null, null];
$hoursAgo = [30, 50, 26, 72, 48];

try {
    Model::transaction(static function () use ($tokens, $emails, $hoursAgo, $products): void {
        for ($i = 0; $i < 5; $i++) {
            $date = date('Y-m-d H:i:s', time() - $hoursAgo[$i] * 3600);
            $cartId = Query::table('sales_guest_carts')->insert([
                'token' => $tokens[$i],
                'email' => $emails[$i],
                'created_at' => $date,
                'updated_at' => $date,
            ]);
            Query::table('sales_guest_cart_items')->insert([
                'cart_id' => $cartId,
                'product_id' => (int)$products[$i],
                'qty' => ($i % 2) + 1,
            ]);
            if ($i === 1 || $i === 4) {
                Query::table('sales_guest_cart_items')->insert([
                    'cart_id' => $cartId,
                    'product_id' => (int)$products[($i + 1) % 5],
                    'qty' => 1,
                ]);
            }
        }
    });
} catch (Throwable $ex) {
    fwrite(STDERR, 'Ошибка: ' . $ex->getMessage() . "\n");
    exit(1);
}

echo "Создано 5 брошенных корзин: 3 за демо-клиентами, 2 анонимные.\n";
