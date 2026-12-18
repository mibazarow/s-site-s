# Модули (SPEC п.6.3, вариант А)

Каждый модуль — подкаталог с манифестом `module.php` и классами в неймспейсе `Kernel\Modules\<имя>\`.
Автозагрузка: `Kernel\Modules\shop\X` → `kernel/Modules/shop/X.php` (имя модуля в пути — строчными).
Манифест `module.php` возвращает массив с ключами `name`, `routes` (опционально) — роуты подхватываются в `public/index.php` через `modules()`.

Магазин («Ёлочный дворик») живёт в ядре; сюда выносятся пользовательские дополнения (платёжный слой, поиск по отпечаткам и т.п.).

## Действующие модули

- **admin/** — административная панель (единый фиксированный интерфейс, не под перевёрстку):
  `Controllers/` (namespace `Kernel\Modules\admin\Controllers`), `views/` (база вьюх `kernel/Modules/admin/views`),
  `scss/` (исходник `admin.scss`, компилируется в `public/assets/css/admin.min.css`), `routes.php` из манифеста.