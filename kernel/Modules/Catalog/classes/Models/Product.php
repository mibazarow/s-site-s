<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;
use Kernel\Modules\Catalog\Models\Category;

/**
 * Модель товаров (модуль Catalog): выборки для каталога, поиска, главной.
 * Публичный API остатков (forUpdate/changeStock) используют другие модули (Sales).
 */
class Product extends Model
{
    protected static string $table = 'catalog_products';
    // Превью-фото и метки товаров: подставляются в выборки как image и tags
    private const IMAGE_SUB = '(SELECT path FROM catalog_product_images WHERE product_id = catalog_products.id ORDER BY sort LIMIT 1) AS image,
            (SELECT GROUP_CONCAT(t.slug) FROM catalog_product_tags pt JOIN catalog_tags t ON t.id = pt.tag_id WHERE pt.product_id = catalog_products.id) AS tags';
    private const SEARCH_LIMIT = 50;
    public const DEFAULT_LIMIT = 4;

    public static function getBySlug(string $slug): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT *, ' . self::IMAGE_SUB . ' FROM catalog_products WHERE slug = ? AND is_active = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function getById(int $id): ?array
    {
        return self::findFirst(['id' => $id, 'is_active' => 1]);
    }

    /**
     * Товары по списку id (для корзины/заказа). Ключ — id товара.
     */
    public static function getByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::getConnection()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . " FROM catalog_products WHERE id IN ($ph) AND is_active = 1"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    public static function getByCategory(int $categoryId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . ' FROM catalog_products WHERE category_id = ? AND is_active = 1 ORDER BY created_at DESC'
        );
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    }

    /**
     * Товары категории и всех её подразделов (для страницы корневой категории).
     */
    public static function getByCategoryTree(int $categoryId): array
    {
        $ids = Category::getSubtreeIds($categoryId);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::getConnection()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . " FROM catalog_products WHERE category_id IN ($placeholders) AND is_active = 1 ORDER BY created_at DESC"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /**
     * Фильтрованная и пагинированная выдача для страницы категории (SPEC п.4.3).
     * $f: price_min, price_max, tags (массив id тегов), props (ключ => значение).
     * Возвращает ['items' => ..., 'total' => ..., 'pages' => ...].
     */
    public static function getFilteredProducts(int $categoryId, array $f, string $sort, int $page, int $perPage): array
    {
        $ids = Category::getSubtreeIds($categoryId);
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
            $where[] = "id IN (SELECT product_id FROM catalog_product_tags WHERE tag_id IN ($ph))";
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
                $where[] = 'id IN (SELECT product_id FROM catalog_product_properties WHERE ' . implode(' AND ', $cond) . ')';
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

        $countStmt = Database::getConnection()->prepare("SELECT COUNT(*) FROM catalog_products WHERE $whereSql");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = Database::getConnection()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . " FROM catalog_products WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => (int)ceil($total / $perPage),
        ];
    }

    public static function getLatestProducts(int $limit = self::DEFAULT_LIMIT): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . ' FROM catalog_products WHERE is_active = 1 ORDER BY created_at DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getByTag(string $tagSlug, int $limit = self::DEFAULT_LIMIT): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT catalog_products.*, ' . self::IMAGE_SUB . ' FROM catalog_products
             JOIN catalog_product_tags pt ON pt.product_id = catalog_products.id
             JOIN catalog_tags t ON t.id = pt.tag_id
             WHERE t.slug = ? AND catalog_products.is_active = 1
             ORDER BY catalog_products.created_at DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute([$tagSlug]);
        return $stmt->fetchAll();
    }

    public static function searchProducts(string $query): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT *, ' . self::IMAGE_SUB . ' FROM catalog_products WHERE is_active = 1 AND MATCH(name, description_short) AGAINST (? IN BOOLEAN MODE) LIMIT ' . self::SEARCH_LIMIT
        );
        $stmt->execute([$query]);
        return $stmt->fetchAll();
    }

    /**
     * Доступные фильтры категории: теги и характеристики (ключ => значения).
     */
    public static function getFilterOptions(int $categoryId): array
    {
        $ids = Category::getSubtreeIds($categoryId);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $pdo = Database::getConnection();

        $tags = $pdo->prepare(
            "SELECT t.id, t.name FROM catalog_tags t
             JOIN catalog_product_tags pt ON pt.tag_id = t.id
             JOIN catalog_products p ON p.id = pt.product_id
             WHERE p.category_id IN ($ph) AND p.is_active = 1
             GROUP BY t.id, t.name ORDER BY t.name"
        );
        $tags->execute($ids);

        $props = $pdo->prepare(
            "SELECT pp.prop_key, pp.prop_value FROM catalog_product_properties pp
             JOIN catalog_products p ON p.id = pp.product_id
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

    public static function getImages(int $productId): array
    {
        $stmt = Database::getConnection()->prepare('SELECT path FROM catalog_product_images WHERE product_id = ? ORDER BY sort');
        $stmt->execute([$productId]);
        return array_column($stmt->fetchAll(), 'path');
    }

    public static function getProperties(int $productId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT prop_key, prop_value FROM catalog_product_properties WHERE product_id = ? ORDER BY prop_key'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    /**
     * Замена характеристик товара: пары [ключ => значение], пустые пропускаются.
     */
    public static function setProperties(int $productId, array $pairs): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare('DELETE FROM catalog_product_properties WHERE product_id = ?')->execute([$productId]);
        $stmt = $pdo->prepare('INSERT INTO catalog_product_properties (product_id, prop_key, prop_value) VALUES (?, ?, ?)');
        foreach ($pairs as $key => $value) {
            $key = trim((string)$key);
            $value = trim((string)$value);
            if ($key !== '' && $value !== '') {
                $stmt->execute([$productId, $key, $value]);
            }
        }
    }

    /**
     * Счётчик товаров по категориям (дерево админки): [category_id => count].
     */
    public static function countByCategory(): array
    {
        $counts = [];
        foreach (Database::getConnection()->query('SELECT category_id, COUNT(*) AS c FROM catalog_products GROUP BY category_id') as $row) {
            $counts[(int)$row['category_id']] = (int)$row['c'];
        }
        return $counts;
    }

    /**
     * Записать фото товара в галерею.
     */
    public static function addImage(int $productId, string $path, int $sort): void
    {
        Database::getConnection()
            ->prepare('INSERT INTO catalog_product_images (product_id, path, sort) VALUES (?, ?, ?)')
            ->execute([$productId, $path, $sort]);
    }

    /**
     * Товар для модалки админки: фиксированный набор полей JSON-контракта.
     */
    public static function getForModal(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, category_id, name, slug, price, quantity, description_short, description_full, meta_title, meta_description, show_on_tree, is_active FROM catalog_products WHERE id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Slug'и активных товаров (для sitemap).
     */
    public static function getActiveSlugs(): array
    {
        return array_column(
            Database::getConnection()->query('SELECT slug FROM catalog_products WHERE is_active = 1 ORDER BY id')->fetchAll(),
            'slug'
        );
    }

    // ---------- Публичный API остатков (используются модулем Sales) ----------

    /**
     * Блокировка строки товара в текущей транзакции (SELECT ... FOR UPDATE).
     */
    public static function getForUpdate(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT id, name, price, quantity FROM catalog_products WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Изменение остатка на delta (отрицательное — списание, положительное — возврат).
     */
    public static function changeStock(int $id, int $delta): void
    {
        Database::getConnection()->prepare('UPDATE catalog_products SET quantity = quantity + ? WHERE id = ?')
            ->execute([$delta, $id]);
    }
}