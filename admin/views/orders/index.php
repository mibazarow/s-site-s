<?php
/**
 * Список заказов с фильтром по статусу.
 */
$statuses = [
    'new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен',
    'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
];
?>
<div class="page-head">
    <h1>Заказы</h1>
    <div class="filters">
        <a class="btn btn-small <?= ($filter ?? '') === '' ? 'btn-active' : '' ?>" href="/admin/orders">Все</a>
        <?php foreach (($statuses ?? []) as $key => $label): ?>
            <a class="btn btn-small <?= ($filter ?? '') === $key ? 'btn-active' : '' ?>" href="/admin/orders?status=<?= e($key) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<table class="admin-table">
    <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Телефон</th><th>Сумма</th><th>Статус</th><th></th></tr>
    <?php foreach (($orders ?? []) as $order): ?>
        <tr>
            <td><?= e($order['number']) ?></td>
            <td><?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></td>
            <td><?= e($order['customer_name']) ?></td>
            <td><?= e($order['phone']) ?></td>
            <td><?= money($order['total']) ?></td>
            <td><span class="status status--<?= e($order['status']) ?>"><?= e($statuses[$order['status']] ?? $order['status']) ?></span></td>
            <td><a class="btn btn-small" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">Открыть</a></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php if (empty($orders)): ?>
    <p>Заказов нет.</p>
<?php endif; ?>