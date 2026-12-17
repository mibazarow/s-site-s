<?php
/**
 * Страница категории: крошки + сетка товаров.
 * @var array $category
 */
?>
<nav class="breadcrumbs">
    <a href="/">Главная</a>
    <?php foreach (($breadcrumbs ?? []) as $crumb): ?>
        &raquo; <a href="/kategoriya/<?= e($crumb['slug']) ?>"><?= e($crumb['name']) ?></a>
    <?php endforeach; ?>
</nav>

<h1><?= e($category['name']) ?></h1>

<?php if (!empty($category['description'])): ?>
    <div class="category-description"><?= $category['description'] ?></div>
<?php endif; ?>

<div class="products-grid">
    <?php foreach (($products ?? []) as $product): ?>
        <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/product-card.php'; ?>
    <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
    <p>В этом разделе пока пусто.</p>
<?php endif; ?>