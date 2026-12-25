# База данных и микро-ORM

Вся работа с базой данных в приложении идет через микро-ORM в `Kernel\Modules\Main\Database`. Прямые SQL-запросы и `PDO` в моделях, контроллерах и сервисах запрещены архитектурным тестом. SQL генерируется только внутри `Main\Database\Database`, `Model` и `Query`.

## Состав слоя

| Класс | Файл | Зачем |
|---|---|---|
| `Database` | `Main/classes/Database/Database.php` | PDO-подключение, `transaction()`, `executeSql()`, `now()`, служебные методы дампа |
| `Model` | `Main/classes/Database/Model.php` | Абстрактная база таблицы: CRUD, `query()`, `transaction()`, `now()` |
| `Query` | `Main/classes/Database/Query.php` | Построитель запросов: select, where, join, group, order, limit, агрегаты, insert/update/delete |

В таблице модели задается свойство `protected static string $table = 'catalog_products';`. Префикс таблицы совпадает с модулем-владельцем: `catalog_`, `sales_`, `customers_`, `content_`, `crm_`, `main_`.

## Быстрый старт модели

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\News\Models;

use Kernel\Modules\Main\Database\Model;

class NewsItem extends Model
{
    protected static string $table = 'news_items';

    public static function getPublished(int $limit = 10): array
    {
        return self::query()
            ->where('is_published', 1)
            ->orderBy('published_at', 'DESC')
            ->limit($limit)
            ->get();
    }

    public static function getBySlug(string $slug): ?array
    {
        return self::query()
            ->where('slug', $slug)
            ->where('is_published', 1)
            ->first();
    }
}
```

## Базовые методы Model

| Метод | Что делает |
|---|---|
| `Model::query(?string $table = null, string $alias = '')` | Возвращает `Query` к таблице модели или к указанной таблице |
| `findAll(string $orderBy = 'id', int $limit = 0)` | Все строки, простая сортировка строкой `'sort, id'` или `'id DESC'` |
| `findByConditions(array $conditions, string $orderBy = 'id', int $limit = 0)` | Условия равенства: `['status' => 'new', 'paid' => 1]` |
| `findFirst(array $conditions)` | Первая строка по условиям равенства или `null` |
| `findById(int $id)` | Строка по `id` или `null` |
| `insertRow(array $data)` | INSERT, возвращает `int` нового id |
| `updateRow(int $id, array $data)` | UPDATE по `id`, возвращает `bool` |
| `deleteRow(int $id)` | DELETE по `id`, возвращает `bool` |
| `countByConditions(array $conditions = [])` | COUNT с условиями равенства |
| `transaction(callable $callback)` | Обертка над транзакцией БД |
| `now()` | Текущее время БД `Y-m-d H:i:s` |

Простые вызовы:

```php
$product = Product::findById(42);
$active = Product::findByConditions(['is_active' => 1], 'id DESC', 20);
$total = Product::countByConditions(['category_id' => 11]);
$id = Product::insertRow(['name' => 'Шар', 'slug' => 'shar', 'price' => 500]);
Product::updateRow($id, ['price' => 550]);
Product::deleteRow($id);
```

Для сложных условий используйте `self::query()`: это удобнее и безопаснее, чем собирать строки вручную.

## Построитель запросов Query

`Query` поддерживает цепочку методов. Условно ее можно разделить на выборку, условия, соединения, агрегаты, сортировку, завершение и мутации.

### Выборка колонок и алиасы

```php
use Kernel\Modules\Main\Database\Query;

$rows = Query::table('crm_notes', 'n')
    ->leftJoin('main_users', 'u', 'u.id', 'n.author_id')
    ->select(['n.id', 'n.text', 'n.created_at', 'author' => 'u.login'])
    ->where('n.customer_id', 42)
    ->orderBy('n.id', 'DESC')
    ->get();
```

- `select(['n.id', 'n.text'])` задает список колонок;
- ассоциативный ключ задает алиас: `['author' => 'u.login']` даст ключ `author` в результате;
- если `select()` не вызывать, выбираются все колонки `*`;
- `addSelect($column, $alias = null)` добавляет колонку к уже выбранным.

### Условия WHERE

```php
// Равенство: где status = 'published'
->where('status', 'published')

// Сравнение: где price >= 1000
->where('price', '>=', 1000)

// LIKE и OR-группа по нескольким колонкам
->whereAny(['a.name', 'a.email', 'a.phone'], 'LIKE', '%иван%')

// Список значений
->whereIn('id', [1, 2, 3])
->whereNotIn('status', ['cancelled', 'draft'])

// NULL-проверки
->whereNull('done_at')
->whereNotNull('customer_id')

// Подзапрос IN (SELECT ...)
->whereInSubquery(
    'id',
    Query::table('catalog_product_tags')
        ->select(['product_id'])
        ->whereIn('tag_id', [3, 5])
)

// FULLTEXT-поиск (BOOLEAN MODE)
->whereFulltext(['name', 'description_short'], 'шар красный')

// Старше N единиц времени от NOW() БД
->whereOlderThan('updated_at', 24, 'HOUR')
```

Поддерживаемые операторы в `where()` и `whereAny()`: `=`, `<>`, `!=`, `>`, `>=`, `<`, `<=`, `LIKE`, `NOT LIKE`. Если передать два аргумента, оператор считается `=`.

Все значения передаются только через плейсхолдеры `?`. Имена колонок и таблиц валидируются на `[A-Za-z_][A-Za-z0-9_]*` и оборачиваются в обратные кавычки. Поэтому подставлять пользовательский ввод в имя колонки нельзя: это вызовет `InvalidArgumentException`, а не SQL-инъекцию.

### Соединения, группировка и сортировка

```php
$tasks = Query::table('crm_tasks', 't')
    ->leftJoin('customers_accounts', 'a', 'a.id', 't.customer_id')
    ->leftJoin('sales_orders', 'o', 'o.id', 't.order_id')
    ->select(['t.id', 't.text', 'customer_name' => 'a.name', 'order_number' => 'o.number'])
    ->whereNull('t.done_at')
    ->orderByNullsFirst('t.done_at')
    ->orderByNullsLast('t.due_at')
    ->orderBy('t.id', 'DESC')
    ->limit(50)
    ->offset(0)
    ->get();
```

- `join()` и `leftJoin()` принимают таблицу, алиас, левую колонку, правую колонку и оператор (по умолчанию `=`).
- `groupBy('a.id', 'a.name')` задает группировку по колонкам.
- `orderBy($column, 'ASC'|'DESC')` сортирует по колонке.
- `orderByNullsFirst()` и `orderByNullsLast()` нужны для NULL-значений: например, открытые задачи без отметки выполнения идут раньше.
- `limit()` и `offset()` принимают целые числа из кода.
- `distinct()` включает `SELECT DISTINCT`.
- `lockForUpdate()` добавляет `FOR UPDATE` для транзакционной блокировки строки.

### Агрегаты

```php
$summary = Order::query()
    ->selectSumWhere('total', ['status', '<>', 'cancelled'], 'revenue')
    ->selectCount('orders_cnt')
    ->selectCountWhere(['status', '=', 'cancelled'], 'cancelled_cnt')
    ->where('created_at', '>=', '2026-01-01')
    ->first();
```

Доступные методы:

| Метод | SQL-смысл |
|---|---|
| `selectCount($alias = 'count', $column = '*')` | `COUNT(column) AS alias` |
| `selectSum($column, $alias)` | `SUM(column) AS alias` |
| `selectMin($column, $alias)` и `selectMax` | `MIN` и `MAX` |
| `selectSumWhere($column, [$col, $op, $value], $alias)` | `COALESCE(SUM(CASE WHEN ... THEN column END), 0)` |
| `selectCountWhere([$col, $op, $value], $alias)` | `COALESCE(SUM(CASE WHEN ... THEN 1 ELSE 0 END), 0)` |
| `selectDatePeriod($column, 'day'|'month', $alias)` | период `DATE(col)` или `DATE_FORMAT(col, '%Y-%m')` |
| `groupByDatePeriod($column, 'day'|'month')` | группировка по тому же выражению |

Примеры использования есть в `Crm\Models\Analytics::report()` и `Crm\Models\Customer::baseQuery()`.

### Завершение запроса

| Метод | Результат |
|---|---|
| `get()` | Массив строк (ассоциативные массивы) |
| `first()` | Первая строка или `null` |
| `value('id')` | Значение одной колонки из первой строки или `null` |
| `pluck('slug')` | Плоский массив значений одной колонки |
| `count()` | Количество строк |
| `sum('qty')` | Сумма колонки числом |
| `exists()` | `true`, если есть хотя бы одна строка |
| `toSql()` и `bindings()` | SQL и параметры для отладки и юнит-тестов |

Помните: `value()`, `pluck()`, `count()` и `sum()` клонируют запрос и заменяют выборку колонок, сохраняя условия, сортировку и группировку. Исходный объект запроса при этом не меняется.

### Вставка, обновление и удаление через Query

```php
// INSERT, вернуть новый id
$id = Query::table('news_items')->insert([
    'title' => 'Новость',
    'slug' => 'novost',
    'is_published' => 1,
]);

// INSERT IGNORE, вернуть число вставленных строк
$added = Query::table('news_tags')->insertIgnore(['news_id' => $id, 'tag' => 'гид']);

// UPSERT: при дубликате уникального ключа обновить колонки через VALUES()
Query::table('main_settings')->upsertValues(
    ['key' => 'site_name', 'value' => 'Ёлочный дворик'],
    ['value']
);

// Вставить или увеличить количество: qty = qty + VALUES(qty)
Query::table('sales_cart_items')->insertOrIncrement([
    'customer_id' => 5,
    'product_id' => 42,
    'qty' => 1,
], 'qty');

// UPDATE по условиям WHERE
Query::table('news_items')
    ->where('id', $id)
    ->update(['title' => 'Новый заголовок']);

// UPDATE с арифметикой: quantity = quantity + ?
Query::table('catalog_products')->where('id', 42)->increment('quantity', -1);

// DELETE по условиям WHERE
Query::table('news_items')->where('id', $id)->delete();
```

Методы `update()`, `increment()` и `delete()` возвращают число затронутых строк. Не вызывайте `update()` или `delete()` без `where()`, если не хотите изменить всю таблицу.

## Транзакции

Транзакция запускается через `Model::transaction()` или `Database::transaction()`. Колбэк должен бросать исключение при ошибке, тогда ORM сам сделает `rollBack()`.

```php
$orderId = Order::transaction(static function () use ($items): int {
    $orderId = Order::insertRow([...]);
    foreach ($items as $item) {
        Product::changeStock((int)$item['id'], -1);
    }
    return $orderId;
});
```

Вложенные транзакции не поддерживаются: PDO не любит вложенный `beginTransaction()`. Если внешняя операция уже открыла транзакцию (например, `PrivacyService`), внутренние методы должны просто выполнять запросы без собственной транзакции. Оркестрируйте транзакцию в одном месте.

## Как выбирать между Model и Query

- Простой CRUD по `id` или равенствам: методы `Model` (`findById`, `findFirst`, `insertRow`, `updateRow`, `deleteRow`).
- Список с фильтрами, сортировкой и лимитом: `self::query()`.
- Соединения с другими таблицами: `Query::table()` с `join()`/`leftJoin()`.
- Агрегаты для отчетов: `selectCount`, `selectSum`, `selectSumWhere`, `selectCountWhere`, `selectDatePeriod`.
- Сложные подзапросы: `whereInSubquery()` с вложенным `Query`.
- Если нужен новый вид SQL-конструкции, добавьте метод в `Main\Database\Query`, а не пишите SQL в модели.

## Как расширять ORM

SQL живет только в `Query.php` и `Database.php`. Если в проекте появилась новая повторяемая потребность, добавьте метод в `Query`:

1. Опишите метод с валидацией идентификаторов и операторов.
2. Добавьте его в сборку SQL (`buildSelect`, `compileWhere` или `buildInsert`).
3. Не добавляйте сырые строки SQL в модели: все плейсхолдеры и кавычки должны быть внутри `Query`.
4. Добавьте проверку в `scripts/test-unit.php`: `toSql()` и `bindings()` можно проверить без подключения к базе.
5. Запустите `php scripts/test-unit.php`: архитектурный тест не должен найти прямой SQL вне `Main\Database`.

Пример проверки без базы:

```php
$q = \Kernel\Modules\Main\Database\Query::table('sales_orders')
    ->selectSumWhere('total', ['status', '<>', 'cancelled'], 'revenue')
    ->where('created_at', '>=', '2026-01-01');

assert(str_contains($q->toSql(), 'SUM(CASE WHEN'));
assert($q->bindings() === ['cancelled', '2026-01-01']);
```

## Таблицы, схема и миграции

Правило синхронизации: изменения схемы БД вносятся одновременно в:

1. `install/schema.sql` для чистой установки;
2. `install.sql` модуля, если таблица принадлежит модулю и накатывается из админки;
3. скрипт миграции в `scripts/migrate-*.php` для уже работающей базы;
4. раздел 7 `SPEC.md` с описанием схемы.

Миграции идемпотентны: повторный запуск не должен ломать базу или дублировать данные. Для DDL используйте `Database::executeSql()`, для данных `Query` или модели. Примеры: `scripts/migrate-articles.php`, `scripts/migrate-crm.php`.

Не используйте SQL-инъекцию через имена таблиц и колонок: `Query` проверяет идентификаторы, а `Database::renameTable()` дополнительно проверяет имена таблиц через `safeIdentifier`.

## Частые ошибки

- **Забыли `select()` перед агрегатом.** Если вызвать `selectSumWhere()` без `select()`, Query сам выберет только агрегат, потому что стартовая выборка пустая. Но если вы уже вызвали `select(['*'])`, агрегат добавится к `*`: используйте `select()` без аргументов или вызывайте агрегаты первыми.
- **Используют `where()` с массивом.** Массив условий равенства это `findByConditions()`; в `Query::where()` передаются колонка, значение или оператор и значение.
- **Пытаются передать имя колонки из `$_GET`.** Имя колонки всегда должно быть константой кода, а значение идет в `where()`.
- **Забыли `Cache::invalidateTags()` после мутации.** Данные в базе обновились, а публичная страница осталась в memcached. Сбросьте теги, которые использует страница.
- **Смешивают транзакции.** Не открывайте транзакцию внутри другой транзакции: вынесите оркестрацию в один сервис, как делает `PrivacyService`.
