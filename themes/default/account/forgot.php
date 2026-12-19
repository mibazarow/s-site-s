<?php
/**
 * Запрос ссылки на сброс пароля (SPEC п.4.7).
 */
?>
<h1>Восстановление пароля</h1>

<?php if (!empty($sent)): ?>
    <div class="success"><p>Если этот email зарегистрирован, мы отправили ссылку для смены пароля. Проверьте почту.</p></div>
<?php elseif (!empty($error)): ?>
    <div class="errors"><p><?= e($error) ?></p></div>
    <form method="post" action="/forgot/post">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
        <label>Email <input type="email" name="email" required></label>
        <button type="submit" class="button-gold">Отправить ссылку</button>
    </form>
<?php else: ?>
    <p>Укажите email — пришлём ссылку для смены пароля.</p>
    <form method="post" action="/forgot/post">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
        <label>Email <input type="email" name="email" required></label>
        <button type="submit" class="button-gold">Отправить ссылку</button>
    </form>
<?php endif; ?>

<p><a href="/login">Вернуться ко входу</a></p>