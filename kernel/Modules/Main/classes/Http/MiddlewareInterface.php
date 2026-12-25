<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Http;

interface MiddlewareInterface
{
    public function process(Request $request, RequestHandlerInterface $handler): Response;
}
