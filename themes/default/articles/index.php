<?php
/**
 * Журнал: список статей — все, архив категории, архив тега.
 * @var array $articles
 * @var array $categories
 * @var array $tags
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$category = $category ?? null;
$tag = $tag ?? null;
$base = $category
    ? '/stati/kategoriya/' . $category['slug']
    : ($tag ? '/stati/tag/' . $tag['slug'] : '/stati');
$isAll = $category === null && $tag === null;
?>
<section class="section section--top">
    <div class="container">
        <div class="page-head">
            <span class="eyebrow">Журнал</span>
            <h1><?= e($heading) ?></h1>
            <?php if (($subtitle ?? '') !== ''): ?>
                <p class="page-head__lead"><?= e($subtitle) ?></p>
            <?php endif; ?>
        </div>

        <nav class="filter-bar" aria-label="Разделы журнала">
            <a class="filter-pill <?= $isAll ? 'active' : '' ?>" href="/stati"<?= $isAll ? ' aria-current="page"' : '' ?>>Все статьи</a>
            <?php foreach ($categories as $c): ?>
                <?php $active = $category && (int)$category['id'] === (int)$c['id']; ?>
                <a class="filter-pill <?= $active ? 'active' : '' ?>" href="/stati/kategoriya/<?= e($c['slug']) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
            <?php endforeach; ?>
            <?php foreach ($tags as $t): ?>
                <?php $active = $tag && (int)$tag['id'] === (int)$t['id']; ?>
                <a class="filter-pill filter-pill--tag <?= $active ? 'active' : '' ?>" href="/stati/tag/<?= e($t['slug']) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($t['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($articles === []): ?>
            <div class="empty-state">
                <span class="empty-state__ico"><?= theme_icon('pen', 'icon--lg') ?></span>
                <h2>В этом разделе пока нет статей</h2>
                <p>Загляните в общий журнал или в каталог: там уже более 120 праздничных позиций.</p>
                <a class="btn" href="/stati">Все статьи</a>
            </div>
        <?php else: ?>
            <div class="articles-grid">
                <?php foreach ($articles as $a): ?>
                    <?php $cover = $a['cover_path'] ?: \Kernel\Modules\Content\Services\ArticleCover::forSlug($a['slug']); ?>
                    <a class="article-card" href="/stati/<?= e($a['slug']) ?>">
                        <span class="article-card__cover">
                            <?php if ($cover): ?>
                                <img src="<?= e($cover) ?>" alt="" width="640" height="400" loading="lazy" decoding="async">
                            <?php endif; ?>
                        </span>
                        <span class="article-card__body">
                            <h2><?= e($a['title']) ?></h2>
                            <p><?= e($a['excerpt'] ?: mb_substr(strip_tags((string)$a['content_html']), 0, 140) . '…') ?></p>
                            <span class="article-card__meta"><?= e(date('d.m.Y', strtotime((string)$a['published_at']))) ?></span>
                            <span class="article-card__more">Читать статью <?= theme_icon('arrow-right', 'icon--sm') ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (($pages ?? 1) > 1): ?>
                <nav class="pagination" aria-label="Страницы журнала">
                    <?php $currentPage = (int)($page ?? 1); $totalPages = (int)$pages; ?>
                    <?php if ($currentPage > 1): ?>
                        <?php $prevUrl = $base . '?' . http_build_query(array_merge($_GET, ['page' => $currentPage - 1])); ?>
                        <a class="page-link page-link--nav" href="<?= e($prevUrl) ?>" aria-label="Предыдущая страница"><?= theme_icon('chevron-left', 'icon--sm') ?></a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $url = $base . '?' . http_build_query(array_merge($_GET, ['page' => $p])); ?>
                        <a class="page-link <?= $p === $currentPage ? 'active' : '' ?>" href="<?= e($url) ?>"<?= $p === $currentPage ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                    <?php endfor; ?>
                    <?php if ($currentPage < $totalPages): ?>
                        <?php $nextUrl = $base . '?' . http_build_query(array_merge($_GET, ['page' => $currentPage + 1])); ?>
                        <a class="page-link page-link--nav" href="<?= e($nextUrl) ?>" aria-label="Следующая страница"><?= theme_icon('chevron-right', 'icon--sm') ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
