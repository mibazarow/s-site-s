<?php
/**
 * Корзина: состав, изменение количества, удаление.
 * @var array $items
 */
?>
<h1>Корзина (<?= (int)($cart_count ?? 0) ?>)</h1>

<?php if (empty($items)): ?>
    <p><?= e(t('cart_empty')) ?></p>
    <p><a href="/"><?= e(t('home_title')) ?> — вернуться в каталог</a></p>
<?php else: ?>
    <table class="cart-table">
        <tr><th>Товар</th><th>Цена</th><th>Кол-во</th><th>Сумма</th><th></th></tr>
        <?php $total = 0; ?>
        <?php foreach ($items as $item): ?>
            <?php $total += (float)$item['price'] * (int)$item['qty']; ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= money($item['price']) ?></td>
                <td>
                    <form method="post" action="/korzina/update" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="0" max="99" class="qty-input">
                        <button type="submit" class="btn-small-link">Обновить</button>
                    </form>
                </td>
                <td><?= money((float)$item['price'] * (int)$item['qty']) ?></td>
                <td>
                    <form method="post" action="/korzina/remove" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="btn-remove" title="Убрать">✕</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p class="cart-total">Итого: <strong><?= money($total) ?></strong></p>
    <p><a class="button" href="/oformlenie"><?= e(t('checkout')) ?></a></p>
<?php endif; ?>