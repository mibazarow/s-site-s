<?php
/**
 * Модель категорий: дерево, меню, выборка по slug.
 */

class Category
{
    public static function bySlug(string $slug): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM categories WHERE slug = ? AND is_active = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function byId(int $id): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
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
     * Пункты меню: ветки первого уровня + видимые статичные страницы.
     */
    public static function menu(): array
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