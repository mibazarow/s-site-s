<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Storage;

/**
 * Загрузка файлов (SPEC п.4.8): единая точка проверки и сохранения загруженного файла
 * для всех админ-форм (товары, статьи, настройки, медиа).
 */
class Upload
{
    /** Разрешённые растровые изображения: MIME => расширение (SVG не принимаем — XSS). */
    public const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public const IMAGE_MAX_BYTES = 5 * 1024 * 1024;

    /** MIME, которые разрешено отдавать через /uploads (только растровые и ico). */
    public const SERVABLE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    /**
     * Проверить и сохранить файл: ошибка загрузки, лимит размера, MIME по whitelist.
     * Имя файла генерируем сами — $FILES['name'] не доверяем.
     *
     * @param array $file элемент $_FILES (поля error/size/tmp_name)
     * @param array<string, string> $allowedMimes MIME => расширение
     * @param string $subdir подкаталог storage/uploads
     * @param string $prefix префикс имени файла
     * @return array{path: string, mime: string}|null null — файл не принят
     */
    public static function accept(array $file, array $allowedMimes, int $maxBytes, string $subdir, string $prefix): ?array
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        if ((int)($file['size'] ?? 0) > $maxBytes) {
            return null;
        }
        $tmpName = (string)($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            return null;
        }
        $mime = (string)mime_content_type($tmpName);
        if (!isset($allowedMimes[$mime])) {
            return null;
        }

        $dir = APP_ROOT . '/storage/uploads/' . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log('[Upload] не удалось создать каталог загрузок: ' . $dir);
            return null;
        }
        $name = $prefix . bin2hex(random_bytes(6)) . '.' . $allowedMimes[$mime];
        if (!move_uploaded_file($tmpName, $dir . '/' . $name)) {
            return null;
        }
        return ['path' => '/uploads/' . $subdir . '/' . $name, 'mime' => $mime];
    }
}
