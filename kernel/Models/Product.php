<?php
declare(strict_types=1);

namespace Kernel\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Модель товаров: выборки для каталога, поиска и главной.
 */

class Product extends Model
{
    protected static string $table = 'products';
    private const IMAGE_SUB = '(SELECT path FROM product_images WHERE product_id = products.id ORDER BY sort LIMIT 1) AS image';

    public static function bySlug(string $slug): ?array
    {
        $stmt = Database::conn()->prepare('SELECT *, ' . self::IMAGE_SUB . ' FROM products WHERE slug = ? AND is_active = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function byId(int $id): ?array
    {
        return self::firstWhere(['id' => $id, 'is_active' => 1]);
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

    /**
     * Фильтрованная и пагинированная выдача для страницы категории (SPEC п.4.3).
     * $f: price_min, price_max, tags (массив id тегов), props (ключ => значение).
     * Возвращает ['items' => ..., 'total' => ..., 'pages' => ...].
     */
    public static function filtered(int $categoryId, array $f, string $sort, int $page, int $perPage): array
    {
        $ids = Category::subtreeIds($categoryId);
        $where = ['category_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', 'is_active = 1'];
        $params = $ids;

        if (isset($f['price_min']) && $f['price_min'] !== '') {
            $where[] = 'price >= ?';
            $params[] = (float)$f['price_min'];
        }
        if (isset($f['price_max']) && $f['price_max'] !== '') {
            $where[] = 'price <= ?';
            $params[] = (float)$f['price_max'];
        }
        if (!empty($f['tags'])) {
            $tags = array_map('intval', (array)$f['tags']);
            $ph = implode(',', array_fill(0, count($tags), '?'));
            $where[] = "id IN (SELECT product_id FROM product_tags WHERE tag_id IN ($ph))";
            $params = array_merge($params, $tags);
        }
        if (!empty($f['props'])) {
            $cond = [];
            foreach ((array)$f['props'] as $key => $value) {
                if ($value !== '') {
                    $cond[] = '(prop_key = ? AND prop_value = ?)';
                    $params[] = $key;
                    $params[] = $value;
                }
            }
            if ($cond) {
                $where[] = 'id IN (SELECT product_id FROM product_properties WHERE ' . implode(' AND ', $cond) . ')';
            }
        }

        $orderBy = match ($sort) {
            'price_asc' => 'price ASC',
            'price_desc' => 'price DESC',
            default => 'created_at DESC',
        };

        $whereSql = implode(' AND ', $where);
        $perPage = max(1, $perPage);
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = Database::conn()->prepare("SELECT COUNT(*) FROM products WHERE $whereSql");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = Database::conn()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . " FROM products WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => (int)ceil($total / $perPage),
        ];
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

    /**
     * Доступные фильтры категории: теги и характеристики (ключ => значения).
     */
    public static function filterOptions(int $categoryId): array
    {
        $ids = Category::subtreeIds($categoryId);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $pdo = Database::conn();

        $tags = $pdo->prepare(
            "SELECT t.id, t.name FROM tags t
             JOIN product_tags pt ON pt.tag_id = t.id
             JOIN products p ON p.id = pt.product_id
             WHERE p.category_id IN ($ph) AND p.is_active = 1
             GROUP BY t.id, t.name ORDER BY t.name"
        );
        $tags->execute($ids);

        $props = $pdo->prepare(
            "SELECT pp.prop_key, pp.prop_value FROM product_properties pp
             JOIN products p ON p.id = pp.product_id
             WHERE p.category_id IN ($ph) AND p.is_active = 1
             GROUP BY pp.prop_key, pp.prop_value ORDER BY pp.prop_key, pp.prop_value"
        );
        $props->execute($ids);

        $propMap = [];
        foreach ($props->fetchAll() as $row) {
            $propMap[$row['prop_key']][] = $row['prop_value'];
        }

        return ['tags' => $tags->fetchAll(), 'props' => $propMap];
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