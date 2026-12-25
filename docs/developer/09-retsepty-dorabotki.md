# Рецепты типовых доработок

Ниже короткие пошаговые сценарии для частых задач. Каждый рецепт перечисляет все места, куда нужно дойти, чтобы не оставить рассинхрон.

## Добавить поле в существующую сущность

Пример: добавить товару поле `manufacturer` (производитель).

1. **Схема.** Добавьте колонку в `install/schema.sql`, в `install.sql` модуля, если он есть, и в `SPEC.md` раздел 7. Для живой базы напишите идемпотентную миграцию `scripts/migrate-products-manufacturer.php` с проверкой наличия колонки через `Database::tableNames()` или `SHOW COLUMNS` через `Database::executeSql()`.
2. **Модель.** Если поле просто читается и пишется, `Model` уже умеет с ним работать. Если нужна выборка по нему, добавьте метод через `self::query()->where('manufacturer', $value)`.
3. **Контроллер.** В `Catalog\Controllers\Admin\Products::saveProduct()` добавьте поле в `$data` с валидацией и нормализацией. В `getProductData()`/`getForModal()` верните его, если оно должно попадать в JSON модалки.
4. **Админ-вьюха.** Добавьте поле в форму `Catalog/views/catalog.php` и заполнение из JSON.
5. **Витрина.** Выведите поле в `Catalog/views/...` или в теме (например, в характеристиках товара), если оно должно быть видно покупателю.
6. **Тесты.** Добавьте проверку нормализации/валидации, если она появилась. Запустите `php scripts/test-unit.php`.
7. **Кеш.** Поле товара автоматически попадает под теги `product:{id}` и `category:{id}`. Убедитесь, что сохранение по-прежнему вызывает `Cache::invalidateTags()`.

## Добавить новую страницу админки

1. Контроллер `kernel/Modules/<Name>/classes/Controllers/Admin/<Page>.php` с методом `show...` и методами мутаций.
2. Вьюха `kernel/Modules/<Name>/views/<page>.php` на Bootstrap-классах админки; вызовите `View::renderWithLayout(..., 'kernel/Modules/<Name>/views', 'kernel/Modules/Main/views')`.
3. Маршруты в `routes.php`:

```php
'/admin/reports' => [Controllers\Admin\Reports::class, 'show', ['admin']],
'/admin/reports/save' => [Controllers\Admin\Reports::class, 'save', ['admin', 'post', 'csrf']],
```

4. Пункт меню в `module.php` (`admin_menu`, `group`, `sort`, `icon`).
5. Если пункт новый в существующей группе, обновите ожидания теста меню в `scripts/test-unit.php`.
6. Проверьте страницу под админом, AJAX-формы и CSRF.

## Добавить публичную страницу

1. Контроллер в модуле, метод с `array $params = []` или `array $params`.
2. Маршрут в `routes.php` без middleware для анонимной страницы или с `['customer']` для кабинета.
3. Вьюха в `themes/default/<раздел>/<page>.php`; заголовок, метатеги через `View::renderView`.
4. В контроллере добавьте `Cache::addTag('...')`, если страница кешируется, и сбрасывайте тег после мутаций.
5. Проверьте 404 для несуществующего slug, canonical и мобильную версию.

## Добавить настройку

1. Ключ в `main_settings` (миграция не нужна, это key-value).
2. Прочитайте в коде: `Settings::getSetting('new_key', 'значение по умолчанию')`.
3. Добавьте поле в форму настроек: `Main\Controllers\Admin\Settings::keysFor($section)` и при необходимости в `Main/views/settings/index.php`. Форма сохраняет все пришедшие известные поля и после сохранения делает `Settings::clearCache()` и `Cache::invalidateTags('settings')`.
4. Если настройка влияет на витрину, проверьте, что шапка/контроллер вызывает `Cache::addTag('settings')` и тег сбрасывается.
5. Опишите настройку в пользовательской документации.

## Добавить письмо

1. Создайте HTML-шаблон в `kernel/Modules/<Name>/resources/mail-templates/<name>.html` с плейсхолдерами `{...}`.
2. Создайте сервис `Services\<Name>Mailer.php`:

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Services;

use Kernel\Modules\Main\Mail\Mailer;

class SampleMailer
{
    public static function send(string $to, string $name): bool
    {
        $content = Mailer::render(
            __DIR__ . '/../../resources/mail-templates/sample.html',
            ['{name}' => e($name)]
        );
        return Mailer::sendMail($to, 'Тема письма', Mailer::renderLayout('Заголовок', $content));
    }
}
```

3. Вызовите сервис после успешного commit транзакции. Ошибка письма не должна отменять заказ или менять статус.
4. Экранируйте пользовательские данные через `e()` до подстановки в плейсхолдеры.
5. Проверьте письмо через `Mailer::getLastError()` при включенной почте.

## Добавить cron-скрипт

1. Файл в `scripts/cron/<name>.php`.
2. Ограничьте запуск CLI:

```php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__, 2) . '/kernel/bootstrap.php';
```

3. Используйте модели и `Query`, результат/ошибки пишите в `STDOUT`/`STDERR`, код возврата `0` при успехе и `1` при ошибке.
4. Настройте расписание на сервере. Пример: `scripts/cron/sitemap.php`.
5. Не забудьте обновить cron-документацию/деплой-заметки, если скрипт требует новых прав или путей.

## Добавить миграцию

1. Имя `scripts/migrate-<название>.php`, CLI-защита; образец идемпотентной миграции безопасности: `scripts/migrate-security.php`.
2. Идемпотентность: проверяйте существование таблицы/колонки/записи; повторный запуск не меняет данные дважды.
3. DDL через `Database::executeSql()`, данные через `Query` и модели.
4. Для переименования таблиц используйте `Database::renameTable()`.
5. В конце при необходимости `Cache::invalidateTags(...)`.
6. Синхронизируйте `install/schema.sql` и раздел 7 `SPEC.md`.
7. Запустите миграцию на стенде, затем повторите запуск и убедитесь, что изменений нет.

## Добавить метод в ORM

1. Опишите потребность и убедитесь, что существующих методов `Query` не хватает.
2. Добавьте метод в `kernel/Modules/Main/classes/Database/Query.php` с валидацией идентификаторов, операторов и типов.
3. Не допускайте попадания пользовательской строки в имена колонок и SQL без проверки.
4. Добавьте тест в `scripts/test-unit.php` через `toSql()` и `bindings()` (без подключения к БД).
5. Если нужен новый DDL/служебный метод, добавляйте его в `Database.php`, а не в модели.

## Обновить документацию и скриншоты

- Пользовательские главы лежат в `docs/user/`, разработческие в `docs/developer/`.
- Новый файл с номером `10-...md` автоматически появится в списке глав.
- Заголовок берется из первого `#`, краткое описание из первого абзаца.
- Для скриншотов админки используйте WebP в `public/assets/img/docs/user/`; вставляйте как `![alt](/assets/img/docs/user/name.webp "подпись")` отдельным блоком.
- Не оставляйте на скриншотах реальные персональные данные, чужие email, телефоны и адреса.
- В главах не используйте эмодзи и длинные тире.

## Частые проблемы

| Симптом | Вероятная причина | Что проверить |
|---|---|---|
| 404 после добавления маршрута | Маршрут не в `routes.php` или модуль выключен | `module.php`, `routes.php`, `/admin/modules` |
| 403 `Неверный CSRF-токен` | Форма без `csrf` или сессия не создана | hidden-поле и порядок middleware `post`, `csrf` |
| Данные сохранились, но витрина показывает старое | Не сброшен тег кеша | `Cache::invalidateTags()` после commit, `cache-flush.php` |
| `InvalidArgumentException: Недопустимый идентификатор` | Имя колонки с дефисом/пробелом или из запроса | Передавайте только константы кода в имена колонок |
| Пустая страница админки | Ошибка во вьюхе или контроллере | `storage/logs/php-error.log`, `APP_DEBUG` локально |
| Модуль не виден | Нет `module.php` или имя папки не совпадает с namespace | `ModuleRegistry::getManifests()`, PSR-4 тест |
| Не загружается фото | MIME не в whitelist, файл больше 5 МБ или это SVG | `Upload::accept`, расширение и реальный MIME |
| Письмо не уходит | Почта выключена (`mail_enabled = 0`) или SMTP не настроен | `Mailer::isEnabled()`, `Mailer::getLastError()`, настройки SMTP |
