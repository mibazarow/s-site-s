<?php
/**
 * Результаты поиска.
 * @var string $query
 * @var array  $products
 */
?>
<div class="page-head">
    <h1><?= e(t('search')) ?></h1>
</div>

<form class="search-bar" method="get" action="/poisk" role="search">
    <input type="text" name="q" value="<?= e($query ?? '') ?>" placeholder="Например: шар красный" aria-label="Поиск по каталогу">
    <button type="submit" class="btn">Найти</button>
</form>

<?php if (($query ?? '') !== ''): ?>
    <?php if (empty($products)): ?>
        <p class="search-empty">По запросу «<?= e($query) ?>» ничего не найдено. Попробуйте изменить формулировку или загляните в <a href="/kategoriya/elochnye-igrushki">каталог</a>.</p>
    <?php else: ?>
        <p class="results-count">Найдено товаров: <?= count($products) ?></p>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <p class="search-empty">Введите запрос, чтобы найти игрушки, гирлянды, ёлки и декор.</p>
<?php endif; ?>