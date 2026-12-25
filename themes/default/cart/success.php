<?php
/**
 * Заказ принят.
 * @var array $order
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
?>
<section class="order-success">
    <span class="order-success__ico"><?= theme_icon('check-circle', 'icon--xl') ?></span>
    <span class="eyebrow">Заказ оформлен</span>
    <h1>Спасибо! Заказ <?= e($order['number']) ?> принят</h1>
    <p>Мы свяжемся с вами по телефону <?= e($order['phone']) ?> для подтверждения доставки.</p>

    <div class="order-success__table">
        <table class="order-table">
            <caption class="sr-only">Состав заказа</caption>
            <thead>
                <tr><th scope="col">Товар</th><th scope="col">Цена</th><th scope="col">Кол-во</th><th scope="col">Сумма</th></tr>
            </thead>
            <tbody>
            <?php foreach (($items ?? []) as $item): ?>
                <tr>
                    <td><?= e($item['name_snapshot']) ?></td>
                    <td><?= money($item['price_snapshot']) ?></td>
                    <td><?= (int)$item['qty'] ?></td>
                    <td><?= money((float)$item['price_snapshot'] * (int)$item['qty']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row" colspan="3">Итого с доставкой</th>
                    <th scope="row"><?= money($order['total']) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <a class="btn btn--lg" href="/">Вернуться в каталог</a>
</section>
