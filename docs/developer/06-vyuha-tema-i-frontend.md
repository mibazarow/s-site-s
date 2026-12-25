# Вьюхи, тема и фронтенд

Site-S использует чистые PHP-шаблоны без шаблонизаторов. Есть два вида оболочек: тема витрины `themes/default/` и админ-оболочка `kernel/Modules/Main/views/layout.php`.

## View: рендер шаблонов

`Kernel\Modules\Main\View\View` имеет два основных сценария.

### Витрина

```php
View::renderView('catalog/detail', [
    'product' => $product,
    'images' => $images,
    'meta_title' => $metaTitle,
]);
```

`View::renderView($view, $data, $base = 'themes/default', $withLayout = true)`:

- ищет файл `themes/default/<view>.php`;
- буферизует его вывод;
- подключает `themes/default/layout.php`;
- передает во вьюху и layout переменные из `$data` (через `extract(..., EXTR_SKIP)`).

В теме `layout.php` централизованно собирает:

```php
$menu = \Kernel\Modules\Content\Models\Menu::getItems();
$cart_count = \Kernel\Modules\Sales\Models\Cart::getCount();
require __DIR__ . '/partials/header.php';
```

Поэтому контроллеры не передают меню и корзину вручную. Переменные `$meta_title`, `$meta_description`, `$canonical`, `$full_width` учитываются шапкой и layout.

### Админка

```php
View::renderWithLayout('customers', [
    'result' => $result,
    'tags' => $tags,
], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
```

`View::renderWithLayout($view, $data, $viewBase, $layoutBase, $withLayout = true)`:

- берет вьюху из `<viewBase>/<view>.php`;
- оборачивает в `<layoutBase>/layout.php`.

Админ-вьюхи подключают Bootstrap 5 из vendored-файлов и оболочку Main. Модальные окна, таблицы, формы и кнопки пишутся стандартными классами Bootstrap, чтобы все разделы выглядели одинаково.

## Тема витрины

```text
themes/default/
  layout.php              оболочка: header + main + footer
  partials/
    header.php            шапка, меню, поиск, корзина
    footer.php            подвал и подключение main.min.js
    icons.php             inline-SVG иконки витрины (theme_icon)
    auth-aside.php        декоративная колонка страниц входа
    consent.php           согласие на ПДн
  home/                   главная
  catalog/                категория, товар, поиск, карточка
  cart/                   корзина, оформление, успех
  account/                вход, регистрация, кабинет, заказы
  articles/               блог
  content/                статические страницы
  errors/                 404 и 500
  scss/main.scss          исходник стилей витрины
  js/main.js              исходник скриптов витрины
```

Правила шаблонов витрины:

- разметка главной и страниц в `<main>` не должна содержать собственных `<html>`, `<head>` и `<body>`;
- весь текст и атрибуты из данных выводятся через `e()`;
- HTML из БД (контент страниц, статьи) уже прошел `HtmlSanitizer`, его можно выводить как HTML;
- суммы выводятся через `money()`, переводы через `t()`;
- ссылки на страницы используют ЧПУ (`/kategoriya/...`, `/tovar/...`);
- иконки витрины берите из `theme_icon('name', 'class')` в `partials/icons.php`, а не вставляйте эмодзи;
- новые интерактивные элементы должны иметь подписи доступности (`aria-label`, `aria-expanded` и т.д.) и работать с клавиатуры.

### Токены и SCSS

`themes/default/scss/main.scss` содержит:

- self-hosted шрифты через `@font-face` из `public/assets/fonts`;
- CSS-переменные темы в `:root` (`--color-*`, `--font-*`, `--space-*`, `--radius-*`, `--shadow-*`, `--duration-*`, `--ease-*`);
- компоненты и медиа-запросы mobile-first (`min-width`-слои).

Старайтесь использовать существующие CSS-переменные и классы темы, а не добавлять новые палитры. Настройка `accent_color` из админки выводится в `<head>` после основного CSS и переопределяет `--accent` и `--accent-deep`.

### Сборка ассетов

```bash
bash scripts/build-assets.sh
```

Скрипт:

- компилирует `themes/default/scss/main.scss` в `public/assets/css/main.css` и `main.min.css`;
- компилирует `kernel/Modules/Main/scss/admin.scss` в `public/assets/css/admin.css` и `admin.min.css`;
- сжимает `themes/default/js/main.js` в `public/assets/js/main.min.js`.

Исходники лежат рядом с владельцем: тема в `themes/default/scss|js`, админка в `kernel/Modules/Main/scss`. Скомпилированные файлы коммитятся и деплоятся. Для сборки локально нужны `sass` и `terser`.

Версии CSS и JS подключаются как `?v=<filemtime>`, чтобы браузер не держал старый файл после деплоя.

### JavaScript витрины

`themes/default/js/main.js` используется без сборщика и модулей, на чистом DOM API:

- добавление товара в корзину через `fetch` с CSRF-токеном из `<meta name="csrf">`;
- обновление счетчика корзины и `aria-live`-объявление;
- галерея товара;
- мобильное меню и тень шапки при скролле.

Если добавляете новый JS, не подключайте внешние CDN: CSP разрешает только `self`. Анимации держите короткими (до 300 мс для интерфейса), используйте `transform` и `opacity` и учитывайте `prefers-reduced-motion`.

## Админ-вьюхи и Bootstrap

Админ-оболочка лежит в `kernel/Modules/Main/views/layout.php`. Она:

- подключает `bootstrap.min.css`, `bootstrap.bundle.min.js` и `admin.min.css`;
- строит сайдбар из `ModuleRegistry::getAdminMenu()`;
- добавляет модалку карточки клиента и ссылки документации внизу сайдбара;
- выводит контент в `<main id="admin-content">`.

Стандартные классы страницы админки:

```html
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Заголовок</h1>
        <p class="admin-page-lead">Короткое пояснение.</p>
    </div>
    <div class="admin-page-actions">
        <a class="btn btn-primary btn-sm" href="/admin/example/new">Действие</a>
    </div>
</div>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide">
            ...
        </table>
    </div>
</div>
```

- `admin-table-card` дает карточке правильные отступы и скругления;
- `admin-table-wide` включает горизонтальную прокрутку на узких экранах;
- `admin-filter-bar` оформляет панель фильтров;
- `admin-callout` выделяет подсказку;
- `empty-state` используется для пустых таблиц;
- `btn-icon`, `Icon::render('edit'|'trash'|'plus'|'chevron-left'|'external')` дают компактные кнопки с иконками.

Для модальных окон используйте Bootstrap-модалки. Примеры: `Catalog/views/catalog.php`, `Content/views/pages/index.php`, `Crm/views/customer.php`. Если форма в модалке отправляется через AJAX, сервер может вернуть `204`, а JS перезагрузить фрагмент. Для обычной формы достаточно `header('Location: ...'); exit;`.

### Иконки

- Админка: `Main\Ui\Icon::render($name)` возвращает inline-SVG 16x16. Чтобы добавить иконку, допишите путь в `Icon::PATHS`.
- Витрина: `theme_icon($name, $class)` в `themes/default/partials/icons.php`.
- В манифесте модуля поле `icon` содержит только внутренние SVG-элементы (`<path .../>`), обертку добавит layout.

Никаких эмодзи в интерфейсе и коде быть не должно: для иконок используйте SVG.

## CSP и внешние ресурсы

`public/index.php` отправляет Content-Security-Policy:

```text
default-src 'self';
script-src 'self' 'nonce-<CSP_NONCE>';
style-src 'self' 'unsafe-inline';
img-src 'self' data:;
font-src 'self' data:;
connect-src 'self';
frame-src 'self' blob: data:;
object-src 'none';
base-uri 'self';
form-action 'self';
frame-ancestors 'self'
```

`CSP_NONCE` генерируется на каждый запрос в `kernel/bootstrap.php`. Inline-теги `<script>` в админ-вьюхах обязаны иметь `nonce="<?= e(CSP_NONCE) ?>"`; inline-обработчики (`onsubmit`, `onclick`) запрещены, вместо них используются `data-confirm` и `data-select-on-click` в `Main/views/layout.php`. Скрипты `editor42.min.js`, `bootstrap.bundle.min.js` и витрины подключаются как обычные внешние файлы с того же домена.

Практические следствия:

- нельзя подключать скрипты, стили, шрифты и картинки с чужих доменов;
- inline-скрипты без nonce не исполняются; inline-стили разрешены для темы и редактора;
- загрузки отдаются только с собственного домена через `/uploads/...`, только растровые MIME/ico и с `CSP sandbox`;
- SVG-файлы не принимаются в загрузках, чтобы не протащить скрипт в картинке;
- при HTTPS отправляется `Strict-Transport-Security`, также действуют `Permissions-Policy`, `X-Frame-Options`, `X-Content-Type-Options` и `Referrer-Policy`.

## Полезные мелочи

- Всегда закрывайте PHP-блоки аккуратно и не оставляйте лишние пробелы после `?>` в конце файлов, где это возможно.
- Не используйте `extract()` вручную во вьюхах: данные уже приходят из `View`.
- Для новых страниц сначала продумайте маршрут и контроллер, затем вьюху и стили. Не смешивайте SQL и бизнес-логику в шаблоне.
- Проверяйте страницу на мобильной ширине 390px и на десктопе.
