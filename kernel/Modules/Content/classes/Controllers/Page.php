<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers;

use Kernel\Core\View;
use Kernel\Modules\Content\Models\Page as PageModel;

/**
 * Витрина Content: статичная страница (О магазине, Доставка и т.п.).
 */
class Page
{
    public function showPage(array $params): void
    {
        \Kernel\Core\Cache::tag('page:' . $params['slug']);
        $page = PageModel::getBySlug($params['slug']);
        if (!$page) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        View::render('content/page', [
            'page' => $page,
            'meta_title' => $page['meta_title'] ?: $page['title'],
            'meta_description' => $page['meta_description'] ?? '',
        ]);
    }
}