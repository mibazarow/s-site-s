# Модуль Main — ядро CMS (платформа + оркестратор + бэк-офис)

Центральный и единственный неудаляемый модуль системы. Main — это сама CMS: платформа,
реестр модулей, оркестрация сквозных сценариев, админ-оболочка, настройки, заказы в бэк-офисе,
персональные данные, бэкап и раздача загрузок.

Платформенные классы разложены по назначениям, без общего `Core`:

- **Http** — запрос/ответ, роутер, конвейер middleware, обработчик контроллера;
- **Auth** — сессия и идентичность (админ/покупатель);
- **Security** — CSRF и rate limiting входа;
- **Text** — whitelist-фильтр HTML и транслитерация slug'ов;
- **Mail** — транспорт писем (PHPMailer/fallback), без доменных текстов;
- **Database** — PDO-подключение и микро-ORM;
- **View** — рендер вьюх и layout;
- **Caching** — тегированный кеш memcached и page-cache;
- **Settings** — настройки сайта из `main_settings`;
- **Storage** — проверка и сохранение загрузок;
- **Modules** — реестр модулей;
- **Ui** — inline-SVG иконки админки.

Сквозные сценарии, которым нужны несколько модулей, живут в `Controllers`/`Services` Main:
главная страница (Catalog + Content), оформление заказа (Sales + Customers + почта),
админ-карточка заказа (Sales + Crm), персональные данные (Customers + Sales + Crm).

Выключить нельзя: на странице «Модули» у Main статус «ядро».

## Что внутри

```
Main/
  module.php                    манифест (admin_menu_groups: CRM, Контент, Настройки)
  routes.php                    маршруты: витрина (главная, оформление), загрузки, бэк-офис
  classes/
    Http/
      Request.php, Response.php
      Router.php                маршруты → контроллер/действие, сборка middleware
      ControllerHandler.php     вызов контроллера внутри Cache::renderPage
      MiddlewarePipeline.php    конвейер middleware
      MiddlewareInterface.php   контракт middleware
      RequestHandlerInterface.php контракт обработчика
      Middleware/
        AdminAuth.php           редирект неавторизованного админа
        CustomerAuth.php        редирект неавторизованного покупателя
        PostMiddleware.php      запрет не-POST мутаций (405)
        CsrfMiddleware.php      проверка CSRF (в т.ч. JSON-режим для AJAX)
    Auth/
      Auth.php                  сессия и идентичность
    Security/
      Csrf.php                  CSRF-токен
      LoginThrottle.php         rate limiting форм входа
    Text/
      HtmlSanitizer.php         whitelist-фильтр HTML из WYSIWYG
      Slug.php                  транслитерация и slug'и
    Mail/
      Mailer.php                PHPMailer/fallback mail(), рендер HTML-шаблонов
    Database/
      Database.php              PDO-подключение (singleton)
      Model.php                 микро-ORM: CRUD таблиц
    View/
      View.php                  рендер вьюх и layout
    Caching/
      Cache.php                 тегированный кеш memcached + page-cache
    Settings/
      Settings.php              настройки из main_settings + файловый кеш
    Storage/
      Upload.php                единая проверка и сохранение загрузок
    Modules/
      ModuleRegistry.php        скан манифестов, активность, меню, install.sql
    Ui/
      Icon.php                  inline-SVG иконки админки
    Controllers/
      Home.php                  главная витрины: композиция Catalog + Content
      Checkout.php              оформление заказа: Sales + Customers + почта
      Uploads.php               раздача /uploads/{dir}/{file} из storage/uploads
      Admin/
        Auth.php                вход/выход/смена пароля
        Settings.php            настройки сайта (контакты, доставка, акцент, SMTP, логотип/favicon)
        Backup.php              выгрузка бэкапа
        Modules.php             реестр модулей: список, вкл/выкл, install.sql
        Orders.php              карточка заказа, статус, правка контактов (Sales + Crm)
        Privacy.php             персональные данные: согласия, обезличивание, удаление
    Models/
      AdminUser.php             администраторы: проверка логина/пароля, смена пароля
    Services/
      Backup.php                ZIP-бэкап: SQL-дамп всей БД + storage/uploads
      PrivacyService.php        транзакционная оркестрация ПДн: Customers + Sales + Crm
  resources/
    mail-templates/
      mail-layout.html          общий HTML-layout писем
  views/
    layout.php                  оболочка админки (группы меню из манифестов модулей)
    login.php                   форма входа
    password.php                смена пароля
    settings/index.php          настройки
    modules/index.php           реестр модулей
    orders/                     полная страница и фрагмент карточки заказа
    privacy.php                 журнал согласий и операции ПДн
    errors/404.php              404 админки
    partials/customer-modal.php общая модалка карточки клиента (фрагмент HTML, без iframe)
  scss/
    admin.scss                  стили админки (сборка → public/assets/css/admin.min.css)
```

Точка загрузки приложения — `kernel/bootstrap.php` (конфиг, autoloader, сессия, логирование).
Она лежит вне модулей, потому что должна зарегистрировать PSR-4 автозагрузку до первого класса.
Отдельного `kernel/Core/` и вложенного `Main/classes/Core/` нет: платформа — часть Main,
разложенная по namespace.

## Таблицы (владелец — Main)

`main_users` (администраторы), `main_settings` (настройки сайта; читает `Settings\Settings`).

## Маршруты

Системное: `/uploads/{dir}/{file}`.
Витрина: `/` (главная), `/oformlenie` (оформление заказа).
Бэк-офис: `/admin/login`, `/admin/login/post`, `/admin/logout`, `/admin/password`,
`/admin/password/save`, `/admin/settings`, `/admin/settings/smtp`, `/admin/settings/crm`,
`/admin/settings/save`, `/admin/settings/test-email`, `/admin/orders/{view,fragment,status,save}`,
`/admin/privacy`, `/admin/privacy/{consent,anonymize,purge}`, `/admin/backup`, `/admin/modules`,
`/admin/modules/install`, `/admin/modules/toggle`.

## Как добавляется новый модуль

Модуль — это папка `kernel/Modules/<Name>/` с манифестом `module.php`:

```php
return [
    'name'       => 'News',                 // PascalCase = имя каталога
    'title'      => 'Новости',
    'version'    => '1.0.0',
    'description'=> 'Статьи и новости',
    'requires'   => [],                     // зависимости (порядок установки таблиц)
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
Если сценарию нужны несколько модулей, оркестрируйте его в `Main`, а не создавайте цикл между доменами.

## Витрина/раздача загрузок

`Uploads` отдаёт файлы из `storage/uploads/` (вне веб-рута) с защитой от path traversal,
кэш-заголовками и поддержкой 304. Благодаря этому веб-серверу не нужны симлинки и особые
location — достаточно штатной маршрутизации всего в `index.php`.
