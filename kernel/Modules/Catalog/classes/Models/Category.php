<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Models;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;

/**
 * Модель категорий (модуль Catalog): дерево, выборка по slug, хлебные крошки.
 */
class Category extends Model
{
    protected static string $table = 'catalog_categories';
    private const MENU_LIMIT = 12;

    public static function getBySlug(string $slug): ?array
    {
        return self::findFirst(['slug' => $slug, 'is_active' => 1]);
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
        $seen = [(int)$category['id'] => true];
        while (!empty($path[0]['parent_id'])) {
            $parentId = (int)$path[0]['parent_id'];
            if (isset($seen[$parentId])) {
                break; // защита от цикла в parent_id
            }
            $parent = self::getById($parentId);
            if (!$parent) {
                break;
            }
            $seen[$parentId] = true;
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
        $seen = [$categoryId => true];
        $stack = [$categoryId];
        while ($stack) {
            $id = array_pop($stack);
            $ids[] = $id;
            foreach ($children[$id] ?? [] as $child) {
                // visited-set: данные с циклом в parent_id не должны вешать страницу
                if (!isset($seen[$child])) {
                    $seen[$child] = true;
                    $stack[] = $child;
                }
            }
        }
        return $ids;
    }

    /**
     * Все категории плоским списком (дерево для админки).
     */
    public static function getTreeRows(): array
    {
        return Database::getConnection()
            ->query('SELECT * FROM catalog_categories ORDER BY parent_id, sort, id')
            ->fetchAll();
    }

    /**
     * Корневые категории с обложкой (первое фото товара категории) — витрина главной.
     */
    public static function getWithCovers(): array
    {
        return Database::getConnection()->query(
            'SELECT c.id, c.name, c.slug,
                    (SELECT pi.path FROM catalog_product_images pi
                       JOIN catalog_products p ON p.id = pi.product_id
                      WHERE p.category_id = c.id AND p.is_active = 1
                      ORDER BY pi.sort LIMIT 1) AS image
               FROM catalog_categories c
              WHERE c.parent_id IS NULL AND c.is_active = 1
              ORDER BY c.sort'
        )->fetchAll();
    }
}