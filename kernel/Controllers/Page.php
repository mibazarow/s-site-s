<?php
declare(strict_types=1);

namespace Kernel\Controllers;

use Kernel\Core\View;

class Page
{
    public function show(array $params): void
    {
        $page = \Kernel\Models\Page::bySlug($params['slug']);
        if (!$page) {
            http_response_code(404);
            View::render('errors/404', ['menu' => \Kernel\Models\Category::menu()], 'themes/default');
            return;
        }

        View::render('page', [
            'menu' => \Kernel\Models\Category::menu(),
            'page' => $page,
            'cart_count' => \Kernel\Core\Cart::count(),
            'meta_title' => $page['meta_title'] ?: $page['title'],
            'meta_description' => $page['meta_description'] ?? '',
        ]);
    }
}