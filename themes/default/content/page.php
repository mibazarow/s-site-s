<?php
/**
 * Статичная страница / статья.
 * @var array $page
 */
?>
<nav class="breadcrumbs"><a href="/">Главная</a> &rsaquo; <span><?= e($page['title']) ?></span></nav>

<article class="page page--narrow">
    <?php $cover = \Kernel\Modules\Content\Services\ArticleCover::forSlug($page['slug']); ?>
    <?php if ($cover): ?>
        <img class="page-cover" src="<?= e($cover) ?>" alt="" loading="lazy">
    <?php endif; ?>
    <h1><?= e($page['title']) ?></h1>
    <div class="page-divider" aria-hidden="true">✦</div>
    <div class="page-content"><?= $page['content_html'] ?></div>
</article>