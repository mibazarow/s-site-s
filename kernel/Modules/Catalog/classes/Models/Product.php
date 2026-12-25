<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

/**
 * Модель товаров (модуль Catalog): выборки для каталога, поиска, главной.
 * Публичный API остатков (forUpdate/changeStock) используют другие модули (Sales).
 */
class Product extends Model
{
    protected static string $table = 'catalog_products';
    private const SEARCH_LIMIT = 50;
    public const DEFAULT_LIMIT = 4;

    public static function getBySlug(string $slug): ?array
    {
        $product = self::query()
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->first();
        if ($product === null) {
            return null;
        }
        return self::withRelations([$product])[0];
    }

    public static function getById(int $id): ?array
    {
        return self::findFirst(['id' => $id, 'is_active' => 1]);
    }

    /**
     * Активные товары по списку id (для корзины/заказа). Возвращает плоский список строк.
     */
    public static function getByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $rows = self::query()
            ->whereIn('id', $ids)
            ->where('is_active', 1)
            ->get();
        return self::withRelations($rows);
    }

    public static function getByCategory(int $categoryId): array
    {
        $rows = self::query()
            ->where('category_id', $categoryId)
            ->where('is_active', 1)
            ->orderBy('created_at', 'DESC')
            ->get();
        return self::withRelations($rows);
    }

    /**
     * Фильтрованная и пагинированная выдача для страницы категории (SPEC п.4.3).
     * $f: price_min, price_max, tags (массив id тегов), props (ключ => значение).
     * Возвращает ['items' => ..., 'total' => ..., 'pages' => ...].
     */
    public static function getFilteredProducts(int $categoryId, array $f, string $sort, int $page, int $perPage): array
    {
        $ids = Category::getSubtreeIds($categoryId);
        $query = self::query()->whereIn('category_id', $ids)->where('is_active', 1);

        if (isset($f['price_min']) && $f['price_min'] !== '') {
            $query->where('price', '>=', (float)$f['price_min']);
        }
        if (isset($f['price_max']) && $f['price_max'] !== '') {
            $query->where('price', '<=', (float)$f['price_max']);
        }
        if (!empty($f['tags'])) {
            $query->whereInSubquery(
                'id',
                Query::table('catalog_product_tags')
                    ->select(['product_id'])
                    ->whereIn('tag_id', array_map('intval', (array)$f['tags']))
            );
        }
        if (!empty($f['props'])) {
            $propQuery = Query::table('catalog_product_properties')->select(['product_id']);
            $hasCondition = false;
            foreach ((array)$f['props'] as $key => $value) {
                if (is_string($value) && $value !== '') {
                    $propQuery->where('prop_key', (string)$key)->where('prop_value', $value);
                    $hasCondition = true;
                }
            }
            if ($hasCondition) {
                $query->whereInSubquery('id', $propQuery);
            }
        }

        $orderBy = match ($sort) {
            'price_asc' => ['price', 'ASC'],
            'price_desc' => ['price', 'DESC'],
            default => ['created_at', 'DESC'],
        };

        $perPage = max(1, $perPage);
        $offset = max(0, ($page - 1) * $perPage);

        $total = (clone $query)->count();
        $items = $query
            ->orderBy($orderBy[0], $orderBy[1])
            ->limit($perPage)
            ->offset($offset)
            ->get();

        return [
            'items' => self::withRelations($items),
            'total' => $total,
            'pages' => (int)ceil($total / $perPage),
        ];
    }

    public static function getLatestProducts(int $limit = self::DEFAULT_LIMIT): array
    {
        $rows = self::query()
            ->where('is_active', 1)
            ->orderBy('created_at', 'DESC')
            ->limit(max(1, $limit))
            ->get();
        return self::withRelations($rows);
    }

    public static function searchProducts(string $query): array
    {
        $rows = self::query()
            ->where('is_active', 1)
            ->whereFulltext(['name', 'description_short'], $query)
            ->limit(self::SEARCH_LIMIT)
            ->get();
        return self::withRelations($rows);
    }

    /**
     * Доступные фильтры категории: теги и характеристики (ключ => значения).
     */
    public static function getFilterOptions(int $categoryId): array
    {
        $ids = Category::getSubtreeIds($categoryId);

        $tags = Query::table('catalog_tags', 't')
            ->select(['t.id', 't.name'])
            ->join('catalog_product_tags', 'pt', 'pt.tag_id', 't.id')
            ->join('catalog_products', 'p', 'p.id', 'pt.product_id')
            ->whereIn('p.category_id', $ids)
            ->where('p.is_active', 1)
            ->groupBy('t.id', 't.name')
            ->orderBy('t.name')
            ->get();

        $propRows = Query::table('catalog_product_properties', 'pp')
            ->select(['pp.prop_key', 'pp.prop_value'])
            ->join('catalog_products', 'p', 'p.id', 'pp.product_id')
            ->whereIn('p.category_id', $ids)
            ->where('p.is_active', 1)
            ->groupBy('pp.prop_key', 'pp.prop_value')
            ->orderBy('pp.prop_key')
            ->orderBy('pp.prop_value')
            ->get();

        $propMap = [];
        foreach ($propRows as $row) {
            $propMap[$row['prop_key']][] = $row['prop_value'];
        }

        return ['tags' => $tags, 'props' => $propMap];
    }

    public static function getImages(int $productId): array
    {
        return Query::table('catalog_product_images')
            ->where('product_id', $productId)
            ->orderBy('sort')
            ->pluck('path');
    }

    public static function getProperties(int $productId): array
    {
        return Query::table('catalog_product_properties')
            ->select(['prop_key', 'prop_value'])
            ->where('product_id', $productId)
            ->orderBy('prop_key')
            ->get();
    }

    /**
     * Замена характеристик товара: записи вида [['key' => ключ, 'values' => [значения]], ...].
     * У свойства типа checkbox несколько значений — несколько строк с одним ключом.
     */
    public static function setProperties(int $productId, array $entries): void
    {
        Query::table('catalog_product_properties')->where('product_id', $productId)->delete();
        foreach ($entries as $entry) {
            $key = trim((string)($entry['key'] ?? ''));
            if ($key === '') {
                continue;
            }
            foreach ((array)($entry['values'] ?? []) as $value) {
                $value = trim((string)$value);
                if ($value !== '') {
                    Query::table('catalog_product_properties')->insert([
                        'product_id' => $productId,
                        'prop_key' => $key,
                        'prop_value' => $value,
                    ]);
                }
            }
        }
    }

    /**
     * Счётчик товаров по категориям (дерево админки): [category_id => count].
     */
    public static function countByCategory(): array
    {
        $counts = [];
        $rows = self::query()
            ->select(['category_id'])
            ->selectCount('c')
            ->groupBy('category_id')
            ->get();
        foreach ($rows as $row) {
            $counts[(int)$row['category_id']] = (int)$row['c'];
        }
        return $counts;
    }

    /**
     * Записать фото товара в галерею.
     */
    public static function addImage(int $productId, string $path, int $sort): void
    {
        Query::table('catalog_product_images')->insert([
            'product_id' => $productId,
            'path' => $path,
            'sort' => $sort,
        ]);
    }

    /**
     * Товар для модалки админки: фиксированный набор полей JSON-контракта.
     */
    public static function getForModal(int $id): ?array
    {
        return self::query()
            ->select([
                'id', 'category_id', 'name', 'slug', 'price', 'quantity',
                'description_short', 'description_full', 'meta_title', 'meta_description',
                'show_on_tree', 'is_active',
            ])
            ->where('id', $id)
            ->first();
    }

    /**
     * Slug'и активных товаров (для sitemap).
     */
    public static function getActiveSlugs(): array
    {
        return self::query()
            ->where('is_active', 1)
            ->orderBy('id')
            ->pluck('slug');
    }

    /**
     * Обложки категорий: первое фото первого активного товара категории.
     *
     * @param int[] $categoryIds
     * @return array<int, string> category_id => path
     */
    public static function getCoversByCategoryIds(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }
        $rows = Query::table('catalog_product_images', 'pi')
            ->select(['p.category_id', 'pi.path'])
            ->join('catalog_products', 'p', 'p.id', 'pi.product_id')
            ->whereIn('p.category_id', $categoryIds)
            ->where('p.is_active', 1)
            ->orderBy('pi.sort')
            ->get();
        $covers = [];
        foreach ($rows as $row) {
            $cid = (int)$row['category_id'];
            if (!isset($covers[$cid])) {
                $covers[$cid] = (string)$row['path'];
            }
        }
        return $covers;
    }

    // ---------- Публичный API остатков (используются модулем Sales) ----------

    /**
     * Блокировка строки товара в текущей транзакции (SELECT ... FOR UPDATE).
     */
    public static function getForUpdate(int $id): ?array
    {
        return self::query()
            ->select(['id', 'name', 'price', 'quantity'])
            ->where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Изменение остатка на delta (отрицательное — списание, положительное — возврат).
     */
    public static function changeStock(int $id, int $delta): void
    {
        self::query()->where('id', $id)->increment('quantity', $delta);
    }

    /**
     * Дополнить строки товаров полями image (первое фото) и tags (slug'и через запятую).
     * Прежние коррелированные подзапросы заменены двумя пакетными запросами ORM.
     */
    private static function withRelations(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $ids = array_map(static fn(array $row): int => (int)$row['id'], $rows);
        $images = Query::table('catalog_product_images')
            ->select(['product_id', 'path'])
            ->whereIn('product_id', $ids)
            ->orderBy('sort')
            ->get();
        $firstImage = [];
        foreach ($images as $image) {
            $pid = (int)$image['product_id'];
            if (!isset($firstImage[$pid])) {
                $firstImage[$pid] = (string)$image['path'];
            }
        }
        $tagRows = Query::table('catalog_product_tags', 'pt')
            ->join('catalog_tags', 't', 't.id', 'pt.tag_id')
            ->select(['pt.product_id', 't.slug'])
            ->whereIn('pt.product_id', $ids)
            ->get();
        $tagSlugs = [];
        foreach ($tagRows as $tag) {
            $tagSlugs[(int)$tag['product_id']][] = (string)$tag['slug'];
        }
        foreach ($rows as &$row) {
            $pid = (int)$row['id'];
            $row['image'] = $firstImage[$pid] ?? null;
            $row['tags'] = isset($tagSlugs[$pid]) ? implode(',', $tagSlugs[$pid]) : null;
        }
        unset($row);
        return $rows;
    }
}
