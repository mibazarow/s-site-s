<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers;

use Kernel\Modules\Main\Core\Settings;
use Kernel\Modules\Main\Core\View;
use Kernel\Modules\Catalog\Models\Category;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Content\Models\Article;

/**
 * Витрина Catalog: главная страница — герой, витрина категорий, новинки, журнал.
 * Статические блоки (преимущества, о мастерской, отзывы) живут в самой вьюхе.
 */
class Home
{
    public function showHome(array $params = []): void
    {
        \Kernel\Modules\Main\Core\Cache::addTag('catalog');
        $newProducts = Product::getLatestProducts(8);
        foreach ($newProducts as $p) {
            \Kernel\Modules\Main\Core\Cache::addTag('product:' . $p['id']);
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
        \Kernel\Modules\Main\Core\Cache::addTag('articles');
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