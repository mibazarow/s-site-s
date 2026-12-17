<?php
/**
 * Модель товаров: выборки для каталога, поиска и главной.
 */

class Product
{
    private const IMAGE_SUB = '(SELECT path FROM product_images WHERE product_id = products.id ORDER BY sort LIMIT 1) AS image';

    public static function bySlug(string $slug): ?array
    {
        $stmt = Database::conn()->prepare('SELECT *, ' . self::IMAGE_SUB . ' FROM products WHERE slug = ? AND is_active = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function byId(int $id): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function byCategory(int $categoryId): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . ' FROM products WHERE category_id = ? AND is_active = 1 ORDER BY created_at DESC'
        );
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    }

    /**
     * Товары категории и всех её подразделов (для страницы корневой категории).
     */
    public static function byCategoryTree(int $categoryId): array
    {
        $ids = Category::subtreeIds($categoryId);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::conn()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . " FROM products WHERE category_id IN ($placeholders) AND is_active = 1 ORDER BY created_at DESC"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    public static function latest(int $limit = 4): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . ' FROM products WHERE is_active = 1 ORDER BY created_at DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function byTag(string $tagSlug, int $limit = 4): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT products.*, ' . self::IMAGE_SUB . ' FROM products
             JOIN product_tags pt ON pt.product_id = products.id
             JOIN tags t ON t.id = pt.tag_id
             WHERE t.slug = ? AND products.is_active = 1
             ORDER BY products.created_at DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute([$tagSlug]);
        return $stmt->fetchAll();
    }

    public static function search(string $query): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . ' FROM products WHERE is_active = 1 AND MATCH(name, description_short) AGAINST (? IN BOOLEAN MODE) LIMIT 50'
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