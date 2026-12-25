<?php
declare(strict_types=1);

/**
 * Точка загрузки приложения: конфиг, автозагрузка PSR-4, сессия и логирование.
 * Платформенные классы CMS живут в модуле Main и разложены по назначениям:
 * Http, Auth, Security, Text, Mail, Database, View, Caching, Settings, Storage, Modules, Ui.
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_THEME', 'default');
if (!defined('CSP_NONCE')) {
    define('CSP_NONCE', bin2hex(random_bytes(16)));
}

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
if (!is_dir($logDir) && !mkdir($logDir, 0775, true) && !is_dir($logDir)) {
    error_log('Не удалось создать каталог логов: ' . $logDir);
}
ini_set('error_log', $logDir . '/php-error.log');
ini_set('log_errors', '1');
if (is_file($logDir . '/php-error.log') && filesize($logDir . '/php-error.log') > 5 * 1024 * 1024) {
    if (!rename($logDir . '/php-error.log', $logDir . '/php-error.log.1')) {
        error_log('Не удалось ротировать php-error.log');
    }
}

// Единая PSR-4 автозагрузка: Kernel\Modules\<Module>\<Путь> → kernel/Modules/<Module>/classes/<Путь>.php.
// Платформа Main подчиняется тому же правилу: Kernel\Modules\Main\Http\Router → classes/Http/Router.php.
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
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('SSITE');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}