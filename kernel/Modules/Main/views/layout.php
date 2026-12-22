<?php
/**
 * Layout админки (модуль Main) на Bootstrap 5: сайдбар (offcanvas на мобильных) + контент.
 * Пункты меню собираются из манифестов всех активных модулей (admin_menu), сортировка по sort.
 * Палитра и токены — в scss/admin.scss поверх bootstrap.min.css.
 */
use Kernel\Core\ModuleRegistry;
use Kernel\Core\Settings;
use Kernel\Core\Csrf;

$uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$icon = static function (string $path): string {
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
};
$navItems = ModuleRegistry::getAdminMenu();
$brandMark = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l4 6h-2.5l4 6h-3l3.5 5H6L9.5 14h-3l4-6H8z"/><path d="M12 19v3"/></svg>';
$isActive = static function (string $prefix) use ($uri): bool {
    return $prefix === '/admin'
        ? ($uri === '/admin' || $uri === '/admin/')
        : str_starts_with($uri, $prefix);
};
$favicon = Settings::getSetting('favicon_path', '') ?: '/assets/img/favicon.svg';
$favType = str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админка — <?= e(Settings::getSetting('site_name', 'Ёлочный дворик')) ?></title>
    <meta name="csrf" content="<?= Csrf::getToken() ?>">
    <link rel="icon" type="<?= $favType ?>" href="<?= e($favicon) ?>">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/admin.min.css?v=<?= (int)@filemtime(APP_ROOT . '/public/assets/css/admin.min.css') ?>">
</head>
<body class="admin-body">
<div class="d-flex min-vh-100">
    <aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-label="Меню админки">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title"><?= $brandMark ?> Админка</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Закрыть"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <div class="admin-brand d-none d-lg-block">
                <?= $brandMark ?>
                <span><?= e(Settings::getSetting('site_name', 'Ёлочный дворик')) ?><small>панель управления</small></span>
            </div>
            <nav class="nav nav-pills flex-column gap-1 p-2">
                <?php foreach ($navItems as $item): ?>
                    <a class="nav-link <?= $isActive((string)$item['url']) ? 'active' : '' ?>" href="<?= e((string)$item['url']) ?>"><?= $icon((string)($item['icon'] ?? '')) ?><span><?= e((string)$item['title']) ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto p-3 border-top admin-sidebar-footer">
                <a href="/admin/password">Сменить пароль</a><br>
                <a href="/" target="_blank">На сайт ↗</a><br>
                <form method="post" action="/admin/logout" class="d-inline">
                    <input type="hidden" name="csrf" value="<?= Csrf::getToken() ?>">
                    <button type="submit" class="btn btn-link p-0 text-decoration-none">Выйти</button>
                </form>
            </div>
        </div>
    </aside>
    <div class="flex-grow-1 admin-main">
        <header class="d-lg-none sticky-top bg-white border-bottom d-flex align-items-center gap-2 px-3 py-2">
            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Открыть меню">&#9776;</button>
            <span class="fw-semibold">Админка</span>
        </header>
        <main class="p-3 p-lg-4">
            <?= $content ?? '' ?>
        </main>
    </div>
</div>
<script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>