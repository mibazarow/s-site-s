<?php
declare(strict_types=1);

namespace Kernel\Core;

use Kernel\Core\Http\Request;
use Kernel\Core\Http\Response;

interface RequestHandlerInterface
{
    public function handle(Request $request): Response;
}
