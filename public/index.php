<?php
declare(strict_types=1);

/**
 * Единая точка входа: bootstrap → роутер → контроллер.
 */

require dirname(__DIR__) . '/kernel/bootstrap.php';

if (!APP_INSTALLED) {
    http_response_code(503);
    require APP_ROOT . '/themes/' . APP_THEME . '/install.php';
    exit;
}

$router = new \Kernel\Core\Router();
$router->load(APP_ROOT . '/routes.php');
$router->load(APP_ROOT . '/routes-admin.php');

foreach (modules() as $manifest) {
    if (!empty($manifest['routes']) && is_array($manifest['routes'])) {
        $router->add($manifest['routes']);
    }
}

$router->dispatch($_SERVER['REQUEST_URI'] ?? '/');