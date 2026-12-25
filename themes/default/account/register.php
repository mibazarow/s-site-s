<?php
/**
 * Регистрация покупателя.
 */
?>
<div class="auth-layout">
    <div class="form-card">
        <h1>Регистрация</h1>
        <p class="form-sub">Создайте кабинет: история заказов, быстрый повтор и статусы доставки всегда под рукой.</p>

        <?php if (!empty($error)): ?>
            <div class="errors" role="alert"><p><?= e($error) ?></p></div>
        <?php endif; ?>

        <form method="post" action="/register/post">
            <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
            <label><span>Имя</span><input type="text" name="name" autocomplete="name" required></label>
            <label><span>Email</span><input type="email" name="email" autocomplete="email" inputmode="email" spellcheck="false" required></label>
            <label><span>Телефон</span><input type="tel" name="phone" autocomplete="tel" inputmode="tel"></label>
            <label><span>Пароль</span><input type="password" name="password" autocomplete="new-password" required></label>
            <?php $consent_purpose = 'создания и работы кабинета'; ?>
            <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/consent.php'; ?>
            <button type="submit" class="btn btn--block">Зарегистрироваться</button>
        </form>

        <p class="form-foot">Уже есть аккаунт? <a href="/login">Войти</a></p>
    </div>
    <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/auth-aside.php'; ?>
</div>
