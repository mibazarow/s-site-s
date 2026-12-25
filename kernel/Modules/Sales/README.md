# Модуль Sales — Продажи

Всё, что связано с покупкой: корзина, оформление заказа, заказы и их статусы, CRM в админке,
история заказов и повтор в кабинете.

## Что внутри

```
Sales/
  module.php          манифест (requires: Catalog, Customers)
  routes.php          маршруты: витрина + админка (CRM)
  classes/
    Models/
      Cart.php        корзина: гость (сессия) / покупатель (sales_cart_items), миграция при входе
      Order.php       заказы: создание в транзакции, статусы, позиции
    Controllers/
      Cart.php        витрина: корзина, оформление, успех
      AccountOrders.php витрина: история заказов и повтор (/account/orders, /account/reorder)
      Admin/
        Dashboard.php CRM — главная админки: список заказов, фильтр, канбан
        Orders.php    карточка заказа, смена статуса (возврат остатков), правка контактов
  views/
    dashboard.php     шаблон CRM
    orders/view.php   шаблон карточки заказа
    errors/404.php    404 админки
```

## Таблицы (владелец — Sales)

`sales_cart_items`, `sales_orders`, `sales_order_items`.

## Маршруты

Витрина: `/korzina`, `/korzina/{add,update,remove}`, `/oformlenie`,
`/account/orders`, `/account/reorder`.
Админка: `/admin` (CRM), `/admin/orders/{view,status,save}`.

## Как работает заказ

`Order::create()` открывает транзакцию, для каждой позиции блокирует товар
(`Catalog\Product::getForUpdate`), проверяет остаток, считает сумму (+ доставка из настроек),
создаёт заказ и позиции, списывает остаток (`Catalog\Product::changeStock(id, -qty)`).
При отмене заказа статус `cancelled` возвращает остатки (повторный возврат не допускается).
После создания уходит письмо через `Kernel\Modules\Main\Core\Mailer`. Пока почта отложена
(`Mailer::ENABLED = false`, SPEC решение 22) — `send()` сразу возвращает false, заказ просто не получает уведомлений.

## Зависимости

- **Catalog** — товары и оперирование остатками (только через публичный API).
- **Customers** — не требуется напрямую; identities берёт из сессии (`Kernel\Modules\Main\Core\Auth`).
  Миграция гостевой корзины при входе вызывается из модуля Customers.

## Витрина

Шаблоны в теме: `themes/default/cart/` (`index`, `checkout`, `success`) и `themes/default/account/orders.php`.