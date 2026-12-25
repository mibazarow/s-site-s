<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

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
        return self::findFirst(['slug' => $slug, 'status' => 'published']);
    }

    /**
     * Опубликованные статьи: фильтр по поддереву категорий и/или тегу,
     * сортировка свежие сверху. LIMIT/OFFSET только из кода, не из ввода.
     *
     * @param int[] $categoryIds
     */
    public static function getList(array $categoryIds, int $tagId, int $limit, int $offset): array
    {
        return self::listQuery($categoryIds, $tagId)
            ->select(['a.*'])
            ->orderBy('a.published_at', 'DESC')
            ->orderBy('a.id', 'DESC')
            ->limit(max(1, $limit))
            ->offset(max(0, $offset))
            ->get();
    }

    /**
     * @param int[] $categoryIds
     */
    public static function countList(array $categoryIds, int $tagId): int
    {
        return self::listQuery($categoryIds, $tagId)->count();
    }

    /**
     * Последние опубликованные (блок журнала на главной).
     */
    public static function getLatestArticles(int $limit): array
    {
        return self::query()
            ->where('status', 'published')
            ->orderBy('published_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Теги статьи.
     */
    public static function getTags(int $articleId): array
    {
        return Query::table('content_article_tags', 't')
            ->join('content_article_tag_link', 'l', 'l.tag_id', 't.id')
            ->select(['t.id', 't.name', 't.slug'])
            ->where('l.article_id', $articleId)
            ->orderBy('t.name')
            ->get();
    }

    /**
     * Slug'и опубликованных статей (для sitemap).
     */
    public static function getPublishedSlugs(): array
    {
        return self::query()
            ->where('status', 'published')
            ->orderBy('published_at', 'DESC')
            ->pluck('slug');
    }

    /**
     * Список для админки: все статусы, фильтр по поддереву категорий,
     * с подклеенной строкой тегов (теги собираем одним запросом, без N+1).
     *
     * @param int[] $categoryIds пустой массив — все статьи
     */
    public static function getAdminList(array $categoryIds): array
    {
        $query = self::query('content_articles', 'a');
        if ($categoryIds !== []) {
            $query->whereIn('a.category_id', $categoryIds);
        }
        $articles = $query
            ->select(['a.*'])
            ->orderBy('a.published_at', 'DESC')
            ->orderBy('a.id', 'DESC')
            ->get();

        $tagsLine = [];
        if ($articles !== []) {
            $tagRows = Query::table('content_article_tag_link', 'l')
                ->join('content_article_tags', 't', 't.id', 'l.tag_id')
                ->select(['l.article_id', 't.name'])
                ->orderBy('l.article_id')
                ->orderBy('t.name')
                ->get();
            foreach ($tagRows as $row) {
                $id = (int)$row['article_id'];
                $tagsLine[$id] = isset($tagsLine[$id])
                    ? $tagsLine[$id] . ', ' . $row['name']
                    : (string)$row['name'];
            }
        }
        foreach ($articles as &$article) {
            $article['tags_line'] = $tagsLine[(int)$article['id']] ?? '';
        }
        unset($article);
        return $articles;
    }

    /**
     * Счётчик статей по категориям: [category_id => count].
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
     * Полная замена тегов статьи: удалить старые привязки, поставить новые.
     *
     * @param int[] $tagIds
     */
    public static function attachTags(int $articleId, array $tagIds): void
    {
        Query::table('content_article_tag_link')->where('article_id', $articleId)->delete();
        foreach ($tagIds as $tagId) {
            Query::table('content_article_tag_link')->insertIgnore([
                'article_id' => $articleId,
                'tag_id' => (int)$tagId,
            ]);
        }
    }

    /**
     * Базовый запрос списка с фильтрами по категориям и тегу.
     *
     * @param int[] $categoryIds
     */
    private static function listQuery(array $categoryIds, int $tagId): Query
    {
        $query = self::query('content_articles', 'a')
            ->where('a.status', 'published');
        if ($categoryIds !== []) {
            $query->whereIn('a.category_id', array_map('intval', $categoryIds));
        }
        if ($tagId > 0) {
            $query->whereInSubquery(
                'a.id',
                Query::table('content_article_tag_link')
                    ->select(['article_id'])
                    ->where('tag_id', $tagId)
            );
        }
        return $query;
    }
}
