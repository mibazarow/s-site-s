<?php
/**
 * Регистрация покупателя.
 */
?>
<h1>Регистрация</h1>

<?php if (!empty($error)): ?>
    <div class="errors"><p><?= e($error) ?></p></div>
<?php endif; ?>

<form method="post" action="/register/post">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
    <label>Имя <input type="text" name="name" required></label>
    <label>Email <input type="email" name="email" required></label>
    <label>Телефон <input type="tel" name="phone"></label>
    <label>Пароль (минимум 6 символов) <input type="password" name="password" required></label>
    <button type="submit" class="button-gold">Зарегистрироваться</button>
</form>

<p>Уже есть аккаунт? <a href="/login">Войти</a></p>