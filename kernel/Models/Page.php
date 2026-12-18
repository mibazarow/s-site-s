<?php
declare(strict_types=1);

namespace Kernel\Models;

use Kernel\Core\Model;

/**
 * Модель статичных страниц.
 */

class Page extends Model
{
    protected static string $table = 'pages';
    public static function bySlug(string $slug): ?array
    {
        return self::firstWhere(['slug' => $slug, 'is_visible' => 1]);
    }
}