<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Catalog\Models\Category;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Content\Models\Article;

/**
 * Главная страница витрины: композиция Catalog (категории, новинки) и Content (журнал).
 * Живёт в Main как оркестрирующий контроллер, чтобы Catalog не зависел от Content.
 */
class Home
{
    public function showHome(array $params = []): void
    {
        Cache::addTag('catalog');
        $newProducts = Product::getLatestProducts(8);
        foreach ($newProducts as $p) {
            Cache::addTag('product:' . $p['id']);
        }

        // Корневые категории с превью-фото первого товара — для витрины категорий и hero
        $categories = Category::getWithCovers();

        // Для карточек категорий, где первое фото товара не подходит для витрины
        // (например, на нём английская маркетинговая врезка), подставляем чистое секционное фото.
        $curated = [
            'iskusstvennye-elki' => '/assets/img/sections/hero-tree.webp',
        ];
        foreach ($categories as &$cat) {
            if (isset($curated[$cat['slug']])) {
                $cat['image'] = $curated[$cat['slug']];
            }
        }
        unset($cat);

        // Журнал: последние три статьи с первым тегом для бейджа
        Cache::addTag('articles');
        $journal = [];
        foreach (Article::getLatestArticles(3) as $a) {
            $journal[] = ['article' => $a, 'tags' => Article::getTags((int)$a['id'])];
        }

        View::renderView('home/index', [
            'categories'  => $categories,
            'newProducts' => $newProducts,
            'journal'     => $journal,
            'meta_title'  => Settings::getSetting('site_name', 'Ёлочный дворик'),
            'full_width'  => true,
        ]);
    }
}