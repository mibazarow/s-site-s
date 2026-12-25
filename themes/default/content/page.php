<?php
/**
 * Статичная страница / статья.
 * @var array $page
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page"><?= e($page['title']) ?></span>
</nav>

<article class="page page--narrow">
    <?php $cover = \Kernel\Modules\Content\Services\ArticleCover::forSlug($page['slug']); ?>
    <?php if ($cover): ?>
        <img class="page-cover" src="<?= e($cover) ?>" alt="" width="960" height="480" loading="lazy" decoding="async">
    <?php endif; ?>
    <h1><?= e($page['title']) ?></h1>
    <div class="page-divider" aria-hidden="true"><?= theme_icon('sparkles', 'icon--sm') ?></div>
    <div class="page-content"><?= $page['content_html'] ?></div>
</article>
