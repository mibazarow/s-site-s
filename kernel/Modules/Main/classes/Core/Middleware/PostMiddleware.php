<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core\Middleware;

use Kernel\Modules\Main\Core\Http\Request;
use Kernel\Modules\Main\Core\Http\Response;
use Kernel\Modules\Main\Core\MiddlewareInterface;
use Kernel\Modules\Main\Core\RequestHandlerInterface;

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
