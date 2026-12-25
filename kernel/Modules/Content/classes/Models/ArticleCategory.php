<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Категории статей журнала (модуль Content): дерево как у категорий каталога.
 */
class ArticleCategory extends Model
{
    protected static string $table = 'content_article_categories';

    public static function getBySlug(string $slug): ?array
    {
        return self::findFirst(['slug' => $slug, 'is_active' => 1]);
    }

    /**
     * Всё дерево (админка и навигация витрины), сортировка по sort.
     */
    public static function getTree(): array
    {
        return self::query()
            ->orderBy('parent_id')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    /**
     * ID категории и всех её потомков (обход дерева в PHP, как у Category).
     */
    public static function getSubtreeIds(int $categoryId): array
    {
        $all = self::query()
            ->select(['id', 'parent_id'])
            ->where('is_active', 1)
            ->get();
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
     * Все категории плоским списком (дерево для админки).
     */
    public static function getTreeRows(): array
    {
        return self::query()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }
}
