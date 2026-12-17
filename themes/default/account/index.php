<?php
/**
 * Кабинет покупателя.
 */
?>
<h1>Личный кабинет</h1>

<?php if ($customer): ?>
    <p><strong><?= e($customer['name']) ?></strong> — <?= e($customer['email']) ?></p>
    <?php if (!empty($customer['phone'])): ?>
        <p>Телефон: <?= e($customer['phone']) ?></p>
    <?php endif; ?>

    <p>
        <a class="button" href="/account/orders">Мои заказы</a>
        <a class="button button-gold" href="/logout">Выйти</a>
    </p>
<?php endif; ?>