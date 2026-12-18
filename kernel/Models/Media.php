<?php
declare(strict_types=1);

namespace Kernel\Models;

use Kernel\Core\Model;

/**
 * Медиа-библиотека (SPEC п.5): загруженные изображения в storage/uploads/media.
 */

class Media extends Model
{
    protected static string $table = 'media';
}