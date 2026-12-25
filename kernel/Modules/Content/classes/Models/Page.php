<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Модель статичных страниц (модуль Content).
 */
class Page extends Model
{
    protected static string $table = 'content_pages';

    public static function getBySlug(string $slug): ?array
    {
        return self::findFirst(['slug' => $slug, 'is_visible' => 1]);
    }

    /**
     * Все страницы (админка), сортировка как в меню.
     */
    public static function getAllPages(): array
    {
        return self::query()->orderBy('sort')->orderBy('id')->get();
    }

    /**
     * Страница для модалки админки: фиксированный набор полей JSON-контракта.
     */
    public static function getForModal(int $id): ?array
    {
        return self::query()
            ->select(['id', 'title', 'slug', 'content_html', 'sort', 'is_visible'])
            ->where('id', $id)
            ->first();
    }

    /**
     * Slug'и видимых страниц (для sitemap и меню).
     */
    public static function getVisibleSlugs(): array
    {
        return self::query()
            ->where('is_visible', 1)
            ->orderBy('sort')
            ->pluck('slug');
    }

    /**
     * Видимые страницы для меню подвала (заголовок и slug), лимит из кода.
     */
    public static function getMenuItems(int $limit): array
    {
        return self::query()
            ->select(['title', 'slug'])
            ->where('is_visible', 1)
            ->orderBy('sort')
            ->limit($limit)
            ->get();
    }
}
