<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Modules\Main\Services\Backup as BackupService;

/**
 * Админка Main: выгрузка ZIP-бэкапа (БД + загрузки).
 */
class Backup
{
    public function downloadBackup(array $params = []): void
    {
        Auth::requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit;
        }

        $path = BackupService::createBackup();

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        @unlink($path);
    }
}