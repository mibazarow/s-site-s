# Модуль Customers — Клиенты

Аккаунты покупателей: регистрация, вход, выход, сброс пароля по email, личный кабинет (профиль),
согласия на обработку персональных данных.

## Что внутри

```
Customers/
  module.php                    манифест (requires: Sales — FK согласий и миграция корзины)
  routes.php                    маршруты витрины
  classes/
    Models/
      Customer.php              покупатели: регистрация, проверка пароля, сброс, обезличивание аккаунта
      Consent.php               журнал согласий на обработку ПДн
    Services/
      PasswordResetMailer.php   письмо со ссылкой на смену пароля
    Controllers/
      Account.php               регистрация/вход/выход/сброс/профиль
  resources/
    mail-templates/
      password-reset.html
```

Админ-раздел «Персональные данные» (`/admin/privacy`) перенесён в `Main\Controllers\Admin\Privacy`
и `Main\Services\PrivacyService`: он объединяет Customers, Sales и Crm в одной транзакции.

## Таблицы (владелец — Customers)

`customers_accounts` — email, хэш пароля, имя, телефон, токен/срок сброса пароля.
`customers_consents` — журнал фактов согласия (клиент, заказ, тип, IP, UA).

## Маршруты

`/register`, `/register/post`, `/login`, `/login/post`, `/logout`, `/account`,
`/forgot`, `/forgot/post`, `/reset`, `/reset/post`.

## Как работает вход

`Customer::verifyPassword(email, password)` сверяет пароль; при успехе контроллер поднимает сессию
(`Kernel\Modules\Main\Auth\Auth::setCustomer`) и переносит гостевую корзину в аккаунт
(`Sales\Models\Cart::migrateGuestCart`) — поэтому модуль зависит от Sales.
Согласие на обработку ПДн (SPEC решение 23): галка обязательна при регистрации и оформлении заказа,
факты пишутся в `customers_consents` (модель `Consent`).

Сброс пароля: токен на час, письмо через `Customers\Services\PasswordResetMailer` →
`Main\Mail\Mailer`; ответ всегда «письмо отправлено». Пока почта отложена
(почта выключена по умолчанию, `mail_enabled = 0`, SPEC решения 22/43): токены не создаются, вьюха показывает честную заглушку.

## Зависимости

- **Sales** — миграция гостевой корзины при входе/регистрации/сбросе; таблицы связаны FK.
- История заказов и повтор — в модуле Sales (`/account/orders`, `/account/reorder`).
- Платформа — `Kernel\Modules\Main\Auth`, `Security\LoginThrottle`, `View`, `Mail`, `Settings`.

## Витрина

Шаблоны в теме: `themes/default/account/` (`index`, `login`, `register`, `forgot`, `reset`).
