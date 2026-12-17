<?php
/**
 * Настройки сайта: основные поля + SMTP + тест письма.
 */
?>
<h1>Настройки сайта</h1>

<?php if (!empty($saved)): ?>
    <p class="admin-success">Настройки сохранены.</p>
<?php endif; ?>
<?php if (($test ?? '') === 'ok'): ?>
    <p class="admin-success">Тестовое письмо отправлено — проверьте почту <?= e(\Settings::get('site_email', '')) ?>.</p>
<?php elseif (($test ?? '') === 'error'): ?>
    <p class="admin-error">Почта не работает: <?= e($testMsg ?: 'неизвестная ошибка') ?>. Проверьте SMTP-настройки или логов.</p>
<?php endif; ?>

<form method="post" action="/admin/settings/save" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Csrf::token() ?>">

    <?php foreach (($labels ?? []) as $key => $label): ?>
        <label><?= e($label) ?>
            <input type="<?= $key === 'smtp_pass' ? 'password' : 'text' ?>" name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>" autocomplete="off">
        </label>
    <?php endforeach; ?>

    <button type="submit" class="btn">Сохранить</button>
</form>

<h2>Тест почты</h2>
<form method="post" action="/admin/settings/test-email" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Csrf::token() ?>">
    <p class="hint">Отправит тестовое письмо на email продавца (<?= e(\Settings::get('site_email', '')) ?>). Сначала сохраните настройки.</p>
    <button type="submit" class="btn">Отправить тестовое письмо</button>
</form>