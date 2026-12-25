<?php
/**
 * Верх страницы: <head> + шапка сайта (логотип, меню категорий, поиск, корзина).
 * Меню и счётчик корзины приходят из layout.php ($menu, $cart_count).
 * Категории (/kategoriya/...) в основную навигацию; страницы (/stranica/...) в подвал.
 */
require_once __DIR__ . '/icons.php';
$menuItems = $menu ?? [];
$cats  = array_values(array_filter($menuItems, static fn($i) => str_starts_with($i['url'], '/kategoriya/')));
$pages = array_values(array_filter($menuItems, static fn($i) => str_starts_with($i['url'], '/stranica/')));
\Kernel\Modules\Main\Caching\Cache::addTag('settings'); // шапка читает настройки: сброс по тегу settings
$siteName = \Kernel\Modules\Main\Settings\Settings::getSetting('site_name', 'Ёлочный дворик');
$phone = \Kernel\Modules\Main\Settings\Settings::getSetting('phone', '');
$logoPath = \Kernel\Modules\Main\Settings\Settings::getSetting('logo_path', '');
$cartCount = (int)($cart_count ?? 0);
$cartLabel = $cartCount > 0 ? 'Корзина, товаров: ' . $cartCount : 'Корзина';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f1e6"><!-- ds-allow-hardcode: токен --color-bg для панели браузера -->
    <title><?= e($meta_title ?? $siteName) ?></title>
    <?php if (!empty($meta_description)): ?>
    <meta name="description" content="<?= e($meta_description) ?>">
    <?php endif; ?>
    <?php
    $canonicalUrl = (string)($canonical ?? '');
    if ($canonicalUrl === '') {
        $canonicalUrl = \Kernel\Modules\Content\Services\Seo::getBaseUrl() . ($_SERVER['REQUEST_URI'] ?? '/');
    }
    ?>
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta name="csrf" content="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
    <?php
    $favicon = \Kernel\Modules\Main\Settings\Settings::getSetting('favicon_path', '') ?: '/assets/img/favicon.svg';
    $favType = str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon');
    ?>
    <link rel="icon" type="<?= $favType ?>" href="<?= e($favicon) ?>">
    <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/playfair-display-cyrillic-700.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/inter-cyrillic-400.woff2" crossorigin>
    <?php $mainCssFile = APP_ROOT . '/public/assets/css/main.min.css'; ?>
    <link rel="stylesheet" href="/assets/css/main.min.css?v=<?= (int)(is_file($mainCssFile) ? filemtime($mainCssFile) : 0) ?>">
    <?php
    // Акцентная тема (SPEC п.5): настройка accent_color применяется,
    // только если это hex-цвет. Некорректное значение игнорируется на выводе — CSS-инъекции нет.
    // Стиль идёт после основного CSS, чтобы настройка перекрывала значения темы по умолчанию.
    $accent = \Kernel\Modules\Main\Settings\Settings::getSetting('accent_color', '');
    if (preg_match('/^#([0-9a-fA-F]{6})$/', $accent, $m)) {
        $deep = sprintf('#%02x%02x%02x',
            (int)round(hexdec(substr($m[1], 0, 2)) * 0.82),
            (int)round(hexdec(substr($m[1], 2, 2)) * 0.82),
            (int)round(hexdec(substr($m[1], 4, 2)) * 0.82));
        echo '<style>:root{--accent:' . $accent . ';--accent-deep:' . $deep . '}</style>' . "\n";
    }
    ?>
</head>
<body>
<a class="skip-link" href="#main-content">Перейти к содержанию</a>

<div class="topbar">
    <div class="container topbar__inner">
        <span class="topbar__note"><?= theme_icon('sparkles', 'icon--sm') ?> Ручная работа и праздничное настроение</span>
        <div class="topbar__meta">
            <span class="topbar__delivery"><?= theme_icon('truck', 'icon--sm') ?> Бесплатная доставка от 3&nbsp;000&nbsp;₽</span>
            <?php if ($phone !== ''): ?>
                <a class="topbar__phone" href="tel:<?= e(preg_replace('/\D+/', '', $phone)) ?>"><?= theme_icon('phone', 'icon--sm') ?> <?= e($phone) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="/" aria-label="<?= e($siteName) ?>, на главную">
            <span class="logo-mark" aria-hidden="true">
                <?php if ($logoPath !== ''): ?>
                    <img src="<?= e($logoPath) ?>" alt="" width="40" height="40">
                <?php else: ?>
                    <?= theme_icon('tree', 'icon--md') ?>
                <?php endif; ?>
            </span>
            <span class="logo-text"><?= e($siteName) ?><small>мастерская игрушек</small></span>
        </a>

        <div class="header-actions">
            <form class="header-search" action="/poisk" method="get" role="search">
                <input type="search" name="q" placeholder="Поиск игрушек…" aria-label="Поиск по каталогу" value="<?= e($_GET['q'] ?? '') ?>">
                <button type="submit" aria-label="Найти"><?= theme_icon('search', 'icon--sm') ?></button>
            </form>
            <a class="icon-btn header-account" href="<?= \Kernel\Modules\Main\Auth\Auth::isCustomer() ? '/account' : '/login' ?>" aria-label="Личный кабинет">
                <?= theme_icon('user') ?>
            </a>
            <a class="btn-cart" href="/korzina" aria-label="<?= e($cartLabel) ?>">
                <?= theme_icon('bag', 'icon--sm') ?>
                <span class="btn-cart__text">Корзина</span>
                <?php if ($cartCount > 0): ?><span class="count"><?= $cartCount ?></span><?php endif; ?>
            </a>
            <button class="burger icon-btn" id="burger" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="navRow">
                <?= theme_icon('menu') ?>
            </button>
        </div>
    </div>

    <!-- Вторая строка шапки: категории. На узких экранах раскрывается по бургеру. -->
    <div class="nav-row" id="navRow">
        <div class="container nav-row__inner">
            <nav class="menu" id="mainMenu" aria-label="Категории каталога">
                <?php foreach ($cats as $item): ?>
                    <a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a>
                <?php endforeach; ?>
            </nav>
            <form class="mobile-search" action="/poisk" method="get" role="search">
                <input type="search" name="q" placeholder="Поиск игрушек…" aria-label="Поиск по каталогу" value="<?= e($_GET['q'] ?? '') ?>">
                <button type="submit" class="btn btn--sm" aria-label="Найти"><?= theme_icon('search', 'icon--sm') ?><span>Найти</span></button>
            </form>
        </div>
    </div>
</header>
