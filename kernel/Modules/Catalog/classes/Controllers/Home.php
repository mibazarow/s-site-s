<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers;

use Kernel\Core\Database;
use Kernel\Core\Settings;
use Kernel\Core\View;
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
        \Kernel\Core\Cache::tag('catalog');
        $newProducts = Product::getLatest(8);
        foreach ($newProducts as $p) {
            \Kernel\Core\Cache::tag('product:' . $p['id']);
        }

        // Корневые категории с превью-фото первого товара — для витрины категорий и hero
        $categories = Database::getConnection()->query(
            'SELECT c.id, c.name, c.slug,
                    (SELECT pi.path FROM catalog_product_images pi
                       JOIN catalog_products p ON p.id = pi.product_id
                      WHERE p.category_id = c.id AND p.is_active = 1
                      ORDER BY pi.sort LIMIT 1) AS image
               FROM catalog_categories c
              WHERE c.parent_id IS NULL AND c.is_active = 1
              ORDER BY c.sort'
        )->fetchAll();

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
        \Kernel\Core\Cache::tag('articles');
        $journal = [];
        foreach (Article::getLatest(3) as $a) {
            $journal[] = ['article' => $a, 'tags' => Article::getTags((int)$a['id'])];
        }

        View::render('home/index', [
            'categories'  => $categories,
            'newProducts' => $newProducts,
            'journal'     => $journal,
            'meta_title'  => Settings::get('site_name', 'Ёлочный дворик'),
            'full_width'  => true,
        ]);
    }
}