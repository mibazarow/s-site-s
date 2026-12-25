# Архитектура и структура проекта

Site-S это модульный монолит на чистом PHP 8.3+ (проверено на 8.5/8.6): один репозиторий, один деплой, без Composer-зависимостей и без фреймворка. Ядро CMS это модуль `Main`, прикладная логика разложена по доменным модулям `Catalog`, `Sales`, `Customers`, `Content`, `Crm`.

## Главный принцип: где что лежит

| Слой | Где живет | За что отвечает |
|---|---|---|
| Точка входа | `public/index.php` | Подключает bootstrap, собирает маршруты активных модулей, запускает роутер |
| Загрузка приложения | `kernel/bootstrap.php` | Константы, конфиг, PSR-4 автозагрузка, сессия, логирование |
| Помощники шаблонов | `kernel/helpers.php` | Только `e()`, `t()`, `money()` |
| Ядро CMS | `kernel/Modules/Main/` | Платформа по назначениям, оркестрация, админка, настройки, заказы в бэкофисе, ПДн, бэкап |
| Доменные модули | `kernel/Modules/<Name>/` | Бизнес-логика предметной области и ее таблицы |
| Тема витрины | `themes/default/` | Шаблоны публичных страниц, partials, SCSS и JS витрины |
| Админ-вьюхи | `kernel/Modules/<Name>/views/` | HTML-шаблоны страниц админки модуля |
| Документация | `docs/user/`, `docs/developer/` | Markdown-главы, читаются сервисом `Main\Services\Docs` |
| Скрипты | `scripts/` | Сборка ассетов, деплой, миграции, импорт, cron, тесты |
| Установщик | `install/` | Схема БД, демо-данные, мастер установки |
| Публичные ассеты | `public/assets/` | Скомпилированные CSS/JS, изображения, vendored-библиотеки, шрифты |
| Секреты и данные | `config/`, `storage/` | Конфиг, загрузки, логи, бэкапы, кеш настроек; вне git |

## Граф модулей

Зависимости классов направлены только вниз. Циклы запрещены и ловятся архитектурным тестом в `scripts/test-unit.php`.

```text
Main
 |- Catalog
 |- Content  --> Catalog
 |- Sales    --> Catalog
 |- Customers --> Sales
 |- Crm      --> Sales
```

| Модуль | Назначение | Таблицы |
|---|---|---|
| Main | Платформа, оркестрация, админка, настройки, заказы в CRM, ПДн, бэкап, загрузки | `main_users`, `main_settings` |
| Catalog | Товары, категории, свойства, фото, теги, поиск, остатки | `catalog_*` |
| Sales | Корзина, заказы, позиции, статусы, гостевые корзины | `sales_*` |
| Customers | Аккаунты покупателей, сброс пароля, согласия ПДн | `customers_*` |
| Content | Страницы, блог, меню, медиа, sitemap, обложки статей | `content_*` |
| Crm | Клиенты 360, теги, заметки, адреса, задачи, сегменты, аналитика | `crm_*` |

Сквозные сценарии, которым нужны несколько модулей, живут в `Main`, чтобы не создавать циклы:

- главная страница: `Main\Controllers\Home` (Catalog + Content);
- оформление заказа: `Main\Controllers\Checkout` (Sales + Customers + уведомления);
- админ-карточка заказа: `Main\Controllers\Admin\Orders` (Sales + Crm);
- персональные данные: `Main\Controllers\Admin\Privacy` и `Main\Services\PrivacyService` (Customers + Sales + Crm).

## Платформа Main по назначениям

Внутри `kernel/Modules/Main/classes/` нет общего `Core`. Классы разложены по namespace:

| Namespace | Папка | Классы и роль |
|---|---|---|
| `Main\Http` | `classes/Http/` | `Request`, `Response`, `Router`, `ControllerHandler`, `MiddlewarePipeline`, интерфейсы и `Middleware/*` |
| `Main\Auth` | `classes/Auth/` | `Auth`: сессия и идентичность админа/покупателя |
| `Main\Security` | `classes/Security/` | `Csrf`, `LoginThrottle`, `RateLimiter`, `Password`, `Secret` |
| `Main\Text` | `classes/Text/` | `HtmlSanitizer` (whitelist HTML), `Slug` (транслитерация), `Markdown` (GFM-рендер документации), `Input` (безопасное чтение строк/чисел) |
| `Main\Mail` | `classes/Mail/` | `Mailer`: PHPMailer/fallback и рендер шаблонов писем |
| `Main\Database` | `classes/Database/` | `Database` (PDO, транзакции, дамп), `Model` (CRUD-база), `Query` (построитель запросов) |
| `Main\View` | `classes/View/` | `View`: рендер вьюх и layout |
| `Main\Caching` | `classes/Caching/` | `Cache`: тегированный memcached и page-cache |
| `Main\Settings` | `classes/Settings/` | `Settings`: `main_settings` + файловый кеш |
| `Main\Storage` | `classes/Storage/` | `Upload`: единая проверка и сохранение файлов |
| `Main\Modules` | `classes/Modules/` | `ModuleRegistry`: манифесты, активность, меню, `install.sql` |
| `Main\Ui` | `classes/Ui/` | `Icon`: inline-SVG иконки админки |

Прямой SQL и PDO разрешены только внутри `Main\Database`. Все модели, контроллеры и сервисы работают через ORM. Это закреплено архитектурным тестом.

## Автозагрузка и константы

В `kernel/bootstrap.php` зарегистрировано одно PSR-4 правило:

```text
Kernel\Modules\<Name>\<Путь>  ->  kernel/Modules/<Name>/classes/<Путь>.php
```

Примеры:

- `Kernel\Modules\Catalog\Models\Product` -> `kernel/Modules/Catalog/classes/Models/Product.php`;
- `Kernel\Modules\Main\Http\Router` -> `kernel/Modules/Main/classes/Http/Router.php`;
- `Kernel\Modules\Crm\Controllers\Admin\Customers` -> `kernel/Modules/Crm/classes/Controllers/Admin/Customers.php`.

Имя каталога модуля и сегмент namespace должны совпадать в PascalCase. Никакой регистрации классов вручную нет.

Bootstrap также задает:

- `APP_ROOT`: абсолютный путь к корню проекта;
- `APP_THEME`: имя активной темы, сейчас `default`;
- `APP_INSTALLED`: есть ли `config/config.php`;
- `APP_DEBUG`: включен ли отладочный режим из конфига.

После этого подключается `kernel/helpers.php`, при установленной системе запускается сессия `SSITE` с флагами `HttpOnly`, `SameSite=Lax` и `Secure` при HTTPS.

## Конфигурация

`config/config.php` генерирует установщик, в git файл не попадает. Формат:

```php
<?php
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'site_s',
        'user' => 'site_s',
        'pass' => 'secret',
    ],
    'debug' => false,
    'cache' => [
        'enabled' => true,
        'host' => '127.0.0.1',
        'port' => 11211,
    ],
];
```

Ключи `db`, `debug` и `cache` читают `Database`, bootstrap и `Cache`. Пароли администраторов в конфиге не хранятся: в `main_users` лежат только хеши. SMTP-настройки живут в `main_settings`, а `smtp_pass` шифруется `Security\Secret` (AES-256-GCM); ключ выводится из данных подключения БД в `config/config.php`, поэтому дамп базы без конфига пароль не раскрывает.

## Путь запроса

```text
public/index.php
  -> kernel/bootstrap.php
  -> ModuleRegistry::getActiveManifests()
  -> Router: собирает routes.php активных модулей
  -> Router::dispatch(REQUEST_URI)
       -> matchRoute(): {slug} в массив параметров
       -> MiddlewarePipeline: admin / customer / post / csrf / csrf_json
       -> ControllerHandler: Cache::renderPage()
            -> Controller::action($params)
                 -> Model / Query / Database
                 -> View::renderView() или View::renderWithLayout()
  -> Response::send() или уже выведенный HTML
```

Если маршрут не найден, роутер отдает 404 через тему. Если контроллер не существует, в `APP_DEBUG` бросается исключение, иначе пишется лог и отдается 500.

## Сборка, тесты и деплой

| Команда | Что делает |
|---|---|
| `php scripts/test-unit.php` | Юнит-тесты, архитектурные проверки, проверки ORM и документации |
| `bash scripts/smoke.sh` | Матрица HTTP-кодов витрины и админки |
| `bash scripts/build-assets.sh` | Компилирует SCSS в `public/assets/css/` и минифицирует JS |
| `bash scripts/deploy.sh` | rsync на сервер, не трогает `config/`, `storage/`, `public/robots.txt` |
| `php scripts/cache-flush.php` | Полный сброс memcached |
| `php scripts/cron/sitemap.php` | Пересборка `sitemap.xml` по cron |

Перед коммитом обязательно: `php -l` по измененным файлам, `php scripts/test-unit.php`, `bash scripts/smoke.sh` при запущенном стенде. Коммиты крупные, по вехам, сообщения на русском.

## Соглашения кода

- Везде `declare(strict_types=1);` и типизированные сигнатуры.
- Базовый стиль PSR-12, без аннотаций и магии, без трейтов и DI-контейнеров.
- Классы и файлы в PascalCase, namespace совпадает с путем; имена таблиц в snake_case с префиксом модуля.
- Комментарии краткие, на русском, объясняют почему, а не очевидное.
- Никаких эмодзи и иероглифов в коде, UI и документации.
- Никаких новых Composer/npm-зависимостей в рантайме. Сторонние библиотеки кладутся вручную с лицензией.
- SQL только через `Model`/`Query`; escape вывода через `e()`; HTML из WYSIWYG через `HtmlSanitizer`.

## Куда добавлять новое

| Задача | Файлы |
|---|---|
| Новая таблица | `install/schema.sql` и `install.sql` модуля, миграция в `scripts/`, раздел 7 `SPEC.md` |
| Новая модель | `kernel/Modules/<Name>/classes/Models/<Model>.php` |
| Новый контроллер витрины | `kernel/Modules/<Name>/classes/Controllers/<Controller>.php`, маршрут в `routes.php` |
| Новый контроллер админки | `kernel/Modules/<Name>/classes/Controllers/Admin/<Controller>.php`, маршрут с `['admin']` |
| Новая страница витрины | Вьюха в `themes/default/<участок>/` и вызов `View::renderView()` из контроллера |
| Новая страница админки | Вьюха в `kernel/Modules/<Name>/views/`, вызов `View::renderWithLayout()` |
| Пункт меню админки | Массив `admin_menu` в `module.php` модуля |
| Новая настройка | Ключ в `main_settings`, чтение через `Settings::getSetting()`, поле в форме настроек |
| Письмо | Сервис модуля + шаблон в `resources/mail-templates/`, общий layout в Main |
| Новая документация | Markdown-файл в `docs/user/` или `docs/developer/`, затем коммит и деплой |
