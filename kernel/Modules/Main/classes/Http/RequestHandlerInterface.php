<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Http;

interface RequestHandlerInterface
{
    public function handle(Request $request): Response;
}
