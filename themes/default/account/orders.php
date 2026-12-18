<?php
/**
 * История заказов покупателя.
 */
$statuses = [
    'new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен',
    'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
];
?>
<h1>Мои заказы</h1>

<p><a href="/account">← В кабинет</a></p>

<?php if (empty($orders)): ?>
    <p>Заказов пока нет. <a href="/">Нарядить ёлку!</a></p>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="order-card-store">
            <p>
                <strong>Заказ <?= e($order['number']) ?></strong>
                от <?= e(date('d.m.Y', strtotime($order['created_at']))) ?>
                — <span class="status status--<?= e($order['status']) ?>"><?= e($statuses[$order['status']] ?? $order['status']) ?></span>
                — <strong><?= money($order['total']) ?></strong>
            </p>
            <form method="post" action="/account/reorder" class="inline">
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button type="submit" class="button button-gold">Повторить заказ</button>
            </form>
        </div>
    <?php endforeach; ?>
<?php endif; ?>