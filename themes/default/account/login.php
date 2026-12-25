<?php
/**
 * Вход покупателя.
 */
?>
<div class="form-card">
    <h1>С возвращением</h1>
    <p class="form-sub">Войдите в кабинет, чтобы видеть историю заказов и оформлять покупки быстрее.</p>

    <?php if (!empty($error)): ?>
        <div class="errors"><p><?= e($error) ?></p></div>
    <?php endif; ?>

    <form method="post" action="/login/post">
        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
        <label>Email <input type="email" name="email" required></label>
        <label>Пароль <input type="password" name="password" required></label>
        <button type="submit" class="btn btn--block">Войти</button>
    </form>

    <p class="form-foot">
        Впервые у нас? <a href="/register">Зарегистрироваться</a><br>
        <a href="/forgot">Забыли пароль?</a>
    </p>
</div>