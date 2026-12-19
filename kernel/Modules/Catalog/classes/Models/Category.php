<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Модель категорий (модуль Catalog): дерево, выборка по slug, хлебные крошки.
 */
class Category extends Model
{
    protected static string $table = 'catalog_categories';
    private const MENU_LIMIT = 12;

    public static function getBySlug(string $slug): ?array
    {
        return self::firstWhere(['slug' => $slug, 'is_active' => 1]);
    }

    public static function getById(int $id): ?array
    {
        return self::find($id);
    }

    /**
     * Активные корневые категории (пункты меню первого уровня).
     */
    public static function getTopLevel(): array
    {
        return Database::getConnection()
            ->query('SELECT name, slug FROM catalog_categories WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort LIMIT ' . self::MENU_LIMIT)
            ->fetchAll();
    }

    /**
     * Slug'и активных категорий (для sitemap).
     */
    public static function getActiveSlugs(): array
    {
        return array_column(
            Database::getConnection()->query('SELECT slug FROM catalog_categories WHERE is_active = 1 ORDER BY sort')->fetchAll(),
            'slug'
        );
    }

    /**
     * Путь от корня до категории (хлебные крошки).
     */
    public static function getBreadcrumbs(array $category): array
    {
        $path = [$category];
        while (!empty($path[0]['parent_id'])) {
            $parent = self::getById((int)$path[0]['parent_id']);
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
    public static function getSubtreeIds(int $categoryId): array
    {
        $all = Database::getConnection()->query('SELECT id, parent_id FROM catalog_categories WHERE is_active = 1')->fetchAll();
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
}