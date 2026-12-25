<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core\Http;

/**
 * Ответ, который middleware может вернуть без вызова контроллера.
 */
final class Response
{
    public function __construct(
        private int $status = 200,
        private array $headers = [],
        private string $body = '',
        private bool $shouldSend = true
    ) {
    }

    /**
     * Контроллер уже вывел ответ — повторная отправка не нужна.
     */
    public static function alreadySent(): self
    {
        return new self(200, [], '', false);
    }

    public static function redirect(string $location): self
    {
        return new self(302, ['Location' => $location]);
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($status, [], $body);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
            (string)json_encode($data, JSON_UNESCAPED_UNICODE)
        );
    }

    public static function blank(int $status = 200): self
    {
        return new self($status);
    }

    public function send(): void
    {
        if (!$this->shouldSend) {
            return;
        }
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}
