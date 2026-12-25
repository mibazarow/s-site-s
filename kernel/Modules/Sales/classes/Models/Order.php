<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use RuntimeException;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Caching\Cache;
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
    public static function placeOrder(
        array $data,
        array $items,
        ?callable $withinTransaction = null,
        string $checkoutToken = ''
    ): int {
        $lines = [];
        $created = false;
        try {
            $orderId = self::transaction(static function () use ($data, $items, &$lines, &$created, $withinTransaction, $checkoutToken): int {
                if ($checkoutToken !== '') {
                    $existing = self::findFirst(['checkout_token' => $checkoutToken]);
                    if ($existing !== null) {
                        return (int)$existing['id']; // повторная отправка той же формы
                    }
                }

                // один проход: фиксируем пары товар+количество и считаем сумму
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

                $orderData = [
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
                ];
                if ($checkoutToken !== '') {
                    $orderData['checkout_token'] = $checkoutToken;
                }
                $orderId = self::insertRow($orderData);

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

                if ($withinTransaction !== null) {
                    $withinTransaction($orderId);
                }
                $created = true;
                return $orderId;
            });
        } catch (\PDOException $ex) {
            // гонка двух одинаковых отправок: вторая упирается в уникальный checkout_token
            if ($checkoutToken !== '') {
                $existing = self::findFirst(['checkout_token' => $checkoutToken]);
                if ($existing !== null) {
                    return (int)$existing['id'];
                }
            }
            throw $ex;
        }

        if ($created) {
            // остатки списаны — кеш товаров и списков устарел
            Cache::invalidateTags(
                'catalog',
                ...array_map(static fn(array $line): string => 'product:' . $line['product']['id'], $lines)
            );
        }
        return $orderId;
    }

    /**
     * Изменение остатка при переходе статуса: отмена возвращает товар (+qty),
     * возврат из отмены снова резервирует его (-qty), прочие переходы остаток не меняют.
     */
    public static function stockDeltaForTransition(?string $from, string $to, int $qty): int
    {
        if ($from === null || $from === $to) {
            return 0;
        }
        if ($from === 'cancelled' && $to !== 'cancelled') {
            return -$qty;
        }
        if ($from !== 'cancelled' && $to === 'cancelled') {
            return $qty;
        }
        return 0;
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
        return self::query()
            ->where('customer_id', $customerId)
            ->orderBy('id', 'DESC')
            ->get();
    }

    /**
     * Заказ принадлежит покупателю? (защита IDOR при повторе)
     */
    public static function isOwnedBy(int $orderId, int $customerId): bool
    {
        return self::query()
            ->where('id', $orderId)
            ->where('customer_id', $customerId)
            ->exists();
    }

    /**
     * Список заказов для CRM: фильтр по статусу, свежие сверху, лимит.
     */
    public static function listOrders(string $status, int $limit): array
    {
        $query = self::query();
        if ($status !== '') {
            $query->where('status', $status);
        }
        $query->orderBy('id', 'DESC');
        if ($limit > 0) {
            $query->limit($limit);
        }
        return $query->get();
    }

    /**
     * Смена статуса с возвратом остатков при отмене (Q12-a); повторный возврат не допускается.
     * Вызывается внутри транзакции контроллера.
     */
    public static function applyStatus(int $id, string $status): void
    {
        $old = self::lockStatus($id);
        if ($old === null) {
            return;
        }
        if ($old === $status) {
            return;
        }

        $changed = [];
        foreach (OrderItem::getByOrderId($id) as $item) {
            if (!$item['product_id']) {
                continue;
            }
            $delta = self::stockDeltaForTransition($old, $status, (int)$item['qty']);
            if ($delta === 0) {
                continue;
            }
            if ($delta < 0) {
                $product = Product::getForUpdate((int)$item['product_id']);
                if (!$product || (int)$product['quantity'] < -$delta) {
                    throw new RuntimeException('Недостаточно остатков: ' . ($product['name'] ?? 'товар №' . $item['product_id']));
                }
            }
            Product::changeStock((int)$item['product_id'], $delta);
            $changed[] = 'product:' . $item['product_id'];
        }
        if ($changed !== []) {
            // остатки изменились — кеш товаров и списков устарел
            Cache::invalidateTags('catalog', ...array_values(array_unique($changed)));
        }

        self::updateRow($id, ['status' => $status]);
    }

    /**
     * Статус заказа под блокировкой (FOR UPDATE) — для транзакционной смены статуса.
     */
    private static function lockStatus(int $id): ?string
    {
        $status = self::query()->where('id', $id)->lockForUpdate()->value('status');
        return $status === null ? null : (string)$status;
    }

    /**
     * Число заказов по клиентам: [customer_id => count].
     *
     * @return array<int, int>
     */
    public static function countsByCustomer(): array
    {
        $rows = self::query()
            ->select(['customer_id'])
            ->selectCount('cnt')
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->get();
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
        self::query()->where('customer_id', $customerId)->update([
            'customer_name' => 'Аноним',
            'phone' => '',
            'email' => $anonEmail,
            'address' => '',
            'comment' => null,
        ]);
    }

    /**
     * Перестановка карточки в колонке канбана: пересчитывает pos всей колонки
     * с учётом вставленного заказа, чтобы порядок был без разрывов и коллизий.
     */
    public static function moveOrder(int $id, string $status, int $before, int $after): void
    {
        $ids = array_map('intval', self::query()
            ->where('status', $status)
            ->where('id', '<>', $id)
            ->orderBy('pos', 'ASC')
            ->orderBy('id', 'DESC')
            ->pluck('id'));

        $at = false;
        if ($after > 0) {
            // призрак стоит ПОСЛЕ карточки after → вставляем за ней (индекс k+1)
            $k = array_search($after, $ids, true);
            if ($k !== false) {
                $at = $k + 1;
            }
        }
        if ($at === false && $before > 0) {
            // призрак стоит ПЕРЕД карточкой before → вставляем перед ней (индекс k)
            $k = array_search($before, $ids, true);
            if ($k !== false) {
                $at = $k;
            }
        }
        if ($at === false) {
            $at = count($ids);
        }
        array_splice($ids, $at, 0, $id);

        foreach ($ids as $i => $oid) {
            self::updateRow($oid, ['pos' => 10 * ($i + 1)]);
        }
    }
}
