# Модуль Main — Главный модуль (оркестратор + бэк-офис)

Центральный модуль системы. Два назначения:

1. **Оркестратор** — реестр модулей (`Kernel\Core\ModuleRegistry`), сборка маршрутов и
   админ-меню из манифестов, страница «Модули» (вкл/выкл, накатка таблиц).
2. **Бэк-офис** — оболочка админки (layout, вход, смена пароля), настройки сайта, бэкап,
   системная раздача загруженных файлов.

Выключить нельзя (ядро управления).

## Что внутри

```
Main/
  module.php          манифест (admin_menu_groups: CRM, Контент, Настройки; пункты настроек и Модулей)
  routes.php          маршруты: раздача загрузок + бэк-офис
  classes/
    Models/
      AdminUser.php   администраторы: проверка логина/пароля, смена пароля
    Services/
      Backup.php      ZIP-бэкап: SQL-дамп всей БД + storage/uploads
    Controllers/
      Uploads.php     раздача /uploads/{dir}/{file} из storage/uploads (path-traversal защита, ETag/304)
      Admin/
        Auth.php      вход/выход/смена пароля
        Settings.php  настройки сайта (контакты, доставка, акцент, SMTP, логотип/favicon)
        Backup.php    выгрузка бэкапа
        Modules.php   реестр модулей: список, вкл/выкл, install.sql
  views/
    layout.php        оболочка админки (группы меню из манифестов модулей)
    login.php         форма входа
    password.php      смена пароля
    settings/index.php настройки
    modules/index.php реестр модулей
    partials/customer-modal.php общая модалка карточки клиента (фрагмент HTML, без iframe)
  scss/
    admin.scss        стили админки (сборка → public/assets/css/admin.min.css)
```

## Таблицы (владелец — Main)

`main_users` (администраторы), `main_settings` (настройки сайта; читает `Kernel\Core\Settings`).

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
- маршруты подхватываются из `routes` манифесты;
- пункт меню появляется в сайдбаре из `admin_menu`; чтобы он попал в группу, укажите `group` — ключ из `admin_menu_groups`;
- таблицы модуля (префикс `news_`) накатываются кнопкой «Таблицы» на странице «Модули»
  (или `php scripts/migrate-tables.php` для встроенных переименований).

Витрина модуля может давать свои дефолтные шаблоны в `views/storefront/` — тема имеет приоритет.

## Витрина/раздача загрузок

`Uploads` отдаёт файлы из `storage/uploads/` (вне веб-рута) с защитой от path traversal,
кэш-заголовками и поддержкой 304. Благодаря этому веб-серверу не нужны симлинки и особые
location — достаточно штатной маршрутизации всего в `index.php`.