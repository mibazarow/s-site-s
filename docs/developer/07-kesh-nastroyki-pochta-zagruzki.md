# Кеш, настройки, почта, загрузки и документация

Платформенные сервисы живут в `Main` и доступны всем модулям. Они не зависят от доменной логики и не содержат SQL вне `Main\Database`.

## Кеш

`Kernel\Modules\Main\Caching\Cache` это тегированный кеш поверх memcached плюс кеш полных HTML-страниц для анонимных GET-запросов.

### Как устроены теги

- Каждый тег имеет счетчик поколения `gen:<tag>` в memcached.
- Страница или запись помнит поколения тегов, которые ее сформировали.
- `Cache::invalidateTags('catalog', 'product:42')` записывает новое поколение для тегов, и связанные записи становятся устаревшими.
- TTL записей 30 минут это страховка от забытых сбросов, а не основной механизм.
- Если memcached недоступен, `Cache::isEnabled()` возвращает `false`, и приложение работает без кеша без ошибок.

Основные методы:

```php
use Kernel\Modules\Main\Caching\Cache;

Cache::addTag('news');                 // пометить текущий рендер тегом
Cache::invalidateTags('news', 'news:5'); // сбросить теги после мутации
Cache::flushCache();                   // flush_all в memcached (CLI-скрипт)
Cache::isEnabled();                    // доступен ли кеш сейчас
```

### Кеш страниц

`Cache::renderPage($uri, $render)` включен в `ControllerHandler` и автоматически кеширует только полные ответы 200 для анонимных GET. Не кешируются:

- админка `/admin*` и `/uploads*`;
- не-GET запросы и мутации;
- авторизованные админ и покупатель;
- запросы с cookie гостевой корзины `SSITE_CART`.

При отдаче из кеша заголовок `X-Page-Cache` равен `HIT` или `MISS`. CSRF-токен в кешированном HTML хранится под маркером и заменяется на токен текущей сессии при хите.

### Как добавить кеширование новой страницы

1. В контроллере вызовите `Cache::addTag('news')` и при необходимости тег конкретной записи `Cache::addTag('news:' . $item['id'])`.
2. Во всех действиях, которые меняют эти данные (сохранение, удаление, импорт), вызовите `Cache::invalidateTags('news')` или `Cache::invalidateTags('news:' . $id)`.
3. Проверьте: после сохранения страница должна отдаваться с `X-Page-Cache: MISS`, а следующий анонимный GET с `HIT`.

Существующие теги перечислены в контроллерах и сервисах: `catalog`, `category:{id}`, `product:{id}`, `articles`, `article:{id}`, `article-cat:{id}`, `menu`, `settings`, `page:{slug}`.

Полный сброс на сервере:

```bash
php scripts/cache-flush.php
```

## Настройки

`Kernel\Modules\Main\Settings\Settings` читает `main_settings` и кеширует значения в `storage/cache/settings.php` на 5 минут.

```php
use Kernel\Modules\Main\Settings\Settings;

$name = Settings::getSetting('site_name', 'Магазин');
$delivery = Settings::getSetting('delivery_price', '0');
$all = Settings::getAll();

Settings::saveValue('crm_vip_sum', '30000');
Settings::saveAll(['site_name' => 'Дом', 'phone' => '+7 ...']);
Settings::clearCache();
```

Правила:

- после `saveValue()` или `saveAll()` вызовите `Settings::clearCache()` и `Cache::invalidateTags('settings')`, если значение видно на витрине;
- новые ключи не требуют миграции таблицы, это key-value хранилище;
- SMTP-пароль сохраняется только через `Security\Secret::encrypt()` и в форме не выводится; пустое поле при сохранении означает «не менять». Не храните в настройках другие долгоживущие секреты: для них используйте `config/config.php`;
- для полей формы админки добавьте ключ в `Main\Controllers\Admin\Settings::keysFor($section)` и при необходимости в шаблон `Main/views/settings/index.php`.

## Почта

`Kernel\Modules\Main\Mail\Mailer` отвечает за транспорт и рендер HTML-писем. По умолчанию почта выключена: `Settings::getSetting('mail_enabled', '0') !== '1'` (`Mailer::isEnabled()` возвращает `false`), `sendMail()` сразу возвращает `false` и пишет причину в `Mailer::getLastError()`. Включается переключателем **Настройки → SMTP → Отправка писем** (`mail_enabled = 1`).

Методы:

```php
Mailer::sendMail($to, $subject, $html);       // bool
Mailer::render($templateFile, $vars);         // подставить {плейсхолдеры}
Mailer::renderLayout($title, $content);       // обернуть в общий шаблон Main
Mailer::getLastError();
```

Доменные письма лежат в модулях-владельцах:

```text
Main/resources/mail-templates/mail-layout.html      общий каркас письма
Sales/resources/mail-templates/order-seller.html    заказ продавцу
Sales/resources/mail-templates/order-buyer.html     заказ покупателю
Customers/resources/mail-templates/password-reset.html
```

Пример сервиса письма:

```php
<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Services;

use Kernel\Modules\Main\Mail\Mailer;

class ExampleMailer
{
    public static function send(string $to, string $name): bool
    {
        $content = Mailer::render(
            __DIR__ . '/../../resources/mail-templates/example.html',
            ['{name}' => e($name)]
        );
        return Mailer::sendMail($to, 'Тема письма', Mailer::renderLayout('Заголовок', $content));
    }
}
```

Правила писем:

- все пользовательские данные в HTML письма передавайте через `e()`;
- плейсхолдеры называются `{name}`, `{content}` и т.п., их список задает шаблон;
- ошибка почты не должна ломать основной сценарий: заказ сохраняется, ошибка логируется;
- для включения почты заполните SMTP в админке и выберите **Отправка писем → Включена**; пароль шифруется автоматически, а старое открытое значение переводится в шифр скриптом `scripts/migrate-security.php`.

## Загрузки

`Kernel\Modules\Main\Storage\Upload` это единая точка сохранения файлов из форм.

```php
use Kernel\Modules\Main\Storage\Upload;

$saved = Upload::accept(
    $_FILES['image'],
    Upload::IMAGE_MIMES,          // image/jpeg, png, webp, gif
    Upload::IMAGE_MAX_BYTES,      // 5 МБ
    'news',                       // подкаталог storage/uploads/news
    'news-'                       // префикс имени файла
);

if ($saved !== null) {
    // $saved['path'] = '/uploads/news/news-a1b2c3d4e5f6.webp'
    // $saved['mime'] = 'image/webp'
}
```

Что делает `Upload::accept()`:

1. Проверяет код ошибки PHP и лимит размера.
2. Определяет MIME через `mime_content_type()` по содержимому, а не по имени файла.
3. Сверяет MIME с whitelist, который передал вызывающий код.
4. Создает подкаталог в `storage/uploads/<subdir>`.
5. Генерирует случайное имя с префиксом и расширением из whitelist.
6. Перемещает файл через `move_uploaded_file()`.

Правила безопасности:

- не доверяйте `$_FILES['name']` и не используйте оригинальное имя;
- SVG не принимается: он может содержать скрипт и отдаваться с того же домена;
- для favicon разрешены дополнительные MIME `image/x-icon` и `image/vnd.microsoft.icon` (см. `Settings` контроллер);
- файлы лежат вне `public/` в `storage/uploads/`, раздаются через `Main\Controllers\Uploads` по маршруту `/uploads/{dir}/{file}`;
- при удалении файла проверяйте, что путь относится к вашей подпапке, как это делает `Content\Controllers\Admin\Media`.

## Встроенная документация

Документация админки хранится в Markdown-файлах `docs/user/` и `docs/developer/`, а не в БД.

- `Main\Text\Markdown` парсит GFM: заголовки с id, таблицы, цитаты, списки, код, ссылки, изображения; HTML экранируется, URL проверяются whitelist.
- `Main\Services\Docs` читает главы: порядок задает имя файла (`01-...`, `02-...`), заголовок берется из первого `#`, краткое описание из первого абзаца.
- `Main\Controllers\Admin\Docs` отдает маршруты `/admin/docs`, `/admin/docs/user/{section}`, `/admin/docs/developer`, `/admin/docs/developer/{section}`. Доступ только после `admin` middleware.
- Картинки документации лежат в `public/assets/img/docs/...` и подключаются в Markdown как `![alt](/assets/img/docs/user/file.webp "подпись")`.

Чтобы добавить главу, создайте Markdown-файл с числовым префиксом в `docs/user/` или `docs/developer/`. Меню глав и навигация обновятся автоматически. В главах не используйте эмодзи и длинные тире, проверка `scripts/test-unit.php` и `check_no_emoji` это контролируют.
