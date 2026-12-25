<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Services\Backup as BackupService;

/**
 * Админка Main: выгрузка ZIP-бэкапа (БД + загрузки).
 */
class Backup
{
    public function downloadBackup(array $params = []): void
    {
        $path = BackupService::createBackup();
        // удаляем временный архив даже при обрыве соединения
        register_shutdown_function(static function () use ($path): void {
            if (is_file($path) && !unlink($path)) {
                error_log('[Backup] не удалось удалить временный архив: ' . $path);
            }
        });

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
    }
}