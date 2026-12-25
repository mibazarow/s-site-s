<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core;

use Kernel\Modules\Main\Core\Http\Request;
use Kernel\Modules\Main\Core\Http\Response;

/**
 * Адаптер существующих контроллеров: они выводят ответ сами.
 * Page cache остаётся внутри terminus, после middleware.
 */
final class ControllerHandler implements RequestHandlerInterface
{
    public function __construct(
        private string $class,
        private string $method,
        private array $params,
        private string $uri
    ) {
    }

    public function handle(Request $request): Response
    {
        Cache::renderPage($this->uri, function (): void {
            $class = $this->class;
            $method = $this->method;
            (new $class())->$method($this->params);
        });

        return Response::alreadySent();
    }
}
