<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Core\Model;

/**
 * Теги статей журнала (модуль Content): плоский список, как метки в WordPress.
 */
class ArticleTag extends Model
{
    protected static string $table = 'content_article_tags';

    public static function getBySlug(string $slug): ?array
    {
        return self::firstWhere(['slug' => $slug]);
    }

    public static function allOrdered(): array
    {
        return self::all('name');
    }

    /**
     * Slug'и тегов (для sitemap).
     */
    public static function getSlugs(): array
    {
        return array_column(self::allOrdered(), 'slug');
    }
}