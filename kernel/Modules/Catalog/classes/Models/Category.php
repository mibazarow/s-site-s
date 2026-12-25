<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Models;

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
        return self::query()
            ->select(['name', 'slug'])
            ->whereNull('parent_id')
            ->where('is_active', 1)
            ->orderBy('sort')
            ->limit(self::MENU_LIMIT)
            ->get();
    }

    /**
     * Slug'и активных категорий (для sitemap).
     */
    public static function getActiveSlugs(): array
    {
        return self::query()
            ->where('is_active', 1)
            ->orderBy('sort')
            ->pluck('slug');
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
        $all = self::query()->select(['id', 'parent_id'])->where('is_active', 1)->get();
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
        return self::query()
            ->orderBy('parent_id')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    /**
     * Корневые категории с обложкой (первое фото товара категории) — витрина главной.
     */
    public static function getWithCovers(): array
    {
        $categories = self::query()
            ->select(['id', 'name', 'slug'])
            ->whereNull('parent_id')
            ->where('is_active', 1)
            ->orderBy('sort')
            ->get();
        if ($categories === []) {
            return [];
        }
        $covers = Product::getCoversByCategoryIds(array_map(static fn(array $c): int => (int)$c['id'], $categories));
        foreach ($categories as &$category) {
            $category['image'] = $covers[(int)$category['id']] ?? null;
        }
        unset($category);
        return $categories;
    }
}
