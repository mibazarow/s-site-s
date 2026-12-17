<?php
/**
 * Результаты поиска.
 * @var string $query
 */
?>
<h1><?= e(t('search')) ?></h1>

<form method="get" action="/poisk">
    <input type="text" name="q" value="<?= e($query ?? '') ?>" placeholder="Например: шар красный">
    <button type="submit"><?= e(t('search')) ?></button>
</form>

<?php if (($query ?? '') !== ''): ?>
    <?php if (empty($products)): ?>
        <p>Ничего не найдено.</p>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <?php require APP_ROOT . '/themes/' . APP_THEME . '/partials/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>