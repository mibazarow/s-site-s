<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Http\Middleware;

use Kernel\Modules\Main\Http\MiddlewareInterface;
use Kernel\Modules\Main\Http\Request;
use Kernel\Modules\Main\Http\RequestHandlerInterface;
use Kernel\Modules\Main\Http\Response;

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
