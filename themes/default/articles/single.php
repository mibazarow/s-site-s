<?php
/**
 * Страница статьи журнала.
 * @var array $article
 * @var array $tags
 * @var array|null $category
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$cover = $article['cover_path'] ?: \Kernel\Modules\Content\Services\ArticleCover::forSlug($article['slug']);
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <a href="/stati">Журнал</a>
    <?php if ($category): ?>
        <span class="breadcrumbs__sep" aria-hidden="true">›</span>
        <a href="/stati/kategoriya/<?= e($category['slug']) ?>"><?= e($category['name']) ?></a>
    <?php endif; ?>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page"><?= e($article['title']) ?></span>
</nav>

<article class="page page--narrow">
    <?php if ($cover): ?>
        <img class="page-cover" src="<?= e($cover) ?>" alt="" width="960" height="480" loading="lazy" decoding="async">
    <?php endif; ?>
    <div class="page-meta">
        <?php foreach ($tags as $t): ?>
            <a class="badge" href="/stati/tag/<?= e($t['slug']) ?>"><?= e($t['name']) ?></a>
        <?php endforeach; ?>
        <span class="page-meta__date"><?= e(date('d.m.Y', strtotime((string)$article['published_at']))) ?></span>
    </div>
    <h1><?= e($article['title']) ?></h1>
    <?php if (($article['excerpt'] ?? '') !== ''): ?>
        <p class="page-lead"><?= e($article['excerpt']) ?></p>
    <?php endif; ?>
    <div class="page-divider" aria-hidden="true"><?= theme_icon('sparkles', 'icon--sm') ?></div>
    <div class="page-content"><?= $article['content_html'] ?></div>
    <p class="page-back"><a class="link-back" href="/stati"><?= theme_icon('chevron-left', 'icon--sm') ?> Все статьи журнала</a></p>
</article>
