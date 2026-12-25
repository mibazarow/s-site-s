<?php
/**
 * Страница категории: крошки, шапка категории, фильтры, сетка товаров, пагинация.
 * @var array $category
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$catUrl = '/kategoriya/' . $category['slug'];
$selectedTags = array_map('strval', (array)($filters['tags'] ?? []));
$hasFilters = !empty($options['tags']) || !empty($options['props']);
$activeFilters = count(array_filter($selectedTags, static fn($v) => $v !== ''))
    + count(array_filter((array)($filters['props'] ?? []), static fn($v) => trim((string)$v) !== ''))
    + ((trim((string)($filters['price_min'] ?? '')) !== '') ? 1 : 0)
    + ((trim((string)($filters['price_max'] ?? '')) !== '') ? 1 : 0);
$currentPage = (int)($page ?? 1);
$totalPages = (int)($pages ?? 1);
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <?php
    // Цепочка уже включает текущую категорию последней: её рисуем текстом, не ссылкой
    $crumbs = $breadcrumbs ?? [];
    $lastCrumb = array_key_last($crumbs);
    ?>
    <?php foreach ($crumbs as $ci => $crumb): ?>
        <span class="breadcrumbs__sep" aria-hidden="true">›</span>
        <?php if ($ci === $lastCrumb): ?>
            <span aria-current="page"><?= e($crumb['name']) ?></span>
        <?php else: ?>
            <a href="/kategoriya/<?= e($crumb['slug']) ?>"><?= e($crumb['name']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<?php
// 3D-обложка категории (рендеры Bob) справа от заголовка
$cat3d = '/assets/img/categories/' . $category['slug'] . '.webp';
$hasCover = is_file(APP_ROOT . '/public' . $cat3d);
?>
<div class="category-head">
    <div class="category-head__copy">
        <span class="eyebrow">Коллекция</span>
        <h1><?= e($category['name']) ?></h1>
        <p class="category-head__lead">Ручная работа, честные материалы и бережная упаковка. В разделе <?= (int)($total ?? 0) ?> товаров.</p>
    </div>
    <?php if ($hasCover): ?>
        <div class="category-head__media">
            <img src="<?= e($cat3d) ?>" alt="" width="480" height="360" loading="lazy" decoding="async">
        </div>
    <?php endif; ?>
</div>

<div class="catalog-layout <?= $hasFilters ? '' : 'catalog-layout--full' ?>">
    <?php if ($hasFilters): ?>
        <aside class="catalog-sidebar">
            <details class="filters-panel" open>
                <summary class="filters-panel__summary">
                    <span>Фильтры<?php if ($activeFilters > 0): ?> <span class="filters-panel__count"><?= $activeFilters ?></span><?php endif; ?></span>
                    <?= theme_icon('chevron-right', 'icon--sm') ?>
                </summary>
                <form class="catalog-filters" method="get" action="<?= e($catUrl) ?>">
                    <div class="filter-group">
                        <span class="filter-title">Цена, ₽</span>
                        <div class="price-fields">
                            <label>
                                <span class="sr-only">Цена от</span>
                                <input type="number" name="price_min" value="<?= e($filters['price_min'] ?? '') ?>" placeholder="от" min="0" inputmode="numeric">
                            </label>
                            <label>
                                <span class="sr-only">Цена до</span>
                                <input type="number" name="price_max" value="<?= e($filters['price_max'] ?? '') ?>" placeholder="до" min="0" inputmode="numeric">
                            </label>
                        </div>
                    </div>

                    <?php if (!empty($options['tags'])): ?>
                        <fieldset class="filter-group">
                            <legend class="filter-title">Метки</legend>
                            <div class="filter-options">
                                <?php foreach ($options['tags'] as $tag): ?>
                                    <label class="filter-check">
                                        <input type="checkbox" name="tag[]" value="<?= (int)$tag['id'] ?>" <?= in_array((string)$tag['id'], $selectedTags, true) ? 'checked' : '' ?>>
                                        <span><?= e($tag['name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>

                    <?php foreach (($options['props'] ?? []) as $key => $values): ?>
                        <fieldset class="filter-group">
                            <legend class="filter-title"><?= e($key) ?></legend>
                            <div class="filter-options">
                                <label class="filter-choice">
                                    <input type="radio" name="prop[<?= e($key) ?>]" value="" <?= ($filters['props'][$key] ?? '') === '' ? 'checked' : '' ?>>
                                    <span>Все</span>
                                </label>
                                <?php foreach ($values as $v): ?>
                                    <label class="filter-choice">
                                        <input type="radio" name="prop[<?= e($key) ?>]" value="<?= e($v) ?>" <?= ($filters['props'][$key] ?? '') === $v ? 'checked' : '' ?>>
                                        <span><?= e($v) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endforeach; ?>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn--sm">Показать</button>
                        <a class="btn btn--sm btn--ghost" href="<?= e($catUrl) ?>">Сбросить</a>
                    </div>
                </form>
            </details>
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
            <p class="results-count">Найдено товаров: <strong><?= (int)($total ?? 0) ?></strong></p>
            <nav class="sort-links" aria-label="Сортировка товаров">
                <span class="sort-links__label">Сортировка:</span>
                <?php foreach ($sortOptions as $value => $label): ?>
                    <?php $surl = $catUrl . '?' . http_build_query(array_merge($sortParams, ['sort' => $value])); ?>
                    <a class="sort-link <?= ($sort ?? '') === $value ? 'active' : '' ?>" href="<?= e($surl) ?>"<?= ($sort ?? '') === $value ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <span class="empty-state__ico"><?= theme_icon('search', 'icon--lg') ?></span>
                <h2>Под эти фильтры ничего не найдено</h2>
                <p>Попробуйте изменить диапазон цены или сбросить фильтры.</p>
                <a class="btn" href="<?= e($catUrl) ?>">Сбросить фильтры</a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Страницы каталога">
                    <?php if ($currentPage > 1): ?>
                        <?php $prevUrl = $catUrl . '?' . http_build_query(array_merge($_GET, ['page' => $currentPage - 1])); ?>
                        <a class="page-link page-link--nav" href="<?= e($prevUrl) ?>" aria-label="Предыдущая страница"><?= theme_icon('chevron-left', 'icon--sm') ?></a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $url = $catUrl . '?' . http_build_query(array_merge($_GET, ['page' => $p])); ?>
                        <a class="page-link <?= $p === $currentPage ? 'active' : '' ?>" href="<?= e($url) ?>"<?= $p === $currentPage ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                    <?php endfor; ?>
                    <?php if ($currentPage < $totalPages): ?>
                        <?php $nextUrl = $catUrl . '?' . http_build_query(array_merge($_GET, ['page' => $currentPage + 1])); ?>
                        <a class="page-link page-link--nav" href="<?= e($nextUrl) ?>" aria-label="Следующая страница"><?= theme_icon('chevron-right', 'icon--sm') ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
