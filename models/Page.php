<?php
/**
 * Модель статичных страниц.
 */

class Page
{
    public static function bySlug(string $slug): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM pages WHERE slug = ? AND is_visible = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }
}