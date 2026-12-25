<?php
declare(strict_types=1);

/**
 * Единая точка входа: bootstrap → реестр модулей → роутер → контроллер.
 * Роуты собираются из манифестов активных модулей (каталог каждого модуля, файл module.php).
 */

require dirname(__DIR__) . '/kernel/bootstrap.php';

// Security-заголовки и CSP (Editor42 и витрина проверены с этой политикой)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
header(
    "Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . CSP_NONCE . "'; "
    . "style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; "
    . "frame-src 'self' blob: data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
);
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000');
}

if (!APP_INSTALLED) {
    http_response_code(503);
    require APP_ROOT . '/themes/' . APP_THEME . '/install.php';
    exit;
}

$router = new \Kernel\Modules\Main\Http\Router();
foreach (\Kernel\Modules\Main\Modules\ModuleRegistry::getActiveManifests() as $manifest) {
    if (!empty($manifest['routes']) && is_array($manifest['routes'])) {
        $router->addRoute($manifest['routes']);
    }
}

// Middleware выполняется до контроллера; page cache включается в ControllerHandler.
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$router->dispatch($uri);