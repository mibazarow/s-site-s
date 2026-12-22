<?php
declare(strict_types=1);

namespace Kernel\Core\Middleware;

use Kernel\Core\Auth;
use Kernel\Core\Http\Request;
use Kernel\Core\Http\Response;
use Kernel\Core\MiddlewareInterface;
use Kernel\Core\RequestHandlerInterface;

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
