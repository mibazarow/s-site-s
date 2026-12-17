<?php
/**
 * Главная: демо-ёлка и секции.
 */
?>
<section class="tree-hero">
    <h1><?= e($title ?? 'Наряди ёлку к Новому году!') ?></h1>
    <p>Выбери игрушки — и ёлка нарядится. В корзине: <?= (int)($cart_count ?? 0) ?> шт.</p>
</section>

<?php foreach (($sections ?? []) as $section): ?>
    <section class="home-section home-section--<?= e($section['type']) ?>">
        <?php if ($section['type'] === 'text'): ?>
            <?= $section['html'] ?? '' ?>
        <?php elseif ($section['type'] === 'products'): ?>
            <h2><?= e($section['title'] ?? '') ?></h2>
            <div class="products-grid">
                <?php foreach (($section['products'] ?? []) as $product): ?>
                    <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>