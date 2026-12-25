<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core\Middleware;

use Kernel\Modules\Main\Core\Csrf;
use Kernel\Modules\Main\Core\Http\Request;
use Kernel\Modules\Main\Core\Http\Response;
use Kernel\Modules\Main\Core\MiddlewareInterface;
use Kernel\Modules\Main\Core\RequestHandlerInterface;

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
