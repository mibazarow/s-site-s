# Структура проекта (S-SITE-S)

Карта файловой части: где что лежит и куда класть новое. Система модульная (модульный монолит,
SPEC п.6.3): ядро CMS — модуль `Main` (платформа по назначениям, оркестрация, бэк-офис),
прикладная бизнес-логика — в доменных модулях. Модули самодостаточны (свои маршруты, классы,
вьюхи, ресурсы, scss, README внутри папки).

```
kernel/               загрузка приложения и модули CMS (PSR-4, PascalCase)
  bootstrap.php       константы, автозагрузка классов, сессия, логирование
  helpers.php         общие шаблонные хелперы: e, t, money
  Modules/            модули; у каждого module.php, routes.php, classes/, views/, README.md
    Main/             ядро CMS — платформа + оркестратор + бэк-офис:
      classes/Http/   Request, Response, Router, ControllerHandler, MiddlewarePipeline,
                      интерфейсы + Middleware/ (AdminAuth, CustomerAuth, PostMiddleware, CsrfMiddleware)
      classes/Auth/   Auth (сессия, версия сессии, idle-timeout)
      classes/Security/ Csrf, LoginThrottle, RateLimiter, Password, Secret (шифрование настроек)
      classes/Text/   HtmlSanitizer (whitelist HTML), Slug (транслитерация), Markdown (GFM-рендер документации), Input
      classes/Mail/   Mailer (транспорт писем PHPMailer/fallback, рендер шаблонов)
      classes/Database/ Database (PDO/транзакции/дамп), Model (микро-ORM), Query (построитель запросов)
      classes/View/   View
      classes/Caching/ Cache (тегированный memcached + page-cache)
      classes/Settings/ Settings (main_settings + кеш)
      classes/Storage/ Upload
      classes/Modules/ ModuleRegistry
      classes/Ui/     Icon (inline-SVG админки)
      classes/Controllers/ Home, Checkout, Uploads, Admin/ (Auth, Settings, Backup, Modules, Orders, Privacy)
      classes/Models/ AdminUser
      classes/Services/ Backup, PrivacyService, Docs (главы из docs/), Admin/Docs (контроллер)
      resources/mail-templates/mail-layout.html
      views/, scss/   оболочка админки, заказы, персональные данные, общая модалка клиента
    Catalog/          товары, категории, цены, остатки, фото, свойства, поиск, Services/ProductBadges
    Sales/            корзина, заказы и статусы, остатки, повтор, Services/OrderMailer,
                      Support/OrderStatus, resources/mail-templates/order-*.html
    Customers/        аккаунты, вход, сброс пароля, профиль, согласия, Services/PasswordResetMailer,
                      resources/mail-templates/password-reset.html
    Content/          страницы, блог, меню, медиа, SEO (sitemap), Services/ArticleCover
    Crm/              клиенты 360°, сегменты, теги, заметки, адреса, задачи, аналитика, корзины
themes/default/       тема витрины: вьюхи по подпапкам-участкам + partials/, scss/, js/
  layout.php          сборка: верх + контент + низ (меню и корзина — централизованно)
  home/ catalog/ cart/ account/ content/ errors/ partials/
public/               веб-рут: index.php (единая точка входа), assets/ (css, js, img, vendor: Editor42, Bootstrap)
install/              установщик: index.php, schema.sql, demo-data.sql, nginx.conf.example
docs/                 встроенная документация в Markdown: user/ (8 глав для пользователей), developer/ (9 глав для разработчиков)
scripts/              инструменты: deploy.sh, build-assets.sh, make-release.sh, smoke.sh, test-unit.php,
                      import-catalog.php, migrate-tables.php, migrate-security.php, cron/sitemap.php
storage/              logs/, uploads/, backups/ — вне git
config/               config.php — генерит установщик, вне git
vendor/               сторонние библиотеки без Composer (PHPMailer)
lang/                 словари интерфейса (ru.php)
stream_cover.png      обложка YouTube-роликов: живёт в корне, на сервер не деплоится
```

Правила размещения:

- новый домен/фича → отдельный модуль `kernel/Modules/<Name>/` (манифест `module.php`, классы в
  `classes/`, маршруты в `routes.php`, админ-вьюхи в `views/`, витринные — в теме или `views/storefront/`,
  ресурсы — в `resources/`);
- платформа CMS раскладывается по namespace в `Main/classes/<Назначение>/`: HTTP, Auth, Security,
  Text, Mail, Database, View, Caching, Settings, Storage, Modules, Ui; отдельного `Core` нет;
- сквозной сценарий с несколькими модулями (главная, оформление, админ-заказы, персональные данные)
  живёт в `Main/classes/Controllers` или `Main/classes/Services`; доменные модули не зависят по кругу;
- новая страница витрины → вьюха в `themes/default/<участок>/`, контроллер в модуле, роут в его `routes.php`;
- новая админ-страница → контроллер `<Name>/classes/Controllers/Admin/` или Main для сквозных
  разделов, вьюха в `<Name>/views/`, пункт меню — в `admin_menu` манифеста модуля;
- таблицы нового модуля — с префиксом `<name>_`; для сторонних модулей — `install.sql` в папке;
- скомпилированные css/js живут в `public/assets/`, исходники — рядом с владельцем
  (тема: `themes/default/scss|js`, админка: `kernel/Modules/Main/scss`), сборка — `scripts/build-assets.sh`;
- одноразовые операции и автоматизация — в `scripts/`;
- сгенерированное и секреты (`config/config.php`, `storage/`, `public/assets/img/catalog/`) — вне git.
