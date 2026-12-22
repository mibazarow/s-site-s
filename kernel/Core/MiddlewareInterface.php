<?php
declare(strict_types=1);

namespace Kernel\Core;

use Kernel\Core\Http\Request;
use Kernel\Core\Http\Response;

interface MiddlewareInterface
{
    public function process(Request $request, RequestHandlerInterface $handler): Response;
}
