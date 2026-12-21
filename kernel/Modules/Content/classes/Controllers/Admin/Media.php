<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Upload;
use Kernel\Core\View;
use Kernel\Modules\Content\Models\Media as MediaModel;

/**
 * Админка Content: медиа-библиотека (загрузка, список, удаление).
 * Файлы лежат в storage/uploads/media; URL — /uploads/media/... (отдаёт Main\Uploads).
 */
class Media
{
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    private const LIST_LIMIT = 300;
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    public function showMedia(array $params = []): void
    {
        Auth::requireAdmin();

        $files = MediaModel::findAll('id DESC', self::LIST_LIMIT);
        View::renderWithLayout('media/index', ['files' => $files], 'kernel/Modules/Content/views', 'kernel/Modules/Main/views');
    }

    public function uploadMedia(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        if (!empty($_FILES['file']['name'])) {
            $saved = Upload::accept($_FILES['file'], self::ALLOWED, self::MAX_UPLOAD_BYTES, 'media', 'media-');
            if ($saved !== null) {
                MediaModel::insertRow(['path' => $saved['path'], 'mime' => $saved['mime']]);
            }
        }

        header('Location: /admin/media');
        exit;
    }

    public function deleteMedia(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $row = MediaModel::findById($id);
            if ($row) {
                $file = APP_ROOT . '/storage' . $row['path']; // /uploads/media/x → storage/uploads/media/x
                if (is_file($file)) {
                    @unlink($file);
                }
                MediaModel::deleteRow($id);
            }
        }

        header('Location: /admin/media');
        exit;
    }
}