<?php
/**
 * Карточка заказа: состав, смена статуса.
 */
$statuses = [
    'new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен',
    'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
];
?>
<h1>Заказ <?= e($order['number']) ?></h1>
<p>
    <a class="btn btn-ghost" href="/admin/orders">← К списку</a>
</p>

<div class="order-card">
    <p><strong>Клиент:</strong> <?= e($order['customer_name']) ?>, <?= e($order['phone']) ?>, <?= e($order['email']) ?></p>
    <p><strong>Адрес:</strong> <?= e($order['address']) ?></p>
    <?php if (!empty($order['comment'])): ?>
        <p><strong>Комментарий:</strong> <?= e($order['comment']) ?></p>
    <?php endif; ?>
    <p><strong>Создан:</strong> <?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></p>
</div>

<h2>Состав</h2>
<table class="admin-table">
    <tr><th>Товар</th><th>Цена</th><th>Кол-во</th><th>Сумма</th></tr>
    <?php foreach (($items ?? []) as $item): ?>
        <tr>
            <td><?= e($item['name_snapshot']) ?></td>
            <td><?= money($item['price_snapshot']) ?></td>
            <td><?= (int)$item['qty'] ?></td>
            <td><?= money((float)$item['price_snapshot'] * (int)$item['qty']) ?></td>
        </tr>
    <?php endforeach; ?>
    <tr><th colspan="3">Доставка</th><th><?= money($order['delivery_price']) ?></th></tr>
    <tr><th colspan="3">Итого</th><th><?= money($order['total']) ?></th></tr>
</table>

<h2>Статус: <?= e($statuses[$order['status']] ?? $order['status']) ?></h2>
<form method="post" action="/admin/orders/status" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
    <label>Сменить статус
        <select name="status">
            <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="btn">Применить</button>
</form>
<p class="hint">При отмене заказа остатки товаров возвращаются на склад.</p>