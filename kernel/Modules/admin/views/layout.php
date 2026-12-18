<?php
/**
 * Layout админки на Bootstrap 5: сайдбар (offcanvas на мобильных) + контент.
 * Палитра — в scss/admin.scss поверх bootstrap.min.css.
 */
$uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$navItems = [
    ['/admin', 'Сводка'],
    ['/admin/products', 'Товары'],
    ['/admin/categories', 'Категории'],
    ['/admin/orders', 'Заказы'],
    ['/admin/pages', 'Страницы'],
    ['/admin/menu', 'Меню'],
    ['/admin/media', 'Медиа'],
    ['/admin/settings', 'Настройки'],
];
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
    <link rel="stylesheet" href="/assets/css/admin.min.css">
</head>
<body class="admin-body">
<div class="d-flex min-vh-100">
    <aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-label="Меню админки">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">&#127876; Админка</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Закрыть"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <div class="admin-brand d-none d-lg-block">&#127876; Админка</div>
            <nav class="nav nav-pills flex-column gap-1 p-2">
                <?php foreach ($navItems as [$prefix, $label]): ?>
                    <a class="nav-link <?= $isActive($prefix) ? 'active' : '' ?>" href="<?= e($prefix) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto p-3 border-top admin-sidebar-footer small">
                <a href="/admin/password">Сменить пароль</a><br>
                <a href="/" target="_blank">На сайт ↗</a><br>
                <a href="/admin/logout">Выйти</a>
            </div>
        </div>
    </aside>
    <div class="flex-grow-1 admin-main">
        <header class="d-lg-none sticky-top bg-white border-bottom d-flex align-items-center gap-2 px-3 py-2">
            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar">&#9776; Меню</button>
            <span class="fw-semibold">&#127876; Админка</span>
        </header>
        <main class="p-3 p-lg-4">
            <?= $content ?? '' ?>
        </main>
    </div>
</div>
<script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>