# Модуль Catalog — Каталог

Ассортимент интернет-магазина: товары, категории, цены, остатки, фото, свойства, теги и поиск.
Это ядро витрины и управления товаром; остальные модули берут данные каталога через публичный API.

## Что внутри

```
Catalog/
  module.php              манифест (name, routes, admin_menu)
  routes.php              маршруты: категории/товары/поиск + админка каталога
  classes/
    Models/
      Product.php         товары: выборки, фильтры, поиск, публичный API остатков
      Category.php        категории: дерево, slug, хлебные крошки, getTopLevel/getActiveSlugs
      Property.php        справочник свойств: типы string/number/checkbox, валидация значений
    Services/
      ProductBadges.php   метки «Новинка» и «Хит» для карточек товара
    Controllers/
      Catalog.php         витрина: категория, товар, поиск
      Admin/
        Catalog.php       админ-страница /admin/catalog (дерево + товары в модалках)
        Products.php      CRUD товаров, загрузка фото, свойства (props_json)
        Properties.php    создание свойства справочника из карточки (AJAX)
        Categories.php    CRUD категорий
  views/
    catalog.php           шаблон админ-страницы каталога
```

Главная страница витрины композиционно собирается в `Main\Controllers\Home`
(Catalog + Content), чтобы Catalog не зависел от Content.

## Таблицы (владелец — Catalog)

`catalog_categories`, `catalog_products`, `catalog_product_images`, `catalog_properties_dict`,
`catalog_product_properties`, `catalog_tags`, `catalog_product_tags`, `catalog_home_sections`.

## Маршруты

Витрина: `/kategoriya/{slug}`, `/tovar/{slug}`, `/poisk`.
Админка: `/admin/catalog`, `/admin/products/{json,save,delete}`, `/admin/categories/{save,delete}`, `/admin/properties/create`.

## Публичный API (для других модулей)

- `Product::byId/bySlug/byIds` — товар и товары по списку id (использует Sales для корзины/заказа).
- `Product::getForUpdate(id)` — блокировка строки в транзакции; `Product::changeStock(id, delta)` — списание/возврат остатка.
- `Category::getTopLevel()`, `Category::getActiveSlugs()` — для меню и sitemap (использует Content).

## Зависимости

Нет (самостоятельный модуль). Использует только платформу Main (`Kernel\Modules\Main\Database`, `View`, `Cache`, `Storage` и т.д. по назначению).

## Витрина

Шаблоны витрины лежат в теме: `themes/default/home/`, `themes/default/catalog/`
(`category`, `detail`, `search`, `card`). Модуль может дать свои дефолтные шаблоны
в `views/storefront/`, но шаблоны витрины живут в теме (`View::renderView`).
