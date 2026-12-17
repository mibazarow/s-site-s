<?php
declare(strict_types=1);

/**
 * Ядро: конфиг, автозагрузка, сессия, манифесты модулей.
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_THEME', 'default');

if (is_file(APP_ROOT . '/config/config.php')) {
    $config = require APP_ROOT . '/config/config.php';
    define('APP_DEBUG', (bool)($config['debug'] ?? false));
    define('APP_INSTALLED', true);
} else {
    define('APP_DEBUG', true);
    define('APP_INSTALLED', false);
}

// Логирование в /storage/logs/ (вне public) + простая ротация по размеру (SPEC п.4.12)
$logDir = APP_ROOT . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
@ini_set('error_log', $logDir . '/php-error.log');
@ini_set('log_errors', '1');
if (is_file($logDir . '/php-error.log') && filesize($logDir . '/php-error.log') > 5 * 1024 * 1024) {
    @rename($logDir . '/php-error.log', $logDir . '/php-error.log.1');
}

// PSR-4: Modules\<Имя>\... → /modules/<имя>/...; Controllers\... → /controllers/...; иначе /core/<Класс>.php, затем /models/
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'Modules\\')) {
        $parts = explode('\\', $class);
        array_shift($parts);
        $name = strtolower(array_shift($parts));
        $path = APP_ROOT . '/modules/' . $name . '/' . implode('/', $parts) . '.php';
        if (is_file($path)) {
            require $path;
        }
        return;
    }
    if (str_starts_with($class, 'Controllers\\')) {
        $path = APP_ROOT . '/controllers/' . str_replace('\\', '/', substr($class, 12)) . '.php';
        if (is_file($path)) {
            require $path;
        }
        return;
    }
    // PHPMailer (vendored, LGPL): PHPMailer\PHPMailer\X → /vendor/phpmailer/src/X.php
    if (str_starts_with($class, 'PHPMailer\\PHPMailer\\')) {
        $path = APP_ROOT . '/vendor/phpmailer/src/' . str_replace('\\', '/', substr($class, 19)) . '.php';
        if (is_file($path)) {
            require $path;
        }
        return;
    }
    foreach (['core', 'models'] as $dir) {
        $file = APP_ROOT . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require __DIR__ . '/helpers.php';

if (APP_INSTALLED) {
    session_name('SSITE');
    session_start();
}

/**
 * Манифесты модулей: имя → массив из module.php.
 */
function modules(): array
{
    static $manifests = null;
    if ($manifests !== null) {
        return $manifests;
    }
    $manifests = [];
    foreach (glob(APP_ROOT . '/modules/*/module.php') as $file) {
        $name = basename(dirname($file));
        $data = require $file;
        if (is_array($data)) {
            $manifests[$name] = $data;
        }
    }
    return $manifests;
}