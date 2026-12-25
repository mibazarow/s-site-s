<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;

/**
 * Теги статей журнала (модуль Content): плоский список, как метки в WordPress.
 */
class ArticleTag extends Model
{
    protected static string $table = 'content_article_tags';

    public static function getBySlug(string $slug): ?array
    {
        return self::findFirst(['slug' => $slug]);
    }

    public static function getAllTags(): array
    {
        return self::findAll('name');
    }

    /**
     * Slug'и тегов (для sitemap).
     */
    public static function getSlugs(): array
    {
        return array_column(self::getAllTags(), 'slug');
    }

    /**
     * Tag id по имени: переиспользовать существующий или создать (upsert).
     */
    public static function ensureTag(string $name, string $slug): int
    {
        $pdo = Database::getConnection();
        $pdo->prepare('INSERT INTO content_article_tags (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)')
            ->execute([$name, $slug]);
        $stmt = $pdo->prepare('SELECT id FROM content_article_tags WHERE slug = ?');
        $stmt->execute([$slug]);
        return (int)$stmt->fetchColumn();
    }
}