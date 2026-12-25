<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Modules\Main\Storage\Upload;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Content\Models\Media as MediaModel;

/**
 * Админка Content: медиа-библиотека (загрузка, список, удаление).
 * Файлы лежат в storage/uploads/media; URL — /uploads/media/... (отдаёт Main\Uploads).
 */
class Media
{
    private const LIST_LIMIT = 300;

    public function showMedia(array $params = []): void
    {
        $files = MediaModel::findAll('id DESC', self::LIST_LIMIT);
        View::renderWithLayout('media/index', ['files' => $files], 'kernel/Modules/Content/views', 'kernel/Modules/Main/views');
    }

    public function uploadMedia(array $params = []): void
    {
        if (!empty($_FILES['file']['name'])) {
            $saved = Upload::accept($_FILES['file'], Upload::IMAGE_MIMES, Upload::IMAGE_MAX_BYTES, 'media', 'media-');
            if ($saved !== null) {
                MediaModel::insertRow(['path' => $saved['path'], 'mime' => $saved['mime']]);
            }
        }

        header('Location: /admin/media');
        exit;
    }

    public function deleteMedia(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $row = MediaModel::findById($id);
            if ($row) {
                // Удаляем только файлы своей библиотеки: /uploads/media/<имя> → storage/uploads/media/<имя>
                $relative = (string)$row['path'];
                if (preg_match('#^/uploads/media/[A-Za-z0-9._-]+$#', $relative) === 1) {
                    $file = APP_ROOT . '/storage' . $relative;
                    if (is_file($file) && !unlink($file)) {
                        error_log('[Media] не удалось удалить файл: ' . $file);
                    }
                }
                MediaModel::deleteRow($id);
            }
        }

        header('Location: /admin/media');
        exit;
    }
}