<?php
declare(strict_types=1);

namespace Kernel\Core\Middleware;

use Kernel\Core\Http\Request;
use Kernel\Core\Http\Response;
use Kernel\Core\MiddlewareInterface;
use Kernel\Core\RequestHandlerInterface;

final class PostMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        if ($request->method !== 'POST') {
            return Response::blank(405);
        }
        return $handler->handle($request);
    }
}
