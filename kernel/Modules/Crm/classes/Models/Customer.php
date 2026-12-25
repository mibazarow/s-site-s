<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

/**
 * Клиенты для CRM (crm.md п.3.1): список с метриками заказов, карточка, очистка ПДн.
 * Аккаунты и заказы принадлежат модулям Customers и Sales — здесь только сквозные
 * выборки-отчёты для метрик и карточки клиента.
 */
class Customer extends Model
{
    protected static string $table = 'customers_accounts';

    private const LIST_LIMIT = 2000; // жёсткий потолок выборки для фильтрации на PHP-стороне
    private const SHOW_LIMIT = 200;

    /**
     * Список клиентов с метриками: поиск по имени/email/телефону (SQL),
     * фильтр по сегменту и тегу (после вычисления метрик).
     *
     * @return array{items: array, total: int, shown: int}
     */
    public static function list(string $search, string $segment, int $tagId): array
    {
        $query = self::baseQuery();
        if ($search !== '') {
            $query->whereAny(['a.name', 'a.email', 'a.phone'], 'LIKE', '%' . $search . '%');
        }
        $rows = $query
            ->groupBy('a.id', 'a.name', 'a.email', 'a.phone', 'a.created_at')
            ->orderBy('a.id', 'DESC')
            ->limit(self::LIST_LIMIT)
            ->get();

        [$newDays, $vipSum] = Segment::thresholds();
        $tagsByCustomer = Tag::mapForCustomers(array_map(static fn(array $r): int => (int)$r['id'], $rows));

        $items = [];
        foreach ($rows as $row) {
            $row['segment'] = Segment::classify(
                (int)$row['paid_orders'],
                (float)$row['ltv'],
                $row['first_order'],
                $row['last_order'],
                $newDays,
                $vipSum
            );
            if ($segment !== '' && $row['segment'] !== $segment) {
                continue;
            }
            $customerTags = $tagsByCustomer[(int)$row['id']] ?? [];
            if ($tagId > 0 && !in_array($tagId, $customerTags, true)) {
                continue;
            }
            $row['tags'] = $customerTags;
            $items[] = $row;
        }

        $total = count($items);
        return [
            'items' => array_slice($items, 0, self::SHOW_LIMIT),
            'total' => $total,
            'shown' => min($total, self::SHOW_LIMIT),
        ];
    }

    /**
     * Карточка клиента: аккаунт + метрики заказов + сегмент; null, если клиента нет.
     */
    public static function getCard(int $id): ?array
    {
        $row = self::baseQuery()
            ->where('a.id', $id)
            ->groupBy('a.id', 'a.name', 'a.email', 'a.phone', 'a.created_at')
            ->first();
        if ($row === null) {
            return null;
        }
        [$newDays, $vipSum] = Segment::thresholds();
        $row['segment'] = Segment::classify(
            (int)$row['paid_orders'],
            (float)$row['ltv'],
            $row['first_order'],
            $row['last_order'],
            $newDays,
            $vipSum
        );
        return $row;
    }

    /**
     * Очистка персональных данных клиента (crm.md п.4, решение 23): адреса, заметки,
     * теги и задачи удаляются. Вызывается из Main\Services\PrivacyService при обезличивании.
     * Заказы остаются как хоззапись (контакты в них обезличивает Sales).
     */
    public static function deletePersonalData(int $customerId): void
    {
        foreach (['crm_addresses', 'crm_notes', 'crm_tag_link', 'crm_tasks'] as $table) {
            Query::table($table)->where('customer_id', $customerId)->delete();
        }
    }

    /**
     * Аккаунт клиента с метриками заказов (агрегаты через ORM).
     */
    private static function baseQuery(): Query
    {
        return Query::table('customers_accounts', 'a')
            ->leftJoin('sales_orders', 'o', 'o.customer_id', 'a.id')
            ->select(['a.id', 'a.name', 'a.email', 'a.phone', 'a.created_at'])
            ->selectCount('orders_count', 'o.id')
            ->selectSumWhere('o.total', ['o.status', '<>', 'cancelled'], 'ltv')
            ->selectCountWhere(['o.status', '<>', 'cancelled'], 'paid_orders')
            ->selectMin('o.created_at', 'first_order')
            ->selectMax('o.created_at', 'last_order');
    }
}
