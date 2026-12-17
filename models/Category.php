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
     * Пункты меню: активные корневые категории.
     */
    public static function menu(): array
    {
        $stmt = Database::conn()->query(
            'SELECT name, slug FROM categories WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort'
        );
        $menu = [];
        foreach ($stmt->fetchAll() as $row) {
            $menu[] = ['title' => $row['name'], 'url' => '/kategoriya/' . $row['slug']];
        }
        return $menu;
    }
}