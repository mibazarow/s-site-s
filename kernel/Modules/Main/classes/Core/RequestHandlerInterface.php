<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core;

use Kernel\Modules\Main\Core\Http\Request;
use Kernel\Modules\Main\Core\Http\Response;

interface RequestHandlerInterface
{
    public function handle(Request $request): Response;
}
