<?php
declare(strict_types=1);

namespace Kernel\Core\Middleware;

use Kernel\Core\Csrf;
use Kernel\Core\Http\Request;
use Kernel\Core\Http\Response;
use Kernel\Core\MiddlewareInterface;
use Kernel\Core\RequestHandlerInterface;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private bool $json = false)
    {
    }

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $handler->handle($request);
        }

        $token = $request->post['csrf'] ?? null;
        if (!Csrf::verifyToken(is_string($token) ? $token : null)) {
            return $this->json
                ? Response::json(['error' => 'csrf'], 403)
                : Response::text('Неверный CSRF-токен', 403);
        }
        return $handler->handle($request);
    }
}
