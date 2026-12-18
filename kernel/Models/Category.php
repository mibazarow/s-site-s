<?php
declare(strict_types=1);

namespace Kernel\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Модель категорий: дерево, меню, выборка по slug.
 */

class Category extends Model
{
    protected static string $table = 'categories';
    public static function bySlug(string $slug): ?array
    {
        return self::firstWhere(['slug' => $slug, 'is_active' => 1]);
    }

    public static function byId(int $id): ?array
    {
        return self::find($id);
    }

    /**
     * Путь от корня до категории (хлебные крошки).
     */
    public static function path(array $category): array
    {
        $path = [$category];
        while (!empty($path[0]['parent_id'])) {
            $parent = self::byId((int)$path[0]['parent_id']);
            if (!$parent) {
                break;
            }
            array_unshift($path, $parent);
        }
        return $path;
    }

    /**
     * ID категории и всех её потомков (обход дерева в PHP).
     */
    public static function subtreeIds(int $categoryId): array
    {
        $all = Database::conn()->query('SELECT id, parent_id FROM categories WHERE is_active = 1')->fetchAll();
        $children = [];
        foreach ($all as $row) {
            $children[(int)($row['parent_id'] ?? 0)][] = (int)$row['id'];
        }
        $ids = [];
        $stack = [$categoryId];
        while ($stack) {
            $id = array_pop($stack);
            $ids[] = $id;
            foreach ($children[$id] ?? [] as $child) {
                $stack[] = $child;
            }
        }
        return $ids;
    }

    /**
     * Пункты меню — делегат к модели Menu (SPEC п.4.5, 5).
     */
    public static function menu(): array
    {
        return Menu::items();
    }
}