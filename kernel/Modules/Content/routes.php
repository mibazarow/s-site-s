<?php
declare(strict_types=1);

/**
 * Маршруты модуля Content: витрина (страницы) и админка (страницы, медиа, SEO).
 */

use Kernel\Modules\Content\Controllers;

return [
    // Витрина
    '/stranica/{slug}' => [Controllers\Page::class, 'showPage'],
    '/stati'           => [Controllers\Articles::class, 'showList'],
    '/stati/{slug}'    => [Controllers\Articles::class, 'showArticle'],
    '/stati/kategoriya/{slug}' => [Controllers\Articles::class, 'showCategory'],
    '/stati/tag/{slug}'        => [Controllers\Articles::class, 'showTag'],

    // Админка
    '/admin/pages'         => [Controllers\Admin\Pages::class, 'showPages'],
    '/admin/pages/json'    => [Controllers\Admin\Pages::class, 'getPageData'],
    '/admin/pages/save'    => [Controllers\Admin\Pages::class, 'savePage'],
    '/admin/articles'      => [Controllers\Admin\Articles::class, 'showArticles'],
    '/admin/articles/json' => [Controllers\Admin\Articles::class, 'getArticleData'],
    '/admin/articles/save' => [Controllers\Admin\Articles::class, 'saveArticle'],
    '/admin/articles/delete' => [Controllers\Admin\Articles::class, 'deleteArticle'],
    '/admin/article-cats/save'    => [Controllers\Admin\Articles::class, 'saveArticleCategory'],
    '/admin/article-cats/delete' => [Controllers\Admin\Articles::class, 'deleteArticleCategory'],
    '/admin/media'         => [Controllers\Admin\Media::class, 'showMedia'],
    '/admin/media/upload'  => [Controllers\Admin\Media::class, 'uploadMedia'],
    '/admin/media/delete'  => [Controllers\Admin\Media::class, 'deleteMedia'],
    '/admin/seo/sitemap'   => [Controllers\Admin\Seo::class, 'regenerateSitemap'],
];