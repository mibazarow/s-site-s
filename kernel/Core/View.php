<?php
declare(strict_types=1);

namespace Kernel\Core;

use RuntimeException;

/**
 * Рендер PHP-вьюх темы: вьюха оборачивается в layout.
 */

class View
{
    public static function render(string $view, array $data = [], string $base = 'themes/default', bool $withLayout = true): void
    {
        $content = self::capture($view, $data, $base);
        $layoutFile = APP_ROOT . '/' . $base . '/layout.php';
        if ($withLayout && is_file($layoutFile)) {
            $data['content'] = $content;
            extract($data, EXTR_SKIP);
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    private static function capture(string $view, array $data, string $base): string
    {
        $file = APP_ROOT . '/' . $base . '/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Вьюха не найдена: $file");
        }
        ob_start();
        extract($data, EXTR_SKIP);
        require $file;
        return (string)ob_get_clean();
    }
}