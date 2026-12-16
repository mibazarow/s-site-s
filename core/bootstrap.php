<?php
/**
 * Ядро CMS: автозагрузка классов из /core.
 */

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';

// Настройки приложения
const APP_ROOT = dirname(__DIR__);
const APP_THEME = 'default';