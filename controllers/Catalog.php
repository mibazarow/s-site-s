<?php

namespace Controllers;

use View;

class Catalog
{
    public function category(array $params): void
    {
        $category = \Category::bySlug($params['slug']);
        if (!$category) {
            $this->notFound();
            return;
        }

        View::render('category', [
            'menu' => \Category::menu(),
            'category' => $category,
            'breadcrumbs' => \Category::path($category),
            'products' => \Product::byCategoryTree((int)$category['id']),
            'cart_count' => \Cart::count(),
            'meta_title' => $category['meta_title'] ?: $category['name'],
            'meta_description' => $category['meta_description'] ?? '',
        ]);
    }

    public function product(array $params): void
    {
        $product = \Product::bySlug($params['slug']);
        if (!$product) {
            $this->notFound();
            return;
        }

        View::render('product', [
            'menu' => \Category::menu(),
            'product' => $product,
            'images' => \Product::images((int)$product['id']),
            'properties' => \Product::properties((int)$product['id']),
            'cart_count' => \Cart::count(),
            'meta_title' => $product['meta_title'] ?: $product['name'],
            'meta_description' => $product['meta_description'] ?? '',
        ]);
    }

    public function search(array $params): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $products = $query !== '' ? \Product::search($query) : [];

        View::render('search', [
            'menu' => \Category::menu(),
            'query' => $query,
            'products' => $products,
            'cart_count' => \Cart::count(),
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['menu' => \Category::menu()], 'themes/default');
    }
}