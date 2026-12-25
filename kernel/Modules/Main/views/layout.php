<?php
/**
 * Layout админки (модуль Main) на Bootstrap 5: сайдбар (offcanvas на мобильных) + контент.
 * Пункты и группы меню собираются из манифестов всех активных модулей.
 * Палитра и токены — в scss/admin.scss поверх bootstrap.min.css.
 */
use Kernel\Modules\Main\Modules\ModuleRegistry;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\Security\Csrf;

$uri = (string)($_SERVER['REQUEST_URI'] ?? '/admin');
$path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/admin');
$icon = static function (string $path): string {
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
};
$navItems = ModuleRegistry::getAdminMenu();
$brandMark = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>';
$isActive = static function (string $prefix) use ($path): bool {
    if ($prefix === '/admin') {
        return $path === '/admin' || $path === '/admin/' || str_starts_with($path, '/admin/orders');
    }
    if ($prefix === '/admin/settings') {
        return $path === '/admin/settings' || $path === '/admin/settings/';
    }
    return str_starts_with($path, $prefix);
};
$isGroupActive = static function (array $item) use ($isActive): bool {
    foreach ((array)($item['children'] ?? []) as $child) {
        if ($isActive((string)$child['url'])) {
            return true;
        }
    }
    return false;
};
$isDevDocs = str_starts_with($path, '/admin/docs/developer');
$isUserDocs = str_starts_with($path, '/admin/docs') && !$isDevDocs;
$favicon = Settings::getSetting('favicon_path', '') ?: '/assets/img/favicon.svg';
$favType = str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon');
$adminCssFile = APP_ROOT . '/public/assets/css/admin.min.css';
$adminCssUrl = '/assets/css/admin.min.css?v=' . (int)(is_file($adminCssFile) ? filemtime($adminCssFile) : 0);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Site-S — панель управления</title>
    <meta name="csrf" content="<?= Csrf::getToken() ?>">
    <link rel="icon" type="<?= $favType ?>" href="<?= e($favicon) ?>">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e($adminCssUrl) ?>">
</head>
<body class="admin-body">
<a class="admin-skip-link" href="#admin-content">Перейти к содержанию</a>
<div class="admin-shell d-flex">
    <aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-label="Меню админки">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">Меню</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Закрыть"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <div class="admin-brand d-none d-lg-block">
                <?= $brandMark ?>
                <span>Site-S<small>Единая панель управления</small></span>
            </div>
            <nav class="nav nav-pills flex-column admin-nav" aria-label="Разделы админки">
                <?php foreach ($navItems as $item): ?>
                    <?php $children = (array)($item['children'] ?? []); ?>
                    <?php if ($children !== []): ?>
                        <?php $groupActive = $isGroupActive($item); ?>
                        <details class="admin-nav-group" <?= $groupActive ? 'open' : '' ?>>
                            <summary class="nav-link <?= $groupActive ? 'active' : '' ?>">
                                <?= $icon((string)($item['icon'] ?? '')) ?>
                                <span><?= e((string)$item['title']) ?></span>
                                <svg class="admin-nav-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="admin-nav-children">
                                <?php foreach ($children as $child): ?>
                                    <?php $active = $isActive((string)$child['url']); ?>
                                    <a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= e((string)$child['url']) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= $icon((string)($child['icon'] ?? '')) ?><span><?= e((string)$child['title']) ?></span></a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php else: ?>
                        <?php $active = $isActive((string)$item['url']); ?>
                        <a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= e((string)$item['url']) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= $icon((string)($item['icon'] ?? '')) ?><span><?= e((string)$item['title']) ?></span></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto admin-sidebar-footer">
                <div class="admin-sidebar-docs" aria-label="Документация">
                    <a class="<?= $isUserDocs ? 'is-active' : '' ?>" href="/admin/docs" <?= $isUserDocs ? 'aria-current="page"' : '' ?>>
                        <?= $icon('<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>') ?>
                        <span>Документация для пользователей</span>
                    </a>
                    <a class="<?= $isDevDocs ? 'is-active' : '' ?>" href="/admin/docs/developer" <?= $isDevDocs ? 'aria-current="page"' : '' ?>>
                        <?= $icon('<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>') ?>
                        <span>Документация для разработчиков</span>
                    </a>
                </div>
                <a href="/admin/password">Сменить пароль</a>
                <a href="/" target="_blank" rel="noopener">Открыть сайт <span aria-hidden="true">↗</span></a>
                <form method="post" action="/admin/logout">
                    <input type="hidden" name="csrf" value="<?= Csrf::getToken() ?>">
                    <button type="submit">Выйти</button>
                </form>
            </div>
        </div>
    </aside>
    <div class="flex-grow-1 admin-main">
        <header class="admin-topbar d-lg-none sticky-top d-flex align-items-center">
            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Открыть меню">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="admin-topbar-title">Site-S</span>
        </header>
        <main id="admin-content" class="admin-content" tabindex="-1">
            <?= $content ?? '' ?>
        </main>
        <?php require __DIR__ . '/partials/customer-modal.php'; ?>
    </div>
</div>
<script nonce="<?= e(CSP_NONCE) ?>">
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form && form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
    }
}, true);
document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest ? e.target.closest('[data-select-on-click]') : null;
    if (el) { el.select(); }
}, true);
</script>
<script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
