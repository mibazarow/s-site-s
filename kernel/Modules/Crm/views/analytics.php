<?php
/**
 * CRM: аналитика заказов за период (crm.md п.3.4).
 *
 * @var array $report
 * @var int $days
 * @var int[] $periods
 */
use Kernel\Modules\Sales\Controllers\Admin\Orders as SalesOrders;

$summary = $report['summary'];
$repeatShare = $report['buyers_total'] > 0
    ? (int)round($report['buyers_repeat'] * 100 / $report['buyers_total'])
    : 0;
$leadCards = [
    'Выручка' => money($summary['revenue'] ?? 0),
    'Заказы' => (int)($summary['orders_cnt'] ?? 0),
    'Средний чек' => money($summary['avg'] ?? 0),
    'Отменено' => (int)($summary['cancelled_cnt'] ?? 0),
];
$clientCards = [
    'Новые покупатели' => (int)$report['new_buyers'],
    'Повторные покупатели' => (int)$report['repeat_buyers'],
    'Отток (уснули)' => (int)$report['churn'],
    'Доля повторных' => $repeatShare . '%',
];
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Аналитика</h1>
        <p class="admin-page-lead">Выручка, конверсия статусов и клиентская база за выбранный период.</p>
    </div>
    <div class="admin-page-actions">
        <div class="admin-filter-pills" role="group" aria-label="Период отчёта">
            <?php foreach ($periods as $p): ?>
                <a class="admin-pill-link <?= $days === $p ? 'is-active' : '' ?>"
                   href="/admin/analytics?days=<?= $p ?>" <?= $days === $p ? 'aria-current="true"' : '' ?>><?= $p ?> дн.</a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($leadCards as $label => $value): ?>
        <div class="col-6 col-xl-3">
            <div class="crm-metric<?= $label === 'Выручка' ? ' crm-metric--lead' : '' ?> h-100">
                <span class="crm-metric-label"><?= e($label) ?></span>
                <strong class="crm-metric-value"><?= e((string)$value) ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="crm-metrics-grid crm-metrics-grid--compact mb-4">
    <?php foreach ($clientCards as $label => $value): ?>
        <div class="crm-metric">
            <span class="crm-metric-label"><?= e($label) ?></span>
            <strong class="crm-metric-value"><?= e((string)$value) ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100 admin-table-card">
            <div class="card-header"><?= $report['by_day'] ? 'По дням' : 'По месяцам' ?> за период</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 admin-table-nowrap">
                    <thead><tr><th>Период</th><th>Выручка</th><th>Заказы</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['grouped'] as $g): ?>
                        <tr>
                            <td class="small"><?= $report['by_day'] ? e(date('d.m.Y', strtotime((string)$g['period']))) : e($g['period']) ?></td>
                            <td class="fw-semibold"><?= money($g['revenue']) ?></td>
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
        <div class="card h-100 admin-table-card">
            <div class="card-header">Конверсия по статусам за период</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 admin-table-nowrap">
                    <thead><tr><th>Статус</th><th>Кол-во</th><th>Сумма</th></tr></thead>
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
                Доля повторных — за всё время: клиенты с двумя и более выкупленными заказами среди всех купивших.
            </div>
        </div>
    </div>
</div>
