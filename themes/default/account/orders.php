<?php
/**
 * История заказов покупателя.
 */
?>
<nav class="breadcrumbs"><a href="/">Главная</a> &rsaquo; <a href="/account">Кабинет</a> &rsaquo; <span>Заказы</span></nav>

<div class="page-head">
    <h1>Мои заказы</h1>
</div>

<p><a href="/account">&larr; В кабинет</a></p>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <span class="empty-state__ico">📦</span>
        <h2>Заказов пока нет</h2>
        <p>Вы ещё ничего не заказывали. Самое время — в каталоге более 120 праздничных позиций.</p>
        <a class="btn btn--lg" href="/">Перейти в каталог</a>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="order-card-store">
            <p>
                <strong>Заказ <?= e($order['number']) ?></strong>
                от <?= e(date('d.m.Y', strtotime($order['created_at']))) ?>
                — <span class="status status--<?= e($order['status']) ?>"><?= e(\Kernel\Modules\Sales\Support\OrderStatus::label($order['status'])) ?></span>
                — <strong><?= money($order['total']) ?></strong>
            </p>
            <form method="post" action="/account/reorder">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button type="submit" class="btn btn--sm">Повторить заказ</button>
            </form>
        </div>
    <?php endforeach; ?>
<?php endif; ?>