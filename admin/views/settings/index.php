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
    <p class="admin-success">Тестовое письмо отправлено — проверьте почту <?= e(\Kernel\Core\Settings::get('site_email', '')) ?>.</p>
<?php elseif (($test ?? '') === 'error'): ?>
    <p class="admin-error">Почта не работает: <?= e($testMsg ?: 'неизвестная ошибка') ?>. Проверьте SMTP-настройки или логов.</p>
<?php endif; ?>

<form method="post" action="/admin/settings/save" class="admin-form" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">

    <?php foreach (($labels ?? []) as $key => $label): ?>
        <label><?= e($label) ?>
            <input type="<?= $key === 'smtp_pass' ? 'password' : 'text' ?>" name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>" autocomplete="off">
        </label>
    <?php endforeach; ?>

    <label>Логотип (png/jpg/webp/gif, до 5 МБ)
        <?php if (!empty($values['logo_path'])): ?><img src="<?= e($values['logo_path']) ?>" alt="Логотип" style="max-height:40px;display:block;margin:4px 0"><?php endif; ?>
        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
    </label>
    <label>Favicon (png/ico, до 5 МБ)
        <?php if (!empty($values['favicon_path'])): ?><img src="<?= e($values['favicon_path']) ?>" alt="Favicon" style="max-height:24px;display:block;margin:4px 0"><?php endif; ?>
        <input type="file" name="favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon">
    </label>

    <button type="submit" class="btn">Сохранить</button>
</form>

<h2>Тест почты</h2>
<form method="post" action="/admin/settings/test-email" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <p class="hint">Отправит тестовое письмо на email продавца (<?= e(\Kernel\Core\Settings::get('site_email', '')) ?>). Сначала сохраните настройки.</p>
    <button type="submit" class="btn">Отправить тестовое письмо</button>
</form>