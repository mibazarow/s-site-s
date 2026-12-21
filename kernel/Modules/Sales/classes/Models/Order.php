<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use RuntimeException;
use Throwable;

use Kernel\Core\Settings;
use Kernel\Core\Database;
use Kernel\Core\Model;
use Kernel\Modules\Catalog\Models\Product;

/**
 * Модель заказов (модуль Sales): создание в транзакции со списанием остатков (SPEC п.4.7, Q12-a).
 * Остатками управляет Catalog через публичный API (forUpdate/changeStock).
 */
class Order extends Model
{
    public const STATUSES = ['new', 'collecting', 'shipped', 'delivered', 'cancelled'];
    private const NUMBER_WIDTH = 6; // номер ЕЛ-XXXXXX: ширина числовой части

    protected static string $table = 'sales_orders';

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
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $total = 0;
            $lines = [];

            foreach ($items as $item) {
                $product = Product::getForUpdate((int)$item['product']['id']);

                if (!$product || (int)$product['quantity'] < $item['qty']) {
                    throw new RuntimeException('Недостаточно остатков: ' . ($product['name'] ?? 'товар №' . $item['product']['id']));
                }

                $lines[] = $product;
                $total += (float)$product['price'] * $item['qty'];
            }

            $deliveryPrice = (float)Settings::get('delivery_price', '0');
            $total += $deliveryPrice;

            $stmt = $pdo->prepare(
                'INSERT INTO sales_orders (number, customer_id, customer_name, phone, email, address, delivery_method, delivery_price, comment, total, status)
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

            $number = 'ЕЛ-' . str_pad((string)$orderId, self::NUMBER_WIDTH, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE sales_orders SET number = ? WHERE id = ?')->execute([$number, $orderId]);

            $stmtItem = $pdo->prepare(
                'INSERT INTO sales_order_items (order_id, product_id, name_snapshot, price_snapshot, qty) VALUES (?, ?, ?, ?, ?)'
            );

            foreach ($items as $i => $item) {
                $product = $lines[$i];
                $stmtItem->execute([$orderId, $product['id'], $product['name'], $product['price'], $item['qty']]);
                Product::changeStock((int)$product['id'], -$item['qty']);
            }

            $pdo->commit();

            // остатки списаны — кеш товаров и списков устарел
            \Kernel\Core\Cache::invalidate(
                'catalog',
                ...array_map(static fn(array $p): string => 'product:' . $p['id'], $lines)
            );
            return $orderId;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    public static function getByNumber(string $number): ?array
    {
        return self::firstWhere(['number' => $number]);
    }

    public static function getItems(int $orderId): array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM sales_order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}