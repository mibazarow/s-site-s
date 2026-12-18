<?php
/**
 * Layout админки: сайдбар + контент.
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админка — Ёлочный дворик</title>
    <meta name="csrf" content="<?= \Kernel\Core\Csrf::token() ?>">
    <link rel="stylesheet" href="/assets/css/admin.min.css">
</head>
<body class="admin">
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-logo">🎄 Админка</div>
        <nav>
            <a href="/admin">Заказы и сводка</a>
            <a href="/admin/products">Товары</a>
            <a href="/admin/categories">Категории</a>
            <a href="/admin/orders">Заказы</a>
            <a href="/admin/pages">Страницы</a>
            <a href="/admin/menu">Меню</a>
            <a href="/admin/media">Медиа</a>
            <a href="/admin/settings">Настройки</a>
        </nav>
        <div class="admin-sidebar-footer">
            <a href="/admin/password">Сменить пароль</a>
            <a href="/" target="_blank">На сайт ↗</a>
            <a href="/admin/logout">Выйти</a>
        </div>
    </aside>
    <main class="admin-content">
        <?= $content ?? '' ?>
    </main>
</div>
</body>
</html>