<?php
/**
 * Верх страницы: <head> + шапка сайта (логотип, меню категорий, поиск, корзина).
 * Меню и счётчик корзины приходят из layout.php ($menu, $cart_count).
 * Категории (/kategoriya/…) — в основную навигацию; страницы (/stranica/…) — в подвал.
 */
$menuItems = $menu ?? [];
$cats  = array_values(array_filter($menuItems, static fn($i) => str_starts_with($i['url'], '/kategoriya/')));
$pages = array_values(array_filter($menuItems, static fn($i) => str_starts_with($i['url'], '/stranica/')));
\Kernel\Modules\Main\Caching\Cache::addTag('settings'); // шапка читает настройки: сброс по тегу settings
$siteName = \Kernel\Modules\Main\Settings\Settings::getSetting('site_name', 'Ёлочный дворик');
$phone = \Kernel\Modules\Main\Settings\Settings::getSetting('phone', '');
$logoPath = \Kernel\Modules\Main\Settings\Settings::getSetting('logo_path', '');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
    // Акцентная тема (SPEC п.5): настройка accent_color применяется,
    // только если это hex-цвет. Некорректное значение игнорируется на выводе — CSS-инъекции нет.
    $accent = \Kernel\Modules\Main\Settings\Settings::getSetting('accent_color', '');
    if (preg_match('/^#([0-9a-fA-F]{6})$/', $accent, $m)) {
        $deep = sprintf('#%02x%02x%02x',
            (int)round(hexdec(substr($m[1], 0, 2)) * 0.82),
            (int)round(hexdec(substr($m[1], 2, 2)) * 0.82),
            (int)round(hexdec(substr($m[1], 4, 2)) * 0.82));
        echo '<style>:root{--accent:' . $accent . ';--accent-deep:' . $deep . '}</style>' . "\n";
    }
    ?>
    <?php
    $favicon = \Kernel\Modules\Main\Settings\Settings::getSetting('favicon_path', '') ?: '/assets/img/favicon.svg';
    $favType = str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon');
    ?>
    <link rel="icon" type="<?= $favType ?>" href="<?= e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/main.min.css">
</head>
<body>

<div class="topbar">
    <div class="container">
        <span class="topbar__gold">✦ Ручная работа и праздничное настроение</span>
        <span>Бесплатная доставка от 3 000 ₽</span>
        <?php if ($phone !== ''): ?>
            <a class="topbar-phone" href="tel:<?= e(preg_replace('/\D+/', '', $phone)) ?>">☎ <?= e($phone) ?></a>
        <?php endif; ?>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="/">
            <span class="logo-mark" aria-hidden="true">
                <?php if ($logoPath !== ''): ?>
                    <img src="<?= e($logoPath) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:12px">
                <?php else: ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.5 5.5h-2.2l3.2 5h-2.3L17 17H7l2.8-4.5H7.5l3.2-5H8.5L12 2z"/><path d="M12 17v4"/></svg>
                <?php endif; ?>
            </span>
            <span><?= e($siteName) ?><small>мастерская игрушек</small></span>
        </a>

        <div class="header-actions">
            <form class="header-search" action="/poisk" method="get" role="search">
                <input type="text" name="q" placeholder="Поиск игрушек…" aria-label="Поиск">
                <button type="submit" aria-label="Найти">⌕</button>
            </form>
            <a class="icon-btn header-account" href="<?= \Kernel\Modules\Main\Auth\Auth::isCustomer() ? '/account' : '/login' ?>" aria-label="Кабинет" title="Кабинет">☺</a>
            <a class="btn btn-cart" href="/korzina" aria-label="Корзина">
                <span class="btn-cart__ico" aria-hidden="true">🛒</span><span class="btn-cart__text">Корзина</span><?php if (!empty($cart_count)): ?><span class="count"><?= (int)$cart_count ?></span><?php endif; ?>
            </a>
            <button class="burger icon-btn" id="burger" aria-label="Меню" aria-expanded="false" aria-controls="navRow">☰</button>
        </div>
    </div>

    <!-- Вторая строка шапки: категории. На мобильной — выпадашка по бургеру -->
    <div class="nav-row" id="navRow">
        <div class="container">
            <nav class="menu" id="mainMenu">
                <?php foreach ($cats as $item): ?>
                    <a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</header>