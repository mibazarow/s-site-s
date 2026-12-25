<?php
/**
 * Оформление заказа: состав заказа + контакты и адрес доставки.
 * @var array $items
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$total = (float)($delivery_price ?? 0);
$count = 0;
foreach (($items ?? []) as $it) {
    $total += (float)$it['price'] * (int)$it['qty'];
    $count += (int)$it['qty'];
}
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <a href="/korzina">Корзина</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page">Оформление</span>
</nav>

<div class="page-head">
    <h1><?= e(t('checkout')) ?></h1>
    <?php if (!empty($items)): ?>
        <p class="page-head__lead">Оставьте контакты и адрес. Оплата при получении, передумать можно прямо у курьера.</p>
    <?php endif; ?>
</div>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <span class="empty-state__ico"><?= theme_icon('bag', 'icon--lg') ?></span>
        <h2>Корзина пуста</h2>
        <p>Добавьте игрушки из каталога и вернитесь к оформлению заказа.</p>
        <a class="btn btn--lg" href="/">Вернуться в каталог</a>
    </div>
<?php else: ?>
    <?php if (!empty($errors)): ?>
        <div class="errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="checkout-layout">
        <aside class="checkout-summary">
            <h2>Ваш заказ</h2>
            <ul class="checkout-items">
                <?php foreach ($items as $item): ?>
                    <li>
                        <span><?= e($item['name']) ?> <small>× <?= (int)$item['qty'] ?></small></span>
                        <strong><?= money((float)$item['price'] * (int)$item['qty']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="summary-rows">
                <div><dt>Товары (<?= $count ?> шт.)</dt><dd><?= money($total - (float)($delivery_price ?? 0)) ?></dd></div>
                <div><dt>Доставка курьером</dt><dd><?= money($delivery_price ?? 0) ?></dd></div>
            </dl>
            <div class="summary-total">
                <span>Итого</span>
                <strong><?= money($total) ?></strong>
            </div>
            <p class="checkout-note"><?= theme_icon('lock', 'icon--sm') ?> Оплата при получении. Если передумаете, откажитесь от заказа при курьере: платить ничего не нужно.</p>
        </aside>

        <form class="checkout-form" method="post" action="/oformlenie">
            <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
            <input type="hidden" name="checkout_token" value="<?= e($checkout_token ?? '') ?>">

            <h2>Контактные данные</h2>
            <div class="form-row">
                <label>
                    <span>Имя</span>
                    <input type="text" name="customer_name" value="<?= e($form['customer_name'] ?? '') ?>" autocomplete="name" required>
                </label>
                <label>
                    <span>Телефон</span>
                    <input type="tel" name="phone" value="<?= e($form['phone'] ?? '') ?>" autocomplete="tel" inputmode="tel" required>
                </label>
            </div>
            <div class="form-row">
                <label>
                    <span>Email</span>
                    <input type="email" name="email" value="<?= e($form['email'] ?? '') ?>" autocomplete="email" inputmode="email" spellcheck="false" required>
                </label>
                <label>
                    <span>Адрес доставки</span>
                    <input type="text" name="address" value="<?= e($form['address'] ?? '') ?>" autocomplete="street-address" required>
                </label>
            </div>
            <label>
                <span>Комментарий к заказу</span>
                <textarea name="comment" rows="3" placeholder="Пожелания по упаковке или доставке…"><?= e($form['comment'] ?? '') ?></textarea>
            </label>

            <?php $consent_purpose = 'оформления и доставки заказа'; ?>
            <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/consent.php'; ?>

            <button type="submit" class="btn btn--lg btn--block">Подтвердить заказ</button>
        </form>
    </div>
<?php endif; ?>
