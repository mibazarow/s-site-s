<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Catalog\Models\Category;

/**
 * Меню сайта (модуль Content): автосборка из корневых категорий Catalog и видимых страниц Content.
 * Отдельное управление упразднено: категории и страницы попадают в меню собственными признаками.
 */
class Menu
{
    // запас под политику ПДн и будущие страницы: меню подвала не должно их резать
    private const PAGE_LIMIT = 10;

    public static function getItems(): array
    {
        Cache::addTag('menu');
        $menu = [];
        foreach (Category::getTopLevel() as $row) {
            $menu[] = ['title' => $row['name'], 'url' => '/kategoriya/' . $row['slug']];
        }
        $stmt = Database::getConnection()->query('SELECT title, slug FROM content_pages WHERE is_visible = 1 ORDER BY sort LIMIT ' . self::PAGE_LIMIT);
        foreach ($stmt->fetchAll() as $row) {
            $menu[] = ['title' => $row['title'], 'url' => '/stranica/' . $row['slug']];
        }
        return $menu;
    }
}