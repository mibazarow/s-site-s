# Структура проекта (S-SITE-S)

Карта файловой части: где что лежит и куда класть новое. Система модульная (модульный монолит,
SPEC п.6.3): платформа и бэк-офис — в ядре CMS (модуль `Main`), прикладная бизнес-логика —
в доменных модулях. Модули самодостаточны (свои маршруты, классы, вьюхи, scss, README внутри папки).

```
kernel/               загрузка приложения и модули CMS (PSR-4, PascalCase)
  bootstrap.php       константы, автозагрузка классов, сессия, логирование
  helpers.php         глобальные хелперы: e, t, money, translit, admin_icon, order_status
  Modules/            модули; у каждого module.php, routes.php, classes/, views/, README.md
    Main/             ядро CMS — платформа + оркестратор + бэк-офис:
      classes/Core/   Router, MiddlewarePipeline, Http, Middleware, Database, View, Model,
                      Auth, Csrf, Settings, Mailer, Html, ModuleRegistry, Cache, Upload, LoginThrottle
      resources/mail-templates/  HTML-шаблоны писем
      classes/        Controllers/ (+ Admin/), Models/, Services/ (настройки, бэкап, раздача загрузок)
      views/, scss/   оболочка админки, настройки, модули, общая модалка клиента
    Catalog/          товары, категории, цены, остатки, фото, поиск
    Sales/            корзина, оформление, заказы, статусы
    Customers/        аккаунты покупателей, вход, сброс пароля, кабинет, персональные данные
    Content/          страницы, блог, меню, медиа, SEO (sitemap)
    Crm/              клиенты 360°, сегменты, теги, заметки, адреса, задачи, аналитика, корзины
themes/default/       тема витрины: вьюхи по подпапкам-участкам + partials/, scss/, js/
  layout.php          сборка: верх + контент + низ (меню и корзина — централизованно)
  home/ catalog/ cart/ account/ content/ errors/ partials/
public/               веб-рут: index.php (единая точка входа), assets/ (css, js, img, vendor)
install/              установщик: index.php, schema.sql, demo-data.sql, nginx.conf.example
scripts/              инструменты: deploy.sh, build-assets.sh, smoke.sh, test-unit.php,
                      import-catalog.php, migrate-tables.php, cron/sitemap.php
storage/              logs/, uploads/, backups/ — вне git
config/               config.php — генерит установщик, вне git
vendor/               сторонние библиотеки без Composer (PHPMailer)
lang/                 словари интерфейса (ru.php)
stream_cover.png      обложка YouTube-роликов: живёт в корне, на сервер не деплоится
```

Правила размещения:

- новый домен/фича → отдельный модуль `kernel/Modules/<Name>/` (манифест `module.php`, классы в
  `classes/`, маршруты в `routes.php`, админ-вьюхи в `views/`, витринные — в теме или `views/storefront/`);
- платформа CMS (`Router`, `Database`, `View`, `Model`, middleware, кеш, почта и т.п.) — только в
  `Main/classes/Core/`; отдельного `kernel/Core/` нет (SPEC решение 35);
- новая страница витрины → вьюха в `themes/default/<участок>/`, контроллер в модуле, роут в его `routes.php`;
- новая админ-страница → контроллер `<Name>/classes/Controllers/Admin/`, вьюха в `<Name>/views/`,
  пункт меню — в `admin_menu` манифеста модуля;
- таблицы нового модуля — с префиксом `<name>_`; для сторонних модулей — `install.sql` в папке;
- скомпилированные css/js живут в `public/assets/`, исходники — рядом с владельцем
  (тема: `themes/default/scss|js`, админка: `kernel/Modules/Main/scss`), сборка — `scripts/build-assets.sh`;
- одноразовые операции и автоматизация — в `scripts/`;
- сгенерированное и секреты (`config/config.php`, `storage/`, `public/assets/img/catalog/`) — вне git.
