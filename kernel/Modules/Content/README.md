# Модуль Content — Контент

Статичные страницы, автосборка меню, медиа-библиотека и SEO (генерация sitemap, базовый URL).

## Что внутри

```
Content/
  module.php          манифест (requires: Catalog)
  routes.php          маршруты: витрина + админка
  classes/
    Models/
      Page.php        статичные страницы
      Menu.php        автосборка меню (корневые категории Catalog + видимые страницы)
      Media.php       медиа-библиотека (загруженные изображения)
    Services/
      Seo.php         базовый URL и генерация sitemap.xml
    Controllers/
      Page.php        витрина: страница /stranica/{slug}
      Admin/
        Pages.php     CRUD страниц (список, данные модалки, сохранение)
        Media.php     загрузка/список/удаление медиа
        Seo.php       форс-регенерация sitemap из админки
  views/
    pages/index.php   шаблон админки: страницы
    media/index.php   шаблон админки: медиа
```

## Таблицы (владелец — Content)

`content_pages`, `content_media`.

## Маршруты

Витрина: `/stranica/{slug}`.
Админка: `/admin/pages`, `/admin/pages/{json,save}`, `/admin/media`, `/admin/media/{upload,delete}`,
`/admin/seo/sitemap`.

## Как работает меню

`Menu::getItems()` собирает пункты из корневых активных категорий (`Catalog\Category::getTopLevel()`)
и видимых страниц. Отдельное управление меню упразднено: категории и страницы попадают в меню
собственными признаками. Меню рендерит layout темы централизованно.

## SEO

`Seo::getBaseUrl()` — из настройки `site_url` (или из заголовка запроса). `Seo::generateSitemap()`
собирает URL главной, категорий, товаров и страниц (через публичный API Catalog) и пишет
`public/sitemap.xml`. Вызывается из админки и из cron `scripts/cron/sitemap.php`.

## Зависимости

- **Catalog** — категории/товары для меню и sitemap (только через публичный API).

## Витрина

Шаблон страницы в теме: `themes/default/content/page.php`.