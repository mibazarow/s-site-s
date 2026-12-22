# Структура проекта (S-SITE-S)

Карта файловой части: где что лежит и куда класть новое. Система модульная (модульный монолит,
SPEC п.6.3): бизнес-логика — в доменных модулях, ядро — только платформа. Модули самодостаточны
(свои маршруты, классы, вьюхи, scss, README внутри своей папки).

```
kernel/               ядро и модули CMS (PSR-4, PascalCase)
  bootstrap.php       константы, автозагрузка классов, сессия, логирование
  helpers.php         глобальные хелперы: e, url, t, money, translit, order_status
  Core/               платформа: Router, MiddlewarePipeline, Http, Database, View, Model,
                      Auth, Csrf, Settings, Mailer, Html, ModuleRegistry + mail-templates/,
                      Middleware/ (AdminAuth, CustomerAuth, PostMiddleware, CsrfMiddleware)
  Modules/            доменные модули; у каждого module.php, routes.php, classes/, views/, README.md
    Main/             оркестратор + бэк-офис: реестр модулей, админ-оболочка, настройки,
                      бэкап, раздача загрузок (classes/Controllers/Admin, classes/Services, views/, scss/)
    Catalog/          товары, категории, цены, остатки, фото, поиск
    Sales/            корзина, оформление, заказы, статусы, CRM
    Customers/        аккаунты покупателей, вход, сброс пароля, кабинет
    Content/          страницы, меню, медиа, SEO (sitemap)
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
stream_cover.png      обложка YouTube-роликов: живёт в корне, на сервер не деплоится
lang/                 словари интерфейса (ru.php)
```

Правила размещения:

- новый домен/фича → отдельный модуль `kernel/Modules/<Name>/` (манифест `module.php`, классы в
  `classes/`, маршруты в `routes.php`, админ-вьюхи в `views/`, витринные — в теме или `views/storefront/`);
- новая страница витрины → вьюха в `themes/default/<участок>/`, контроллер в модуле, роут в его `routes.php`;
- новая админ-страница → контроллер `<Name>/classes/Controllers/Admin/`, вьюха в `<Name>/views/`,
  пункт меню — в `admin_menu` манифеста модуля;
- таблицы нового модуля — с префиксом `<name>_`; для сторонних модулей — `install.sql` в папке;
- скомпилированные css/js живут в `public/assets/`, исходники — рядом с владельцем
  (тема: `themes/default/scss|js`, админка: `kernel/Modules/Main/scss`), сборка — `scripts/build-assets.sh`;
- одноразовые операции и автоматизация — в `scripts/`;
- сгенерированное и секреты (`config/config.php`, `storage/`, `public/assets/img/catalog/`) — вне git.