<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Caching\Cache;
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
        foreach (Page::getMenuItems(self::PAGE_LIMIT) as $row) {
            $menu[] = ['title' => $row['title'], 'url' => '/stranica/' . $row['slug']];
        }
        return $menu;
    }
}
