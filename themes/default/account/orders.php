<?php
/**
 * История заказов покупателя.
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <a href="/account">Кабинет</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page">Заказы</span>
</nav>

<div class="page-head">
    <h1>Мои заказы</h1>
    <p class="page-head__lead">История покупок и быстрый повтор заказа в один клик.</p>
</div>

<p><a class="link-back" href="/account"><?= theme_icon('chevron-left', 'icon--sm') ?> В кабинет</a></p>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <span class="empty-state__ico"><?= theme_icon('package', 'icon--lg') ?></span>
        <h2>Заказов пока нет</h2>
        <p>Вы ещё ничего не заказывали. Самое время: в каталоге более 120 праздничных позиций.</p>
        <a class="btn btn--lg" href="/">Перейти в каталог</a>
    </div>
<?php else: ?>
    <div class="orders-list">
        <?php foreach ($orders as $order): ?>
            <article class="order-card-store">
                <div class="order-card-store__info">
                    <h2>Заказ <?= e($order['number']) ?></h2>
                    <p>
                        <span>от <?= e(date('d.m.Y', strtotime($order['created_at']))) ?></span>
                        <span class="status status--<?= e($order['status']) ?>"><?= e(\Kernel\Modules\Sales\Support\OrderStatus::label($order['status'])) ?></span>
                    </p>
                </div>
                <div class="order-card-store__side">
                    <strong><?= money($order['total']) ?></strong>
                    <form method="post" action="/account/reorder">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <button type="submit" class="btn btn--sm">Повторить заказ</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
