<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Database;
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
        return Database::getConnection()
            ->query('SELECT * FROM content_article_categories ORDER BY parent_id IS NOT NULL, parent_id, sort, id')
            ->fetchAll();
    }

    /**
     * ID категории и всех её потомков (обход дерева в PHP, как у Category).
     */
    public static function getSubtreeIds(int $categoryId): array
    {
        $all = Database::getConnection()
            ->query('SELECT id, parent_id FROM content_article_categories WHERE is_active = 1')
            ->fetchAll();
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
        return array_column(
            Database::getConnection()->query('SELECT slug FROM content_article_categories WHERE is_active = 1 ORDER BY sort')->fetchAll(),
            'slug'
        );
    }

    /**
     * Все категории плоским списком (дерево для админки).
     */
    public static function getTreeRows(): array
    {
        return Database::getConnection()
            ->query('SELECT * FROM content_article_categories ORDER BY sort, id')
            ->fetchAll();
    }
}