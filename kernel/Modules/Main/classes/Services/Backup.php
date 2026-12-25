<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Services;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

use Kernel\Modules\Main\Database\Database;

/**
 * Бэкап (модуль Main): SQL-дамп всей БД своим кодом + ZIP с загрузками (SPEC п.5).
 */
class Backup
{
    /**
     * Собирает ZIP (database.sql + storage/uploads) и возвращает путь к нему.
     */
    public static function createBackup(): string
    {
        $dir = APP_ROOT . '/storage/backups';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Не удалось создать каталог для бэкапов: ' . $dir);
        }
        $name = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.zip';
        $path = $dir . '/' . $name;

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Не удалось создать ZIP-архив');
        }

        $zip->addFromString('database.sql', Database::dumpSql());

        $uploads = APP_ROOT . '/storage/uploads';
        if (is_dir($uploads)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $relative = 'uploads/' . substr($file->getPathname(), strlen($uploads) + 1);
                    $zip->addFile($file->getPathname(), $relative);
                }
            }
        }

        $zip->close();
        if (!chmod($path, 0600)) {
            error_log('[Backup] не удалось ограничить права на архив: ' . $path);
        }
        return $path;
    }
}
