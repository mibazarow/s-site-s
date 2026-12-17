<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Auth;

class Backup
{
    public function download(array $params = []): void
    {
        Auth::requireAdmin();

        $path = \Backup::create();

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        @unlink($path);
    }
}