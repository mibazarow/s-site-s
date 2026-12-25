<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Медиа-библиотека (модуль Content): загруженные изображения в storage/uploads/media.
 */
class Media extends Model
{
    protected static string $table = 'content_media';
}