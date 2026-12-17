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
    <form method="post" action="/oformlenie">
        <label>Имя <input type="text" name="customer_name" required></label>
        <label>Телефон <input type="tel" name="phone" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Адрес доставки <input type="text" name="address" required></label>
        <label>Комментарий <textarea name="comment"></textarea></label>

        <p>Доставка курьером: <strong><?= money($delivery_price ?? 0) ?></strong> (оплата при получении)</p>

        <button type="submit" class="button">Подтвердить заказ</button>
    </form>
<?php endif; ?>