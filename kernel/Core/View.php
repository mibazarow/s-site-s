<?php
declare(strict_types=1);

namespace Kernel\Core;

use RuntimeException;

/**
 * Рендер PHP-вьюх. Вьюха оборачивается в layout.
 *
 * Вид может жить в теме (витрина) или в модуле (админка); layout задаётся отдельно.
 * Витрина: View::render() — тема + layout темы.
 * Админка: View::renderWithLayout() — вьюха модуля + layout модуля Main.
 * Будущие модули: View::renderStorefront() — сначала тема (переопределение), иначе дефолт модуля.
 */
class View
{
    public static function render(string $view, array $data = [], string $base = 'themes/default', bool $withLayout = true): void
    {
        self::renderWithLayout($view, $data, $base, $base, $withLayout);
    }

    /**
     * Вьюха из $viewBase, оборачивается в layout из $layoutBase.
     */
    public static function renderWithLayout(string $view, array $data, string $viewBase, string $layoutBase, bool $withLayout = true): void
    {
        $content = self::capture($view, $data, $viewBase);
        $layoutFile = APP_ROOT . '/' . $layoutBase . '/layout.php';
        if ($withLayout && is_file($layoutFile)) {
            $data['content'] = $content;
            extract($data, EXTR_SKIP);
            require $layoutFile;
            return;
        }
        echo $content;
    }

    /**
     * Витрина модуля: если шаблон есть в теме — берём тему (переопределение),
     * иначе дефолтный шаблон модуля из views/storefront/.
     */
    public static function renderStorefront(string $view, array $data, string $module): void
    {
        if (is_file(APP_ROOT . '/themes/' . APP_THEME . '/' . $view . '.php')) {
            self::render($view, $data);
            return;
        }
        self::renderWithLayout($view, $data, 'kernel/Modules/' . $module . '/views/storefront', 'themes/default');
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