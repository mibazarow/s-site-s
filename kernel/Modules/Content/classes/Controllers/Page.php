<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Content\Models\Article;
use Kernel\Modules\Content\Models\Page as PageModel;

/**
 * Витрина Content: статичная страница (О магазине, Доставка и т.п.).
 */
class Page
{
    public function showPage(array $params): void
    {
        Cache::addTag('page:' . $params['slug']);
        $page = PageModel::getBySlug($params['slug']);
        if (!$page) {
            // старые URL перенесённых статей — 301 в журнал (SEO)
            $article = Article::getBySlug((string)$params['slug']);
            if ($article) {
                header('Location: /stati/' . $article['slug'], true, 301);
                exit;
            }
            http_response_code(404);
            View::renderView('errors/404');
            return;
        }

        View::renderView('content/page', [
            'page' => $page,
            'meta_title' => $page['meta_title'] ?: $page['title'],
            'meta_description' => $page['meta_description'] ?? '',
        ]);
    }
}