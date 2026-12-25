<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\View;

use RuntimeException;

/**
 * Рендер PHP-вьюх. Вьюха оборачивается в layout.
 *
 * Вид может жить в теме (витрина) или в модуле (админка); layout задаётся отдельно.
 * Витрина: View::renderView() — тема + layout темы.
 * Админка: View::renderWithLayout() — вьюха модуля + layout модуля Main.
 */
class View
{
    public static function renderView(string $view, array $data = [], string $base = 'themes/default', bool $withLayout = true): void
    {
        self::renderWithLayout($view, $data, $base, $base, $withLayout);
    }

    /**
     * Вьюха из $viewBase, оборачивается в layout из $layoutBase.
     */
    public static function renderWithLayout(string $view, array $data, string $viewBase, string $layoutBase, bool $withLayout = true): void
    {
        $content = self::captureView($view, $data, $viewBase);
        $layoutFile = APP_ROOT . '/' . $layoutBase . '/layout.php';
        if ($withLayout && is_file($layoutFile)) {
            $data['content'] = $content;
            extract($data, EXTR_SKIP);
            require $layoutFile;
            return;
        }
        echo $content;
    }

    private static function captureView(string $view, array $data, string $base): string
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