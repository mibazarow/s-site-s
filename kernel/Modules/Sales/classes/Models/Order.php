<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use RuntimeException;
use Throwable;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Sales\Support\OrderStatus;

/**
 * Модель заказов (модуль Sales): создание в транзакции со списанием остатков (SPEC п.4.7, Q12-a).
 * Остатками управляет Catalog через публичный API (getForUpdate/changeStock).
 */
class Order extends Model
{
    public const STATUSES = OrderStatus::ALL;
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
    public static function placeOrder(array $data, array $items): int
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            // один проход: фиксируем пары товар+количество и считаем сумму
            $lines = [];
            $total = 0.0;
            foreach ($items as $item) {
                $product = Product::getForUpdate((int)$item['product']['id']);
                if (!$product || (int)$product['quantity'] < $item['qty']) {
                    throw new RuntimeException('Недостаточно остатков: ' . ($product['name'] ?? 'товар №' . $item['product']['id']));
                }
                $lines[] = ['product' => $product, 'qty' => (int)$item['qty']];
                $total += (float)$product['price'] * (int)$item['qty'];
            }

            $deliveryPrice = (float)Settings::getSetting('delivery_price', '0');
            $total += $deliveryPrice;

            $orderId = self::insertRow([
                'number' => '', // номер = ЕЛ-<id>, проставим после вставки
                // привязка к аккаунту, если заказ оформлен вошедшим (иначе NULL — гость)
                'customer_id' => Auth::getCustomerId(),
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'],
                'delivery_method' => 'courier',
                'delivery_price' => $deliveryPrice,
                'comment' => $data['comment'] ?? '',
                'total' => $total,
                'status' => 'new',
            ]);

            self::updateRow($orderId, ['number' => self::formatNumber($orderId)]);

            foreach ($lines as $line) {
                $product = $line['product'];
                OrderItem::insertRow([
                    'order_id' => $orderId,
                    'product_id' => $product['id'],
                    'name_snapshot' => $product['name'],
                    'price_snapshot' => $product['price'],
                    'qty' => $line['qty'],
                ]);
                Product::changeStock((int)$product['id'], -$line['qty']);
            }

            $pdo->commit();

            // остатки списаны — кеш товаров и списков устарел
            Cache::invalidateTags(
                'catalog',
                ...array_map(static fn(array $line): string => 'product:' . $line['product']['id'], $lines)
            );
            return $orderId;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    private static function formatNumber(int $orderId): string
    {
        return 'ЕЛ-' . str_pad((string)$orderId, self::NUMBER_WIDTH, '0', STR_PAD_LEFT);
    }

    public static function getByNumber(string $number): ?array
    {
        return self::findFirst(['number' => $number]);
    }

    public static function getItems(int $orderId): array
    {
        return OrderItem::getByOrderId($orderId);
    }

    /**
     * Заказы покупателя (история в кабинете), свежие сверху.
     */
    public static function getCustomerOrders(int $customerId): array
    {
        return self::findByConditions(['customer_id' => $customerId], 'id DESC');
    }

    /**
     * Заказ принадлежит покупателю? (защита IDOR при повторе)
     */
    public static function isOwnedBy(int $orderId, int $customerId): bool
    {
        return self::findByConditions(['id' => $orderId, 'customer_id' => $customerId], '', 1) !== [];
    }

    /**
     * Список заказов для CRM: фильтр по статусу, свежие сверху, лимит.
     */
    public static function listOrders(string $status, int $limit): array
    {
        if ($status !== '') {
            return self::findByConditions(['status' => $status], 'id DESC', $limit);
        }
        return self::findAll('id DESC', $limit);
    }

    /**
     * Смена статуса с возвратом остатков при отмене (Q12-a); повторный возврат не допускается.
     * Вызывается внутри транзакции контроллера.
     */
    public static function applyStatus(int $id, string $status): void
    {
        $old = self::lockStatus($id);

        if ($status === 'cancelled' && $old !== 'cancelled') {
            $restored = [];
            foreach (OrderItem::getByOrderId($id) as $item) {
                if ($item['product_id']) {
                    Product::changeStock((int)$item['product_id'], (int)$item['qty']);
                    $restored[] = 'product:' . $item['product_id'];
                }
            }
            // остатки вернулись — кеш товаров и списков устарел
            Cache::invalidateTags('catalog', ...$restored);
        }

        self::updateRow($id, ['status' => $status]);
    }

    /**
     * Статус заказа под блокировкой (FOR UPDATE) — для транзакционной смены статуса.
     */
    private static function lockStatus(int $id): ?string
    {
        $stmt = Database::getConnection()->prepare('SELECT status FROM sales_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : (string)$status;
    }

    /**
     * Число заказов по клиентам: [customer_id => count].
     *
     * @return array<int, int>
     */
    public static function countsByCustomer(): array
    {
        $rows = Database::getConnection()->query(
            'SELECT customer_id, COUNT(*) AS cnt FROM sales_orders WHERE customer_id IS NOT NULL GROUP BY customer_id'
        )->fetchAll();
        $counts = [];
        foreach ($rows as $row) {
            $counts[(int)$row['customer_id']] = (int)$row['cnt'];
        }
        return $counts;
    }

    /**
     * Обезличить контакты клиента в его заказах (хоззапись остаётся).
     */
    public static function anonymizeCustomerContacts(int $customerId, string $anonEmail): void
    {
        Database::getConnection()->prepare(
            'UPDATE sales_orders SET customer_name = ?, phone = ?, email = ?, address = ?, comment = NULL WHERE customer_id = ?'
        )->execute(['Аноним', '', $anonEmail, '', $customerId]);
    }

    /**
     * Перестановка карточки в колонке канбана: пересчитывает pos всей колонки
     * с учётом вставленного заказа, чтобы порядок был без разрывов и коллизий.
     */
    public static function moveOrder(int $id, string $status, int $before, int $after): void
    {
        $stmt = Database::getConnection()->prepare('SELECT id FROM sales_orders WHERE status = ? AND id != ? ORDER BY pos ASC, id DESC');
        $stmt->execute([$status, $id]);
        $ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));

        $at = false;
        if ($after > 0) {
            // призрак стоит ПОСЛЕ карточки after → вставляем за ней (индекс k+1)
            $k = array_search($after, $ids, true);
            if ($k !== false) { $at = $k + 1; }
        }
        if ($at === false && $before > 0) {
            // призрак стоит ПЕРЕД карточкой before → вставляем перед ней (индекс k)
            $k = array_search($before, $ids, true);
            if ($k !== false) { $at = $k; }
        }
        if ($at === false) { $at = count($ids); }
        array_splice($ids, $at, 0, $id);

        foreach ($ids as $i => $oid) {
            self::updateRow($oid, ['pos' => 10 * ($i + 1)]);
        }
    }
}