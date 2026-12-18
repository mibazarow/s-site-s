<?php
/**
 * Layout темы: header + меню + контент + footer.
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($meta_title ?? \Kernel\Core\Settings::get('site_name', 'Ёлочный дворик')) ?></title>
    <?php if (!empty($meta_description)): ?>
    <meta name="description" content="<?= e($meta_description) ?>">
    <?php endif; ?>
    <?php
    $canonicalUrl = (string)($canonical ?? '');
    if ($canonicalUrl === '') {
        $canonicalUrl = \Kernel\Core\Seo::baseUrl() . ($_SERVER['REQUEST_URI'] ?? '/');
    }
    ?>
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta name="csrf" content="<?= \Kernel\Core\Csrf::token() ?>">
    <?php
    $favicon = \Kernel\Core\Settings::get('favicon_path', '') ?: '/assets/img/favicon.svg';
    $favType = str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon');
    ?>
    <link rel="icon" type="<?= $favType ?>" href="<?= e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/main.min.css">
    <?php
    $accent = \Kernel\Core\Settings::get('accent_color', '#2e7d32');
    if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $accent)) {
        $accent = '#2e7d32';
    }
    ?>
    <style>:root{--accent:<?= e($accent) ?>}</style>
</head>
<body>
<header class="site-header">
    <div class="container">
        <?php $logo = \Kernel\Core\Settings::get('logo_path', ''); ?>
        <a class="logo" href="/"><?php if ($logo !== ''): ?><img src="<?= e($logo) ?>" alt="" style="height:32px;vertical-align:middle"><?php else: ?>&#127876;<?php endif; ?> <?= e(\Kernel\Core\Settings::get('site_name', 'Ёлочный дворик')) ?></a>
        <nav class="menu">
            <?php foreach (($menu ?? []) as $item): ?>
                <a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a>
            <?php endforeach; ?>
            <a class="cart-link" href="/korzina">&#128722; Корзина<?= !empty($cart_count) ? ' (' . (int)$cart_count . ')' : '' ?></a>
            <?php if (\Kernel\Core\Auth::isCustomer()): ?>
                <a href="/account">&#128100; Кабинет</a>
            <?php else: ?>
                <a href="/login">Войти</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?= $content ?? '' ?>
</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(\Kernel\Core\Settings::get('site_name', 'Ёлочный дворик')) ?> — мастерская новогодних игрушек. <?= e(\Kernel\Core\Settings::get('phone', '')) ?></p>
    </div>
</footer>
<script src="/assets/js/main.min.js"></script>
</body>
</html>