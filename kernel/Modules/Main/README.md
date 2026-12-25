# Модуль Main — ядро CMS (платформа + оркестратор + бэк-офис)

Центральный и единственный неудаляемый модуль системы. Main — это сама CMS: платформа,
реестр модулей, админ-оболочка, настройки, бэкап и раздача загрузок.

Три назначения:

1. **Платформа (`classes/Core/`)** — роутер, HTTP и middleware, PDO/модель, view, сессия и
   аутентификация, CSRF, настройки, кеш, загрузки, HTML-фильтр, почта, реестр модулей
   (`Kernel\Modules\Main\Core\*`). Работает по тому же PSR-4 правилу, что и остальные модули.
2. **Оркестратор** — реестр модулей (`Core\ModuleRegistry`), сборка маршрутов и админ-меню из
   манифестов, страница «Модули» (вкл/выкл, накатка таблиц).
3. **Бэк-офис** — оболочка админки (layout, вход, смена пароля), настройки сайта, бэкап,
   системная раздача загруженных файлов.

Выключить нельзя: на странице «Модули» у Main статус «ядро».

## Что внутри

```
Main/
  module.php                    манифест (admin_menu_groups: CRM, Контент, Настройки)
  routes.php                    маршруты: раздача загрузок + бэк-офис
  classes/
    Core/                       платформа CMS (namespace Kernel\Modules\Main\Core)
      Router.php                маршруты → контроллер/действие, сборка middleware
      ControllerHandler.php     вызов контроллера внутри Cache::renderPage
      MiddlewarePipeline.php    конвейер middleware
      MiddlewareInterface.php   контракт middleware
      RequestHandlerInterface.php контракт обработчика
      Http/Request.php          минимальный запрос конвейера
      Http/Response.php         ответ middleware
      Middleware/AdminAuth.php  редирект неавторизованного админа
      Middleware/CustomerAuth.php редирект неавторизованного покупателя
      Middleware/PostMiddleware.php запрет не-POST мутаций (405)
      Middleware/CsrfMiddleware.php проверка CSRF (в т.ч. JSON-режим для AJAX)
      Database.php              PDO-подключение (singleton)
      Model.php                 микро-ORM: CRUD таблиц
      View.php                  рендер вьюх и layout
      Auth.php                  сессия и идентичность
      Csrf.php                  CSRF-токен
      Settings.php              настройки из main_settings + файловый кеш
      Cache.php                 тегированный кеш memcached + page-cache
      Upload.php                единая проверка и сохранение загрузок
      Html.php                  whitelist-фильтр HTML из WYSIWYG
      Mailer.php                PHPMailer/fallback mail(), шаблоны писем
      LoginThrottle.php         rate limiting форм входа
      ModuleRegistry.php        скан манифестов, активность, меню, install.sql
    Models/
      AdminUser.php             администраторы: проверка логина/пароля, смена пароля
    Services/
      Backup.php                ZIP-бэкап: SQL-дамп всей БД + storage/uploads
    Controllers/
      Uploads.php               раздача /uploads/{dir}/{file} из storage/uploads (path-traversal защита, ETag/304)
      Admin/
        Auth.php                вход/выход/смена пароля
        Settings.php            настройки сайта (контакты, доставка, акцент, SMTP, логотип/favicon)
        Backup.php              выгрузка бэкапа
        Modules.php             реестр модулей: список, вкл/выкл, install.sql
  resources/
    mail-templates/             HTML-шаблоны писем: layout, заказ продавцу/покупателю, сброс пароля
  views/
    layout.php                  оболочка админки (группы меню из манифестов модулей)
    login.php                   форма входа
    password.php                смена пароля
    settings/index.php          настройки
    modules/index.php           реестр модулей
    partials/customer-modal.php общая модалка карточки клиента (фрагмент HTML, без iframe)
  scss/
    admin.scss                  стили админки (сборка → public/assets/css/admin.min.css)
```

Точка загрузки приложения — `kernel/bootstrap.php` (конфиг, autoloader, сессия, логирование).
Она лежит вне модулей, потому что должна зарегистрировать PSR-4 автозагрузку до первого класса.
Отдельного `kernel/Core/` больше нет: платформа — часть Main.

## Таблицы (владелец — Main)

`main_users` (администраторы), `main_settings` (настройки сайта; читает `Core\Settings`).

## Маршруты

Системное: `/uploads/{dir}/{file}`.
Бэк-офис: `/admin/login`, `/admin/login/post`, `/admin/logout`, `/admin/password`,
`/admin/password/save`, `/admin/settings`, `/admin/settings/smtp`, `/admin/settings/crm`,
`/admin/settings/save`, `/admin/settings/test-email`, `/admin/backup`, `/admin/modules`,
`/admin/modules/install`, `/admin/modules/toggle`.

## Как добавляется новый модуль

Модуль — это папка `kernel/Modules/<Name>/` с манифестом `module.php`:

```php
return [
    'name'       => 'News',                 // PascalCase = имя каталога
    'title'      => 'Новости',
    'version'    => '1.0.0',
    'description'=> 'Статьи и новости',
    'requires'   => [],                     // зависимости, напр. ['Catalog']
    'routes'     => require __DIR__ . '/routes.php',
    'admin_menu' => [['title' => 'Новости', 'url' => '/admin/news', 'sort' => 50, 'icon' => '<path .../>']],
    'install'    => __DIR__ . '/install.sql', // опционально: таблицы модуля
];
```

Дальше ничего регистрировать не нужно:

- классы грузятся автозагрузчиком: `Kernel\Modules\News\...` → `kernel/Modules/News/classes/...`;
- маршруты подхватываются из `routes` манифеста;
- пункт меню появляется в сайдбаре из `admin_menu`; чтобы он попал в группу, укажите `group` — ключ из `admin_menu_groups`;
- таблицы модуля (префикс `news_`) накатываются кнопкой «Таблицы» на странице «Модули»
  (или `php scripts/migrate-tables.php` для встроенных переименований).

Витрина модуля может давать свои дефолтные шаблоны в `views/storefront/` — тема имеет приоритет.

## Витрина/раздача загрузок

`Uploads` отдаёт файлы из `storage/uploads/` (вне веб-рута) с защитой от path traversal,
кэш-заголовками и поддержкой 304. Благодаря этому веб-серверу не нужны симлинки и особые
location — достаточно штатной маршрутизации всего в `index.php`.
