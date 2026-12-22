<?php
/**
 * Юнит-проверки хелперов и констант статусов: php scripts/test-unit.php
 */
require __DIR__ . '/../kernel/bootstrap.php';

$fail = 0;
$assert = static function (bool $cond, string $name) use (&$fail): void {
    if ($cond) {
        echo "ok   $name\n";
    } else {
        echo "FAIL $name\n";
        $fail = 1;
    }
};

// Middleware-конвейер: короткое замыкание, POST-ограничение и CSRF.
$request = new \Kernel\Core\Http\Request('POST', '/test', []);
$fallback = new class implements \Kernel\Core\RequestHandlerInterface {
    public function handle(\Kernel\Core\Http\Request $request): \Kernel\Core\Http\Response
    {
        return \Kernel\Core\Http\Response::text('controller');
    }
};
$block = new class implements \Kernel\Core\MiddlewareInterface {
    public function process(\Kernel\Core\Http\Request $request, \Kernel\Core\RequestHandlerInterface $handler): \Kernel\Core\Http\Response
    {
        return \Kernel\Core\Http\Response::text('blocked', 403);
    }
};
ob_start();
(new \Kernel\Core\MiddlewarePipeline([$block], $fallback))->handle($request)->send();
$blockedBody = (string)ob_get_clean();
$blockedStatus = http_response_code();
http_response_code(200);

$postResponse = (new \Kernel\Core\Middleware\PostMiddleware())
    ->process(new \Kernel\Core\Http\Request('GET', '/test', []), $fallback);
ob_start();
$postResponse->send();
$postBody = (string)ob_get_clean();
$postStatus = http_response_code();
http_response_code(200);

$_SESSION['csrf'] = str_repeat('a', 64);
$csrfBad = (new \Kernel\Core\Middleware\CsrfMiddleware())
    ->process(new \Kernel\Core\Http\Request('POST', '/test', ['csrf' => 'bad']), $fallback);
ob_start();
$csrfBad->send();
$csrfBadBody = (string)ob_get_clean();
$csrfBadStatus = http_response_code();
$csrfOk = (new \Kernel\Core\Middleware\CsrfMiddleware())
    ->process(new \Kernel\Core\Http\Request('POST', '/test', ['csrf' => $_SESSION['csrf']]), $fallback);
ob_start();
$csrfOk->send();
$csrfOkBody = (string)ob_get_clean();
$csrfOkStatus = http_response_code();
http_response_code(200);

$assert($blockedBody === 'blocked' && $blockedStatus === 403, 'middleware: short-circuit 403');
$assert($postBody === '' && $postStatus === 405, 'middleware: GET mutation -> 405');
$assert($csrfBadStatus === 403 && $csrfBadBody === 'Неверный CSRF-токен', 'middleware: CSRF отклоняет чужой токен');
$assert($csrfOkStatus === 200 && $csrfOkBody === 'controller', 'middleware: CSRF пропускает верный токен');
unset($_SESSION['csrf']);

$assert(order_status('new') === 'Новый', 'order_status: new');
$assert(order_status('cancelled') === 'Отменён', 'order_status: cancelled');
$assert(order_status('zzz') === 'zzz', 'order_status: fallback к ключу');
$assert(\Kernel\Modules\Sales\Models\Order::STATUSES === \Kernel\Modules\Sales\Controllers\Admin\Orders::STATUSES, 'STATUSES: модель и контроллер совпадают');
$assert(count(\Kernel\Modules\Sales\Controllers\Admin\Orders::BADGES) === count(\Kernel\Modules\Sales\Models\Order::STATUSES), 'BADGES: по бейджу на статус');
$assert(translit('Ёлка') === 'elka', 'translit: ё -> e');
$assert(str_contains(money(1234.5), '1'), 'money: форматирует');

exit($fail);