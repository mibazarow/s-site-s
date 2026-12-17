<?php
/**
 * Корзина.
 * @var array $items
 */
?>
<h1>Корзина (<?= (int)($cart_count ?? 0) ?>)</h1>

<?php if (empty($items)): ?>
    <p><?= e(t('cart_empty')) ?></p>
    <p><a href="/"><?= e(t('home_title')) ?> — вернуться в каталог</a></p>
<?php else: ?>
    <table class="cart-table">
        <?php $total = 0; ?>
        <?php foreach ($items as $item): ?>
            <?php $total += (float)$item['price'] * (int)$item['qty']; ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= money($item['price']) ?></td>
                <td><?= (int)$item['qty'] ?></td>
                <td><?= money((float)$item['price'] * (int)$item['qty']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p class="cart-total">Итого: <strong><?= money($total) ?></strong></p>
    <p><a class="button" href="/oformlenie"><?= e(t('checkout')) ?></a></p>
<?php endif; ?>