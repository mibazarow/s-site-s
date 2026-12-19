<?php
/**
 * Вход покупателя.
 */
?>
<h1>Вход</h1>

<?php if (!empty($error)): ?>
    <div class="errors"><p><?= e($error) ?></p></div>
<?php endif; ?>

<form method="post" action="/login/post">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
    <label>Email <input type="email" name="email" required></label>
    <label>Пароль <input type="password" name="password" required></label>
    <button type="submit" class="button-gold">Войти</button>
</form>

<p>Впервые у нас? <a href="/register">Зарегистрироваться</a></p>
<p><a href="/forgot">Забыли пароль?</a></p>