# Маршруты, middleware и контроллеры

Маршруты каждого модуля лежат в `routes.php` рядом с манифестом. Они собираются в `public/index.php` из активных модулей и передаются в `Main\Http\Router`.

## Формат routes.php

```php
<?php
declare(strict_types=1);

use Kernel\Modules\News\Controllers;

return [
    '/novosti' => [Controllers\News::class, 'showList'],
    '/novosti/{slug}' => [Controllers\News::class, 'showItem'],
    '/admin/news' => [Controllers\Admin\News::class, 'showList', ['admin']],
    '/admin/news/save' => [Controllers\Admin\News::class, 'save', ['admin', 'post', 'csrf']],
];
```

Значение это массив из трех элементов:

1. класс контроллера, полное имя через `use`;
2. метод контроллера;
3. необязательный массив middleware в порядке выполнения.

Параметры в фигурных скобках (`{slug}`, `{id}`) матчатся как один сегмент без `/` и передаются в метод контроллера ассоциативным массивом:

```php
public function showItem(array $params): void
{
    $slug = (string)$params['slug'];
    // ...
}
```

Если параметр не нужен, метод всё равно принимает `array $params = []`.

## Middleware

Доступные имена в третьем элементе маршрута:

| Имя | Класс | Что делает |
|---|---|---|
| `admin` | `Main\Http\Middleware\AdminAuth` | Если админ не авторизован, возвращает 302 на `/admin/login` |
| `customer` | `Main\Http\Middleware\CustomerAuth` | Если покупатель не авторизован, возвращает 302 на `/login` |
| `post` | `Main\Http\Middleware\PostMiddleware` | Если метод не POST, возвращает пустой 405 |
| `csrf` | `Main\Http\Middleware\CsrfMiddleware` | Проверяет `csrf` в POST, при ошибке отдает 403 текстом `Неверный CSRF-токен` |
| `csrf_json` | `Main\Http\Middleware\CsrfMiddleware(true)` | То же, но при ошибке отдает JSON `{"error":"csrf"}` с кодом 403 |

Типичные комбинации:

```php
// Только чтение админки
'/admin/news' => [Controllers\Admin\News::class, 'showList', ['admin']],

// Мутация: только POST, проверка CSRF, затем проверка админа
'/admin/news/save' => [Controllers\Admin\News::class, 'save', ['admin', 'post', 'csrf']],

// AJAX-мутация из витрины с JSON-ответом при ошибке CSRF
'/korzina/add' => [Controllers\Cart::class, 'add', ['post', 'csrf_json']],
```

Порядок middleware важен: он выполняется слева направо. Серверные контроллеры мутаций все равно проверяют права и валидируют входные данные, middleware это внешний барьер, а не замена проверкам.

## Как работает конвейер

`ControllerHandler` это terminus конвейера. Он вызывает метод контроллера внутри `Cache::renderPage($uri, ...)`, поэтому кеширование полных страниц происходит уже после middleware. Это важно:

- админка, POST-запросы, авторизованные пользователи и запросы с cookie гостевой корзины не кешируются;
- middleware, вернувший `Response` (редирект, 403, 405), не доходит до контроллера и не попадает в кеш;
- контроллеры выводят HTML сами через `echo`/`View`, либо возвращают редирект через `header('Location: ...'); exit;`.

`Request` и `Response` нужны для middleware. Внутри контроллеров исторически используются суперглобалы `$_GET`, `$_POST`, `$_FILES`, `$_SERVER`; новый код можно писать так же, чтобы не смешивать стили.

## Пример контроллера витрины

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Catalog\Models\Product;

class Catalog
{
    public function showProduct(array $params): void
    {
        $product = Product::getBySlug((string)$params['slug']);
        if ($product === null) {
            http_response_code(404);
            View::renderView('errors/404');
            return;
        }

        Cache::addTag('product:' . $product['id']);
        Cache::addTag('catalog');

        View::renderView('catalog/detail', [
            'product' => $product,
            'images' => Product::getImages((int)$product['id']),
            'meta_title' => $product['meta_title'] ?: $product['name'],
        ]);
    }
}
```

`View::renderView()` ищет вьюху в `themes/default/` и оборачивает ее в `themes/default/layout.php`.

## Пример контроллера админки

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Controllers\Admin;

use Kernel\Modules\Main\View\View;
use Kernel\Modules\Sales\Models\GuestCart;

class Carts
{
    public function showList(array $params = []): void
    {
        $state = (string)($_GET['state'] ?? 'abandoned');
        if (!in_array($state, ['abandoned', 'converted', ''], true)) {
            $state = 'abandoned';
        }

        View::renderWithLayout('carts', [
            'carts' => GuestCart::listAbandoned($state),
            'state' => $state,
            'thresholdHours' => GuestCart::ABANDONED_HOURS,
        ], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
    }
}
```

`View::renderWithLayout($view, $data, $viewBase, $layoutBase)` полезен, когда вьюха лежит в модуле, а оболочка в Main: админ-страницы всегда используют layout `kernel/Modules/Main/views/layout.php`.

## JSON-эндпоинты

JSON-ответы отдают контроллеры напрямую:

```php
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['product' => $product, 'images' => $images], JSON_UNESCAPED_UNICODE);
exit;
```

Или возврат через `Main\Http\Response::json()`, если контроллер переписан на Request/Response. Для GET-эндпоинтов, которые только читают данные из админки, достаточно `['admin']`; CSRF для GET не нужен. Но любые изменения состояния должны идти через POST с `csrf` или `csrf_json`.

## Редиректы и флеш-сообщения

Контроллеры мутаций после сохранения делают редирект:

```php
header('Location: /admin/news');
exit;
```

Параметр `?saved=1` или `?msg=...` используется как простое флеш-сообщение, без сессионных сообщений. Если форма отправляется из модалки через AJAX с заголовком `X-Requested-With: XMLHttpRequest`, контроллер может вернуть `http_response_code(204); exit;`, чтобы фронтенд сам перезагрузил фрагмент.

Проверка `back`-редиректа всегда ограничивается локальным путем:

```php
$back = (string)($_POST['back'] ?? '');
if ($back !== '' && str_starts_with($back, '/admin')) {
    header('Location: ' . $back);
}
```

Не принимайте произвольный URL из формы без такой проверки.

## Правила именования и безопасности

- Маршрут это строка без регулярных выражений: `{param}` превращается в `[^/]+`.
- Более специфичный маршрут ставьте выше общего, если есть пересечения.
- Все POST-маршруты, меняющие данные, получают `['post', 'csrf']` или `['admin', 'post', 'csrf']`.
- Внутри контроллера всегда проверяйте существование сущности и права (например, принадлежность адреса клиенту), middleware не знает бизнес-правил.
- Не выводите пользовательский ввод без `e()`, не собирайте SQL в контроллерах.
- Для новых мутаций не забудьте сбросить кеш нужных тегов через `Cache::invalidateTags()`.
