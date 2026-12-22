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
?>
<div class="admin-page-head"><h1 class="h3 mb-0"><?= e($title) ?></h1></div>

<?php if (!empty($saved)): ?>
    <div class="alert alert-success py-2 px-3">Настройки сохранены.</div>
<?php endif; ?>
<?php if (($test ?? '') === 'ok'): ?>
    <div class="alert alert-success py-2 px-3">Тестовое письмо отправлено — проверьте почту <?= e(\Kernel\Core\Settings::getSetting('site_email', '')) ?>.</div>
<?php elseif (($test ?? '') === 'error'): ?>
    <div class="alert alert-danger py-2 px-3">Почта не работает: <?= e($testMsg ?: 'неизвестная ошибка') ?>. Проверьте SMTP-настройки или логов.</div>
<?php endif; ?>

<form method="post" action="/admin/settings/save" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
    <input type="hidden" name="section" value="<?= e($section) ?>">

    <div class="card admin-form-card mb-3">
        <div class="card-header fw-semibold"><?= e($title) ?></div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach (($labels ?? []) as $key => $label): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="set-<?= e($key) ?>"><?= e($label) ?></label>
                        <input type="<?= $key === 'smtp_pass' ? 'password' : 'text' ?>" class="form-control" id="set-<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>" autocomplete="off">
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
                            <img src="<?= e($values['logo_path']) ?>" alt="Логотип" class="d-block mb-2" style="max-height:40px">
                        <?php endif; ?>
                        <input type="file" class="form-control" id="set-logo" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="set-favicon">Favicon (png/ico, до 5 МБ)</label>
                        <?php if (!empty($values['favicon_path'])): ?>
                            <img src="<?= e($values['favicon_path']) ?>" alt="Favicon" class="d-block mb-2" style="max-height:24px">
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
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                <p class="text-muted small">Отправит тестовое письмо на email продавца (<?= e(\Kernel\Core\Settings::getSetting('site_email', '')) ?>). Сначала сохраните настройки.</p>
                <button type="submit" class="btn btn-outline-secondary">Отправить тестовое письмо</button>
            </form>
        </div>
    </div>
<?php endif; ?>
