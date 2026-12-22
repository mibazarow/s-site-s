<?php
declare(strict_types=1);

namespace Kernel\Core;

use Kernel\Core\Http\Request;
use Kernel\Core\Http\Response;

/**
 * Конвейер middleware в порядке подключения; fallback — контроллер маршрута.
 */
final class MiddlewarePipeline implements RequestHandlerInterface
{
    private int $index = 0;

    public function __construct(
        private array $middleware,
        private RequestHandlerInterface $fallback
    ) {
    }

    public function handle(Request $request): Response
    {
        if (!isset($this->middleware[$this->index])) {
            return $this->fallback->handle($request);
        }

        return $this->middleware[$this->index++]->process($request, $this);
    }
}
