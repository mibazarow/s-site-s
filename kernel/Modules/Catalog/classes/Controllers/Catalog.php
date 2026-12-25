<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Security\RateLimiter;
use Kernel\Modules\Main\Text\Input;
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
        Cache::addTag('catalog');
        Cache::addTag('category:' . $category['id']);

        $perPage = self::PER_PAGE;
        $page = max(1, Input::int($_GET['page'] ?? 1));
        $sort = Input::str($_GET['sort'] ?? '', 20) ?? '';
        $filters = [
            'price_min' => Input::str($_GET['price_min'] ?? '', 20) ?? '',
            'price_max' => Input::str($_GET['price_max'] ?? '', 20) ?? '',
            'tags' => isset($_GET['tag']) && is_array($_GET['tag']) ? $_GET['tag'] : [],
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
        Cache::addTag('product:' . $product['id']);
        Cache::addTag('category:' . $product['category_id']);
        Cache::addTag('catalog');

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
        $query = Input::str($_GET['q'] ?? '', 100) ?? '';
        if ($query !== '') {
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            if (RateLimiter::isLimited('search', $ip, 120, 60)) {
                http_response_code(429);
                View::renderView('catalog/search', ['query' => $query, 'products' => []]);
                return;
            }
            RateLimiter::hit('search', $ip, 60);
        }
        $products = $query !== '' ? Product::searchProducts($query) : [];
        Cache::addTag('catalog');
        foreach ($products as $p) {
            Cache::addTag('product:' . $p['id']);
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