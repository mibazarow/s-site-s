<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core\Http;

/**
 * Минимальный HTTP-запрос для middleware.
 * Контроллеры пока читают суперглобалы — Request нужен только конвейеру.
 */
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $post
    ) {
    }

    public static function fromGlobals(string $path): self
    {
        return new self(
            strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $_POST
        );
    }
}
