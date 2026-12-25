<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Services;

/**
 * Обложка статьи витрины. Файлы лежат вне git (как фото каталога), едут rsync-деплоем;
 * на чистой установке обложки нет — вьюха рисует градиентную заглушку.
 */
final class ArticleCover
{
    private const MAP = [
        'kak-vybrat-elochnuyu-igrushku' => '/assets/img/catalog/3740_0.webp',
        'girlyandy-i-svet' => '/assets/img/catalog/3722_0.webp',
        'kak-naryadit-elku' => '/assets/img/sections/hero-tree.webp',
    ];

    public static function forSlug(string $slug): ?string
    {
        $path = self::MAP[$slug] ?? null;
        return ($path !== null && is_file(APP_ROOT . '/public' . $path)) ? $path : null;
    }
}
