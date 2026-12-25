<?php
/**
 * Оформление заказа: состав заказа + контакты и адрес доставки.
 * @var array $items
 */
$total = (float)($delivery_price ?? 0);
foreach (($items ?? []) as $it) {
    $total += (float)$it['price'] * (int)$it['qty'];
}
?>
<nav class="breadcrumbs"><a href="/">Главная</a> &rsaquo; <a href="/korzina">Корзина</a> &rsaquo; <span>Оформление</span></nav>

<div class="page-head">
    <h1><?= e(t('checkout')) ?></h1>
</div>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <span class="empty-state__ico">🛒</span>
        <h2>Корзина пуста</h2>
        <p>Добавьте игрушки из каталога — и вернитесь к оформлению заказа.</p>
        <a class="btn btn--lg" href="/">Вернуться в каталог</a>
    </div>
<?php else: ?>
    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="checkout-grid">
        <div class="checkout-summary">
            <h3>Ваш заказ</h3>
            <table class="cart-table">
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?> × <?= (int)$item['qty'] ?></td>
                        <td><?= money((float)$item['price'] * (int)$item['qty']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td>Доставка курьером</td>
                    <td><?= money($delivery_price ?? 0) ?></td>
                </tr>
                <tr>
                    <th>Итого</th>
                    <th><?= money($total) ?></th>
                </tr>
            </table>
            <p class="checkout-note">Оплата при получении. Если передумаете — откажитесь от заказа прямо при курьере, платить ничего не нужно.</p>
        </div>

        <form class="checkout-form" method="post" action="/oformlenie">
            <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">

            <label>Имя <input type="text" name="customer_name" value="<?= e($form['customer_name'] ?? '') ?>" required></label>
            <label>Телефон <input type="tel" name="phone" value="<?= e($form['phone'] ?? '') ?>" required></label>
            <label>Email <input type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required></label>
            <label>Адрес доставки <input type="text" name="address" value="<?= e($form['address'] ?? '') ?>" required></label>
            <label>Комментарий к заказу <textarea name="comment" rows="3"><?= e($form['comment'] ?? '') ?></textarea></label>

            <?php $consent_purpose = 'оформления и доставки заказа'; ?>
            <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/consent.php'; ?>

            <button type="submit" class="btn btn--lg btn--block">Подтвердить заказ</button>
        </form>
    </div>
<?php endif; ?>