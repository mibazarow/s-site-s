# Модуль Crm — CRM клиентского магазина

Клиенты «360°» поверх заказов и аккаунтов (ТЗ: `crm.md` в корне, SPEC решение 28):
карточки клиентов, сегменты, теги, заметки, адресная книга, задачи, аналитика, брошенные корзины.

## Что внутри

```
Crm/
  module.php          манифест (name, routes, admin_menu: Клиенты, Аналитика, Корзины, Задачи)
  routes.php          маршруты админки
  classes/
    Models/
      Customer.php    список с метриками (LTV, средний чек), карточка, очистка ПДн
      Segment.php     автосегменты (VIP/Разовый/Новый/Уснувший/Постоянный), чистая classify()
      Tag.php         ручные теги: справочник + привязка, создание на лету
      Note.php        заметки менеджера (лента взаимодействий)
      Address.php     адресная книга клиента
      Task.php        задачи менеджера (срок, выполнение, привязка к клиенту/заказу)
      Analytics.php   агрегаты sales_orders за период (выручка, статусы, отток, повторные)
    Controllers/
      Admin/
        Customers.php список + карточка + адреса/заметки/теги
        Analytics.php /admin/analytics
        Carts.php     /admin/carts
        Tasks.php     /admin/tasks
  views/
    customers.php     список клиентов с фильтрами
    customer.php      карточка «360°» (вкладки: Заказы, Лента, Адреса, Задачи)
    analytics.php     отчёт за период
    carts.php         брошенные/конвертированные корзины
    tasks.php         список задач
```

## Таблицы (владелец — Crm)

`crm_addresses`, `crm_notes`, `crm_tags`, `crm_tag_link`, `crm_tasks`.
Читают чужие данные через публичные API модулей Sales (`Order::getCustomerOrders`,
`GuestCart::listAbandoned`) и Customers; сквозные SQL-выборки по `customers_accounts`/
`sales_orders` — по образцу `Customers\Customer::listWithOrders`.

Гостевые корзины (`sales_guest_carts`, `sales_guest_cart_items`) — домен Sales
(модель `Sales\Models\GuestCart`, решение 28), CRM только показывает список «брошенных».

Метрики (LTV, средний чек, сегменты) вычисляются из заказов и в БД не хранятся.

## Маршруты

Админка: `/admin/customers`, `/admin/customers/view`, `/admin/customers/{address,address-del,note,note-del,tags}`,
`/admin/analytics`, `/admin/carts`, `/admin/tasks`, `/admin/tasks/{add,done,del}`.
Карточка клиента открывается в модалке (`Main/views/partials/customer-modal.php`): запрос
`/admin/customers/view?id=...&fragment=1` отдаёт фрагмент без layout; AJAX-формы получают
`204` (заголовок `X-Requested-With: XMLHttpRequest`) и перезагружают фрагмент с сохранением вкладки.
Витрины нет — модуль только для бэк-офиса.

## Интеграция

- **Sales\Cart**: гостевая корзина живёт в БД через `Sales\GuestCart` (переживает закрытие браузера);
  при оформлении заказа корзина помечается конвертированной; при входе мигрирует в аккаунт.
  Зависимость однонаправленная: Crm → Sales (см. «ацикличность», SPEC п.6.3).
- **Sales\Orders**: карточка заказа показывает заметки клиента и даёт быстрые заметку/задачу.
- **Customers**: обезличивание/удаление клиента чистит CRM-данные (`Customer::deletePersonalData`).
- **Page cache**: обход по cookie гостевой корзины `SSITE_CART` (Kernel\Modules\Main\Core\Cache).
- **Пороги сегментов**: настройки `crm_new_days`, `crm_vip_sum` (админка → Настройки → CRM).
- **Уведомления**: смена статуса заказа → `Mailer::notifyStatusChange` (молчит при Mailer::ENABLED = false, решение 22).

## Зависимости

Sales, Customers, Catalog (только чтение через публичные API). Ядро — `Kernel\Modules\Main\Core`.
