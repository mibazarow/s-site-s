<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Статьи журнала (модуль Content): публикации с черновиками, тегами и FULLTEXT.
 * Витрина видит только status='published'; админка — любые.
 */
class Article extends Model
{
    protected static string $table = 'content_articles';

    public const PER_PAGE = 9;

    public static function getBySlug(string $slug): ?array
    {
        return self::firstWhere(['slug' => $slug, 'status' => 'published']);
    }

    public static function getForEdit(int $id): ?array
    {
        return self::find($id);
    }

    /**
     * Опубликованные статьи: фильтр по поддереву категорий и/или тегу,
     * сортировка свежие сверху. LIMIT/OFFSET только из кода, не из ввода.
     *
     * @param int[] $categoryIds
     */
    public static function getList(array $categoryIds, int $tagId, int $limit, int $offset): array
    {
        [$where, $params] = self::filterSql($categoryIds, $tagId);
        $stmt = Database::getConnection()->prepare(
            'SELECT a.* FROM content_articles a WHERE ' . $where
            . ' ORDER BY a.published_at DESC, a.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param int[] $categoryIds
     */
    public static function countList(array $categoryIds, int $tagId): int
    {
        [$where, $params] = self::filterSql($categoryIds, $tagId);
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM content_articles a WHERE ' . $where);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Последние опубликованные (блок журнала на главной).
     */
    public static function getLatest(int $limit): array
    {
        return Database::getConnection()
            ->query("SELECT * FROM content_articles WHERE status = 'published' ORDER BY published_at DESC, id DESC LIMIT " . max(1, $limit))
            ->fetchAll();
    }

    /**
     * Теги статьи.
     */
    public static function getTags(int $articleId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.id, t.name, t.slug FROM content_article_tags t
              JOIN content_article_tag_link l ON l.tag_id = t.id
             WHERE l.article_id = ? ORDER BY t.name'
        );
        $stmt->execute([$articleId]);
        return $stmt->fetchAll();
    }

    /**
     * Slug'и опубликованных статей (для sitemap).
     */
    public static function getPublishedSlugs(): array
    {
        return array_column(
            Database::getConnection()->query("SELECT slug FROM content_articles WHERE status = 'published' ORDER BY published_at DESC")->fetchAll(),
            'slug'
        );
    }

    /**
     * SQL-фильтр списка: только из кода (int), плейсхолдеры для параметров.
     *
     * @param int[] $categoryIds
     * @return array{0: string, 1: array<int, int|string>}
     */
    private static function filterSql(array $categoryIds, int $tagId): array
    {
        $where = ["a.status = 'published'"];
        $params = [];
        if ($categoryIds !== []) {
            $where[] = 'a.category_id IN (' . implode(',', array_fill(0, count($categoryIds), '?')) . ')';
            foreach ($categoryIds as $id) {
                $params[] = (int)$id;
            }
        }
        if ($tagId > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM content_article_tag_link l WHERE l.article_id = a.id AND l.tag_id = ?)';
            $params[] = $tagId;
        }
        return [implode(' AND ', $where), $params];
    }
}