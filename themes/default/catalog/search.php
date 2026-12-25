<?php
/**
 * Результаты поиска.
 * @var string $query
 * @var array  $products
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page"><?= e(t('search')) ?></span>
</nav>

<div class="page-head">
    <span class="eyebrow">Поиск по каталогу</span>
    <h1><?= e(t('search')) ?></h1>
</div>

<form class="search-bar" method="get" action="/poisk" role="search">
    <input type="search" name="q" value="<?= e($query ?? '') ?>" placeholder="Например: шар красный" aria-label="Поиск по каталогу">
    <button type="submit" class="btn"><?= theme_icon('search', 'icon--sm') ?> Найти</button>
</form>

<?php if (($query ?? '') !== ''): ?>
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <span class="empty-state__ico"><?= theme_icon('search', 'icon--lg') ?></span>
            <h2>Ничего не нашлось</h2>
            <p>По запросу «<?= e($query) ?>» пусто. Попробуйте другое слово или загляните в каталог: там более 120 праздничных позиций.</p>
            <a class="btn btn--lg" href="/kategoriya/elochnye-igrushki">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <p class="results-count">Найдено товаров: <strong><?= count($products) ?></strong></p>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <p class="search-empty">Введите запрос, чтобы найти игрушки, гирлянды, ёлки и декор.</p>
<?php endif; ?>
