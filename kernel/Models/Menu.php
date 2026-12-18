<?php
declare(strict_types=1);

namespace Kernel\Models;

use Throwable;

use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Меню сайта (SPEC п.4.5, 5): читает menu_items, разрешает заголовки категорий/страниц,
 * поддерживает произвольные ссылки. Если menu_items пуст — фолбэк на автосборку (ветки + страницы).
 */

class Menu extends Model
{
    protected static string $table = 'menu_items';

    public static function items(): array
    {
        try {
            $rows = self::where(['is_active' => 1], 'sort, id', 24);
        } catch (Throwable $e) {
            return self::autoGenerate(); // таблицы menu_items ещё нет — фолбэк
        }
        if ($rows === []) {
            return self::autoGenerate();
        }

        $menu = [];
        foreach ($rows as $row) {
            $type = (string)$row['type'];
            if ($type === 'category') {
                $cat = Category::bySlug((string)$row['slug']);
                if ($cat) {
                    $menu[] = ['title' => (string)$cat['name'], 'url' => '/kategoriya/' . $cat['slug']];
                }
            } elseif ($type === 'page') {
                $page = Page::bySlug((string)$row['slug']);
                if ($page) {
                    $menu[] = ['title' => (string)$page['title'], 'url' => '/stranica/' . $page['slug']];
                }
            } elseif ($type === 'link') {
                $url = trim((string)$row['url']);
                if ($url !== '') {
                    $title = trim((string)($row['title'] ?? ''));
                    $menu[] = ['title' => $title !== '' ? $title : $url, 'url' => $url];
                }
            }
        }
        return $menu;
    }

    /**
     * Автосборка меню: ветки первого уровня + видимые страницы (прежнее поведение).
     */
    private static function autoGenerate(): array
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