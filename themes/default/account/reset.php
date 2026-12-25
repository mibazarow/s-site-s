<?php
/**
 * Смена пароля по ссылке из письма (SPEC п.4.7).
 * @var string $token
 */
?>
<div class="form-card">
    <h1>Смена пароля</h1>
    <p class="form-sub">Придумайте новый пароль — он сразу сохранится, и вы сможете войти.</p>

    <?php if (!empty($error)): ?>
        <div class="errors"><p><?= e($error) ?></p></div>
    <?php endif; ?>

    <form method="post" action="/reset/post">
        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>Новый пароль <input type="password" name="password" required></label>
        <label>Повторите пароль <input type="password" name="password2" required></label>
        <button type="submit" class="btn btn--block">Сохранить пароль</button>
    </form>

    <p class="form-foot"><a href="/login">Отмена</a></p>
</div>