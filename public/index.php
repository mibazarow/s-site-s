<?php
declare(strict_types=1);

/**
 * Единая точка входа: bootstrap → реестр модулей → роутер → контроллер.
 * Роуты собираются из манифестов активных модулей (каталог каждого модуля, файл module.php).
 */

require dirname(__DIR__) . '/kernel/bootstrap.php';

// Базовые security-заголовки (CSP не добавлен — требует проверки с TinyMCE)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-src 'self' blob: data:; object-src 'none'; base-uri 'self'; form-action 'self'");

if (!APP_INSTALLED) {
    http_response_code(503);
    require APP_ROOT . '/themes/' . APP_THEME . '/install.php';
    exit;
}

$router = new \Kernel\Core\Router();
foreach (\Kernel\Core\ModuleRegistry::getActiveManifests() as $manifest) {
    if (!empty($manifest['routes']) && is_array($manifest['routes'])) {
        $router->addRoute($manifest['routes']);
    }
}

// публичные GET-страницы отдаются из tagged-кеша (memcached), см. SPEC решение 24
$uri = $_SERVER['REQUEST_URI'] ?? '/';
\Kernel\Core\Cache::renderPage($uri, static function () use ($router, $uri): void {
    $router->dispatch($uri);
});