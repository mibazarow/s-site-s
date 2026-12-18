<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;

/**
 * Медиа-библиотека (SPEC п.5): загрузка, список, удаление.
 * Модель-справочник — глобальный \Media (имя класса контроллера совпадает, поэтому без use).
 */
class Media
{
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $files = Database::conn()->query('SELECT * FROM media ORDER BY id DESC LIMIT 300')->fetchAll();
        View::render('media/index', ['files' => $files], 'kernel/Modules/admin/views');
    }

    public function upload(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        if (!empty($_FILES['file']['name']) && (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            if ((int)$_FILES['file']['size'] <= 5 * 1024 * 1024) {
                $mime = (string)mime_content_type((string)$_FILES['file']['tmp_name']);
                if (isset(self::ALLOWED[$mime])) {
                    $dir = APP_ROOT . '/storage/uploads/media';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    $name = 'media-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED[$mime];
                    if (move_uploaded_file((string)$_FILES['file']['tmp_name'], $dir . '/' . $name)) {
                        Database::conn()->prepare('INSERT INTO media (path, mime) VALUES (?, ?)')
                            ->execute(['/uploads/media/' . $name, $mime]);
                    }
                }
            }
        }

        header('Location: /admin/media');
        exit;
    }

    public function delete(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $row = \Kernel\Models\Media::find($id);
            if ($row) {
                $file = APP_ROOT . '/storage' . $row['path']; // /uploads/media/x → storage/uploads/media/x
                if (is_file($file)) {
                    @unlink($file);
                }
                \Kernel\Models\Media::delete($id);
            }
        }

        header('Location: /admin/media');
        exit;
    }
}