<?php
/**
 * Смена пароля админа.
 */
?>
<h1>Смена пароля</h1>

<?php if (!empty($saved)): ?>
    <p class="admin-success">Пароль изменён.</p>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <p class="admin-error"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="/admin/password/save" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <label>Текущий пароль
        <input type="password" name="current" required autocomplete="current-password">
    </label>
    <label>Новый пароль (минимум 6 символов)
        <input type="password" name="password" required autocomplete="new-password">
    </label>
    <label>Повтори новый пароль
        <input type="password" name="password2" required autocomplete="new-password">
    </label>
    <button type="submit" class="btn">Сменить пароль</button>
</form>