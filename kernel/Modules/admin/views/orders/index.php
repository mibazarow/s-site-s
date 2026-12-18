<?php
/**
 * Список заказов с фильтром по статусу.
 */
$statuses = [
    'new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен',
    'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
];
$badges = [
    'new' => 'text-bg-warning', 'collecting' => 'text-bg-info', 'shipped' => 'text-bg-primary',
    'delivered' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Заказы</h1>
    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Фильтр по статусу">
        <a class="btn <?= ($filter ?? '') === '' ? 'btn-warning' : 'btn-outline-secondary' ?>" href="/admin/orders">Все</a>
        <?php foreach (($statuses ?? []) as $key => $label): ?>
            <a class="btn <?= ($filter ?? '') === $key ? 'btn-warning' : 'btn-outline-secondary' ?>" href="/admin/orders?status=<?= e($key) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Телефон</th><th>Сумма</th><th>Статус</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach (($orders ?? []) as $order): ?>
                <tr>
                    <td><?= e($order['number']) ?></td>
                    <td><?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td><?= e($order['phone']) ?></td>
                    <td><?= money($order['total']) ?></td>
                    <td><span class="badge <?= $badges[$order['status']] ?? 'text-bg-secondary' ?>"><?= e($statuses[$order['status']] ?? $order['status']) ?></span></td>
                    <td><a class="btn btn-outline-secondary btn-sm" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (empty($orders)): ?>
    <p class="text-muted mt-3">Заказов нет.</p>
<?php endif; ?>