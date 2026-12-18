<?php
declare(strict_types=1);

namespace Kernel\Models;

use RuntimeException;
use Throwable;

use Kernel\Core\Settings;
use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Модель заказов: создание в транзакции со списанием остатков (SPEC п.4.7, Q12-a).
 */

class Order extends Model
{
    public const STATUSES = ['new', 'collecting', 'shipped', 'delivered', 'cancelled'];

    protected static string $table = 'orders';
    /**
     * Создаёт заказ из позиций корзины.
     *
     * @param array $data имя, телефон, email, адрес, комментарий
     * @param array $items [['product' => array, 'qty' => int], ...]
     * @return int id заказа
     * @throws RuntimeException если не хватает остатков
     */
    public static function create(array $data, array $items): int
    {
        $pdo = Database::conn();
        $pdo->beginTransaction();

        try {
            $total = 0;
            $lines = [];

            foreach ($items as $item) {
                $stmt = $pdo->prepare('SELECT id, name, price, quantity FROM products WHERE id = ? FOR UPDATE');
                $stmt->execute([$item['product']['id']]);
                $product = $stmt->fetch();

                if (!$product || (int)$product['quantity'] < $item['qty']) {
                    throw new RuntimeException('Недостаточно остатков: ' . ($product['name'] ?? 'товар №' . $item['product']['id']));
                }

                $lines[] = $product;
                $total += (float)$product['price'] * $item['qty'];
            }

            $deliveryPrice = (float)Settings::get('delivery_price', '0');
            $total += $deliveryPrice;

            $stmt = $pdo->prepare(
                'INSERT INTO orders (number, customer_id, customer_name, phone, email, address, delivery_method, delivery_price, comment, total, status)
                 VALUES (?, NULL, ?, ?, ?, ?, "courier", ?, ?, ?, "new")'
            );
            $stmt->execute([
                '', // номер проставим после вставки
                $data['customer_name'],
                $data['phone'],
                $data['email'],
                $data['address'],
                $deliveryPrice,
                $data['comment'] ?? '',
                $total,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $number = 'ЕЛ-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE orders SET number = ? WHERE id = ?')->execute([$number, $orderId]);

            $stmtItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, name_snapshot, price_snapshot, qty) VALUES (?, ?, ?, ?, ?)'
            );
            $stmtStock = $pdo->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ?');

            foreach ($items as $i => $item) {
                $product = $lines[$i];
                $stmtItem->execute([$orderId, $product['id'], $product['name'], $product['price'], $item['qty']]);
                $stmtStock->execute([$item['qty'], $product['id']]);
            }

            $pdo->commit();
            return $orderId;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    public static function byNumber(string $number): ?array
    {
        return self::firstWhere(['number' => $number]);
    }

    public static function items(int $orderId): array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}