<?php
/**
 * CRM: аналитика заказов за период (crm.md п.3.4).
 *
 * @var array $report
 * @var int $days
 * @var int[] $periods
 */
use \Kernel\Modules\Sales\Controllers\Admin\Orders as SalesOrders;

$summary = $report['summary'];
$repeatShare = $report['buyers_total'] > 0
    ? (int)round($report['buyers_repeat'] * 100 / $report['buyers_total'])
    : 0;
?>
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Аналитика</h1>
    <div class="btn-group btn-group-sm" role="group" aria-label="Период">
        <?php foreach ($periods as $p): ?>
            <a class="btn btn-outline-secondary <?= $days === $p ? 'active' : '' ?>" href="/admin/analytics?days=<?= $p ?>"><?= $p ?> дн.</a>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-3 admin-metrics mb-4">
    <?php
    $cards = [
        'Выручка' => money($summary['revenue'] ?? 0),
        'Заказы' => (int)($summary['orders_cnt'] ?? 0),
        'Средний чек' => money($summary['avg'] ?? 0),
        'Отменено' => (int)($summary['cancelled_cnt'] ?? 0),
        'Новые покупатели' => (int)$report['new_buyers'],
        'Повторные покупатели' => (int)$report['repeat_buyers'],
        'Отток (уснули)' => (int)$report['churn'],
        'Доля повторных' => $repeatShare . '%',
    ];
    foreach ($cards as $label => $value): ?>
        <div class="col-6 col-md-3">
            <div class="card h-100 admin-metric-card">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small admin-metric-label"><?= e($label) ?></div>
                    <div class="fw-semibold admin-metric-value"><?= e((string)$value) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold"><?= $report['by_day'] ? 'По дням' : 'По месяцам' ?> за период</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Период</th><th>Выручка</th><th>Заказы</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['grouped'] as $g): ?>
                        <tr>
                            <td class="small"><?= $report['by_day'] ? e(date('d.m.Y', strtotime((string)$g['period']))) : e($g['period']) ?></td>
                            <td><?= money($g['revenue']) ?></td>
                            <td><?= (int)$g['orders_cnt'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($report['grouped'] === []): ?>
                        <tr><td colspan="3" class="empty-state">За период заказов нет.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold">Конверсия по статусам за период</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Статус</th><th>Кол-во</th><th>Сумма</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['statuses'] as $s): ?>
                        <tr>
                            <td><span class="badge <?= SalesOrders::BADGES[$s['status']] ?? 'text-bg-secondary' ?>"><?= e(order_status($s['status'])) ?></span></td>
                            <td><?= (int)$s['cnt'] ?></td>
                            <td><?= money($s['sum']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($report['statuses'] === []): ?>
                        <tr><td colspan="3" class="empty-state">За период заказов нет.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-muted small">
                Отток — клиенты, у которых последний выкупленный заказ старше порога «уснувшего» сегмента.
                Доля повторных — все время: клиенты с ≥2 выкупленными заказами от всех купивших.
            </div>
        </div>
    </div>
</div>
