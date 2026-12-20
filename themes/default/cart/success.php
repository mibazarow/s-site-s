<?php
/**
 * Заказ принят.
 * @var array $order
 */
?>
<section class="order-success">
    <span class="order-success__ico">✓</span>
    <h1>Спасибо! Заказ <?= e($order['number']) ?> принят</h1>
    <p>Мы свяжемся с вами по телефону <?= e($order['phone']) ?> для подтверждения доставки.</p>

    <table class="cart-table">
        <?php foreach (($items ?? []) as $item): ?>
            <tr>
                <td><?= e($item['name_snapshot']) ?></td>
                <td><?= money($item['price_snapshot']) ?></td>
                <td><?= (int)$item['qty'] ?></td>
                <td><?= money((float)$item['price_snapshot'] * (int)$item['qty']) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th colspan="3">Итого с доставкой</th>
            <th><?= money($order['total']) ?></th>
        </tr>
    </table>

    <p><a class="btn btn--lg" href="/">Вернуться в каталог — нарядить ещё ёлку</a></p>
</section>