<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers;

use Kernel\Modules\Main\View\View;
use Kernel\Modules\Catalog\Models\Category;
use Kernel\Modules\Catalog\Models\Product;

/**
 * Витрина Catalog: категория, товар, поиск.
 */
class Catalog
{
    private const PER_PAGE = 12;

    public function showCategory(array $params): void
    {
        $category = Category::getBySlug($params['slug']);
        if (!$category) {
            $this->renderNotFound();
            return;
        }
        \Kernel\Modules\Main\Caching\Cache::addTag('catalog');
        \Kernel\Modules\Main\Caching\Cache::addTag('category:' . $category['id']);

        $perPage = self::PER_PAGE;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $sort = (string)($_GET['sort'] ?? '');
        $filters = [
            'price_min' => trim((string)($_GET['price_min'] ?? '')),
            'price_max' => trim((string)($_GET['price_max'] ?? '')),
            'tags' => isset($_GET['tag']) ? (array)$_GET['tag'] : [],
            'props' => (isset($_GET['prop']) && is_array($_GET['prop'])) ? $_GET['prop'] : [],
        ];

        $result = Product::getFilteredProducts((int)$category['id'], $filters, $sort, $page, $perPage);
        $options = Product::getFilterOptions((int)$category['id']);

        View::renderView('catalog/category', [
            'category' => $category,
            'breadcrumbs' => Category::getBreadcrumbs($category),
            'products' => $result['items'],
            'total' => $result['total'],
            'pages' => $result['pages'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'options' => $options,
            'sort' => $sort,
            'meta_title' => $category['meta_title'] ?: $category['name'],
            'meta_description' => $category['meta_description'] ?? '',
        ]);
    }

    public function showProduct(array $params): void
    {
        $product = Product::getBySlug($params['slug']);
        if (!$product) {
            $this->renderNotFound();
            return;
        }
        \Kernel\Modules\Main\Caching\Cache::addTag('product:' . $product['id']);
        \Kernel\Modules\Main\Caching\Cache::addTag('category:' . $product['category_id']);
        \Kernel\Modules\Main\Caching\Cache::addTag('catalog');

        // Похожие: та же категория, кроме текущего товара
        $related = array_values(array_filter(
            Product::getByCategory((int)$product['category_id']),
            static fn(array $p): bool => (int)$p['id'] !== (int)$product['id']
        ));

        View::renderView('catalog/detail', [
            'product' => $product,
            'category' => Category::findById((int)$product['category_id']),
            'images' => Product::getImages((int)$product['id']),
            'properties' => Product::getProperties((int)$product['id']),
            'related' => array_slice($related, 0, 4),
            'meta_title' => $product['meta_title'] ?: $product['name'],
            'meta_description' => $product['meta_description'] ?? '',
        ]);
    }

    public function searchProducts(array $params): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $products = $query !== '' ? Product::searchProducts($query) : [];
        \Kernel\Modules\Main\Caching\Cache::addTag('catalog');
        foreach ($products as $p) {
            \Kernel\Modules\Main\Caching\Cache::addTag('product:' . $p['id']);
        }

        View::renderView('catalog/search', [
            'query' => $query,
            'products' => $products,
        ]);
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        View::renderView('errors/404');
    }
}