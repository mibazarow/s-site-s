<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Database;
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
        return self::findAll('sort, id');
    }

    /**
     * Страница для модалки админки: фиксированный набор полей JSON-контракта.
     */
    public static function getForModal(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, title, slug, content_html, sort, is_visible FROM content_pages WHERE id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Slug'и видимых страниц (для sitemap и меню).
     */
    public static function getVisibleSlugs(): array
    {
        return array_column(
            \Kernel\Modules\Main\Database\Database::getConnection()->query('SELECT slug FROM content_pages WHERE is_visible = 1 ORDER BY sort')->fetchAll(),
            'slug'
        );
    }
}