# Модуль Catalog — Каталог

Ассортимент интернет-магазина: товары, категории, цены, остатки, фото, свойства, теги и поиск.
Это ядро витрины и управления товаром; остальные модули берут данные каталога через публичный API.

## Что внутри

```
Catalog/
  module.php          манифест (name, routes, admin_menu)
  routes.php          маршруты: витрина + админка
  classes/
    Models/
      Product.php     товары: выборки, фильтры, поиск, публичный API остатков
      Category.php    категории: дерево, slug, хлебные крошки, getTopLevel/getActiveSlugs
      Property.php    справочник свойств: типы string/number/checkbox, валидация значений
    Controllers/
      Home.php        витрина: главная (баннер + секции catalog_home_sections)
      Catalog.php     витрина: категория, товар, поиск
      Admin/
        Catalog.php   админ-страница /admin/catalog (дерево + товары в модалках)
        Products.php  CRUD товаров, загрузка фото, свойства (props_json)
        Properties.php создание свойства справочника из карточки (AJAX)
        Categories.php CRUD категорий
  views/
    catalog.php       шаблон админ-страницы каталога
```

## Таблицы (владелец — Catalog)

`catalog_categories`, `catalog_products`, `catalog_product_images`, `catalog_properties_dict`,
`catalog_product_properties`, `catalog_tags`, `catalog_product_tags`, `catalog_home_sections`.

## Маршруты

Витрина: `/`, `/kategoriya/{slug}`, `/tovar/{slug}`, `/poisk`.
Админка: `/admin/catalog`, `/admin/products/{json,save,delete}`, `/admin/categories/{save,delete}`, `/admin/properties/create`.

## Публичный API (для других модулей)

- `Product::byId/bySlug/byIds` — товар и товары по списку id (использует Sales для корзины/заказа).
- `Product::getForUpdate(id)` — блокировка строки в транзакции; `Product::changeStock(id, delta)` — списание/возврат остатка.
- `Category::getTopLevel()`, `Category::getActiveSlugs()` — для меню и sitemap (использует Content).

## Зависимости

Нет (самостоятельный модуль). Использует только ядро (`Kernel\Modules\Main\Core`).

## Витрина

Шаблоны витрины лежат в теме: `themes/default/home/`, `themes/default/catalog/`
(`category`, `detail`, `search`, `card`). Модуль может дать свои дефолтные шаблоны
вьюхи витрины живут в теме (`View::renderView`).