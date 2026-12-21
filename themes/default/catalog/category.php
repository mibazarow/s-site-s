<?php
/**
 * Страница категории: крошки, фильтры-сайдбар, сетка товаров, пагинация.
 * @var array $category
 */
$catUrl = '/kategoriya/' . $category['slug'];
$selectedTags = array_map('strval', (array)($filters['tags'] ?? []));
$hasFilters = !empty($options['tags']) || !empty($options['props']);
?>
<nav class="breadcrumbs">
    <a href="/">Главная</a>
    <?php
    // Цепочка уже включает текущую категорию последней — её рисуем текстом, не ссылкой
    $crumbs = $breadcrumbs ?? [];
    $lastCrumb = array_key_last($crumbs);
    ?>
    <?php foreach ($crumbs as $ci => $crumb): ?>
        &rsaquo; <?php if ($ci === $lastCrumb): ?>
            <span><?= e($crumb['name']) ?></span>
        <?php else: ?>
            <a href="/kategoriya/<?= e($crumb['slug']) ?>"><?= e($crumb['name']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<?php
// 3D-обложка категории (рендеры Bob) — справа от заголовка, на мобильной скрыта
$cat3d = '/assets/img/categories/' . $category['slug'] . '.webp';
$hasCover = is_file(APP_ROOT . '/public' . $cat3d);
?>
<div class="page-head<?= $hasCover ? ' cat-head--with-cover' : '' ?>">
    <h1><?= e($category['name']) ?></h1>
    <?php if ($hasCover): ?>
        <img class="cat-head__cover" src="<?= e($cat3d) ?>" alt="" loading="lazy">
    <?php endif; ?>
</div>

<div class="catalog-layout <?= $hasFilters ? '' : 'catalog-layout--full' ?>">
    <?php if ($hasFilters): ?>
        <aside>
            <form class="catalog-filters" method="get" action="<?= e($catUrl) ?>">
                <div class="filter-group">
                    <span class="filter-title">Цена, ₽</span>
                    <input type="number" name="price_min" value="<?= e($filters['price_min'] ?? '') ?>" placeholder="от" min="0">
                    <input type="number" name="price_max" value="<?= e($filters['price_max'] ?? '') ?>" placeholder="до" min="0">
                </div>

                <?php if (!empty($options['tags'])): ?>
                    <div class="filter-group">
                        <span class="filter-title">Метки</span>
                        <?php foreach ($options['tags'] as $tag): ?>
                            <label class="filter-check">
                                <input type="checkbox" name="tag[]" value="<?= (int)$tag['id'] ?>" <?= in_array((string)$tag['id'], $selectedTags, true) ? 'checked' : '' ?>>
                                <?= e($tag['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php foreach (($options['props'] ?? []) as $key => $values): ?>
                    <div class="filter-group">
                        <span class="filter-title"><?= e($key) ?></span>
                        <select name="prop[<?= e($key) ?>]">
                            <option value="">— все —</option>
                            <?php foreach ($values as $v): ?>
                                <option value="<?= e($v) ?>" <?= ($filters['props'][$key] ?? '') === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>

                <div class="filter-actions">
                    <button type="submit" class="btn btn--sm">Показать</button>
                    <a class="btn btn--sm btn--ghost" href="<?= e($catUrl) ?>">Сбросить</a>
                </div>
            </form>
        </aside>
    <?php endif; ?>

    <?php
    // Ссылки сортировки сохраняют активные фильтры, но сбрасывают страницу
    $sortParams = $_GET;
    unset($sortParams['page']);
    $sortOptions = [
        '' => 'Сначала новые',
        'price_asc' => 'Дешевле',
        'price_desc' => 'Дороже',
    ];
    ?>

    <div class="catalog-main">
        <div class="catalog-toolbar">
            <p class="results-count">Найдено товаров: <?= (int)($total ?? 0) ?></p>
            <nav class="sort-links" aria-label="Сортировка">
                <span class="sort-links__label">Сортировка:</span>
                <?php foreach ($sortOptions as $value => $label): ?>
                    <?php $surl = $catUrl . '?' . http_build_query(array_merge($sortParams, ['sort' => $value])); ?>
                    <a class="sort-link <?= ($sort ?? '') === $value ? 'active' : '' ?>" href="<?= e($surl) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if (empty($products)): ?>
            <p>По заданным фильтрам ничего не найдено. <a href="<?= e($catUrl) ?>">Сбросить фильтры</a></p>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if (($pages ?? 1) > 1): ?>
                <nav class="pagination">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <?php $url = $catUrl . '?' . http_build_query(array_merge($_GET, ['page' => $p])); ?>
                        <a class="page-link <?= $p === ($page ?? 1) ? 'active' : '' ?>" href="<?= e($url) ?>"><?= $p ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>