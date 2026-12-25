<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core\Middleware;

use Kernel\Modules\Main\Core\Auth;
use Kernel\Modules\Main\Core\Http\Request;
use Kernel\Modules\Main\Core\Http\Response;
use Kernel\Modules\Main\Core\MiddlewareInterface;
use Kernel\Modules\Main\Core\RequestHandlerInterface;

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
