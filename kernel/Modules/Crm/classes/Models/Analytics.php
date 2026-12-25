<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Аналитика CRM (crm.md п.3.4): агрегаты sales_orders за период — выручка, средний чек,
 * конверсия по статусам, новые/повторные покупатели, отток, доля повторных покупок.
 * Ничего не хранит — считается на лету через ORM; страница админки не кешируется (решение 24).
 */
class Analytics extends Model
{
    protected static string $table = 'sales_orders';

    /**
     * Полный отчёт за период в днях. Период > 31 дня — группировка по месяцам, иначе по дням.
     */
    public static function report(int $days): array
    {
        $from = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        $byDay = $days <= 31;
        $granularity = $byDay ? 'day' : 'month';

        $summary = self::query()
            ->selectSumWhere('total', ['status', '<>', 'cancelled'], 'revenue')
            ->selectCount('orders_cnt')
            ->selectCountWhere(['status', '=', 'cancelled'], 'cancelled_cnt')
            ->selectCountWhere(['status', '<>', 'cancelled'], 'paid_cnt')
            ->where('created_at', '>=', $from)
            ->first() ?: [];
        $paid = (int)($summary['paid_cnt'] ?? 0);
        $summary['avg'] = $paid > 0 ? (float)$summary['revenue'] / $paid : 0.0;

        $grouped = self::query()
            ->selectDatePeriod('created_at', $granularity, 'period')
            ->selectSumWhere('total', ['status', '<>', 'cancelled'], 'revenue')
            ->selectCount('orders_cnt')
            ->where('created_at', '>=', $from)
            ->groupByDatePeriod('created_at', $granularity)
            ->orderBy('period', 'DESC')
            ->get();

        $statuses = self::query()
            ->select(['status'])
            ->selectCount('cnt')
            ->selectSum('total', 'sum')
            ->where('created_at', '>=', $from)
            ->groupBy('status')
            ->orderBy('cnt', 'DESC')
            ->get();

        // Покупатели периода: новые (первая покупка в периоде) и повторные (покупали раньше)
        $inPeriod = self::query()
            ->distinct()
            ->select(['customer_id'])
            ->where('created_at', '>=', $from)
            ->whereNotNull('customer_id')
            ->where('status', '<>', 'cancelled')
            ->pluck('customer_id');
        $beforeIds = array_flip(array_map(
            'intval',
            self::query()
                ->distinct()
                ->select(['customer_id'])
                ->where('created_at', '<', $from)
                ->whereNotNull('customer_id')
                ->where('status', '<>', 'cancelled')
                ->pluck('customer_id')
        ));
        $newBuyers = 0;
        $repeatBuyers = 0;
        foreach ($inPeriod as $customerId) {
            if (isset($beforeIds[(int)$customerId])) {
                $repeatBuyers++;
            } else {
                $newBuyers++;
            }
        }

        // Отток: последний выкупленный заказ старше окна «уснул» (тот же порог, что у сегмента)
        [$dormantDays] = Segment::thresholds();
        $cutoff = date('Y-m-d H:i:s', strtotime(self::now()) - $dormantDays * 86400);
        $lastOrders = self::query()
            ->select(['customer_id'])
            ->selectMax('created_at', 'last_order')
            ->whereNotNull('customer_id')
            ->where('status', '<>', 'cancelled')
            ->groupBy('customer_id')
            ->get();
        $churn = 0;
        foreach ($lastOrders as $row) {
            if ((string)($row['last_order'] ?? '') < $cutoff) {
                $churn++;
            }
        }

        // Доля повторных покупок (всё время): клиенты с ≥2 выкупленными заказами от всех купивших
        $buyers = self::query()
            ->select(['customer_id'])
            ->selectCount('cnt')
            ->whereNotNull('customer_id')
            ->where('status', '<>', 'cancelled')
            ->groupBy('customer_id')
            ->get();
        $buyersTotal = count($buyers);
        $buyersRepeat = 0;
        foreach ($buyers as $buyer) {
            if ((int)$buyer['cnt'] >= 2) {
                $buyersRepeat++;
            }
        }

        return [
            'days' => $days,
            'by_day' => $byDay,
            'summary' => $summary,
            'grouped' => $grouped ?: [],
            'statuses' => $statuses ?: [],
            'new_buyers' => $newBuyers,
            'repeat_buyers' => $repeatBuyers,
            'churn' => $churn,
            'buyers_total' => $buyersTotal,
            'buyers_repeat' => $buyersRepeat,
        ];
    }
}
