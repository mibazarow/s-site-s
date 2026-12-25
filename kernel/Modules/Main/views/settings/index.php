<?php
/**
 * Настройки сайта, SMTP и CRM — отдельные экраны одного раздела.
 */
$section = (string)($section ?? 'site');
$titles = [
    'site' => 'Основные настройки сайта',
    'smtp' => 'SMTP и почта',
    'crm' => 'Настройки CRM',
];
$title = $titles[$section] ?? $titles['site'];
$leads = [
    'site' => 'Название магазина, контакты, доставка, акцентный цвет, логотип и favicon.',
    'smtp' => 'Параметры почтового ящика для уведомлений о заказах и писем покупателям.',
    'crm' => 'Пороги автоматических сегментов клиентов: новизна заказа и сумма VIP.',
];
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0"><?= e($title) ?></h1>
        <p class="admin-page-lead"><?= e($leads[$section] ?? $leads['site']) ?></p>
    </div>
</div>

<?php if (!empty($saved)): ?>
    <div class="alert alert-success py-2 px-3" role="status">Настройки сохранены.</div>
<?php endif; ?>
<?php if (($test ?? '') === 'ok'): ?>
    <div class="alert alert-success py-2 px-3" role="status">Тестовое письмо отправлено — проверьте почту <?= e(\Kernel\Modules\Main\Settings\Settings::getSetting('site_email', '')) ?>.</div>
<?php elseif (($test ?? '') === 'error'): ?>
    <div class="alert alert-danger py-2 px-3" role="alert">Почта не работает: <?= e($testMsg ?: 'неизвестная ошибка') ?>. Проверьте SMTP-настройки или логов.</div>
<?php endif; ?>

<div class="admin-form-wrap">
<form method="post" action="/admin/settings/save" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
    <input type="hidden" name="section" value="<?= e($section) ?>">

    <div class="card admin-form-card mb-3">
        <div class="card-header fw-semibold"><?= e($title) ?></div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach (($labels ?? []) as $key => $label): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="set-<?= e($key) ?>"><?= e($label) ?></label>
                        <?php if ($key === 'mail_enabled'): ?>
                            <select class="form-select" id="set-mail_enabled" name="mail_enabled">
                                <option value="0" <?= ($values[$key] ?? '0') !== '1' ? 'selected' : '' ?>>Выключена</option>
                                <option value="1" <?= ($values[$key] ?? '0') === '1' ? 'selected' : '' ?>>Включена</option>
                            </select>
                        <?php else: ?>
                            <input type="<?= $key === 'smtp_pass' ? 'password' : 'text' ?>" class="form-control" id="set-<?= e($key) ?>" name="<?= e($key) ?>" value="<?= $key === 'smtp_pass' ? '' : e($values[$key] ?? '') ?>"<?= $key === 'smtp_pass' ? ' placeholder="оставьте пустым, чтобы не менять"' : '' ?> autocomplete="off">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if ($section === 'site'): ?>
        <div class="card admin-form-card mb-3">
            <div class="card-header fw-semibold">Логотип и favicon</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="set-logo">Логотип (png/jpg/webp/gif, до 5 МБ)</label>
                        <?php if (!empty($values['logo_path'])): ?>
                            <img src="<?= e($values['logo_path']) ?>" alt="Логотип" class="admin-logo-preview">
                        <?php endif; ?>
                        <input type="file" class="form-control" id="set-logo" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="set-favicon">Favicon (png/ico, до 5 МБ)</label>
                        <?php if (!empty($values['favicon_path'])): ?>
                            <img src="<?= e($values['favicon_path']) ?>" alt="Favicon" class="admin-favicon-preview">
                        <?php endif; ?>
                        <input type="file" class="form-control" id="set-favicon" name="favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon">
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <button type="submit" class="btn btn-primary">Сохранить</button>
</form>

<?php if ($section === 'smtp'): ?>
    <div class="card admin-form-card mt-4">
        <div class="card-header fw-semibold">Тестовое письмо</div>
        <div class="card-body">
            <form method="post" action="/admin/settings/test-email">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <p class="text-muted small">Отправит тестовое письмо на email продавца (<?= e(\Kernel\Modules\Main\Settings\Settings::getSetting('site_email', '')) ?>). Сначала сохраните настройки.</p>
                <button type="submit" class="btn btn-outline-secondary">Отправить тестовое письмо</button>
            </form>
        </div>
    </div>
<?php endif; ?>
</div>
