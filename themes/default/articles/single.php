<?php
/**
 * Страница статьи журнала.
 * @var array $article
 * @var array $tags
 * @var array|null $category
 */
$cover = $article['cover_path'] ?: \Kernel\Modules\Content\Services\ArticleCover::forSlug($article['slug']);
?>
<nav class="breadcrumbs">
    <a href="/">Главная</a> &rsaquo; <a href="/stati">Журнал</a>
    <?php if ($category): ?>
        &rsaquo; <a href="/stati/kategoriya/<?= e($category['slug']) ?>"><?= e($category['name']) ?></a>
    <?php endif; ?>
    &rsaquo; <span><?= e($article['title']) ?></span>
</nav>

<article class="page page--narrow">
    <?php if ($cover): ?>
        <img class="page-cover" src="<?= e($cover) ?>" alt="" loading="lazy">
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-2 mb-2">
        <?php foreach ($tags as $t): ?>
            <a class="badge text-bg-light border" href="/stati/tag/<?= e($t['slug']) ?>"><?= e($t['name']) ?></a>
        <?php endforeach; ?>
        <span class="text-muted small"><?= e(date('d.m.Y', strtotime((string)$article['published_at']))) ?></span>
    </div>
    <h1><?= e($article['title']) ?></h1>
    <?php if (($article['excerpt'] ?? '') !== ''): ?>
        <p class="lead"><?= e($article['excerpt']) ?></p>
    <?php endif; ?>
    <div class="page-divider" aria-hidden="true">✦</div>
    <div class="page-content"><?= $article['content_html'] ?></div>
</article>