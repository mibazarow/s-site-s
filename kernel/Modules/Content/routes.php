<?php
/**
 * Маршруты модуля Content: витрина (страницы) и админка (страницы, медиа, SEO).
 */

use Kernel\Modules\Content\Controllers;

return [
    // Витрина
    '/stranica/{slug}' => [Controllers\Page::class, 'showPage'],

    // Админка
    '/admin/pages'         => [Controllers\Admin\Pages::class, 'showPages'],
    '/admin/pages/json'    => [Controllers\Admin\Pages::class, 'getPageData'],
    '/admin/pages/save'    => [Controllers\Admin\Pages::class, 'savePage'],
    '/admin/media'         => [Controllers\Admin\Media::class, 'showMedia'],
    '/admin/media/upload'  => [Controllers\Admin\Media::class, 'uploadMedia'],
    '/admin/media/delete'  => [Controllers\Admin\Media::class, 'deleteMedia'],
    '/admin/seo/sitemap'   => [Controllers\Admin\Seo::class, 'regenerateSitemap'],
];