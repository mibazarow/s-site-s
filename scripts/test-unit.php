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
$request = new \Kernel\Modules\Main\Core\Http\Request('POST', '/test', []);
$fallback = new class implements \Kernel\Modules\Main\Core\RequestHandlerInterface {
    public function handle(\Kernel\Modules\Main\Core\Http\Request $request): \Kernel\Modules\Main\Core\Http\Response
    {
        return \Kernel\Modules\Main\Core\Http\Response::text('controller');
    }
};
$block = new class implements \Kernel\Modules\Main\Core\MiddlewareInterface {
    public function process(\Kernel\Modules\Main\Core\Http\Request $request, \Kernel\Modules\Main\Core\RequestHandlerInterface $handler): \Kernel\Modules\Main\Core\Http\Response
    {
        return \Kernel\Modules\Main\Core\Http\Response::text('blocked', 403);
    }
};
ob_start();
(new \Kernel\Modules\Main\Core\MiddlewarePipeline([$block], $fallback))->handle($request)->send();
$blockedBody = (string)ob_get_clean();
$blockedStatus = http_response_code();
http_response_code(200);

$postResponse = (new \Kernel\Modules\Main\Core\Middleware\PostMiddleware())
    ->process(new \Kernel\Modules\Main\Core\Http\Request('GET', '/test', []), $fallback);
ob_start();
$postResponse->send();
$postBody = (string)ob_get_clean();
$postStatus = http_response_code();
http_response_code(200);

$_SESSION['csrf'] = str_repeat('a', 64);
$csrfBad = (new \Kernel\Modules\Main\Core\Middleware\CsrfMiddleware())
    ->process(new \Kernel\Modules\Main\Core\Http\Request('POST', '/test', ['csrf' => 'bad']), $fallback);
ob_start();
$csrfBad->send();
$csrfBadBody = (string)ob_get_clean();
$csrfBadStatus = http_response_code();
$csrfOk = (new \Kernel\Modules\Main\Core\Middleware\CsrfMiddleware())
    ->process(new \Kernel\Modules\Main\Core\Http\Request('POST', '/test', ['csrf' => $_SESSION['csrf']]), $fallback);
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

// Типизированные свойства (SPEC решение 27): валидация значений по типу.
$prop = \Kernel\Modules\Catalog\Models\Property::class;
$assert($prop::validateValue('number', '42', []) === true, 'Property: число принимает число');
$assert($prop::validateValue('number', '4.5', []) === true, 'Property: число принимает дробь');
$assert($prop::validateValue('number', 'сорок', []) === false, 'Property: число отвергает текст');
$assert($prop::validateValue('checkbox', 'Хит', ['Хит', 'Новинка']) === true, 'Property: чекбокс принимает значение из списка');
$assert($prop::validateValue('checkbox', 'Самовар', ['Хит', 'Новинка']) === false, 'Property: чекбокс отвергает значение не из списка');
$assert($prop::validateValue('string', '8 см', []) === true, 'Property: строка принимает текст');
$assert($prop::validateValue('string', '   ', []) === false, 'Property: строка отвергает пустое значение');
$assert($prop::validateValue('string', str_repeat('x', 256), []) === false, 'Property: строка отвергает длиннее 255');

// CRM: автосегменты (SPEC решение 28) — чистая классификация по статистике заказов.
$seg = \Kernel\Modules\Crm\Models\Segment::class;
$now = strtotime('2026-12-22 12:00:00');
$fresh = date('Y-m-d H:i:s', $now - 10 * 86400); // 10 дней назад
$old = date('Y-m-d H:i:s', $now - 200 * 86400);  // 200 дней назад
$assert($seg::classify(0, 0.0, null, null, 90, 30000, $now) === 'none', 'Segment: без заказов — none');
$assert($seg::classify(1, 5000.0, $fresh, $fresh, 90, 30000, $now) === 'new', 'Segment: свежий первый заказ — new');
$assert($seg::classify(1, 5000.0, $old, $old, 90, 30000, $now) === 'one_time', 'Segment: один старый заказ — one_time');
$assert($seg::classify(3, 10000.0, $fresh, $fresh, 90, 30000, $now) === 'regular', 'Segment: свежие повторные — regular');
$assert($seg::classify(3, 10000.0, $old, $old, 90, 30000, $now) === 'dormant', 'Segment: давно не заказывал — dormant');
$assert($seg::classify(2, 5000.0, $old, $fresh, 90, 30000, $now) === 'regular', 'Segment: первый старый, последний свежий — regular');
$assert($seg::classify(2, 5000.0, $fresh, $old, 90, 30000, $now) === 'dormant', 'Segment: два заказа, последний старый — dormant');
$assert($seg::classify(1, 50000.0, $fresh, $fresh, 90, 30000, $now) === 'vip', 'Segment: LTV выше порога — vip');
$assert($seg::classify(1, 29999.0, $fresh, $fresh, 90, 30000, $now) === 'new', 'Segment: LTV ниже порога — не vip');
$assert(array_keys($seg::BADGES) === array_keys($seg::TITLES), 'Segment: бейдж на каждый сегмент');

// CRM: просрочка задачи.
$task = \Kernel\Modules\Crm\Models\Task::class;
$future = date('Y-m-d H:i:s', time() + 3600);
$past = date('Y-m-d H:i:s', time() - 3600);
$assert($task::isOverdue(['done_at' => null, 'due_at' => $past]) === true, 'Task: срок прошёл — просрочена');
$assert($task::isOverdue(['done_at' => null, 'due_at' => $future]) === false, 'Task: срок впереди — не просрочена');
$assert($task::isOverdue(['done_at' => $past, 'due_at' => $past]) === false, 'Task: выполненная — не просрочена');
$assert($task::isOverdue(['done_at' => null, 'due_at' => null]) === false, 'Task: без срока — не просрочена');

// CRM: токен гостевой корзины (Sales\GuestCart).
$gc = \Kernel\Modules\Sales\Models\GuestCart::class;
$assert($gc::isValidToken(str_repeat('a', 32)) === true, 'GuestCart: валидный 32-hex токен');
$assert($gc::isValidToken(str_repeat('a', 31)) === false, 'GuestCart: короткий токен отвергнут');
$assert($gc::isValidToken(str_repeat('g', 32)) === false, 'GuestCart: не-hex токен отвергнут');
$assert($gc::isValidToken(null) === false, 'GuestCart: null отвергнут');

// Меню админки: группы и порядок разделов (SPEC решения 30–31).
$menu = \Kernel\Modules\Main\Core\ModuleRegistry::getAdminMenu();
$menuByTitle = [];
foreach ($menu as $item) {
    $menuByTitle[$item['title']] = $item;
}
$assert(array_column($menu, 'title') === ['CRM', 'Контент', 'Настройки'], 'Menu: порядок групп');
$assert(array_column($menuByTitle['CRM']['children'] ?? [], 'title') === ['Заказы', 'Клиенты', 'Аналитика', 'Корзины', 'Задачи', 'Персональные данные'], 'Menu: состав CRM');
$assert(array_column($menuByTitle['Контент']['children'] ?? [], 'title') === ['Каталог', 'Страницы', 'Блог', 'Медиа'], 'Menu: состав Контент');
$assert(array_column($menuByTitle['Настройки']['children'] ?? [], 'title') === ['Основные настройки', 'SMTP', 'CRM', 'Модули'], 'Menu: состав Настройки');
$assert(array_column($menuByTitle['Настройки']['children'] ?? [], 'url') === ['/admin/settings', '/admin/settings/smtp', '/admin/settings/crm', '/admin/modules'], 'Menu: адреса настроек');

// Архитектура: единый PSR-4 для модулей и платформы Main\Core.
$assert(class_exists(\Kernel\Modules\Main\Core\Router::class), 'Автозагрузка: Main\\Core\\Router');
$assert(class_exists(\Kernel\Modules\Main\Core\Http\Request::class), 'Автозагрузка: Main\\Core\\Http\\Request');
$assert(!class_exists('Kernel\\Core\\Router'), 'Автозагрузка: старое пространство Kernel\\Core удалено');
$psr4Issues = [];
$modulesRoot = APP_ROOT . '/kernel/Modules';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($modulesRoot, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    $marker = '/classes/';
    $pos = strpos($path, $marker);
    if ($pos === false) {
        continue; // module.php, routes.php, install-скрипты
    }
    $module = explode('/', substr($path, strlen($modulesRoot) + 1))[0];
    $relative = substr($path, $pos + strlen($marker), -4);
    $dir = str_replace('/', '\\', dirname($relative));
    $expected = 'Kernel\\Modules\\' . $module . ($dir !== '.' ? '\\' . $dir : '');
    $source = (string)file_get_contents($path);
    if (!preg_match('/^namespace\s+([^;]+);/m', $source, $m) || $m[1] !== $expected) {
        $psr4Issues[] = $path;
    }
}
$assert($psr4Issues === [], 'PSR-4: namespace всех классов совпадает с путём');

exit($fail);