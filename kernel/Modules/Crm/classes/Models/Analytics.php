<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Database;

/**
 * Аналитика CRM (crm.md п.3.4): агрегаты sales_orders за период — выручка, средний чек,
 * конверсия по статусам, новые/повторные покупатели, отток, доля повторных покупок.
 * Ничего не хранит — считается на лету; страница админки не кешируется (решение 24).
 */
class Analytics
{
    /**
     * Полный отчёт за период в днях. Период > 31 дня — группировка по месяцам, иначе по дням.
     */
    public static function report(int $days): array
    {
        $pdo = Database::getConnection();
        $from = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        $byDay = $days <= 31;
        $fmt = $byDay ? 'DATE(created_at)' : "DATE_FORMAT(created_at, '%Y-%m')";

        $sum = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total END), 0) AS revenue,
                    COUNT(*) AS orders_cnt,
                    SUM(status = 'cancelled') AS cancelled_cnt,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN 1 END), 0) AS paid_cnt
             FROM sales_orders WHERE created_at >= ?"
        );
        $sum->execute([$from]);
        $summary = $sum->fetch() ?: [];
        $paid = (int)($summary['paid_cnt'] ?? 0);
        $summary['avg'] = $paid > 0 ? (float)$summary['revenue'] / $paid : 0.0;

        $grouped = $pdo->prepare(
            "SELECT $fmt AS period,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total END), 0) AS revenue,
                    COUNT(*) AS orders_cnt
             FROM sales_orders WHERE created_at >= ? GROUP BY period ORDER BY period DESC"
        );
        $grouped->execute([$from]);

        $statuses = $pdo->prepare(
            "SELECT status, COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS sum
             FROM sales_orders WHERE created_at >= ? GROUP BY status ORDER BY cnt DESC"
        );
        $statuses->execute([$from]);

        // Покупатели периода: новые (первая покупка в периоде) и повторные (покупали раньше)
        $inPeriod = $pdo->prepare(
            "SELECT DISTINCT customer_id FROM sales_orders
             WHERE created_at >= ? AND customer_id IS NOT NULL AND status <> 'cancelled'"
        );
        $inPeriod->execute([$from]);
        $before = $pdo->prepare(
            "SELECT DISTINCT customer_id FROM sales_orders
             WHERE created_at < ? AND customer_id IS NOT NULL AND status <> 'cancelled'"
        );
        $before->execute([$from]);
        $beforeIds = array_flip(array_map('intval', array_column($before->fetchAll(), 'customer_id')));
        $newBuyers = 0;
        $repeatBuyers = 0;
        foreach ($inPeriod->fetchAll() as $row) {
            if (isset($beforeIds[(int)$row['customer_id']])) {
                $repeatBuyers++;
            } else {
                $newBuyers++;
            }
        }

        // Отток: последний выкупленный заказ старше окна «уснул» (тот же порог, что у сегмента)
        [$dormantDays] = Segment::thresholds();
        $churnStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM (
                SELECT customer_id FROM sales_orders
                WHERE customer_id IS NOT NULL AND status <> \'cancelled\'
                GROUP BY customer_id
                HAVING MAX(created_at) < DATE_SUB(NOW(), INTERVAL ? DAY)
             ) x'
        );
        $churnStmt->execute([$dormantDays]);

        // Доля повторных покупок (всё время): клиенты с ≥2 выкупленными заказами от всех купивших
        $repeatStmt = $pdo->query(
            "SELECT COUNT(*) AS buyers, COALESCE(SUM(cnt >= 2), 0) AS repeats FROM (
                SELECT customer_id, COUNT(*) AS cnt FROM sales_orders
                WHERE customer_id IS NOT NULL AND status <> 'cancelled'
                GROUP BY customer_id
             ) x"
        );
        $repeatRow = $repeatStmt->fetch() ?: [];

        return [
            'days' => $days,
            'by_day' => $byDay,
            'summary' => $summary,
            'grouped' => $grouped->fetchAll() ?: [],
            'statuses' => $statuses->fetchAll() ?: [],
            'new_buyers' => $newBuyers,
            'repeat_buyers' => $repeatBuyers,
            'churn' => (int)$churnStmt->fetchColumn(),
            'buyers_total' => (int)($repeatRow['buyers'] ?? 0),
            'buyers_repeat' => (int)($repeatRow['repeats'] ?? 0),
        ];
    }
}
