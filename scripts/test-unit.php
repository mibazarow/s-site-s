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
$request = new \Kernel\Modules\Main\Http\Request('POST', '/test', []);
$fallback = new class implements \Kernel\Modules\Main\Http\RequestHandlerInterface {
    public function handle(\Kernel\Modules\Main\Http\Request $request): \Kernel\Modules\Main\Http\Response
    {
        return \Kernel\Modules\Main\Http\Response::text('controller');
    }
};
$block = new class implements \Kernel\Modules\Main\Http\MiddlewareInterface {
    public function process(\Kernel\Modules\Main\Http\Request $request, \Kernel\Modules\Main\Http\RequestHandlerInterface $handler): \Kernel\Modules\Main\Http\Response
    {
        return \Kernel\Modules\Main\Http\Response::text('blocked', 403);
    }
};
ob_start();
(new \Kernel\Modules\Main\Http\MiddlewarePipeline([$block], $fallback))->handle($request)->send();
$blockedBody = (string)ob_get_clean();
$blockedStatus = http_response_code();
http_response_code(200);

$postResponse = (new \Kernel\Modules\Main\Http\Middleware\PostMiddleware())
    ->process(new \Kernel\Modules\Main\Http\Request('GET', '/test', []), $fallback);
ob_start();
$postResponse->send();
$postBody = (string)ob_get_clean();
$postStatus = http_response_code();
http_response_code(200);

$_SESSION['csrf'] = str_repeat('a', 64);
$csrfBad = (new \Kernel\Modules\Main\Http\Middleware\CsrfMiddleware())
    ->process(new \Kernel\Modules\Main\Http\Request('POST', '/test', ['csrf' => 'bad']), $fallback);
ob_start();
$csrfBad->send();
$csrfBadBody = (string)ob_get_clean();
$csrfBadStatus = http_response_code();
$csrfOk = (new \Kernel\Modules\Main\Http\Middleware\CsrfMiddleware())
    ->process(new \Kernel\Modules\Main\Http\Request('POST', '/test', ['csrf' => $_SESSION['csrf']]), $fallback);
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

$orderStatus = \Kernel\Modules\Sales\Support\OrderStatus::class;
$assert($orderStatus::label('new') === 'Новый', 'OrderStatus: new');
$assert($orderStatus::label('cancelled') === 'Отменён', 'OrderStatus: cancelled');
$assert($orderStatus::label('zzz') === 'zzz', 'OrderStatus: fallback к ключу');
$assert(\Kernel\Modules\Sales\Models\Order::STATUSES === $orderStatus::ALL, 'OrderStatus: статусы заказа совпадают с моделью');
$assert($orderStatus::badge('new') === 'text-bg-warning' && $orderStatus::badge('zzz') === 'text-bg-secondary', 'OrderStatus: бейджи статусов');
$slugHelper = \Kernel\Modules\Main\Text\Slug::class;
$assert($slugHelper::make('Ёлка') === 'elka', 'Slug: translit ё -> e');
$assert($slugHelper::normalize(' Test Slug ', 'tovar') === 'test-slug', 'Slug: нормализация готового slug');
$assert($slugHelper::normalize('', 'tovar') === 'tovar', 'Slug: запасное имя при пустом slug');
$assert(str_contains(money(1234.5), '1'), 'money: форматирует');

// Платформа Main: текст, иконки, шаблоны писем.
$clean = \Kernel\Modules\Main\Text\HtmlSanitizer::sanitize('<p>Текст<script>alert(1)</script><a href="javascript:alert(1)">ссылка</a></p>');
$assert(str_contains($clean, 'Текст') && !str_contains($clean, '<script') && !str_contains($clean, 'javascript:'), 'HtmlSanitizer: вырезает script и javascript:');
$external = \Kernel\Modules\Main\Text\HtmlSanitizer::sanitize('<a href="//evil.example" target="_blank">x</a>');
$assert(!str_contains($external, '//evil.example'), 'HtmlSanitizer: protocol-relative URL отклоняется');
$blank = \Kernel\Modules\Main\Text\HtmlSanitizer::sanitize('<a href="https://example.com" target="_blank">x</a>');
$assert(str_contains($blank, 'rel="noopener noreferrer"'), 'HtmlSanitizer: target=_blank получает noopener noreferrer');

// Вспомогательные классы безопасности и ввода.
$password = \Kernel\Modules\Main\Security\Password::class;
$assert($password::validate('123456789') !== null && $password::validate('1234567890') === null, 'Password: минимальная длина 10');
$assert($password::validate(str_repeat('x', 73)) !== null, 'Password: верхний лимит 72 байта');
$hash = $password::hash('correct horse battery');
$assert($password::verify('correct horse battery', $hash) && !$password::verify('wrong', $hash), 'Password: hash/verify');
$secret = \Kernel\Modules\Main\Security\Secret::class;
$rawKey = str_repeat('k', 32);
$enc = $secret::encrypt('smtp-secret', $rawKey);
$assert($secret::isEncrypted($enc) && $secret::decrypt($enc, $rawKey) === 'smtp-secret' && !str_contains($enc, 'smtp-secret'), 'Secret: шифрование и расшифровка');
$assert($secret::decrypt('plain', $rawKey) === 'plain', 'Secret: старое открытое значение читается');
$assert(\Kernel\Modules\Customers\Models\Customer::hashResetToken('abc') === hash('sha256', 'abc'), 'Customer: токен сброса хранится как SHA-256');
$input = \Kernel\Modules\Main\Text\Input::class;
$assert($input::str(['x'], 10) === null && $input::str('  ok  ', 10) === 'ok' && $input::str(str_repeat('x', 11), 10) === null, 'Input: строки, массивы и лимит длины');
$assert($input::int(['x']) === 0 && $input::int('42') === 42, 'Input: безопасное целое');
$orderClass = \Kernel\Modules\Sales\Models\Order::class;
$assert($orderClass::stockDeltaForTransition('new', 'cancelled', 3) === 3, 'Order: отмена возвращает остаток');
$assert($orderClass::stockDeltaForTransition('cancelled', 'new', 3) === -3, 'Order: возврат из отмены резервирует остаток');
$assert($orderClass::stockDeltaForTransition('new', 'shipped', 3) === 0, 'Order: обычная смена статуса не меняет остаток');
$limiter = \Kernel\Modules\Main\Security\RateLimiter::class;
$limiter::clear('test', 'unit');
$assert(!$limiter::isLimited('test', 'unit', 2, 60), 'RateLimiter: изначально не заблокирован');
$limiter::hit('test', 'unit', 60);
$limiter::hit('test', 'unit', 60);
$assert($limiter::isLimited('test', 'unit', 2, 60), 'RateLimiter: лимит срабатывает');
$limiter::clear('test', 'unit');
$assert(str_contains(\Kernel\Modules\Main\Ui\Icon::render('plus'), '<svg'), 'Icon: возвращает inline-SVG');
$mailer = \Kernel\Modules\Main\Mail\Mailer::class;
$mailTpl = $mailer::render(APP_ROOT . '/kernel/Modules/Main/resources/mail-templates/mail-layout.html', ['{title}' => 'T', '{content}' => 'C', '{sitename}' => 'S']);
$assert(str_contains($mailTpl, 'T') && str_contains($mailTpl, 'C'), 'Mailer: подставляет плейсхолдеры шаблона');
$sellerTpl = $mailer::render(APP_ROOT . '/kernel/Modules/Sales/resources/mail-templates/order-seller.html', [
    '{number}' => 'N1', '{customer}' => 'C', '{phone}' => 'P', '{email}' => 'E',
    '{address}' => 'A', '{comment}' => '', '{items}' => 'I', '{total}' => 'T',
]);
$assert(str_contains($sellerTpl, 'N1') && str_contains($sellerTpl, 'I'), 'Mailer: шаблон заказа продавцу из Sales');
$resetTpl = $mailer::render(APP_ROOT . '/kernel/Modules/Customers/resources/mail-templates/password-reset.html', ['{name}' => 'N', '{link}' => 'L']);
$assert(str_contains($resetTpl, 'N') && str_contains($resetTpl, 'L'), 'Mailer: шаблон сброса пароля из Customers');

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
$menu = \Kernel\Modules\Main\Modules\ModuleRegistry::getAdminMenu();
$menuByTitle = [];
foreach ($menu as $item) {
    $menuByTitle[$item['title']] = $item;
}
$assert(array_column($menu, 'title') === ['CRM', 'Контент', 'Настройки'], 'Menu: порядок групп');
$assert(array_column($menuByTitle['CRM']['children'] ?? [], 'title') === ['Заказы', 'Клиенты', 'Аналитика', 'Корзины', 'Задачи', 'Персональные данные'], 'Menu: состав CRM');
$assert(array_column($menuByTitle['Контент']['children'] ?? [], 'title') === ['Каталог', 'Страницы', 'Блог', 'Медиа'], 'Menu: состав Контент');
$assert(array_column($menuByTitle['Настройки']['children'] ?? [], 'title') === ['Основные настройки', 'SMTP', 'CRM', 'Модули'], 'Menu: состав Настройки');
$assert(array_column($menuByTitle['Настройки']['children'] ?? [], 'url') === ['/admin/settings', '/admin/settings/smtp', '/admin/settings/crm', '/admin/modules'], 'Menu: адреса настроек');

// Микро-ORM (Main\Database\Query): генерация SQL, плейсхолдеры и защита от инъекций.
$query = \Kernel\Modules\Main\Database\Query::class;
$listQuery = $query::table('content_articles', 'a')
    ->select(['a.*'])
    ->where('a.status', 'published')
    ->whereInSubquery(
        'a.id',
        $query::table('content_article_tag_link')->select(['article_id'])->where('tag_id', 5)
    )
    ->orderBy('a.published_at', 'DESC')
    ->limit(9)
    ->offset(18);
$assert(
    $listQuery->toSql() === 'SELECT `a`.* FROM `content_articles` `a` WHERE `a`.`status` = ? AND `a`.`id` IN (SELECT `article_id` FROM `content_article_tag_link` WHERE `tag_id` = ?) ORDER BY `a`.`published_at` DESC LIMIT 9 OFFSET 18'
    && $listQuery->bindings() === ['published', 5],
    'ORM: select/where/подзапрос/сортировка/лимит'
);
$aggQuery = $query::table('sales_orders')
    ->selectSumWhere('total', ['status', '<>', 'cancelled'], 'revenue')
    ->selectCount('orders_cnt')
    ->selectCountWhere(['status', '=', 'cancelled'], 'cancelled_cnt')
    ->where('created_at', '>=', '2026-01-01');
$aggSql = $aggQuery->toSql();
$assert(
    str_contains($aggSql, 'COALESCE(SUM(CASE WHEN `status` <> ? THEN `total` END), 0) AS `revenue`')
    && str_contains($aggSql, 'COUNT(*) AS `orders_cnt`')
    && str_contains($aggSql, 'COALESCE(SUM(CASE WHEN `status` = ? THEN 1 ELSE 0 END), 0) AS `cancelled_cnt`')
    && $aggQuery->bindings() === ['cancelled', 'cancelled', '2026-01-01'],
    'ORM: агрегаты с условиями и порядок плейсхолдеров'
);
$special = $query::table('crm_tasks', 't')
    ->select(['t.id'])
    ->whereAny(['t.text'], 'LIKE', '%x%')
    ->whereOlderThan('t.due_at', 24, 'HOUR')
    ->orderByNullsFirst('t.done_at')
    ->orderByNullsLast('t.due_at');
$assert(
    str_contains($special->toSql(), '(`t`.`text` LIKE ?)')
    && str_contains($special->toSql(), '`t`.`due_at` < DATE_SUB(NOW(), INTERVAL 24 HOUR)')
    && str_contains($special->toSql(), '(`t`.`done_at` IS NULL) DESC')
    && $special->bindings() === ['%x%'],
    'ORM: whereAny / whereOlderThan / сортировка NULL'
);
$assert(\Kernel\Modules\Catalog\Models\Product::query()->toSql() === 'SELECT * FROM `catalog_products`', 'ORM: query() использует таблицу модели');
$rejectedOperator = false;
try {
    $query::table('catalog_products')->where('id', 'DROP TABLE', 1);
} catch (InvalidArgumentException) {
    $rejectedOperator = true;
}
$assert($rejectedOperator, 'ORM: недопустимый оператор отклонён');
$assert($query::table('catalog_products')->whereIn('id', [])->toSql() === 'SELECT * FROM `catalog_products` WHERE 1 = 0', 'ORM: пустой whereIn не ломает запрос');

// Встроенная документация: Markdown-рендер и чтение глав из /docs.
$markdown = \Kernel\Modules\Main\Text\Markdown::class;
$parsedMd = $markdown::parse("## Раздел\n\nТекст с **жирным** и `кодом`.\n\n| A | B |\n| --- | --- |\n| 1 | 2 |\n\n![Скрин](/assets/img/docs/user/dashboard.webp \"Подпись\")\n\n<script>alert(1)</script>");
$assert(
    str_contains($parsedMd['html'], '<h2 id="h-1">Раздел</h2>')
    && str_contains($parsedMd['html'], '<strong>жирным</strong>')
    && str_contains($parsedMd['html'], '<code>кодом</code>')
    && str_contains($parsedMd['html'], '<table>')
    && str_contains($parsedMd['html'], '<figcaption>Подпись</figcaption>')
    && !str_contains($parsedMd['html'], '<script>')
    && $parsedMd['headings'] === [['level' => 2, 'title' => 'Раздел', 'id' => 'h-1']],
    'Markdown: заголовки, таблица, figure, экранирование HTML'
);
$assert(!str_contains($markdown::render('[опасная ссылка](javascript:alert(1))'), 'href="javascript:'), 'Markdown: опасные ссылки отклоняются');
$docsService = \Kernel\Modules\Main\Services\Docs::class;
$userChapters = $docsService::chapters('user');
$assert(count($userChapters) >= 8 && $userChapters[0]['slug'] === '01-obzor-paneli', 'Docs: пользовательские главы из Markdown-файлов');
$userChapter = $docsService::chapter('user', '03-klienty-i-crm');
$assert($userChapter !== null && str_contains($userChapter['html'], 'customer-card.webp') && $userChapter['prev'] !== null, 'Docs: глава CRM с картинкой и навигацией');
$assert($docsService::chapter('user', '../user/01-obzor-paneli') === null, 'Docs: защита от обхода пути');
$assert($docsService::chapter('developer') !== null, 'Docs: раздел для разработчиков доступен');
$developerChapters = $docsService::chapters('developer');
$assert(count($developerChapters) === 9 && $developerChapters[0]['slug'] === '01-arhitektura-i-struktura', 'Docs: разработческие главы из Markdown-файлов');
$developerOrm = $docsService::chapter('developer', '03-baza-dannyh-i-orm');
$developerModule = $docsService::chapter('developer', '05-primer-moduli');
$assert(
    $developerOrm !== null && str_contains($developerOrm['html'], '<pre><code') && str_contains($developerOrm['html'], 'Query::table')
    && $developerModule !== null && str_contains($developerModule['html'], 'module.php') && str_contains($developerModule['html'], 'NewsItem'),
    'Docs: примеры ORM и создания модуля для разработчиков'
);

// Архитектура: прямой SQL/PDO только в Main\Database (и установщике до config.php).
$sqlOffenders = [];
$modulesRoot = APP_ROOT . '/kernel/Modules';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($modulesRoot, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    if (str_contains($path, '/Main/classes/Database/')) {
        continue;
    }
    $source = (string)file_get_contents($path);
    if (preg_match('/Database::getConnection|->(?:query|prepare|exec)\s*\(|\bPDO\b/', $source) === 1) {
        $sqlOffenders[] = substr($path, strlen(APP_ROOT) + 1);
    }
}
$assert($sqlOffenders === [], 'Архитектура: прямой SQL только в Main\\Database');

// Архитектура: единый PSR-4 и namespace по назначениям.
$assert(class_exists(\Kernel\Modules\Main\Http\Router::class), 'Автозагрузка: Main\\Http\\Router');
$assert(class_exists(\Kernel\Modules\Main\Security\Csrf::class), 'Автозагрузка: Main\\Security\\Csrf');
$assert(class_exists(\Kernel\Modules\Main\Mail\Mailer::class), 'Автозагрузка: Main\\Mail\\Mailer');
$assert(class_exists(\Kernel\Modules\Main\Text\HtmlSanitizer::class), 'Автозагрузка: Main\\Text\\HtmlSanitizer');
$assert(!class_exists('Kernel\\Core\\Router'), 'Автозагрузка: старое пространство Kernel\\Core удалено');
$assert(!is_dir(APP_ROOT . '/kernel/Modules/Main/classes/Core'), 'Архитектура: папка Main/classes/Core удалена');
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

// Архитектура: прикладные модули зависят только вниз, граф без циклов (Main — ядро/оркестратор).
$edges = [];
foreach (glob($modulesRoot . '/*', GLOB_ONLYDIR) as $moduleDir) {
    $module = basename($moduleDir);
    if ($module === 'Main') {
        continue;
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($moduleDir, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        preg_match_all('/Kernel\\\\Modules\\\\([A-Za-z]+)\\\\/', (string)file_get_contents($file->getPathname()), $matches);
        foreach (array_unique($matches[1]) as $target) {
            if ($target !== $module && $target !== 'Main') {
                $edges[$module . '->' . $target] = true;
            }
        }
    }
}
$foundEdges = array_keys($edges);
sort($foundEdges);
$expectedEdges = ['Content->Catalog', 'Crm->Sales', 'Customers->Sales', 'Sales->Catalog'];
$assert($foundEdges === $expectedEdges, 'Архитектура: граф зависимостей модулей ацикличен и направлен вниз');

exit($fail);