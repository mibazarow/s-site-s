<?php
declare(strict_types=1);

namespace Kernel\Controllers;

use Kernel\Core\View;

class Catalog
{
    public function category(array $params): void
    {
        $category = \Kernel\Models\Category::bySlug($params['slug']);
        if (!$category) {
            $this->notFound();
            return;
        }

        $perPage = 12;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $sort = (string)($_GET['sort'] ?? '');
        $filters = [
            'price_min' => trim((string)($_GET['price_min'] ?? '')),
            'price_max' => trim((string)($_GET['price_max'] ?? '')),
            'tags' => isset($_GET['tag']) ? (array)$_GET['tag'] : [],
            'props' => (isset($_GET['prop']) && is_array($_GET['prop'])) ? $_GET['prop'] : [],
        ];

        $result = \Kernel\Models\Product::filtered((int)$category['id'], $filters, $sort, $page, $perPage);
        $options = \Kernel\Models\Product::filterOptions((int)$category['id']);

        View::render('category', [
            'menu' => \Kernel\Models\Category::menu(),
            'category' => $category,
            'breadcrumbs' => \Kernel\Models\Category::path($category),
            'products' => $result['items'],
            'total' => $result['total'],
            'pages' => $result['pages'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'options' => $options,
            'sort' => $sort,
            'cart_count' => \Kernel\Core\Cart::count(),
            'meta_title' => $category['meta_title'] ?: $category['name'],
            'meta_description' => $category['meta_description'] ?? '',
        ]);
    }

    public function product(array $params): void
    {
        $product = \Kernel\Models\Product::bySlug($params['slug']);
        if (!$product) {
            $this->notFound();
            return;
        }

        View::render('product', [
            'menu' => \Kernel\Models\Category::menu(),
            'product' => $product,
            'images' => \Kernel\Models\Product::images((int)$product['id']),
            'properties' => \Kernel\Models\Product::properties((int)$product['id']),
            'cart_count' => \Kernel\Core\Cart::count(),
            'meta_title' => $product['meta_title'] ?: $product['name'],
            'meta_description' => $product['meta_description'] ?? '',
        ]);
    }

    public function search(array $params): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $products = $query !== '' ? \Kernel\Models\Product::search($query) : [];

        View::render('search', [
            'menu' => \Kernel\Models\Category::menu(),
            'query' => $query,
            'products' => $products,
            'cart_count' => \Kernel\Core\Cart::count(),
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['menu' => \Kernel\Models\Category::menu()], 'themes/default');
    }
}