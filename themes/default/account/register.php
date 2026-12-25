<?php
/**
 * Регистрация покупателя.
 */
?>
<div class="form-card">
    <h1>Регистрация</h1>
    <p class="form-sub">Создайте кабинет — история заказов, быстрый повтор и статусы доставки всегда под рукой.</p>

    <?php if (!empty($error)): ?>
        <div class="errors"><p><?= e($error) ?></p></div>
    <?php endif; ?>

    <form method="post" action="/register/post">
        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
        <label>Имя <input type="text" name="name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Телефон <input type="tel" name="phone"></label>
        <label>Пароль <input type="password" name="password" required></label>
        <?php $consent_purpose = 'создания и работы кабинета'; ?>
        <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/consent.php'; ?>
        <button type="submit" class="btn btn--block">Зарегистрироваться</button>
    </form>

    <p class="form-foot">Уже есть аккаунт? <a href="/login">Войти</a></p>
</div>