<?php
declare(strict_types=1);

namespace Kernel\Core;

use RuntimeException;

/**
 * Роутер: таблица маршрутов → контроллер/действие.
 */

class Router
{
    private array $routes = [];

    public function load(string $file): void
    {
        $this->routes = array_merge($this->routes, require $file);
    }

    public function add(array $routes): void
    {
        $this->routes = array_merge($this->routes, $routes);
    }

    public function dispatch(string $uri): void
    {
        $path = '/' . trim(parse_url($uri, PHP_URL_PATH) ?: '/', '/');

        foreach ($this->routes as $pattern => $target) {
            $params = $this->match($pattern, $path);
            if ($params !== false) {
                [$class, $method] = $target;
                if (!class_exists($class) || !method_exists($class, $method)) {
                    $this->error500("Маршрут $pattern указывает на несуществующий $class::$method");
                    return;
                }
                (new $class())->$method($params);
                return;
            }
        }

        $this->notFound();
    }

    /**
     * Совпадение с параметрами {slug}: '/kategoriya/{slug}' → ['slug' => 'elki'].
     */
    private function match(string $pattern, string $path): array|bool
    {
        $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern);
        if (preg_match('#^' . $regex . '$#', $path, $m)) {
            return array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
        }
        return false;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', [], 'themes/default');
    }

    private function error500(string $message): void
    {
        http_response_code(500);
        if (APP_DEBUG) {
            throw new RuntimeException($message);
        }
        error_log($message);
        View::render('errors/500', [], 'themes/default');
    }
}