<?php
/**
 * Корзина: состав, изменение количества, удаление.
 * @var array $items
 */
$total = 0.0;
$count = 0;
foreach (($items ?? []) as $it) {
    $total += (float)$it['price'] * (int)$it['qty'];
    $count += (int)$it['qty'];
}
?>
<nav class="breadcrumbs"><a href="/">Главная</a> &rsaquo; <span>Корзина</span></nav>

<div class="page-head">
    <h1>Корзина<?php if (!empty($items)): ?> (<?= $count ?>)<?php endif; ?></h1>
</div>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <span class="empty-state__ico">🛒</span>
        <h2>Корзина пуста</h2>
        <p>Самое время это исправить — в каталоге более 120 праздничных позиций.</p>
        <a class="btn btn--lg" href="/">Вернуться в каталог</a>
    </div>
<?php else: ?>
    <table class="cart-table">
        <tr><th>Товар</th><th>Цена</th><th>Кол-во</th><th>Сумма</th><th></th></tr>
        <?php foreach ($items as $item): ?>
            <tr>
                <td>
                    <span class="cart-product">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= e($item['image']) ?>" alt="">
                        <?php endif; ?>
                        <a href="/tovar/<?= e($item['slug'] ?? '') ?>"><?= e($item['name']) ?></a>
                    </span>
                </td>
                <td><?= money($item['price']) ?></td>
                <td>
                    <form method="post" action="/korzina/update" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="0" max="99" class="qty-input" aria-label="Количество">
                        <button type="submit" class="btn-small-link">Обновить</button>
                    </form>
                </td>
                <td><?= money((float)$item['price'] * (int)$item['qty']) ?></td>
                <td>
                    <form method="post" action="/korzina/remove" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="btn-remove" title="Убрать">✕</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div class="cart-footer">
        <p class="cart-total">Итого: <strong><?= money($total) ?></strong></p>
        <a class="btn btn--lg" href="/oformlenie"><?= e(t('checkout')) ?></a>
    </div>
<?php endif; ?>