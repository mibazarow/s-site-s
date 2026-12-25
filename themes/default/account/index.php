<?php
/**
 * Кабинет покупателя (профиль).
 */
$initial = !empty($customer['name']) ? mb_strtoupper(mb_substr($customer['name'], 0, 1)) : '🙂';
?>
<nav class="breadcrumbs"><a href="/">Главная</a> &rsaquo; <span>Кабинет</span></nav>

<div class="page-head">
    <h1>Личный кабинет</h1>
</div>

<?php if ($customer): ?>
    <div class="account-card">
        <span class="account-card__avatar"><?= e($initial) ?></span>
        <div class="account-card__info">
            <h2><?= e($customer['name']) ?></h2>
            <p><?= e($customer['email']) ?></p>
            <?php if (!empty($customer['phone'])): ?>
                <p><?= e($customer['phone']) ?></p>
            <?php endif; ?>
        </div>
        <div class="account-card__actions">
            <a class="btn" href="/account/orders">Мои заказы</a>
            <form method="post" action="/logout" class="inline-form">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <button type="submit" class="btn btn--ghost">Выйти</button>
            </form>
        </div>
    </div>
<?php endif; ?>