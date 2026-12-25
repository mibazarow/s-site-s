<?php
/**
 * Запрос ссылки на сброс пароля (SPEC п.4.7).
 */
?>
<div class="form-card">
    <h1>Восстановление пароля</h1>

    <?php if (!empty($sent)): ?>
        <div class="success-note">
            <p>Если этот email зарегистрирован, мы отправили ссылку для смены пароля. Проверьте почту.</p>
        </div>
        <p class="form-foot"><a href="/login">Вернуться ко входу</a></p>
    <?php elseif (!\Kernel\Modules\Main\Mail\Mailer::ENABLED): ?>
        <div class="success-note">
            <p>Почта временно недоступна: сброс пароля по email приостановлен.</p>
            <p>Скоро подключим почту — загляните чуть позже.</p>
        </div>
        <p class="form-foot"><a href="/login">Вернуться ко входу</a></p>
    <?php else: ?>
        <p class="form-sub">Укажите email — пришлём ссылку для смены пароля.</p>

        <?php if (!empty($error)): ?>
            <div class="errors"><p><?= e($error) ?></p></div>
        <?php endif; ?>

        <form method="post" action="/forgot/post">
            <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
            <label>Email <input type="email" name="email" required></label>
            <button type="submit" class="btn btn--block">Отправить ссылку</button>
        </form>

        <p class="form-foot"><a href="/login">Вернуться ко входу</a></p>
    <?php endif; ?>
</div>