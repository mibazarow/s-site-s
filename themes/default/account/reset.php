<?php
/**
 * Смена пароля по ссылке из письма (SPEC п.4.7).
 * @var string $token
 */
?>
<div class="auth-layout">
    <div class="form-card">
        <h1>Смена пароля</h1>
        <p class="form-sub">Придумайте новый пароль: он сразу сохранится, и вы сможете войти.</p>

        <?php if (!empty($error)): ?>
            <div class="errors" role="alert"><p><?= e($error) ?></p></div>
        <?php endif; ?>

        <form method="post" action="/reset/post">
            <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label><span>Новый пароль</span><input type="password" name="password" autocomplete="new-password" required></label>
            <label><span>Повторите пароль</span><input type="password" name="password2" autocomplete="new-password" required></label>
            <button type="submit" class="btn btn--block">Сохранить пароль</button>
        </form>

        <p class="form-foot"><a href="/login">Отмена</a></p>
    </div>
    <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/auth-aside.php'; ?>
</div>
