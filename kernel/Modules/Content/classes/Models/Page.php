<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Core\Model;

/**
 * Модель статичных страниц (модуль Content).
 */
class Page extends Model
{
    protected static string $table = 'content_pages';

    public static function getBySlug(string $slug): ?array
    {
        return self::firstWhere(['slug' => $slug, 'is_visible' => 1]);
    }

    /**
     * Slug'и видимых страниц (для sitemap и меню).
     */
    public static function getVisibleSlugs(): array
    {
        return array_column(
            \Kernel\Core\Database::getConnection()->query('SELECT slug FROM content_pages WHERE is_visible = 1 ORDER BY sort')->fetchAll(),
            'slug'
        );
    }
}