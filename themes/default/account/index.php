<?php
/**
 * Кабинет покупателя (профиль).
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$initial = '';
if (!empty($customer['name'])) {
    $initial = mb_strtoupper(mb_substr($customer['name'], 0, 1));
} elseif (!empty($customer['email'])) {
    $initial = mb_strtoupper(mb_substr($customer['email'], 0, 1));
}
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page">Кабинет</span>
</nav>

<div class="page-head">
    <h1>Личный кабинет</h1>
</div>

<?php if ($customer): ?>
    <div class="account-card">
        <span class="account-card__avatar" aria-hidden="true"><?= $initial !== '' ? e($initial) : theme_icon('user', 'icon--lg') ?></span>
        <div class="account-card__info">
            <h2><?= e($customer['name']) ?></h2>
            <p><?= e($customer['email']) ?></p>
            <?php if (!empty($customer['phone'])): ?>
                <p><?= e($customer['phone']) ?></p>
            <?php endif; ?>
        </div>
        <div class="account-card__actions">
            <a class="btn" href="/account/orders"><?= theme_icon('package', 'icon--sm') ?> Мои заказы</a>
            <form method="post" action="/logout" class="inline-form">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <button type="submit" class="btn btn--ghost">Выйти</button>
            </form>
        </div>
    </div>
<?php endif; ?>
