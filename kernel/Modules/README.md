# Модули (SPEC п.6.3, решения 21, 35 и 36)

Система модульная: платформа, оркестрация и бэк-офис живут в ядре CMS — модуле **Main**,
а прикладная бизнес-логика разбита на доменные модули. Это модульный монолит: один код,
один деплой, чёткие границы и публичные API между модулями.

## Устройство модуля

Модуль — подкаталог `kernel/Modules/<Name>/` (имя в PascalCase, совпадает с сегментом неймспейса):

```
<Name>/
  module.php      манифест: name, title, version, description, requires, routes, admin_menu, install
  routes.php      маршруты (витрина и/или админка)
  classes/        корень всех классов модуля
    Controllers/  (+ Admin/ для страниц админки)
    Models/       таблицы модуля
    Services/     вспомогательная логика
  resources/      опционально: шаблоны писем и другие ресурсы модуля
  views/          шаблоны админки (и опционально storefront/ для витрины)
  scss/           опционально, собирается в public/assets/css
  README.md       как устроен модуль
  install.sql     опционально: таблицы модуля (префикс <name>_), накатка из админки
```

У Main внутри `classes/` дополнительно есть платформенные namespace по назначениям:
`Http/`, `Auth/`, `Security/`, `Text/`, `Mail/`, `Database/`, `View/`, `Caching/`,
`Settings/`, `Storage/`, `Modules/`, `Ui/`. Общего `classes/Core/` нет.

## Автозагрузка (PSR-4, PascalCase)

Единое правило для всех классов, включая платформу Main:

`Kernel\Modules\<Name>\<Путь>` → `kernel/Modules/<Name>/classes/<Путь>.php`.

Примеры:
- `Kernel\Modules\Catalog\Models\Product` → `kernel/Modules/Catalog/classes/Models/Product.php`;
- `Kernel\Modules\Main\Http\Router` → `kernel/Modules/Main/classes/Http/Router.php`;
- `Kernel\Modules\Main\Security\Csrf` → `kernel/Modules/Main/classes/Security/Csrf.php`;
- `Kernel\Modules\Main\Text\HtmlSanitizer` → `kernel/Modules/Main/classes/Text/HtmlSanitizer.php`;
- `Kernel\Modules\Main\Mail\Mailer` → `kernel/Modules/Main/classes/Mail/Mailer.php`.

Регистрировать ничего не нужно. Точка загрузки — `kernel/bootstrap.php`.

## Манифест module.php

```php
return [
    'name'        => 'News',
    'title'       => 'Новости',
    'version'     => '1.0.0',
    'description' => 'Статьи и новости',
    'requires'    => ['Catalog'],          // зависимости (порядок установки таблиц)
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [                     // пункты сайдбара админки
        ['title' => 'Новости', 'url' => '/admin/news', 'sort' => 50, 'icon' => '<path .../>'],
    ],
    'install'     => __DIR__ . '/install.sql', // опционально: таблицы модуля
];
```

`ModuleRegistry` (в `Main\Modules`) сканирует манифесты; `public/index.php` собирает маршруты
активных модулей; меню админки строится из `admin_menu`. Выключить прикладной модуль можно
на странице «Модули» в админке (настройка `module_<Name>_enabled`); Main выключить нельзя.

## Правила между модулями

- Модуль владеет своими таблицами (префикс `<name>_`), моделями, контроллерами, вьюхами и ресурсами.
- Main — ядро CMS, а не равноправный прикладной модуль: он предоставляет платформу всем
  остальным, собирает реестр и оркестрирует сценарии, которым нужны несколько доменов.
- Сквозные сценарии (главная, оформление заказа, админ-заказы, персональные данные) живут
  в `Main\Controllers` и `Main\Services`, а доменные модули не зависят друг от друга по кругу.
- Граф зависимостей классов прикладных модулей направлен вниз и ацикличен:
  `Catalog` — самостоятельный; `Content → Catalog`; `Sales → Catalog`;
  `Customers → Sales`; `Crm → Sales`; `Main → все модули`.
  Поле `requires` в манифестах дополнительно учитывает порядок установки таблиц и FK
  (например, Sales и Customers связаны взаимными FK, поэтому оба указывают друг друга).
- Между прикладными модулями — только через публичные API (модели/сервисы), не через внутренние классы.
- Витринные шаблоны живут в теме `themes/default/`; модуль может дать дефолт в `views/storefront/`
  (тема имеет приоритет — `View::renderView`).
- Шаблоны писем домена лежат в `resources/mail-templates/` модуля-владельца; общий layout — в Main.

## Действующие модули

- **Main/** — ядро CMS: платформа по назначениям, оркестратор модулей, бэк-офис, настройки, заказы,
  персональные данные, бэкап, раздача загрузок.
- **Catalog/** — товары, категории, цены, остатки, фото, свойства, поиск, метки товаров.
- **Sales/** — корзина, заказы и статусы, остатки, повтор заказа, письма о заказах.
- **Customers/** — аккаунты покупателей, вход, сброс пароля, профиль, согласия ПДн.
- **Content/** — страницы, блог, меню, медиа, SEO (sitemap), обложки статей.
- **Crm/** — клиенты 360°, сегменты, заметки, адреса, задачи, аналитика, брошенные корзины.

Подробности — в `README.md` каждого модуля.
