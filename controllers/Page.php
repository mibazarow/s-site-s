<?php
declare(strict_types=1);

namespace Controllers;

use View;

class Page
{
    public function show(array $params): void
    {
        $page = \Page::bySlug($params['slug']);
        if (!$page) {
            http_response_code(404);
            View::render('errors/404', ['menu' => \Category::menu()], 'themes/default');
            return;
        }

        View::render('page', [
            'menu' => \Category::menu(),
            'page' => $page,
            'cart_count' => \Cart::count(),
            'meta_title' => $page['meta_title'] ?: $page['title'],
            'meta_description' => $page['meta_description'] ?? '',
        ]);
    }
}