# Модуль Customers — Клиенты

Аккаунты покупателей: регистрация, вход, выход, сброс пароля по email, личный кабинет (профиль).

## Что внутри

```
Customers/
  module.php          манифест (requires: Sales)
  routes.php          маршруты витрины
  classes/
    Models/
      Customer.php    покупатели: регистрация, проверка пароля, сброс пароля
    Controllers/
      Account.php     регистрация/вход/выход/сброс/профиль
```

Админ-раздела пока нет (в манифесте `admin_menu` пуст).

## Таблицы (владелец — Customers)

`customers_accounts` — email, хэш пароля, имя, телефон, токен/срок сброса пароля.

## Маршруты

`/register`, `/register/post`, `/login`, `/login/post`, `/logout`, `/account`,
`/forgot`, `/forgot/post`, `/reset`, `/reset/post`.

## Как работает вход

`Customer::verify(email, password)` сверяет пароль; при успехе контроллер поднимает сессию
(`Kernel\Core\Auth::setCustomer`) и переносит гостевую корзину в аккаунт
(`Sales\Models\Cart::migrateGuestToCustomer`) — поэтому модуль зависит от Sales.
Сброс пароля: токен на час, письмо через `Kernel\Core\Mailer`; ответ всегда «письмо отправлено»
(анти-перебор, не раскрываем существование email).

## Зависимости

- **Sales** — миграция гостевой корзины при входе/регистрации/сбросе.
- История заказов и повтор — не здесь, а в модуле Sales (`/account/orders`, `/account/reorder`).

## Витрина

Шаблоны в теме: `themes/default/account/` (`index`, `login`, `register`, `forgot`, `reset`).