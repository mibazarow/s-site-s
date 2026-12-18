<?php
declare(strict_types=1);

namespace Kernel\Models;

use Kernel\Core\Database;

/**
 * Меню сайта (SPEC п.4.5, 5): автосборка из веток первого уровня + видимых страниц.
 * Отдельное управление упразднено: категории и страницы попадают в меню собственными признаками.
 */
class Menu
{
    public static function items(): array
    {
        $menu = [];
        $stmt = Database::conn()->query(
            'SELECT name, slug FROM categories WHERE parent_id IS NOT NULL AND is_active = 1 ORDER BY sort LIMIT 12'
        );
        foreach ($stmt->fetchAll() as $row) {
            $menu[] = ['title' => $row['name'], 'url' => '/kategoriya/' . $row['slug']];
        }
        $stmt = Database::conn()->query(
            'SELECT title, slug FROM pages WHERE is_visible = 1 ORDER BY sort LIMIT 6'
        );
        foreach ($stmt->fetchAll() as $row) {
            $menu[] = ['title' => $row['title'], 'url' => '/stranica/' . $row['slug']];
        }
        return $menu;
    }
}