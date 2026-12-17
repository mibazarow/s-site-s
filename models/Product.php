<?php
/**
 * Модель товаров: выборки для каталога, поиска и главной.
 */

class Product
{
    public static function bySlug(string $slug): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM products WHERE slug = ? AND is_active = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function byCategory(int $categoryId): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT * FROM products WHERE category_id = ? AND is_active = 1 ORDER BY created_at DESC'
        );
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    }

    public static function latest(int $limit = 4): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function search(string $query): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT * FROM products WHERE is_active = 1 AND MATCH(name, description_short) AGAINST (? IN BOOLEAN MODE) LIMIT 50'
        );
        $stmt->execute([$query]);
        return $stmt->fetchAll();
    }

    public static function images(int $productId): array
    {
        $stmt = Database::conn()->prepare('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort');
        $stmt->execute([$productId]);
        return array_column($stmt->fetchAll(), 'path');
    }

    public static function properties(int $productId): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT prop_key, prop_value FROM product_properties WHERE product_id = ? ORDER BY prop_key'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }
}