<?php
/**
 * Статичная страница.
 * @var array $page
 */
?>
<article class="page">
    <h1><?= e($page['title']) ?></h1>
    <div class="page-content"><?= $page['content_html'] ?></div>
</article>