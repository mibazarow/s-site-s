<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers;

use Kernel\Modules\Main\Storage\Upload;

/**
 * Раздача загруженных файлов (медиа-библиотека, фото товаров, логотип/favicon).
 *
 * Файлы лежат вне веб-рута в storage/uploads/<подкаталог>/, а в БД хранится URL
 * вида /uploads/<подкаталог>/<файл>. Main отдаёт файл сам, поэтому веб-сервер
 * (nginx/Apache) не требует особых настроек: достаточно штатной маршрутизации
 * всего в index.php. Никаких симлинков и тонких конфигов не нужно.
 */
class Uploads
{
    private const CACHE_MAX_AGE = 604800; // 7 дней

    public function showFile(array $params): void
    {
        $root = realpath(APP_ROOT . '/storage/uploads');
        if ($root === false) {
            $this->renderNotFound();
            return;
        }

        $file = realpath($root . '/' . $params['dir'] . '/' . $params['file']);
        // Защита от path traversal: резолв-путь обязан лежать строго внутри storage/uploads
        if ($file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
            $this->renderNotFound();
            return;
        }

        $mime = (string)(mime_content_type($file) ?: '');
        if (!isset(Upload::SERVABLE_MIMES[$mime])) {
            $this->renderNotFound();
            return;
        }

        $size = (int)filesize($file);
        $mtime = (int)filemtime($file);
        $etag = '"' . md5($file . '|' . $mtime . '|' . $size) . '"';

        header('Cache-Control: public, max-age=' . self::CACHE_MAX_AGE);
        header('X-Content-Type-Options: nosniff');
        header('Content-Security-Policy: default-src \'none\'; sandbox');
        header('ETag: ' . $etag);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');

        // Условный запрос: файл не менялся — отвечаем 304 без тела
        $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
        $ifModifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '';
        $fresh = $ifNoneMatch === $etag
            || ($ifModifiedSince !== '' && strtotime($ifModifiedSince) >= $mtime);
        if ($fresh) {
            http_response_code(304);
            return;
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        readfile($file);
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
    }
}