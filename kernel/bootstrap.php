<?php
declare(strict_types=1);

/**
 * Ядро: конфиг, автозагрузка, сессия, реестр модулей.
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

// Базовые security-заголовки для всех ответов (защита от clickjacking и MIME-sniffing)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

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

// PSR-4, конвенция PascalCase (SPEC п.6.3, решение 19.12):
//   Kernel\Core\X               → kernel/Core/X.php
//   Kernel\Modules\<Module>\<…> → kernel/Modules/<Module>/classes/<…>.php
// Сегмент модуля совпадает с именем каталога (регистр сохраняется), классы модуля — в classes/.
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'Kernel\\Modules\\')) {
        $parts = explode('\\', $class);            // [Kernel, Modules, <Module>, …]
        $file  = APP_ROOT . '/kernel/Modules/' . $parts[2] . '/classes/'
            . implode('/', array_slice($parts, 3)) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
    if (str_starts_with($class, 'Kernel\\')) {
        $file = APP_ROOT . '/kernel/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
    // PHPMailer (vendored, LGPL): PHPMailer\PHPMailer\X → /vendor/phpmailer/src/X.php
    if (str_starts_with($class, 'PHPMailer\\PHPMailer\\')) {
        $file = APP_ROOT . '/vendor/phpmailer/src/' . str_replace('\\', '/', substr($class, 19)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';

if (APP_INSTALLED) {
    session_name('SSITE');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}