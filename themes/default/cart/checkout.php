<?php
/**
 * Оформление заказа.
 * @var array $items
 */
?>
<h1><?= e(t('checkout')) ?></h1>

<?php if (empty($items)): ?>
    <p><?= e(t('cart_empty')) ?></p>
    <p><a href="/">Вернуться в каталог</a></p>
<?php else: ?>
    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <table class="cart-table">
        <?php $total = (float)($delivery_price ?? 0); ?>
        <?php foreach ($items as $item): ?>
            <?php $total += (float)$item['price'] * (int)$item['qty']; ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= money($item['price']) ?></td>
                <td><?= (int)$item['qty'] ?></td>
                <td><?= money((float)$item['price'] * (int)$item['qty']) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3">Доставка курьером</td>
            <td><?= money($delivery_price ?? 0) ?></td>
        </tr>
        <tr>
            <th colspan="3">Итого</th>
            <th><?= money($total) ?></th>
        </tr>
    </table>

    <form method="post" action="/oformlenie">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">

        <label>Имя <input type="text" name="customer_name" value="<?= e($form['customer_name'] ?? '') ?>" required></label>
        <label>Телефон <input type="tel" name="phone" value="<?= e($form['phone'] ?? '') ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required></label>
        <label>Адрес доставки <input type="text" name="address" value="<?= e($form['address'] ?? '') ?>" required></label>
        <label>Комментарий <textarea name="comment"><?= e($form['comment'] ?? '') ?></textarea></label>

        <p>Оплата при получении. Доставка курьером: <strong><?= money($delivery_price ?? 0) ?></strong></p>

        <button type="submit" class="button-gold">Подтвердить заказ</button>
    </form>
<?php endif; ?>