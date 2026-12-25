<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Http\Middleware;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Http\MiddlewareInterface;
use Kernel\Modules\Main\Http\Request;
use Kernel\Modules\Main\Http\RequestHandlerInterface;
use Kernel\Modules\Main\Http\Response;

final class CustomerAuth implements MiddlewareInterface
{
    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        if (!Auth::isCustomer()) {
            return Response::redirect('/login');
        }
        return $handler->handle($request);
    }
}
