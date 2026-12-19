<?php
/**
 * Главная: герой с ёлкой (огоньки загораются от корзины) и секции.
 */
$cartCount = (int)($cart_count ?? 0);

// Позиции игрушек на ёлке (в процентных координатах SVG 200x240)
$spots = [
    [100, 60], [85, 85], [115, 85], [70, 115], [100, 110], [130, 115],
    [58, 150], [85, 145], [115, 145], [142, 150], [75, 180], [125, 180],
];
$palette = ['#c62828', '#f9a825', '#1565c0', '#ffffff', '#2e7d32', '#ff8f00'];

$ornamentsTotal = count($spots);
$lit = min($cartCount, $ornamentsTotal);
?>
<section class="tree-hero">
    <h1><?= e($banner['title'] ?? 'Наряди ёлку к Новому году!') ?></h1>
    <p><?= e($banner['subtitle'] ?? 'Добавь игрушки в корзину — ёлка засияет') ?></p>

    <svg class="tree-svg" width="200" height="240" viewBox="0 0 200 240" role="img" aria-label="Ёлка">
        <polygon points="100,30 60,90 78,90 45,140 68,140 30,200 170,200 132,140 155,140 122,90 140,90"
                 fill="#1b5e20" stroke="#2e7d32" stroke-width="3"/>
        <rect x="92" y="200" width="16" height="26" fill="#5d4037"/>
        <polygon points="100,8 106,22 121,22 109,31 113,46 100,37 87,46 91,31 79,22 94,22"
                 fill="#fdd835"/>
        <?php foreach ($spots as $i => [$cx, $cy]): ?>
            <?php $on = $i < $lit; ?>
            <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="7"
                    fill="<?= $on ? $palette[$i % count($palette)] : '#37474f' ?>"
                    stroke="<?= $on ? '#ffd54f' : '#263238' ?>" stroke-width="1.5"
                    <?= $on ? 'filter="url(#glow)"' : '' ?>/>
        <?php endforeach; ?>
        <defs>
            <filter id="glow" x="-80%" y="-80%" width="260%" height="260%">
                <feGaussianBlur stdDeviation="3" result="b"/>
                <feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>
        </defs>
    </svg>

    <p><?= $cartCount > 0
        ? 'На ёлке горит игрушек: ' . $lit . ' из ' . $ornamentsTotal
        : 'Ёлка ждёт свои игрушки — добавь первую в корзину!' ?></p>
</section>

<?php foreach (($sections ?? []) as $section): ?>
    <?php if ($section['type'] === 'banner') { continue; } ?>
    <section class="home-section home-section--<?= e($section['type']) ?>">
        <?php if ($section['type'] === 'text'): ?>
            <?= $section['html'] ?? '' ?>
        <?php elseif ($section['type'] === 'products'): ?>
            <h2><?= e($section['title'] ?? '') ?></h2>
            <div class="products-grid">
                <?php foreach (($section['products'] ?? []) as $product): ?>
                    <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>