<?php
/**
 * Смена пароля по ссылке из письма (SPEC п.4.7).
 * @var string $token
 */
?>
<h1>Смена пароля</h1>

<?php if (!empty($error)): ?>
    <div class="errors"><p><?= e($error) ?></p></div>
<?php endif; ?>

<form method="post" action="/reset/post">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>Новый пароль (минимум 6 символов) <input type="password" name="password" required></label>
    <label>Повторите пароль <input type="password" name="password2" required></label>
    <button type="submit" class="button-gold">Сохранить пароль</button>
</form>

<p><a href="/login">Отмена</a></p>