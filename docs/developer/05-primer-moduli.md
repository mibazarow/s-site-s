# Практика: свой модуль с нуля

Ниже полный пошаговый пример модуля `News`: публичная лента новостей, страница новости и раздел админки. Пример не использует другие доменные модули, поэтому не меняет граф зависимостей. Скопируйте файлы в проект, задеплойте и накатите таблицу.

## Шаг 1. Каталоги

```text
kernel/Modules/News/
  module.php
  routes.php
  install.sql
  README.md
  classes/
    Models/NewsItem.php
    Controllers/News.php
    Controllers/Admin/News.php
  views/
    index.php
themes/default/
  news/
    index.php
    item.php
```

## Шаг 2. Таблица

`kernel/Modules/News/install.sql`:

```sql
CREATE TABLE IF NOT EXISTS news_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    excerpt VARCHAR(500) NULL,
    body_html MEDIUMTEXT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_news_slug (slug),
    KEY idx_news_pub (is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Префикс таблицы `news_` совпадает с именем модуля. Для чистой установки продублируйте таблицу в `install/schema.sql`.

## Шаг 3. Модель

`kernel/Modules/News/classes/Models/NewsItem.php`:

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\News\Models;

use Kernel\Modules\Main\Database\Model;

class NewsItem extends Model
{
    protected static string $table = 'news_items';

    public static function getPublished(int $limit, int $offset = 0): array
    {
        return self::query()
            ->where('is_published', 1)
            ->orderBy('published_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->get();
    }

    public static function countPublished(): int
    {
        return self::query()->where('is_published', 1)->count();
    }

    public static function getBySlug(string $slug): ?array
    {
        return self::query()
            ->where('slug', $slug)
            ->where('is_published', 1)
            ->first();
    }

    public static function getAdminList(): array
    {
        return self::query()->orderBy('id', 'DESC')->get();
    }
}
```

Здесь только `Model` и `Query`, прямой SQL не нужен. Префикс таблицы задан в `$table`, поэтому `self::query()` сам подставит `news_items`.

## Шаг 4. Контроллер витрины

`kernel/Modules/News/classes/Controllers/News.php`:

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\News\Controllers;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\News\Models\NewsItem;

class News
{
    private const PER_PAGE = 6;

    public function showList(array $params = []): void
    {
        Cache::addTag('news');

        $page = max(1, (int)($_GET['page'] ?? 1));
        $total = NewsItem::countPublished();
        $pages = max(1, (int)ceil($total / self::PER_PAGE));

        View::renderView('news/index', [
            'items' => NewsItem::getPublished(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'pages' => $pages,
            'meta_title' => 'Новости магазина',
        ]);
    }

    public function showItem(array $params): void
    {
        $item = NewsItem::getBySlug((string)$params['slug']);
        if ($item === null) {
            http_response_code(404);
            View::renderView('errors/404');
            return;
        }

        Cache::addTag('news');
        View::renderView('news/item', [
            'item' => $item,
            'meta_title' => $item['title'],
        ]);
    }
}
```

## Шаг 5. Вьюхи витрины

Тема сама подключает шапку, меню и подвал через `layout.php`. Модуль отдает только содержимое страницы.

`themes/default/news/index.php`:

```php
<?php
/** @var array $items */
/** @var int $page */
/** @var int $pages */
?>
<section class="section section--top">
    <div class="container">
        <div class="page-head">
            <span class="eyebrow">Новости</span>
            <h1>Новости магазина</h1>
        </div>
        <div class="articles-grid">
            <?php foreach ($items as $item): ?>
                <a class="article-card" href="/novosti/<?= e($item['slug']) ?>">
                    <span class="article-card__body">
                        <h2><?= e($item['title']) ?></h2>
                        <p><?= e($item['excerpt'] ?? '') ?></p>
                        <span class="article-card__meta">
                            <?= e(date('d.m.Y', strtotime((string)$item['published_at']))) ?>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Страницы новостей">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <a class="page-link <?= $p === $page ? 'active' : '' ?>"
                       href="/novosti?page=<?= $p ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
```

`themes/default/news/item.php`:

```php
<?php
/** @var array $item */
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <a href="/novosti">Новости</a>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page"><?= e($item['title']) ?></span>
</nav>
<article class="page page--narrow">
    <h1><?= e($item['title']) ?></h1>
    <div class="page-content"><?= $item['body_html'] ?></div>
    <p><a class="link-back" href="/novosti">Все новости</a></p>
</article>
```

HTML из WYSIWYG хранится уже после `HtmlSanitizer`, поэтому выводится без повторного экранирования. Заголовки, анонсы и другие поля выводятся только через `e()`.

## Шаг 6. Контроллер админки

`kernel/Modules/News/classes/Controllers/Admin/News.php`:

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\News\Controllers\Admin;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Text\HtmlSanitizer;
use Kernel\Modules\Main\Text\Slug;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\News\Models\NewsItem;

class News
{
    public function index(array $params = []): void
    {
        View::renderWithLayout('index', [
            'items' => NewsItem::getAdminList(),
        ], 'kernel/Modules/News/views', 'kernel/Modules/Main/views');
    }

    public function save(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') {
            header('Location: /admin/news?cerr=' . rawurlencode('Заполните заголовок'));
            exit;
        }

        $slugSource = trim((string)($_POST['slug'] ?? '')) !== '' ? (string)$_POST['slug'] : Slug::make($title);
        $data = [
            'title' => $title,
            'slug' => Slug::normalize($slugSource, 'novost'),
            'excerpt' => trim((string)($_POST['excerpt'] ?? '')),
            'body_html' => HtmlSanitizer::sanitize((string)($_POST['body_html'] ?? '')),
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
        ];

        if ($id > 0) {
            NewsItem::updateRow($id, $data);
        } else {
            NewsItem::insertRow($data);
        }

        Cache::invalidateTags('news');
        header('Location: /admin/news?saved=1');
        exit;
    }

    public function delete(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            NewsItem::deleteRow($id);
            Cache::invalidateTags('news');
        }
        header('Location: /admin/news');
        exit;
    }
}
```

## Шаг 7. Админ-вьюха

`kernel/Modules/News/views/index.php`:

```php
<?php
/** @var array $items */
use Kernel\Modules\Main\Security\Csrf;

$csrf = Csrf::getToken();
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Новости</h1>
        <p class="admin-page-lead">Публичные новости магазина и акции.</p>
    </div>
</div>

<?php if (!empty($_GET['saved'])): ?>
    <div class="alert alert-success py-2 px-3" role="status">Новость сохранена.</div>
<?php endif; ?>
<?php if (!empty($_GET['cerr'])): ?>
    <div class="alert alert-danger py-2 px-3" role="alert"><?= e((string)$_GET['cerr']) ?></div>
<?php endif; ?>

<div class="card admin-form-card mb-3">
    <div class="card-header fw-semibold">Новая новость</div>
    <form method="post" action="/admin/news/save" class="card-body">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="id" value="0">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="n-title">Заголовок</label>
                <input type="text" class="form-control" id="n-title" name="title" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="n-slug">Slug</label>
                <input type="text" class="form-control" id="n-slug" name="slug" placeholder="из заголовка">
            </div>
            <div class="col-12">
                <label class="form-label" for="n-excerpt">Анонс</label>
                <textarea class="form-control" id="n-excerpt" name="excerpt" rows="2"></textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="n-body">Текст</label>
                <textarea class="form-control" id="n-body" name="body_html" rows="6"></textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="n-pub" name="is_published" value="1" checked>
                    <label class="form-check-label" for="n-pub">Опубликовано</label>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm mt-3">Сохранить</button>
    </form>
</div>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Список новостей</caption>
            <thead><tr><th>Заголовок</th><th>Slug</th><th>Статус</th><th>Дата</th><th class="text-end">Действия</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['title']) ?></td>
                    <td class="small text-muted"><?= e($item['slug']) ?></td>
                    <td><span class="badge <?= $item['is_published'] ? 'text-bg-success' : 'text-bg-secondary' ?>">
                        <?= $item['is_published'] ? 'опубликовано' : 'черновик' ?>
                    </span></td>
                    <td class="small"><?= e(date('d.m.Y', strtotime((string)$item['published_at']))) ?></td>
                    <td class="text-end">
                        <form method="post" action="/admin/news/delete" onsubmit="return confirm('Удалить новость?')">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($items === []): ?>
                <tr><td colspan="5" class="empty-state">Новостей пока нет.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
```

Для редактирования добавьте в таблицу кнопку «Изменить» и модальное окно по образцу `Catalog/views/catalog.php` или `Content/views/pages/index.php`: форма подставляет значения в поля, `id` становится больше нуля, а серверный `save()` обновляет запись через `NewsItem::updateRow()`.

## Шаг 8. Маршруты

`kernel/Modules/News/routes.php`:

```php
<?php
declare(strict_types=1);

use Kernel\Modules\News\Controllers;

return [
    '/novosti' => [Controllers\News::class, 'showList'],
    '/novosti/{slug}' => [Controllers\News::class, 'showItem'],
    '/admin/news' => [Controllers\Admin\News::class, 'index', ['admin']],
    '/admin/news/save' => [Controllers\Admin\News::class, 'save', ['admin', 'post', 'csrf']],
    '/admin/news/delete' => [Controllers\Admin\News::class, 'delete', ['admin', 'post', 'csrf']],
];
```

## Шаг 9. Манифест

`kernel/Modules/News/module.php`:

```php
<?php
declare(strict_types=1);

return [
    'name'        => 'News',
    'title'       => 'Новости',
    'version'     => '1.0.0',
    'description' => 'Новости магазина и акции',
    'requires'    => [],
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'Новости',
            'url'   => '/admin/news',
            'group' => 'content',
            'sort'  => 45,
            'icon'  => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        ],
    ],
    'install'     => __DIR__ . '/install.sql',
];
```

## Шаг 10. README, тесты и деплой

1. Создайте `kernel/Modules/News/README.md` с короткой картой файлов, таблицами и маршрутами.
2. Добавьте в `scripts/test-unit.php` проверку, например `NewsItem::query()->where('is_published', 1)->orderBy('id', 'DESC')->toSql()`.
3. Обновите ожидания теста меню: в группе «Контент» появился пункт «Новости».
4. Запустите `php -l` по новым файлам и `php scripts/test-unit.php`.
5. Задеплойте проект (`bash scripts/deploy.sh`), откройте **Настройки → Модули** и нажмите **Таблицы** у модуля «Новости».
6. Проверьте `/admin/news` и `/novosti`, создайте тестовую новость и очистите ее после проверки.
7. Если модуль должен попасть на чистую установку, добавьте таблицу `news_items` в `install/schema.sql` и опишите ее в разделе 7 `SPEC.md`.

## Что здесь можно расширить

- **Поле обложки** добавляется в таблицу, модель, форму и вьюху, загрузка идет через `Upload::accept()` в подкаталог `storage/uploads/news`.
- **Теги** делаются отдельной таблицей `news_tags` и связкой, по образцу `content_article_tags` и `content_article_tag_link`.
- **Кеш страницы новости** можно добавить тег `news:{id}` и сбрасывать его при сохранении.
- **Права и черновики**: публичная выдача уже фильтрует `is_published = 1`, черновики видны только в админке.
- **Письмо о новости** выносится в `Services\NewsMailer` и шаблон `resources/mail-templates/news.html`; общий layout берется из Main.

> **Совет.** Не копируйте весь каталог `Catalog` целиком. Для простого модуля достаточно модели, двух контроллеров, двух вьюх и манифеста. Наращивайте функциональность по мере необходимости.
