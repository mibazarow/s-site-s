<?php
/**
 * Декоративная колонка страниц входа и регистрации (скрыта на узких экранах).
 */
require_once __DIR__ . '/icons.php';
?>
<aside class="auth-visual">
    <img src="/assets/img/sections/hero-tree.webp" alt="" width="900" height="1100" loading="lazy" decoding="async">
    <div class="auth-visual__overlay">
        <span class="eyebrow eyebrow--light">Ёлочный дворик</span>
        <p>Праздник начинается с деталей: стеклянные шары, тёплый свет и немного волшебства.</p>
        <ul class="auth-visual__list">
            <li><?= theme_icon('truck', 'icon--sm') ?> Доставка по России</li>
            <li><?= theme_icon('shield', 'icon--sm') ?> Гарантия качества</li>
            <li><?= theme_icon('gift', 'icon--sm') ?> Упаковка в подарок</li>
        </ul>
    </div>
</aside>
