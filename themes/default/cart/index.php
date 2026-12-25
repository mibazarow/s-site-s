<?php
/**
 * Корзина: состав, изменение количества, удаление.
 * @var array $items
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$total = 0.0;
$count = 0;
foreach (($items ?? []) as $it) {
    $total += (float)$it['price'] * (int)$it['qty'];
    $count += (int)$it['qty'];
}
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page">Корзина</span>
</nav>

<div class="page-head">
    <h1>Корзина<?php if (!empty($items)): ?> <span class="page-head__count"><?= $count ?></span><?php endif; ?></h1>
    <?php if (!empty($items)): ?>
        <p class="page-head__lead">Проверьте состав заказа. Количество можно изменить перед оформлением.</p>
    <?php endif; ?>
</div>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <span class="empty-state__ico"><?= theme_icon('bag', 'icon--lg') ?></span>
        <h2>Корзина пуста</h2>
        <p>Самое время это исправить: в каталоге более 120 праздничных позиций.</p>
        <a class="btn btn--lg" href="/">Вернуться в каталог</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-items">
            <?php foreach ($items as $item): ?>
                <article class="cart-item">
                    <a class="cart-item__media" href="/tovar/<?= e($item['slug'] ?? '') ?>">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= e($item['image']) ?>" alt="" width="88" height="88" loading="lazy" decoding="async">
                        <?php else: ?>
                            <span class="cart-item__noimg"><?= theme_icon('package', 'icon--md') ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="cart-item__info">
                        <div class="cart-item__top">
                            <a class="cart-item__name" href="/tovar/<?= e($item['slug'] ?? '') ?>"><?= e($item['name']) ?></a>
                            <span class="cart-item__sum"><?= money((float)$item['price'] * (int)$item['qty']) ?></span>
                        </div>
                        <span class="cart-item__price"><?= money($item['price']) ?> за штуку</span>
                        <div class="cart-item__controls">
                            <form method="post" action="/korzina/update" class="inline-form">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <label class="qty-field">
                                    <span class="sr-only">Количество</span>
                                    <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="0" max="99" class="qty-input" aria-label="Количество">
                                </label>
                                <button type="submit" class="btn-small-link">Обновить</button>
                            </form>
                            <form method="post" action="/korzina/remove" class="inline-form">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="btn-remove" aria-label="Удалить «<?= e($item['name']) ?>» из корзины"><?= theme_icon('close', 'icon--sm') ?><span>Удалить</span></button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="cart-summary">
            <h2>Ваш заказ</h2>
            <dl class="summary-rows">
                <div><dt>Товары (<?= $count ?> шт.)</dt><dd><?= money($total) ?></dd></div>
                <div><dt>Доставка</dt><dd>Рассчитаем при оформлении</dd></div>
            </dl>
            <div class="summary-total">
                <span>Итого</span>
                <strong><?= money($total) ?></strong>
            </div>
            <a class="btn btn--lg btn--block" href="/oformlenie"><?= e(t('checkout')) ?></a>
            <a class="link-back" href="/"><?= theme_icon('chevron-left', 'icon--sm') ?> Продолжить покупки</a>
            <p class="cart-summary__note"><?= theme_icon('credit-card', 'icon--sm') ?> Оплата при получении. Бережная упаковка в подарок.</p>
        </aside>
    </div>
<?php endif; ?>
