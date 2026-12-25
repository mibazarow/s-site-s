# Модуль Sales — Продажи

Всё, что связано с покупкой: корзина, заказы и их статусы, списание/возврат остатков,
история заказов и повтор в кабинете, письма о заказах.

## Что внутри

```
Sales/
  module.php                    манифест (requires: Catalog, Customers — FK и таблицы)
  routes.php                    маршруты: корзина, кабинет, список заказов в админке
  classes/
    Models/
      Cart.php                  корзина: гость (БД/cookie) / покупатель (sales_cart_items), миграция
      GuestCart.php             гостевая корзина в БД (cookie SSITE_CART)
      Order.php                 заказы: создание в транзакции, статусы, позиции, обезличивание контактов
      OrderItem.php             позиции заказа
    Services/
      OrderMailer.php           письма «Новый заказ» и «Смена статуса»
    Support/
      OrderStatus.php           статусы, подписи и бейджи — единый источник для Sales и Crm
    Controllers/
      Cart.php                  витрина: добавить/изменить/удалить позицию, показать корзину
      AccountOrders.php         витрина: история заказов и повтор (/account/orders, /account/reorder)
      Admin/
        Dashboard.php           /admin: список заказов, фильтр, канбан
  resources/
    mail-templates/
      order-seller.html, order-buyer.html
  views/
    dashboard.php               шаблон списка заказов
```

Оформление заказа (`/oformlenie`) и админ-карточка заказа (`/admin/orders/*`) оркестрируются
в `Main` (`Main\Controllers\Checkout`, `Main\Controllers\Admin\Orders`), потому что им нужны
Customers (согласие ПДн) и Crm (заметки клиента). Это убирает циклические зависимости.

## Таблицы (владелец — Sales)

`sales_cart_items`, `sales_orders`, `sales_order_items`, `sales_guest_carts`, `sales_guest_cart_items`.

## Маршруты

Витрина: `/korzina`, `/korzina/{add,update,remove}`, `/account/orders`, `/account/reorder`.
Админка: `/admin` (список заказов и канбан).
Оформление `/oformlenie` и `/admin/orders/{view,fragment,status,save}` — в маршрутах Main.

## Как работает заказ

`Order::placeOrder()` открывает транзакцию, для каждой позиции блокирует товар
(`Catalog\Product::getForUpdate`), проверяет остаток, считает сумму (+ доставка из настроек),
создаёт заказ и позиции, списывает остаток (`Catalog\Product::changeStock(id, -qty)`).
При отмене заказа статус `cancelled` возвращает остатки (повторный возврат не допускается).
После создания `OrderMailer` отправляет письма через `Main\Mail\Mailer`. Пока почта отложена
(почта выключена по умолчанию, `mail_enabled = 0`, SPEC решения 22/43) — отправка сразу возвращает false, заказ не получает уведомлений.

## Зависимости

- **Catalog** — товары и оперирование остатками (только через публичный API).
- **Customers** — классовой зависимости нет: согласие ПДн при оформлении пишет Main\Checkout,
  миграцию корзины при входе вызывает Customers. В `requires` модуль указан из-за FK таблиц.
- Платформа — `Kernel\Modules\Main\Auth`, `Database`, `View`, `Caching`, `Settings`, `Mail`.

## Витрина

Шаблоны в теме: `themes/default/cart/` (`index`, `checkout`, `success`) и `themes/default/account/orders.php`.
