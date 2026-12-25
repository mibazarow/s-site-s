# Модуль Content — Контент

Статичные страницы, журнал статей, автосборка меню, медиа-библиотека и SEO
(генерация sitemap, базовый URL).

## Что внутри

```
Content/
  module.php                    манифест (requires: Catalog)
  routes.php                    маршруты: страницы/статьи/админка контента
  classes/
    Models/
      Page.php                  статичные страницы
      Article.php               статьи журнала
      ArticleCategory.php       дерево категорий статей
      ArticleTag.php            теги статей
      Menu.php                  автосборка меню (корневые категории Catalog + видимые страницы)
      Media.php                 медиа-библиотека
    Services/
      Seo.php                   базовый URL и генерация sitemap.xml
      ArticleCover.php          обложка статьи витрины
    Controllers/
      Page.php                  витрина: страница /stranica/{slug}
      Articles.php              витрина: журнал /stati, статья, категория, тег
      Admin/
        Pages.php               CRUD страниц (список, данные модалки, сохранение)
        Articles.php            CRUD статей и категорий журнала
        Media.php               загрузка/список/удаление медиа
        Seo.php                 форс-регенерация sitemap из админки
  views/
    pages/index.php             шаблон админки: страницы
    articles/index.php          шаблон админки: журнал
    media/index.php             шаблон админки: медиа
```

## Таблицы (владелец — Content)

`content_pages`, `content_articles`, `content_article_categories`, `content_article_tags`,
`content_article_tag_link`, `content_media`.

## Маршруты

Витрина: `/stranica/{slug}`, `/stati`, `/stati/{slug}`, `/stati/kategoriya/{slug}`, `/stati/tag/{slug}`.
Админка: `/admin/pages`, `/admin/pages/{json,save}`, `/admin/articles`, `/admin/articles/{json,save,delete}`,
`/admin/article-cats/{save,delete}`, `/admin/media`, `/admin/media/{upload,delete}`,
`/admin/seo/sitemap`.

## Как работает меню

`Menu::getItems()` собирает пункты из корневых активных категорий (`Catalog\Category::getTopLevel()`)
и видимых страниц. Отдельное управление меню упразднено: категории и страницы попадают в меню
собственными признаками. Меню рендерит layout темы централизованно.

## SEO

`Seo::getBaseUrl()` — из настройки `site_url` (или из заголовка запроса). `Seo::generateSitemap()`
собирает URL главной, категорий, товаров, страниц и статей (через публичный API Catalog) и пишет
`public/sitemap.xml`. Вызывается из админки и из cron `scripts/cron/sitemap.php`.

## Зависимости

- **Catalog** — категории/товары для меню и sitemap (только через публичный API).
- Главная страница витрины собирается в `Main\Controllers\Home` (Catalog + Content).
- Платформа — `Kernel\Modules\Main\Text\HtmlSanitizer`, `Storage\Upload`, `Caching\Cache`, `View`, `Settings`.

## Витрина

Шаблоны в теме: `themes/default/content/page.php`, `themes/default/articles/`.
