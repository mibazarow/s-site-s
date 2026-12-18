<?php
/**
 * Layout админки на Bootstrap 5: сайдбар (offcanvas на мобильных) + контент.
 * Палитра и токены — в scss/admin.scss поверх bootstrap.min.css.
 */
$uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$icon = static function (string $path): string {
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
};
$navItems = [
    ['/admin', 'CRM', $icon('<path d="M3 3v18h18"/><path d="M7 15v3"/><path d="M11 10v8"/><path d="M15 13v5"/><path d="M19 6v12"/>')],
    ['/admin/catalog', 'Каталог', $icon('<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>')],
    ['/admin/pages', 'Страницы', $icon('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>')],
    ['/admin/media', 'Медиа', $icon('<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>')],
    ['/admin/settings', 'Настройки', $icon('<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>')],
];
$brandMark = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l4 6h-2.5l4 6h-3l3.5 5H6L9.5 14h-3l4-6H8z"/><path d="M12 19v3"/></svg>';
$isActive = static function (string $prefix) use ($uri): bool {
    return $prefix === '/admin'
        ? ($uri === '/admin' || $uri === '/admin/')
        : str_starts_with($uri, $prefix);
};
$favicon = \Kernel\Core\Settings::get('favicon_path', '') ?: '/assets/img/favicon.svg';
$favType = str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админка — <?= e(\Kernel\Core\Settings::get('site_name', 'Ёлочный дворик')) ?></title>
    <meta name="csrf" content="<?= \Kernel\Core\Csrf::token() ?>">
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
                <span><?= e(\Kernel\Core\Settings::get('site_name', 'Ёлочный дворик')) ?><small>панель управления</small></span>
            </div>
            <nav class="nav nav-pills flex-column gap-1 p-2">
                <?php foreach ($navItems as [$prefix, $label, $ico]): ?>
                    <a class="nav-link <?= $isActive($prefix) ? 'active' : '' ?>" href="<?= e($prefix) ?>"><?= $ico ?><span><?= e($label) ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto p-3 border-top admin-sidebar-footer">
                <a href="/admin/password">Сменить пароль</a><br>
                <a href="/" target="_blank">На сайт ↗</a><br>
                <a href="/admin/logout">Выйти</a>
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