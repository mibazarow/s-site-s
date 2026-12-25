<?php
/**
 * Журнал: список статей — все, архив категории, архив тега.
 * @var array $articles
 * @var array $categories
 * @var array $tags
 */
$base = $category
    ? '/stati/kategoriya/' . $category['slug']
    : ($tag ? '/stati/tag/' . $tag['slug'] : '/stati');
?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Журнал</span>
                <h1 class="h2 mb-1"><?= e($heading) ?></h1>
                <?php if (($subtitle ?? '') !== ''): ?>
                    <p class="section-sub mb-0"><?= e($subtitle) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-sm <?= $category === null && $tag === null ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="/stati">Все статьи</a>
            <?php foreach ($categories as $c): ?>
                <a class="btn btn-sm <?= ($category && (int)$category['id'] === (int)$c['id']) ? 'btn-secondary' : 'btn-outline-secondary' ?>"
                   href="/stati/kategoriya/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
            <?php foreach ($tags as $t): ?>
                <a class="btn btn-sm <?= ($tag && (int)$tag['id'] === (int)$t['id']) ? 'btn-secondary' : 'btn-outline-secondary' ?>"
                   href="/stati/tag/<?= e($t['slug']) ?>"><?= e($t['name']) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="articles-grid">
            <?php foreach ($articles as $a): ?>
                <a class="article-card" href="/stati/<?= e($a['slug']) ?>">
                    <span class="article-card__cover">
                        <?php $cover = $a['cover_path'] ?: \Kernel\Modules\Content\Services\ArticleCover::forSlug($a['slug']); ?>
                        <?php if ($cover): ?>
                            <img src="<?= e($cover) ?>" alt="" loading="lazy">
                        <?php endif; ?>
                    </span>
                    <span class="article-card__body">
                        <h3><?= e($a['title']) ?></h3>
                        <p><?= e($a['excerpt'] ?: mb_substr(strip_tags((string)$a['content_html']), 0, 140) . '…') ?></p>
                        <span class="article-card__more">
                            <?= e(date('d.m.Y', strtotime((string)$a['published_at']))) ?> · Читать статью →
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
            <?php if ($articles === []): ?>
                <div class="empty-state">В этом разделе пока нет статей.</div>
            <?php endif; ?>
        </div>

        <?php if (($pages ?? 1) > 1): ?>
            <nav class="pagination">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <?php $url = $base . '?' . http_build_query(array_merge($_GET, ['page' => $p])); ?>
                    <a class="page-link <?= $p === ($page ?? 1) ? 'active' : '' ?>" href="<?= e($url) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>