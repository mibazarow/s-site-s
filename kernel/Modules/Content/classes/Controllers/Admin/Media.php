<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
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

        if (!empty($_FILES['file']['name']) && (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            if ((int)$_FILES['file']['size'] <= self::MAX_UPLOAD_BYTES) {
                $mime = (string)mime_content_type((string)$_FILES['file']['tmp_name']);
                if (isset(self::ALLOWED[$mime])) {
                    $dir = APP_ROOT . '/storage/uploads/media';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    $name = 'media-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED[$mime];
                    if (move_uploaded_file((string)$_FILES['file']['tmp_name'], $dir . '/' . $name)) {
                        MediaModel::insertRow(['path' => '/uploads/media/' . $name, 'mime' => $mime]);
                    }
                }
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