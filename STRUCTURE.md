# Структура проекта (S-SITE-S)

Карта файловой части: где что лежит и куда класть новое.
Новый код — только в существующие слои; модули самодостаточны (свои роуты,
вьюхи и scss внутри своей папки).

```
kernel/               ядро CMS
  bootstrap.php       константы, автозагрузка классов, сессия, манифесты модулей
  helpers.php         глобальные хелперы: e, url, t, money, translit, order_status
  routes.php          роуты витрины (админка — в своём модуле)
  Core/               Router, Database, View, Auth, Csrf, Settings, Cart,
                      Mailer, Seo, Backup, Html, Model (микро-ORM)
  Models/             модели данных (Category, Product, Order, Cart, Page, Menu...)
  Controllers/        контроллеры витрины (Home, Catalog, Cart, Account, Page)
  Modules/            фича-модули; сейчас одна — admin
    admin/            админка: module.php (манифест), routes.php,
                      Controllers/, views/, scss/
themes/default/       тема витрины: вьюхи страниц, partials/, scss/, js/
public/               веб-рут: index.php (единая точка входа),
                      assets/ (css, js, img, vendor)
install/              установщик: index.php, schema.sql, nginx.conf.example
scripts/              инструменты: deploy.sh, build-assets.sh, smoke.sh,
                      test-unit.php, import-catalog.php, cron/sitemap.php
storage/              logs/, uploads/, backups/ — вне git
config/               config.php — генерит установщик, вне git
vendor/               сторонние библиотеки без Composer (PHPMailer)
stream_cover.png      обложка YouTube-роликов: живёт в корне, на сервер не деплоится
lang/                 словари интерфейса (ru.php)
```

Правила размещения:

- новая страница витрины → вьюха в `themes/default/`, контроллер в `kernel/Controllers/`,
  роут в `kernel/routes.php`;
- новая админ-страница → контроллер и вьюха в `kernel/Modules/admin/`, роут в его `routes.php`;
- скомпилированные css/js живут в `public/assets/`, исходники — рядом с владельцем
  (тема: `themes/default/scss|js`, модуль: `kernel/Modules/admin/scss`), сборка — `scripts/build-assets.sh`;
- одноразовые операции и автоматизация — в `scripts/`;
- сгенерированное и секреты (`config/config.php`, `storage/`, `public/assets/img/catalog/`) — вне git.