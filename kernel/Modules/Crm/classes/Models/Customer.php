<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Core\Database;

/**
 * Клиенты для CRM (crm.md п.3.1): список с метриками заказов, карточка, очистка ПДн.
 * Аккаунты и заказы принадлежат модулям Customers и Sales — здесь только сквозные
 * выборки по образцу Customers\Customer::listWithOrders.
 */
class Customer
{
    private const LIST_LIMIT = 2000; // жёсткий потолок выборки для фильтрации на PHP-стороне
    private const SHOW_LIMIT = 200;

    private const METRICS_SUB = 'COUNT(o.id) AS orders_count,
            COALESCE(SUM(CASE WHEN o.status <> \'cancelled\' THEN o.total END), 0) AS ltv,
            SUM(CASE WHEN o.status <> \'cancelled\' THEN 1 ELSE 0 END) AS paid_orders,
            MIN(o.created_at) AS first_order,
            MAX(o.created_at) AS last_order';

    /**
     * Список клиентов с метриками: поиск по имени/email/телефону (SQL),
     * фильтр по сегменту и тегу (после вычисления метрик).
     *
     * @return array{items: array, total: int, shown: int}
     */
    public static function list(string $search, string $segment, int $tagId): array
    {
        $sql = 'SELECT a.id, a.name, a.email, a.phone, a.created_at, ' . self::METRICS_SUB
            . ' FROM customers_accounts a LEFT JOIN sales_orders o ON o.customer_id = a.id';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE (a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }
        $sql .= ' GROUP BY a.id, a.name, a.email, a.phone, a.created_at ORDER BY a.id DESC LIMIT ' . self::LIST_LIMIT;

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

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
        $sql = 'SELECT a.id, a.name, a.email, a.phone, a.created_at, ' . self::METRICS_SUB
            . ' FROM customers_accounts a LEFT JOIN sales_orders o ON o.customer_id = a.id
                WHERE a.id = ?
                GROUP BY a.id, a.name, a.email, a.phone, a.created_at';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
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
     * теги и задачи удаляются. Вызывается модулем Customers при обезличивании/удалении.
     * Заказы остаются как хоззапись (контакты в них обезличивает Customers).
     */
    public static function deletePersonalData(int $customerId): void
    {
        $pdo = Database::getConnection();
        foreach (['crm_addresses', 'crm_notes', 'crm_tag_link', 'crm_tasks'] as $table) {
            $pdo->prepare('DELETE FROM ' . $table . ' WHERE customer_id = ?')->execute([$customerId]);
        }
    }
}
