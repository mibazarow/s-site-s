# ТЗ: Self-hosted CMS для интернет-магазина (демо «Ёлочный дворик»)

**Статус:** v1.3 — добавлен раздел 6.1 «Дерево проекта и поток запроса»; все вопросы интервью-сессии 16.12.2026 закрыты. Готов к утверждению и переходу к плану реализации.
**Срок:** 2 недели, один разработчик, full-time.
**Тип продукта:** самодостаточная PHP-CMS, распространяемая ZIP-архивом; устанавливается на обычный хостинг пользователем.

**Режим работы — НОЧНАЯ АВТОНОМНАЯ СЕССИЯ (команда владельца, 17.12.2026):**

Владелец уходит спать и оставляет агента на ночь **без своего участия**. Задача агента — **автономно и непрерывно работать, пока полностью не будет закрыт настоящий SPEC**, а потом **отчитаться владельцу в конце**. Владелец до утра **никак не помогает, не подсказывает и не отвечает на вопросы** — агент сам принимает все решения, опираясь на этот SPEC, `AGENTS.md` и принцип «минимальное полное решение» (скилл `ponytail`, уровень full).

Что должно быть закрыто за ночь (полный охват SPEC):
- вся функциональность витрины и админки по разделам 4–5;
- сброс пароля покупателя по email (п.4.7);
- управление меню в админке (п.4.5, 5);
- медиа-библиотека (п.5);
- WYSIWYG-редактор страниц + whitelist-фильтр HTML из редактора (п.4.6, 6);
- **строгая типизация всех классов** (`declare(strict_types=1)` + типы аргументов/возврата);
- **свой минимальный маппер (микро-ORM)** в `/core` вместо внешних зависимостей (правило самодостаточности: без Composer/npm);
- **полная инвентаризация классов** — раздел в SPEC (класс, файл, назначение, публичные методы);
- вендоры: Editor42 (уже в `public/assets/vendor`), PHPMailer (уже в `/vendor`);
- пакет распространения: `LICENSE` (MIT), `public/.htaccess`, пример `nginx.conf`, `robots.txt` генерит установщик;
- ротация логов по размеру (п.4.12);
- логотип/favicon в настройках (п.5);
- финальный дрык-тест всех flows на стенде `sites.camouf.ru` + запись результатов.

Жёсткие ограничения на всю ночь: **секреты не светить** (пароли БД/SMTP/админа — только в `config/config.php` на сервере и в `.gitignore`; в чат/логи/коммиты не писать); **иероглифы и любые письменности кроме кириллицы и латиницы запрещены**; коммиты — **крупные и редкие, по-русски, на каждую веху**; не пушить без явной просьбы. Пункты, которые нельзя закрыть без владельца (фото демо-ёлки, библиотека поиска по отпечаткам, SMTP-креды для реальной отправки), **не блокируют** остальное — фиксируются в итоговом отчёте как «ждёт владельца».

**Финал:** по завершении (или если упрёшься в блокер, который нельзя обойти в одиночку) агент пишет **итоговый отчёт в чат** — что сделано, что проверено на стенде, что осталось и что ждёт владельца — и сдаёт цель через `goal_report`. Все промежуточные результаты — в коммитах по вехам.

---

## 1. Концепция

Self-hosted система управления сайтом для интернет-магазина. Пользователь скачивает ZIP, запускает веб-установщик, получает развёрнутый боевой сайт-заготовку с демо-контентом и настраивает под себя.

Демо-тематика — **магазин ёлочных игрушек**: категории образуют дерево, где корень = ёлка, подразделы = ветки, товары = игрушки. Покупатель «наряжает ёлку», добавляя игрушки в корзину. Визуализация нарядки — демо-магия витрины. При этом система тематически нейтральна: дерево категорий подойдёт под дрели, одежду и что угодно.

Принцип разделения ответственности: **движок = бэкенд** (данные, роутинг, CRUD, SEO-файлы), **тема = фронтенд** (вёрстка, разметка, микроразметка). Фронтенд делается минимально прилично; главное — бэкенд.

## 2. Системные требования

| Компонент | Минимум |
|---|---|
| PHP | 8.3+ (проверено на 8.5/8.6) |
| СУБД | MariaDB 10+ / MySQL 8+ (MySQL-совместимо) |
| Расширения PHP | pdo_mysql, gd, mbstring, curl, zip, intl, openssl, json, fileinfo — установщик проверяет наличие каждого |
| Веб-сервер | Apache/Nginx с стандартной поддержкой PHP; в архив кладётся `.htaccess` и пример `nginx.conf` |
| Зависимости | **Нет.** Никаких Composer/npm/vendor-зависимостей извне; всё самодостаточно в архиве. Сторонние JS/файлы (Editor42, PHPMailer) кладутся вручную в `/assets/vendor` с указанием лицензии. |

## 3. Установка

- Раздача ZIP-архивом.
- Веб-установщик (`/install.php`): пошаговый мастер — проверка требований (PHP, расширения, права на запись), подключение к БД, создание таблиц, загрузка демо-данных (ёлка + товары), создание учётки админа. После установки заблокирован lock-файлом/config.php.
- После установки папка `/install` блокируется (константа в конфиге / удаление). Файл `config.php` генерируется установщиком и лежит вне git.
- Режим отладки: по умолчанию выключен; включается константой в `config.php` (`APP_DEBUG`) для вывода ошибок на VM при разработке. На боевом хостинге — только в логи.
- Дальнейшее усложнение установки (Docker, CLI) — вне scope v1.

## 4. Функциональность витрины (MVP)

### 4.1 Каталог
- Дерево категорий произвольной глубины (корень = «Ёлка», ветки = подразделы, лист = товар). Глубина не ограничена жёстко; в админке древовидный редактор.
- Страница категории: список товаров, фильтры, сортировка, пагинация, хлебные крошки, ЧПУ-адреса.
- Карточка товара: фото (галерея), описание, цена, наличие, характеристики, теги, мета title/description.

### 4.2 Товары
Поля: название, ЧПУ, цена, остатки (quantity; при 0 — «нет в наличии»), краткое и полное описание, галерея фото, мета-теги (автозаполняются из названия, цены и категории, владелец может переопределить — SPEC решение 27), теги, свойства из типизированного справочника (`catalog_properties_dict`: текст/число/список множественный; значения в `product_properties`, у списка — несколько строк с одним ключом), привязка к категории, флаг «показывать на ёлке» (для демо-визуализации на главной).

### 4.3 Поиск и фильтрация
- Поиск по названию/описанию (FULLTEXT-индекс MariaDB). Отдельная библиотека поиска (по отпечаткам) будет предоставлена заказчиком позже и встраивается как vendored-модуль.
- Фильтры в категории: цена (диапазон), теги, характеристики (динамически по уникальным ключам выбранной категории).
- Сортировка: новинки, цена ↑, цена ↓, популярные.
- Пагинация (12–24 товара на страницу).

### 4.4 Главная страница
- Демо-ёлка: визуализация выбора — сколько игрушек «повешено» (добавлено в корзину), счётчик и подсветка. Простая реализация без сложной геометрии.
- Настраиваемые секции: герой-баннер, подборки товаров («хиты», «новинки»), текстовый блок. Секции включаются/выключаются и настраиваются в админке; свободный drag-and-drop — вне MVP.

### 4.5 Меню и навигация
- Динамическое меню из БД: корневые категории каталога + статичные страницы (+ виртуальные разделы). Порядок и видимость пунктов управляются в админке; произвольные ссылки — допускаются как тип пункта.
- Собственный роутер (`/kernel/Modules/Main/classes/Http/Router.php`): ЧПУ для категорий, товаров, страниц; несуществующий slug → 404.

### 4.6 Статичные страницы
- CRUD страниц с WYSIWYG-редактором, ЧПУ, мета-тегами, привязкой к меню.

### 4.7 Корзина и заказ
- Гость: корзина в cookie (подписанный HMAC-токен) / сессии — возвращается через день, корзина на месте.
- **Кабинет покупателя** (в MVP): регистрация по email+пароль, вход/выход, восстановление пароля по email. Авторизованному — сохранение корзины в БД (`user_carts`), история заказов («мои заказы» с повтором в один клик). При входе гостевая корзина мигрирует в аккаунт. В `customers.reset_token` хранится SHA-256 хеш токена восстановления с истечением по времени (сам токен в БД не хранится, решение 42).
- Доставка в MVP: **собственный курьер**, фиксированная цена, настраивается в админке (поле «стоимость доставки»). Внешние службы не подключаются; интерфейс выбора доставки проектируется как список способов из настроек — под будущую интеграцию СДЭК и др.
- Оплата — **при получении** (в MVP без онлайн-платежей).
- Оформление заказа: имя, телефон, email, адрес доставки, комментарий. Перед оформлением проверяются остатки; при создании заказа остатки списываются в транзакции; при отмене заказа остатки возвращаются (решение Q12 — см. историю решений п.11).
- Результат: заказ сохраняется в БД, виден в админке, уходит письмом продавцу. Покупателю — страница подтверждения с номером заказа.
- Статусы заказа в админке: новый → собирается → отправлен → доставлен / отменён. Смена статуса «отменён» возвращает остатки на склад.

### 4.8 Медиафайлы
- Загрузка фото товара и картинок для контента: оригинал сохраняется как есть (лимит 5 МБ), отдаётся без обработки. Валидация MIME/расширения обязательна (jpg/png/webp/gif).
- Оптимизация изображений (ресайз, превью, WebP) — **вне MVP**, в roadmap: внутренняя оптимизация движка отложена на будущее.

### 4.9 Email-уведомления
- Отправка через **vendored PHPMailer** (`/assets/vendor/phpmailer`) с настройкой SMTP в админке: хост, порт, логин, пароль, шифрование (SSL/TLS), адрес отправителя. Кнопка «Отправить тестовое письмо» в настройках.
- Письма: «Новый заказ» — продавцу; «Ваш заказ принят» — покупателю (номер заказа, состав, сумма). Шаблоны — HTML-файлы: общий layout в `Main/resources/mail-templates/`, письма о заказах в `Sales/resources/mail-templates/`, сброс пароля в `Customers/resources/mail-templates/`; правятся вручную, редактирование в админке — вне MVP.
- Fallback на PHP `mail()`, если SMTP не настроен (чтобы система работала «из коробки» на любом хостинге).
- **Статус (решение 22, 21.12.2026; уточнено решением 43):** по умолчанию почта выключена (`mail_enabled = 0` в `main_settings`): `send()` сразу возвращает false, сброс пароля показывает честную заглушку. Включается без правки кода в **Настройки → SMTP → Отправка писем**; SMTP-пароль шифруется (`Security\Secret`).

### 4.10 SEO (движковый минимум)
- `robots.txt` — статический файл в корне, генерируется установщиком с учётом домена.
- `sitemap.xml` — автогенерация движком (страницы + категории + товары). Перегенерация по cron-заданию (одно общее задание на весь сайт: `/cron/sitemap.php`, вызывается планировщиком хостинга; внутри движок сам решает, что обновить), плюс форс-регенерация из админки при массовых изменениях каталога.
- Мета title/description у всех типов страниц: товары, категории (поля в `categories`), статичные страницы. Canonical-теги — на всех публичных страницах.
- Микроразметка schema.org (Product/Offer/BreadcrumbList) — **вне scope движка**: относится к фронтенду/теме и отложена (см. roadmap).

### 4.11 Локализация
- Только Россия: русский интерфейс и контент, рубли (₽), метрические единицы (см/кг/м). Мультиязычность и мультивалютность — вне scope, roadmap.
- Строки интерфейса собраны в `lang/ru.php` (массив ключ→значение) — минимальная готовность к будущему добавлению `en.php` без переписывания логики.

### 4.12 Служебные страницы
- 404 — несуществующий slug/URL.
- 500 — фатальная ошибка; в боевом режиме текст общий, детали только в логе (`APP_DEBUG` показывает подробности разработчику).
- Логи: PHP-ошибки и ошибки приложения пишутся в `/storage/logs/` (вне public, недоступны по URL); ротация — простая, по размеру файла.

### 4.13 Демо-контент «Ёлочный дворик»
- Установщик грузит полный демо-набор: 6–8 веток категорий × 3–5 игрушек ≈ 30 товаров с фото, ценами, характеристиками (цвет, материал, размер) и тегами.
- Демо-страницы: «О магазине», «Доставка и оплата», «Контакты» — заполненные тексты без lorem ipsum.
- Источник фото игрушек согласуется отдельно (стоковые фото или генерация); до согласования в репозиторий кладутся placeholder-изображения, но не «лорем» в текстах.

## 5. Админ-панель (MVP)

Одна роль — админ (мультипользовательность и роли — roadmap).

- **Товары:** список с поиском/фильтром по категории, создание/редактирование/удаление, загрузка фото, управление характеристиками и тегами, переключение видимости и «на ёлке».
- **Категории:** древовидный редактор (создание/переименование/перемещение/удаление, сортировка внутри родителя).
- **Заказы:** список с фильтрами по статусу/дате, просмотр карточки, смена статуса, удаление.
- **CRM (модуль Crm, решение 28; ТЗ — `crm.md`):** клиенты — список с метриками (LTV, средний чек, последний заказ) и фильтрами (поиск, сегмент, тег); карточка клиента «360°» (вкладки: заказы, лента заметок, адресная книга, задачи); автосегменты VIP/Разовый/Новый/Уснувший/Постоянный (пороги в настройках `crm_new_days`, `crm_vip_sum`); ручные теги; аналитика за период (выручка, средний чек, конверсия по статусам, новые/повторные покупатели, отток, доля повторных); брошенные корзины гостей; задачи с дедлайнами. В карточке заказа — ссылка на клиента, быстрые заметка и задача.
- **Контент:** статичные страницы (WYSIWYG), секции главной.
- **Меню:** управление пунктами меню (включить/выключить, порядок, тип пункта: категория/страница/ссылка).
- **Настройки сайта:** название, логотип, favicon, контакты, соцсети, валюта, email для уведомлений о заказах, стоимость доставки, акцентные цвета темы; SMTP-настройки с кнопкой тестового письма.
- **Медиа:** простая библиотека файлов (загрузка, выбор в редакторе/товарах).
- **Бэкап:** кнопка «Создать бэкап» — система собирает ZIP-архив (все файлы сайта + SQL-дамп БД своим кодом) и отдаёт его на скачивание. Расписание автобэкапов и восстановление из архива — roadmap.

## 6. Технологии и архитектура

- Язык: PHP 8.3+ (проверено на 8.5/8.6), без фреймворков. Платформа CMS — модуль `Main`, классы разложены по назначениям (Http, Auth, Security, Text, Mail, Database, View, Caching, Settings, Storage, Modules, Ui), без магии.
- Шаблонизатор: **чистые PHP-вьюхи** (решение принято 16.12.2026). Один layout + файлы страниц в `/themes/default/`, хелпер `e()` для экранирования вывода. Хранится чистый HTML. Twig и свой мини-шаблонизатор — отклонены; сменяемость формата гарантируется хранением HTML, а не движком.
- Тема: одна встроенная тема `/themes/default/` с простыми переопределяемыми шаблонами (header, footer, product-card, category-page, page и т.д.) — код должен быть читаемым, чтобы владелец правил под себя без погружения. Настройки цветов/логотипа применяются поверх темы. Система нескольких тем — roadmap.
- WYSIWYG: **Editor42 42.0.0 compat** (MIT-форк TinyMCE 6 с закрытыми CVE; совместимый API `tinymce`, русская локаль `langs/ru.js`), вендорен в `public/assets/vendor/editor42/` (решение 42). Хранение — чистый HTML; интерфейс редактора сменяемый (требование к архитектуре хранения). Контент из редактора прогоняется через whitelist-фильтр `kernel/Modules/Main/classes/Text/HtmlSanitizer.php` (`HtmlSanitizer::sanitize()`) перед сохранением (защита от XSS, п.6).
- Безопасность (обязательно): prepared statements везде, CSRF-токены на всех мутациях, whitelist-фильтрация HTML из WYSIWYG (защита от XSS), хэширование паролей (`password_hash`), сессии с httponly-cookie, санитизация всех входных данных.

### 6.2 Упрощения (решение 17.12.2026, принцип «АК-47»)

- **Без флэш-сообщений**: об ошибок и успехах сообщаем прямо на странице (обычный текст рядом с формой).
- **Без фреймворка валидации**: проверки на входе — короткие if'ы в контроллерах, без форму-классов и правил.
- **Без системы миграций**: одна схема `install/schema.sql`, установщик применяет её целиком. Обновления схемы — ручные правки установщиком до релиза v1; автоапдейтер и миграции — roadmap.
- Имя файла схемы — `schema.sql` (просто и понятно; альтернатива `setup.sql` — на имя не претендуем).
- Всё остальное — без магии: никаких ServiceProvider, контейнеров, событий, очередей. Из Laravel берём только идею разделения «роутер → контроллер → модель → вьюха».

### 6.1 Дерево проекта и поток запроса

```
/                      корень (вебрут хостинга)
├── public/            вебрутов: единственная точка входа
│   ├── index.php      роутинг: URL → контроллер (роуты из манифестов модулей)
│   ├── .htaccess      rewrite для Apache (ЧПУ)
│   ├── robots.txt     генерит установщик
│   ├── sitemap.xml    генерит cron/движок
│   └── assets/        скомпилированные css/ js/ + img/ (демо, favicon) + vendor/ (Editor42, Bootstrap + лицензии)
├── kernel/            загрузка приложения и модули CMS (простые файлы, без магии; PSR-4, PascalCase)
│   ├── bootstrap.php  конфиг, autoloader, сессии, APP_DEBUG, логирование
│   ├── helpers.php    общие шаблонные хелперы: e(), t(), money()
│   └── Modules/       модули (п.6.3); у каждого module.php, routes.php, classes/, views/, README.md
│       ├── Main/      ядро CMS: platform namespace по назначениям (Http, Auth, Security, Text, Mail,
│       │              Database, View, Caching, Settings, Storage, Modules, Ui), оркестрация
│       │              (Home, Checkout, Admin\Orders, Admin\Privacy, PrivacyService), бэк-офис,
│       │              настройки, бэкап, раздача загрузок; resources/mail-templates/mail-layout.html
│       ├── Catalog/   товары, категории, цены, остатки, фото, свойства, поиск, ProductBadges
│       ├── Sales/     корзина, заказы, статусы, остатки, OrderMailer, OrderStatus,
│       │              resources/mail-templates/order-*.html
│       ├── Customers/ аккаунты, вход, сброс пароля, кабинет, согласия ПДн, PasswordResetMailer,
│       │              resources/mail-templates/password-reset.html
│       ├── Content/   страницы, блог, меню, медиа, SEO (sitemap), ArticleCover
│       └── Crm/       клиенты 360°, сегменты, заметки, адреса, задачи, аналитика, брошенные корзины
├── themes/default/    тема: вьюхи витрины (по подпапкам-участкам) + исходники визуала
│   ├── layout.php     сборка: верх + контент + низ (меню и корзина — централизованно)
│   ├── partials/      header.php (верх), footer.php (низ)
│   ├── home/, catalog/ (category, detail, search, card), cart/ (index, checkout, success)
│   ├── account/*.php, content/page.php, errors/*.php, install.php
│   ├── scss/          main.scss — стили темы (сборка → public/assets/css)
│   └── js/            main.js — скрипты темы (сборка → public/assets/js)
├── lang/ru.php        строки интерфейса
├── install/           веб-установщик + schema.sql + demo-data.sql + nginx.conf.example
├── scripts/           инструменты: deploy.sh, build-assets.sh, smoke.sh, test-unit.php,
│                      import-catalog.php, migrate-tables.php, cron/sitemap.php
├── vendor/            PHPMailer (LGPL)
├── storage/           logs/ (вне public), uploads/ (загрузки)
└── config/            config.php (генерит установщик, вне git)
```

Поток запроса: `public/index.php` → bootstrap (конфиг, сессия) → `ModuleRegistry` собирает маршруты активных модулей → `Router` находит маршрут → `MiddlewarePipeline` выполняет маршрутные middleware (`admin`, `customer`, `post`, `csrf`/`csrf_json`) → `ControllerHandler` (внутри — page-cache для анонимных GET) → контроллер модуля (читает данные через модели своего/другого модуля по публичному API) → `View` рендерит вьюху (витрина — в теме, админка — в модуле) в `layout.php` → HTML с `e()`-экранированием. Витрина и админка домена живут в одном модуле (вертикальный срез); админ-вьюхи оборачиваются в layout модуля `Main`. Сквозные проверки вынесены из действий в middleware-конвейер: `admin`/`customer` — авторизация, `post` — метод мутации, `csrf`/`csrf_json` — CSRF-токен (решение 26).

Отдача загрузок: файлы лежат в `storage/uploads/<подкаталог>/` (вне public, вне git, в бэкапе); URL вида `/uploads/<подкаталог>/<файл>` обрабатывает контроллер `Kernel\Modules\Main\Controllers\Uploads`, который безопасно отдаёт файл из хранилища (защита от path traversal через `realpath`-containment, `ETag`/`Last-Modified` с поддержкой 304, `Cache-Control`, `X-Content-Type-Options: nosniff`). Настройка веб-сервера и симлинки не нужны: штатной маршрутизации всего в `index.php` достаточно — CMS разруливает раздачу сама.

### 6.3 Модульная система (решение 19.12.2026, модульный монолит)

Раньше (вариант А, решение 17.12) магазин жил в ядре, а модулем была только админка. По требованию
владельца система переведена в **модульный монолит**: бизнес-логика разбита на доменные модули,
каждый — самодостаточная папка. Один код, один деплой, но чёткие границы и публичные API (без
DI-контейнеров, шины событий и фреймворков — в духе «чистый PHP без магии», п.2).

- **Модуль = папка** `kernel/Modules/<Name>/` (имя в PascalCase = сегмент неймспейса) с манифестом
  `module.php`: `name`, `title`, `version`, `description`, `requires`, `routes`, `admin_menu`, `install`.
- **Main — это ядро CMS**, а не обычный прикладной модуль: он не отключается и содержит платформу
  в namespace по назначениям внутри `classes/` (`Http`, `Auth`, `Security`, `Text`, `Mail`, `Database`,
  `View`, `Caching`, `Settings`, `Storage`, `Modules`, `Ui`), общий layout писем, оркестрацию
  сквозных сценариев и бэк-офис. Общего `classes/Core` нет. Остальные модули (Catalog, Sales,
  Customers, Content, Crm) — прикладные; их зависимость от `Kernel\Modules\Main\<Назначение>\*` —
  это зависимость от платформы CMS (решения 35–36).
- **Оркестрация в Main**: сценарии, которым нужны несколько доменов, живут в `Main\Controllers`/
  `Main\Services`: главная (`Home` — Catalog + Content), оформление заказа (`Checkout` — Sales +
  Customers), админ-карточка заказа (`Admin\Orders` — Sales + Crm), персональные данные
  (`Admin\Privacy` + `PrivacyService` — Customers + Sales + Crm).
- **Классы — в `classes/`**: единая автозагрузка PSR-4 `Kernel\Modules\<Name>\<Путь>` →
  `kernel/Modules/<Name>/classes/<Путь>.php`, без отдельных веток для «ядра». Появилась папка
  модуля — все её классы доступны сразу, ручных регистраций нет.
- **Маршруты** каждого модуля в его `routes.php`; `public/index.php` собирает маршруты активных модулей
  через `ModuleRegistry`. Отдельного `kernel/routes.php` больше нет. Третий элемент цели маршрута —
  список middleware (`admin`, `customer`, `post`, `csrf`, `csrf_json`); `Router` собирает из него
  `MiddlewarePipeline` до вызова контроллера (решение 26).
- **Вертикальный срез**: модуль держит и витрину, и админку своего домена. Админ-вьюхи оборачиваются
  в layout модуля `Main` (`View::renderWithLayout`), витринные — в layout темы (`View::render`).
- **Меню админки** строится из `admin_menu` манифестов (сортировка по `sort`), хардкода в layout нет. Группы задаются через `admin_menu_groups`: пункт с `group` попадает в `children` соответствующей группы; название системы в админке — **Site-S**, `site_name` остаётся названием конкретной витрины.
- **Активность**: папка есть → модуль активен; выключить — настройка `module_<Name>_enabled`.
  Страница «Модули» в админке (`Main`): список, версии, зависимости, вкл/выкл, накатка `install.sql`.
- **Таблицы модуля** — со своим префиксом (`catalog_`, `sales_`, `customers_`, `content_`, `main_`);
  для сторонних модулей — `install.sql` в папке модуля.
- **Расширяемость**: новый модуль (например, «Новости») = новая папка с манифестом; витринные шаблоны
  может давать сам модуль в `views/storefront/` (тема имеет приоритет — `View::renderStorefront`).
- **Связь между модулями** — только через публичные API (модели/сервисы), граф зависимостей
  прикладных модулей направлен вниз и ацикличен: Catalog самостоятелен; Content → Catalog (меню,
  sitemap); Sales → Catalog (товары, остатки); Customers → Sales (миграция корзины при входе);
  Crm → Sales (заказы, гостевые корзины, статусы); Main как ядро предоставляет платформу всем
  модулям, собирает их реестр и оркестрирует сквозные сценарии. Поле `requires` в манифестах
  дополнительно учитывает FK/порядок установки таблиц.
- Цена для ядра: `ModuleRegistry` (~90 строк) и `Router::add()`.

### 6.4 Микро-ORM, строгая типизация и инвентаризация классов (решения 17.12.2026 и 36)

**Микро-ORM (свой, без зависимостей).** По требованию владельца ORM-слой живёт в `kernel/Modules/Main/classes/Database/`: `Database.php` (подключение PDO, транзакции, служебные операции дампа), `Model.php` (CRUD-база и вход в `Query`), `Query.php` (построитель запросов: select/where/whereIn/подзапросы/join/groupBy/orderBy/limit/offset/FOR UPDATE, агрегаты `selectCount/selectSum/selectCountWhere/selectSumWhere/min/max`, период `selectDatePeriod/groupByDatePeriod`, вставка/upsert/insertOrIncrement/update/increment/delete). Модели описывают выборки методами ORM и не содержат прямых SQL/PDO-запросов; архитектурный тест `scripts/test-unit.php` запрещает прямой SQL вне `Main\Database`. Внешний ORM (Doctrine и т.п.) **отклонён**: нарушает ключевое ограничение проекта — самодостаточность, отсутствие Composer/npm-зависимостей (п.2). Свой слой — ноль зависимостей, без «магии» (рефлексии, прокси) — в духе стиля проекта.

**Строгая типизация.** Все классы (ядро, модели, контроллеры) объявляют `declare(strict_types=1)` и имеют типизированные сигнатуры (аргументы и возврат). Типизированы также entry-скрипты (`public/index.php`, `cron/sitemap.php`). Строгий режим вскрыл и исправил несколько реальных багов (самоссылка `$data['name']` в `Admin\Products`, namespace-ловля `catch(RuntimeException)` в checkout, неквалифицированные `Category`/`Cart` в `Account`).

**Инвентаризация ключевых классов** (состояние на 25.12.2026, модульный монолит; всего 85 классов в `classes/` модулей + vendored PHPMailer).
Классы платформы Main разложены по назначениям: `Kernel\Modules\Main\Http`, `Auth`, `Security`, `Text`, `Mail`, `Database`, `View`, `Caching`, `Settings`, `Storage`, `Modules`, `Ui`; общего `Core` нет.

| Класс | Файл | Namespace | Назначение |
|---|---|---|---|
| **Main: Http** |||
| `Http\Request` | `…/Main/classes/Http/Request.php` | `Kernel\Modules\Main\Http` | Минимальный запрос конвейера (метод, путь, POST) |
| `Http\Response` | `…/Main/classes/Http/Response.php` | `Kernel\Modules\Main\Http` | Ответ middleware: статус, заголовки, тело, короткое замыкание |
| `Http\Router` | `…/Main/classes/Http/Router.php` | `Kernel\Modules\Main\Http` | Таблица маршрутов → контроллер/действие, `{slug}`-параметры, сборка middleware |
| `Http\ControllerHandler` | `…/Main/classes/Http/ControllerHandler.php` | `Kernel\Modules\Main\Http` | Terminus конвейера: вызов контроллера внутри `Cache::renderPage` |
| `Http\MiddlewarePipeline` | `…/Main/classes/Http/MiddlewarePipeline.php` | `Kernel\Modules\Main\Http` | Конвейер middleware; fallback — контроллер |
| `Http\MiddlewareInterface` | `…/Main/classes/Http/MiddlewareInterface.php` | `Kernel\Modules\Main\Http` | Контракт middleware |
| `Http\RequestHandlerInterface` | `…/Main/classes/Http/RequestHandlerInterface.php` | `Kernel\Modules\Main\Http` | Контракт обработчика |
| `Http\Middleware\AdminAuth` | `…/Main/classes/Http/Middleware/AdminAuth.php` | `Kernel\Modules\Main\Http\Middleware` | Редирект неавторизованного админа на `/admin/login` |
| `Http\Middleware\CustomerAuth` | `…/Main/classes/Http/Middleware/CustomerAuth.php` | `Kernel\Modules\Main\Http\Middleware` | Редирект неавторизованного покупателя на `/login` |
| `Http\Middleware\PostMiddleware` | `…/Main/classes/Http/Middleware/PostMiddleware.php` | `Kernel\Modules\Main\Http\Middleware` | Запрет не-POST запросов к мутациям (405) |
| `Http\Middleware\CsrfMiddleware` | `…/Main/classes/Http/Middleware/CsrfMiddleware.php` | `Kernel\Modules\Main\Http\Middleware` | Проверка CSRF-токена; JSON-режим для AJAX |
| **Main: Auth, Security, Text, Mail** |||
| `Auth\Auth` | `…/Main/classes/Auth/Auth.php` | `Kernel\Modules\Main\Auth` | Сессия и идентичность (админ/покупатель) |
| `Security\Csrf` | `…/Main/classes/Security/Csrf.php` | `Kernel\Modules\Main\Security` | CSRF-токен для мутаций |
| `Security\LoginThrottle` | `…/Main/classes/Security/LoginThrottle.php` | `Kernel\Modules\Main\Security` | Rate limiting форм входа |
| `Text\HtmlSanitizer` | `…/Main/classes/Text/HtmlSanitizer.php` | `Kernel\Modules\Main\Text` | Whitelist-фильтр HTML из WYSIWYG (`sanitize`) |
| `Text\Slug` | `…/Main/classes/Text/Slug.php` | `Kernel\Modules\Main\Text` | Транслитерация и slug'и (`make`) |
| `Mail\Mailer` | `…/Main/classes/Mail/Mailer.php` | `Kernel\Modules\Main\Mail` | Транспорт писем (PHPMailer/mail), рендер HTML-шаблонов |
| **Main: Database, View, Caching, Settings, Storage, Modules, Ui** |||
| `Database\Database` | `…/Main/classes/Database/Database.php` | `Kernel\Modules\Main\Database` | Подключение PDO (singleton) |
| `Database\Model` | `…/Main/classes/Database/Model.php` | `Kernel\Modules\Main\Database` | Микро-ORM: CRUD таблиц, транзакции, `query()` |
| `Database\Query` | `…/Main/classes/Database/Query.php` | `Kernel\Modules\Main\Database` | Построитель запросов: выборки, условия, агрегаты, upsert, update/delete |
| `View\View` | `…/Main/classes/View/View.php` | `Kernel\Modules\Main\View` | Рендер вьюх: тема/модуль + layout, фрагменты без layout |
| `Caching\Cache` | `…/Main/classes/Caching/Cache.php` | `Kernel\Modules\Main\Caching` | Тегированный кеш memcached и page-cache |
| `Settings\Settings` | `…/Main/classes/Settings/Settings.php` | `Kernel\Modules\Main\Settings` | Настройки сайта из `main_settings` (атомарный файловый кеш) |
| `Storage\Upload` | `…/Main/classes/Storage/Upload.php` | `Kernel\Modules\Main\Storage` | Единая проверка MIME/размера и сохранение загрузок |
| `Modules\ModuleRegistry` | `…/Main/classes/Modules/ModuleRegistry.php` | `Kernel\Modules\Main\Modules` | Реестр модулей: скан манифестов, активность, меню, `install.sql` |
| `Ui\Icon` | `…/Main/classes/Ui/Icon.php` | `Kernel\Modules\Main\Ui` | Inline-SVG иконки админки |
| **Main: оркестрация и бэк-офис** |||
| `Controllers\Home` | `…/Main/classes/Controllers/Home.php` | `Kernel\Modules\Main\Controllers` | Главная витрины: композиция Catalog + Content |
| `Controllers\Checkout` | `…/Main/classes/Controllers/Checkout.php` | `Kernel\Modules\Main\Controllers` | Оформление заказа: Sales + Customers + почта |
| `Controllers\Uploads` | `…/Main/classes/Controllers/Uploads.php` | `Kernel\Modules\Main\Controllers` | Раздача `/uploads/...` из `storage/uploads` |
| `Controllers\Admin\Auth` | `…/Main/classes/Controllers/Admin/Auth.php` | `Kernel\Modules\Main\Controllers\Admin` | Админ: вход/выход/смена пароля |
| `Controllers\Admin\Settings` | `…/Main/classes/Controllers/Admin/Settings.php` | `Kernel\Modules\Main\Controllers\Admin` | Админ: настройки, SMTP, логотип/favicon, тест-письмо |
| `Controllers\Admin\Orders` | `…/Main/classes/Controllers/Admin/Orders.php` | `Kernel\Modules\Main\Controllers\Admin` | Админ: карточка заказа, статус (возврат остатков), правка; Sales + Crm |
| `Controllers\Admin\Privacy` | `…/Main/classes/Controllers/Admin/Privacy.php` | `Kernel\Modules\Main\Controllers\Admin` | Админ: журнал согласий и операции ПДн |
| `Controllers\Admin\Backup` | `…/Main/classes/Controllers/Admin/Backup.php` | `Kernel\Modules\Main\Controllers\Admin` | Админ: выгрузка бэкапа |
| `Controllers\Admin\Modules` | `…/Main/classes/Controllers/Admin/Modules.php` | `Kernel\Modules\Main\Controllers\Admin` | Админ: реестр модулей, вкл/выкл, `install.sql` |
| `Models\AdminUser` | `…/Main/classes/Models/AdminUser.php` | `Kernel\Modules\Main\Models` | Администраторы: проверка логина/пароля, смена пароля |
| `Services\Backup` | `…/Main/classes/Services/Backup.php` | `Kernel\Modules\Main\Services` | Бэкап: ZIP (SQL-дамп своим кодом + загрузки) |
| `Services\PrivacyService` | `…/Main/classes/Services/PrivacyService.php` | `Kernel\Modules\Main\Services` | Транзакционная оркестрация ПДн: Customers + Sales + Crm |
| **Модуль Catalog** |||
| `Product` | `…/Catalog/classes/Models/Product.php` | `Kernel\Modules\Catalog\Models` | Товары: каталог, фильтры, поиск; API остатков |
| `Category` | `…/Catalog/classes/Models/Category.php` | `Kernel\Modules\Catalog\Models` | Категории: дерево, крошки, `getTopLevel`/`getActiveSlugs` |
| `Property` | `…/Catalog/classes/Models/Property.php` | `Kernel\Modules\Catalog\Models` | Справочник и валидация типизированных свойств |
| `Services\ProductBadges` | `…/Catalog/classes/Services/ProductBadges.php` | `Kernel\Modules\Catalog\Services` | Метки «Новинка» и «Хит» |
| `Controllers\Catalog` | `…/Catalog/classes/Controllers/Catalog.php` | `Kernel\Modules\Catalog\Controllers` | Витрина: категория, товар, поиск |
| `Controllers\Admin\Catalog` | `…/Catalog/classes/Controllers/Admin/Catalog.php` | `Kernel\Modules\Catalog\Controllers\Admin` | Админ: `/admin/catalog` (дерево + товары) |
| `Controllers\Admin\Products` | `…/Catalog/classes/Controllers/Admin/Products.php` | `Kernel\Modules\Catalog\Controllers\Admin` | Админ: CRUD товаров, фото, свойства |
| `Controllers\Admin\Properties` | `…/Catalog/classes/Controllers/Admin/Properties.php` | `Kernel\Modules\Catalog\Controllers\Admin` | Создание свойства справочника (AJAX) |
| `Controllers\Admin\Categories` | `…/Catalog/classes/Controllers/Admin/Categories.php` | `Kernel\Modules\Catalog\Controllers\Admin` | Админ: CRUD категорий |
| **Модуль Sales** |||
| `Cart` | `…/Sales/classes/Models/Cart.php` | `Kernel\Modules\Sales\Models` | Корзина: гость/покупатель, миграция |
| `GuestCart` | `…/Sales/classes/Models/GuestCart.php` | `Kernel\Modules\Sales\Models` | Гостевая корзина в БД (cookie `SSITE_CART`) |
| `Order` | `…/Sales/classes/Models/Order.php` | `Kernel\Modules\Sales\Models` | Заказы: создание в транзакции, статусы, обезличивание контактов |
| `OrderItem` | `…/Sales/classes/Models/OrderItem.php` | `Kernel\Modules\Sales\Models` | Позиции заказа |
| `Services\OrderMailer` | `…/Sales/classes/Services/OrderMailer.php` | `Kernel\Modules\Sales\Services` | Письма о новом заказе и смене статуса |
| `Support\OrderStatus` | `…/Sales/classes/Support/OrderStatus.php` | `Kernel\Modules\Sales\Support` | Статусы, подписи и бейджи заказов |
| `Controllers\Cart` | `…/Sales/classes/Controllers/Cart.php` | `Kernel\Modules\Sales\Controllers` | Витрина: корзина |
| `Controllers\AccountOrders` | `…/Sales/classes/Controllers/AccountOrders.php` | `Kernel\Modules\Sales\Controllers` | Витрина: история заказов и повтор |
| `Controllers\Admin\Dashboard` | `…/Sales/classes/Controllers/Admin/Dashboard.php` | `Kernel\Modules\Sales\Controllers\Admin` | `/admin`: список заказов, фильтр, канбан |
| **Модуль Customers** |||
| `Customer` | `…/Customers/classes/Models/Customer.php` | `Kernel\Modules\Customers\Models` | Покупатели, пароли, сброс, обезличивание/удаление аккаунта |
| `Consent` | `…/Customers/classes/Models/Consent.php` | `Kernel\Modules\Customers\Models` | Журнал согласий ПДн |
| `Services\PasswordResetMailer` | `…/Customers/classes/Services/PasswordResetMailer.php` | `Kernel\Modules\Customers\Services` | Письмо со ссылкой на смену пароля |
| `Controllers\Account` | `…/Customers/classes/Controllers/Account.php` | `Kernel\Modules\Customers\Controllers` | Витрина: регистрация/вход/сброс/профиль |
| **Модуль Content** |||
| `Page` | `…/Content/classes/Models/Page.php` | `Kernel\Modules\Content\Models` | Статичные страницы |
| `Article` | `…/Content/classes/Models/Article.php` | `Kernel\Modules\Content\Models` | Статьи журнала |
| `ArticleCategory` | `…/Content/classes/Models/ArticleCategory.php` | `Kernel\Modules\Content\Models` | Категории журнала |
| `ArticleTag` | `…/Content/classes/Models/ArticleTag.php` | `Kernel\Modules\Content\Models` | Теги статей |
| `Menu` | `…/Content/classes/Models/Menu.php` | `Kernel\Modules\Content\Models` | Автосборка меню (Catalog + страницы) |
| `Media` | `…/Content/classes/Models/Media.php` | `Kernel\Modules\Content\Models` | Медиа-библиотека |
| `Services\Seo` | `…/Content/classes/Services/Seo.php` | `Kernel\Modules\Content\Services` | Базовый URL и генерация `sitemap.xml` |
| `Services\ArticleCover` | `…/Content/classes/Services/ArticleCover.php` | `Kernel\Modules\Content\Services` | Обложка статьи витрины |
| `Controllers\Page` | `…/Content/classes/Controllers/Page.php` | `Kernel\Modules\Content\Controllers` | Витрина: страница `/stranica/{slug}` |
| `Controllers\Articles` | `…/Content/classes/Controllers/Articles.php` | `Kernel\Modules\Content\Controllers` | Витрина: журнал `/stati` |
| `Controllers\Admin\Pages` | `…/Content/classes/Controllers/Admin/Pages.php` | `Kernel\Modules\Content\Controllers\Admin` | Админ: CRUD страниц (WYSIWYG, HTML-фильтр) |
| `Controllers\Admin\Articles` | `…/Content/classes/Controllers/Admin/Articles.php` | `Kernel\Modules\Content\Controllers\Admin` | Админ: CRUD статей и категорий |
| `Controllers\Admin\Media` | `…/Content/classes/Controllers/Admin/Media.php` | `Kernel\Modules\Content\Controllers\Admin` | Админ: медиа-библиотека |
| `Controllers\Admin\Seo` | `…/Content/classes/Controllers/Admin/Seo.php` | `Kernel\Modules\Content\Controllers\Admin` | Форс-регенерация sitemap |
| **Модуль Crm** |||
| `Models\Customer` | `…/Crm/classes/Models/Customer.php` | `Kernel\Modules\Crm\Models` | Клиенты с метриками, карточка, очистка ПДн |
| `Models\Segment` | `…/Crm/classes/Models/Segment.php` | `Kernel\Modules\Crm\Models` | Автосегменты (`classify`) |
| `Models\Tag` | `…/Crm/classes/Models/Tag.php` | `Kernel\Modules\Crm\Models` | Ручные теги клиентов |
| `Models\Note` | `…/Crm/classes/Models/Note.php` | `Kernel\Modules\Crm\Models` | Заметки менеджера |
| `Models\Address` | `…/Crm/classes/Models/Address.php` | `Kernel\Modules\Crm\Models` | Адресная книга |
| `Models\Task` | `…/Crm/classes/Models/Task.php` | `Kernel\Modules\Crm\Models` | Задачи менеджера |
| `Models\Analytics` | `…/Crm/classes/Models/Analytics.php` | `Kernel\Modules\Crm\Models` | Аналитика заказов за период |
| `Controllers\Admin\Customers` | `…/Crm/classes/Controllers/Admin/Customers.php` | `Kernel\Modules\Crm\Controllers\Admin` | Клиенты и карточка «360°» |
| `Controllers\Admin\Analytics` | `…/Crm/classes/Controllers/Admin/Analytics.php` | `Kernel\Modules\Crm\Controllers\Admin` | Аналитика |
| `Controllers\Admin\Carts` | `…/Crm/classes/Controllers/Admin/Carts.php` | `Kernel\Modules\Crm\Controllers\Admin` | Брошенные/конвертированные корзины |
| `Controllers\Admin\Tasks` | `…/Crm/classes/Controllers/Admin/Tasks.php` | `Kernel\Modules\Crm\Controllers\Admin` | Задачи |
| **Vendored** |||
| `PHPMailer\PHPMailer\*` | `/vendor/phpmailer/` | `PHPMailer\PHPMailer` | PHPMailer 7.5.0 (LGPL) — отправка почты |
Entry-скрипты (не классы): `public/index.php` (единственная точка входа), `scripts/cron/sitemap.php`,
`install/index.php` (веб-установщик), `install/gen-demo-images.php`, `scripts/import-catalog.php`,
`scripts/migrate-tables.php`, `kernel/bootstrap.php`, `kernel/helpers.php`, `lang/ru.php`.

## 7. Структура БД (эскиз)

Имена таблиц несут префикс модуля-владельца (`catalog_`, `sales_`, `customers_`, `content_`, `crm_`, `main_`).

- `catalog_categories` (id, parent_id, name, slug, sort, meta_title, meta_description, is_active…)
- `catalog_products` (id, category_id, name, slug, price, quantity, description_short, description_full, meta_title, meta_description, show_on_tree, is_active…)
- `catalog_product_images` (product_id, path, sort)
- `catalog_product_properties` (product_id, prop_key, prop_value) — значения свойств; у свойства типа checkbox у товара несколько значений = несколько строк с одним ключом
- `catalog_properties_dict` (prop_key, prop_type «string»/«number»/«checkbox», options_json — варианты значений checkbox) — типизированный справочник свойств (решение 27)
- `catalog_tags`, `catalog_product_tags`
- `catalog_home_sections` (id, type [banner|products|text], settings_json, sort, is_active) — секции главной страницы
- `content_pages` (id, title, slug, content_html, meta…, is_visible, sort)
- `content_article_categories` (id, parent_id, name, slug, sort, meta…, is_active) — дерево категорий журнала (решение 25), FK parent CASCADE
- `content_articles` (id, category_id, title, slug, excerpt, content_html, cover_path, meta…, status ENUM('draft','published'), published_at, created_at) — статьи журнала; FK category SET NULL (удаление категории не сносит статьи); KEY idx_status_pub, FULLTEXT (title, excerpt, content_html)
- `content_article_tags` (id, name, slug) и `content_article_tag_link` (article_id, tag_id) — теги статей, CASCADE на удаление
- `content_media` (id, path, mime, created_at)
- `sales_orders` (id, number, created_at, customer_id nullable, customer_name, phone, email, address, delivery_method, delivery_price, comment, total, status, pos — ручной порядок в колонке канбана, checkout_token NULL UNIQUE — idempotency-ключ формы оформления, решение 42)
- `sales_order_items` (order_id, product_id, name_snapshot, price_snapshot, qty)
- `sales_cart_items` (customer_id, product_id, qty) — корзина авторизованных; гостевая корзина — БД (см. ниже)
- `sales_guest_carts` (id, token, email, created_at, updated_at, converted_order_id) + `sales_guest_cart_items` (cart_id, product_id, qty) — гостевые корзины (решение 28): токен в cookie `SSITE_CART`, корзина переживает закрытие браузера; после оформления заказа помечается конвертированной, список «брошенных» показывает Crm
- `main_settings` (key, value) — сайт, контакты, цвета, доставка, SMTP, флаг `module_<Name>_enabled`
- `main_users` (id, login, password_hash, role, auth_version — версия сессии для отзыва при смене пароля) — в MVP одна запись (админ)
- `customers_accounts` (id, email, password_hash, name, phone, reset_token — SHA-256 хеш токена сброса, reset_expires, auth_version, created_at) — покупатели
- `customers_consents` (id, customer_id NULL, order_id NULL, kind «checkout»/«registration», ip, user_agent, created_at) — журнал фактов согласия на обработку персональных данных (решение 23); FK на аккаунт и заказ с ON DELETE SET NULL
- `crm_addresses` (id, customer_id FK CASCADE, recipient, phone, city, street, postal_code, is_default, created_at) — адресная книга клиента (решение 28)
- `crm_notes` (id, customer_id FK CASCADE, author_id, text, created_at) — заметки менеджера о клиенте (решение 28)
- `crm_tags` (id, name, slug) + `crm_tag_link` (customer_id, tag_id) — ручные теги клиентов, CASCADE (решение 28)
- `crm_tasks` (id, customer_id NULL FK CASCADE, order_id NULL FK SET NULL, text, due_at, done_at, created_by, created_at) — задачи менеджера (решение 28)
- Меню (SPEC п.4.5, 5) собирается автоматически: корневые категории + видимые страницы; отдельной таблицы и управления нет (решение 18).
- Переименование живой БД — `scripts/migrate-tables.php` (идемпотентный `RENAME TABLE`).

## 8. Roadmap / перспективы (вне MVP, зафиксировать в ТЗ)

1. **Онлайн-оплата** (ЮKassa и аналоги): слой оплаты проектируется как интерфейс/модуль уже в MVP-коде, интеграция — следующий релиз.
2. **Интеграции служб доставки** (СДЭК, Почта России и др.): в MVP — только свой курьер с фиксированной ценой из настроек; список способов доставки проектируется как настраиваемый, под будущие API перевозчиков.
3. **Оптимизация медиа**: ресайз, генерация превью по размерам, WebP, ленивая загрузка — в MVP отдаются оригиналы до 5 МБ.
4. **Сменяемый WYSIWYG-редактор**: хранение чистого HTML гарантирует совместимость; интерфейс можно заменить без миграций.
5. **Библиотека поиска по отпечаткам** (предоставляется заказчиком) — подключение к поиску каталога.
6. **Мультипользовательность и роли** (админ/редактор/автор).
7. **Система тем / конструктор внешнего вида**; микроразметка schema.org на фронтенде.
8. **Мультисайтовость.**
9. **Усложнение установки** (Docker, CLI-установщик).
10. ~~**PSR-15-style middleware (конвейер обработчиков запросов).**~~ реализовано (22.12.2026, решение 26): собственный минимальный конвейер в стиле PSR-15 без внешних PSR-7/PSR-15 пакетов (ограничение самодостаточности, SPEC п.2). Авторизация, метод мутаций и CSRF проверяются по маршрутам до контроллера; инлайн-вызовы из действий удалены.

## 9. Нефункциональные требования

- Production-ready из коробки: демо-контент грузится установщиком, все страницы заполнены, нет заглушек «lorem ipsum» в ключевых местах.
- Скорость: каталог до ~1000 товаров без деградации (индексы на slug, category_id, цена; FULLTEXT на поиск).
- Совместимость: PHP 8.3+/MariaDB 10+; работа на shared-хостинге без SSH (загрузка через FTP/панель).
- Безопасность по п.6 обязательна.

### 9.1 Стенд разработки (решение 16.12.2026)

- Боевой сервер разработки: **85.143.221.153** (чистая VM, OS уточняется при первом входе — планировался Debian). Домен **sites.camouf.ru** направлен на эту машину.
- Доступ — по ssh-ключу; ключ на момент фиксации ТЗ ещё не настроен (нужно добавить публичный ключ разработчика в `authorized_keys` — через панель хостера или пароль).
- Всё, что нельзя проверить локально, проверяется здесь: конфиг веб-сервера, права на запись, `mail()`, cron для sitemap, установка «с нуля».
- Локальная macOS используется только как рабочее место разработчика (редактор, git); код живёт на сервере и выкладывается на домен.
- Стек на сервере ставится по чекупу: Nginx/Apache + PHP 8.3+ + MariaDB 10+ — максимально приближенно к целевому shared-хостингу; стенд работает на PHP 8.5.

---

## 10. История решений (все вопросы закрыты)

Все ветки design tree пройдены; ниже — итоговые решения для трассируемости.

1. ~~**Шаблонизатор:**~~ решено — чистые PHP-вьюхи (см. п.6). XSS закрывается на уровне системы (whitelist-фильтр HTML из WYSIWYG + `e()` при выводе).
2. ~~**Корзина:**~~ решено: гость — cookie+сессия, авторизованный — таблица `user_carts` (п.4.7).
3. ~~**Доставка:**~~ решено: свой курьер, фиксированная цена из настроек; интеграции СДЭК — roadmap (п.4.7).
4. ~~**Меню:**~~ решено: динамическое из БД, управление в админке (п.4.5).
5. ~~**Медиа:**~~ решено: оригиналы до 5 МБ без обработки, оптимизация в roadmap (п.4.8).
6. ~~**Email:**~~ решено: PHPMailer vendored + SMTP-настройки, общий layout в `Main/resources/mail-templates/`, письма о заказах в `Sales/resources/mail-templates/`, сброс пароля в `Customers/resources/mail-templates/` (п.4.9).
7. ~~**SEO:**~~ решено: robots.txt + sitemap.xml с cron-перегенерацией и форсом из админки; canonical; мета у всех страниц. Микроразметка schema.org — на фронтенде, вне scope движка (п.4.10).
8. ~~**Локализация:**~~ решено: только Россия — русский язык, рубли, метрические единицы (п.4.11).
9. ~~**Бэкапы/обновления:**~~ решено: кнопка «Создать бэкап» в админке — ZIP (файлы сайта + SQL-дамп) на скачивание; миграции схем и автоапдейтер — roadmap (п.5).
10. ~~**Лимиты и лицензии:**~~ решено: система бесплатная, без регистрации и лицензионных ключей; распространяется под свободной лицензией **MIT** (файл LICENSE в архиве). Vendored-библиотеки (Editor42 42.0.0 MIT, PHPMailer 7.5 LGPL) совместимы с условием сохранения их лицензионных текстов (`public/assets/vendor/editor42/license.txt`, `/vendor/phpmailer/LICENSE`). Монетизация — экспериментальный стрим, вне scope данного проекта.
11. ~~**Списание остатков (Q12):**~~ решено (вопрос задан 16.12.2026, ответ ожидается — по умолчанию принимается рекомендация): при оформлении заказа остатки проверяются и списываются в транзакции; при отмене заказа — возвращаются. Альтернативы: b) только отображение «есть/нет»; c) ручное списание админом. Если владелец выберет иной вариант — править п.4.7 и раздел 7.
12. ~~**Файловая структура:**~~ решено (по требованию владельца, 18.12.2026): все классы собраны в `/kernel/` — историческая раскладка того времени (актуальная структура — решения 35–36: Main разложен по namespace назначений, прикладные модули в `Modules/<Name>/classes`); все ассеты (включая исходники SCSS/JS) сведены в `public/assets/`; тестовые скриншоты убраны из корня. Поток запроса, схема БД и поведение не изменились.
13. ~~**Файловая структура темы:**~~ решено (по требованию владельца, 18.12.2026): всё, что отвечает за визуал, живёт вместе с темой — исходники `themes/default/scss/` и `themes/default/js/`, админка — `admin/scss/`; компиляция (build-assets.sh) кладет результат в `public/assets/css|js/` (наружу отдаётся только он). Layout разрезан на три редактируемых части: `partials/header.php` (верх: head+шапка+меню), контент (вьюхи страниц), `partials/footer.php` (низ: подвал+скрипты); `layout.php` — тонкая сборка.
14. ~~**Админка как модуль:**~~ решено (по требованию владельца, 18.12.2026): админка вынесена в отдельный модуль (позднее заменено решениями 21, 35–36: ядро CMS — модуль Main). Админка — единый фиксированный интерфейс, не рассчитанный на перевёрстку под проект; ядро остаётся витриной и движком, управление — подключаемым модулем. Модульная система (п.6.3) получила первое рабочее применение.
15. ~~**Админка на Bootstrap:**~~ решено (по требованию владельца, 18.12.2026): интерфейс админки переведён на Bootstrap 5.3.9 (лицензия MIT, вендорен вручную в `public/assets/vendor/bootstrap/` с LICENSE — как Editor42 и PHPMailer, без npm в рантайме). Используются штатные компоненты: offcanvas-сайдбар (на мобильных — выезжающий, на десктопе — колонка), таблицы `table`, формы `form-*`, карточки `card`, бейджи `badge`, alert'ы, btn-group фильтров. Кастомный scss админки сведён к палитре и мелочам (`kernel/Modules/Main/scss/`).
16. ~~**Разделы «Сводка» и «Заказы»:**~~ решено (по требованию владельца, 18.12.2026): «Сводка» переименована в **CRM** и поглощает полный список заказов с фильтром по статусу; отдельный раздел «Заказы» упразднён — остались карточка заказа (`/admin/orders/view`) и смена статуса (`/admin/orders/status`) по прямым ссылкам из CRM. Раздел развивается как односторонняя CRM: управление заказами + счётчики (покупатели, новые заказы).
17. ~~**Каталог одной страницей:**~~ решено (по требованию владельца, 18.12.2026): управление категориями и товарами объединено на странице `/admin/catalog` — слева дерево категорий (добавление/правка в модалке, удаление с подтверждением), справа список товаров выбранной категории; создание/правка товара — тоже модалка (данные подгружаются из `/admin/products/json`). Отдельные страницы `/admin/products`, `/admin/categories` и формы-редакторы удалены; в навигации один пункт «Каталог».
18. ~~**Раздел «Меню»:**~~ решено (по требованию владельца, 18.12.2026): раздел управления меню упразднён вместе с таблицей `menu_items` — меню сайта собирается автоматически (ветки первого уровня каталога + видимые страницы, признаки `is_active`/`is_visible`). Управление страница — список + модалка с WYSIWYG-редактором (сейчас Editor42, как каталог); страницы попадают в меню own-флагом «Показывать в меню сайта».
19. **Редизайн админки (18.12.2026):** функционал не менялся. Компоненты — стоковые bootstrap'овские (кнопки primary/secondary/outline/danger, таблицы, бейджи text-bg-*, ссылки, фокус); кастомом оставлена только оболочка (`kernel/Modules/Main/scss/admin.scss`): канвас #f4f4f2, ink-сайдбар #14171b с inline-SVG-иконками меню, структурный канбан, плоский ink-логин без градиента.

20. **Security-фиксы и проверки (18.12.2026):** GET-мутации переведены на POST с CSRF (`/admin/seo/sitemap`, `/admin/backup`, иначе 405); session-cookie получают `HttpOnly; SameSite=Lax; Secure` (secure — только при HTTPS); `public/sitemap.xml` на сервере доступен группе на запись (rsync его не трогает); в репозитории `scripts/smoke.sh` (матрица кодов витрины/админки) и `scripts/test-unit.php` (юнит хелперов и констант статусов).

21. **Модульный монолит (19.12.2026):** по требованию владельца плоская структура заменена на доменные модули (п.6.3). Платформа — namespace Main по назначениям (Http, Auth, Security, Text, Mail, Database, View, Caching, Settings, Storage, Modules, Ui; см. решения 35–36); бизнес-логика вынесена в модули `Main` (ядро/оркестратор + бэк-офис), `Catalog`, `Sales`, `Customers`, `Content`, позднее `Crm`. Классы модулей — в `classes/`, автозагрузка PSR-4 в PascalCase (`Kernel\Modules\<Name>\…` → `kernel/Modules/<Name>/classes/…`), без `strtolower`. Маршруты — из манифестов модулей (`kernel/routes.php` упразднён), админ-меню — из `admin_menu` манифестов. Витрина и админка домена в одном модуле (вертикальный срез); админ-вьюхи оборачиваются в layout `Main`, витринные — в layout темы, шаблоны витрины живут в теме по подпапкам-участкам (`home/`, `catalog/`, `cart/`, `account/`, `content/`). Все таблицы БД переименованы с префиксами модулей (`catalog_`, `sales_`, `customers_`, `content_`, `main_`); живая БД мигрирует `scripts/migrate-tables.php`. Раздача загрузок — через `Main\Uploads` (без симлинков и особых location nginx). URL, поведение и данные не изменились. Решение 14 (админка как единственный модуль) этим решением заменено.

22. **Почта отложена (21.12.2026):** по требованию владельца сайт на время живёт **без почты**. Сейчас почта выключена по умолчанию (`mail_enabled = 0`): любые отправки сразу возвращают false без обращения к PHPMailer; сброс пароля (`/forgot`) показывает честную заглушку вместо формы и не создаёт токены; уведомления о заказах просто не уходят (заказ и так виден в CRM). Настройки SMTP и кнопка тест-письма в админке остаются; почта включается переключателем в **Настройки → SMTP** (решение 43), без правки кода. Живые SMTP-креды вводятся в админке/конфиге сервера, не через чат/репозиторий, проверка живым тестовым письмом.
23. **Согласие на обработку ПДн и удаление данных (21.12.2026):** по требованию владельца: (а) при оформлении заказа и при регистрации — обязательная галка согласия, по умолчанию НЕ проставленная; без неё форма не уходит (required во вьюхе и проверка в контроллере); partial `themes/default/partials/consent.php` с раскрываемым текстом согласия; (б) каждый факт согласия пишется в `customers_consents` (клиент, заказ, тип, IP, UA) — модель `Customers\Models\Consent`; (в) админ-раздел «Персональные данные» (`/admin/privacy`, модуль Customers): журнал согласий с построчным удалением, список клиентов с операциями «Обезличить» (контакты в заглушку, пароль — случайная строка, идентификаторы из журнала сняты) и «Удалить» (аккаунт и его записи журнала удаляются); заказы во обоих случаях остаются как хоззапись, но контакты в них обезличиваются; операции за protect CSRF + confirm. Сессии PHP-файлы на сервере по запросу чистятся вручную (админ-UI их не видит).

24. **Тегированный кеш поверх memcached и кеш полных страниц (21.12.2026):** по требованию владельца — системный кеш с тег-инвалидацией («изменил цену товара — кеш этого товара сброшен»). Бэкенд: memcached на VM (127.0.0.1:11211, только localhost); клиент — чистый PHP по текстовому протоколу (`kernel/Modules/Main/classes/Caching/Cache.php`, без расширений PHP; при недоступности memcached кеш молча выключается). Теги реализованы счётчиками поколений `gen:<tag>` (время последнего сброса): запись помнит поколения своих тегов, чтение сверяет с текущими — расхождение значит «устарело»; сброс тега — один `set gen:<tag>`, без индексов и гонок. Публичные GET-страницы анонимов кэшируются целиком (`Cache::renderPage()`, хук в `public/index.php`, заголовок `X-Page-Cache: HIT/MISS`); обход: `/admin`, `/uploads`, мутации, авторизованные и посетители с корзиной. CSRF-токен в кэшированном HTML хранится под маркером и на хите подставляется текущий токен сессии. Теги рендера собирает контроллер через `Cache::tag()`: `product:{id}`, `category:{id}`, `catalog`, `menu`, `settings`, `page:{slug}`. Сбросы после commit: сохранение товара/категории/страницы/настроек, оформление заказа и отмена (возврат остатков). TTL записей 30 минут — страховка от забытых сбросов; полное выключение — `php scripts/cache-flush.php`. Секция `cache` в `config/config.php` (install-генерит).

25. **Журнал статей как отдельная система (21.12.2026):** по требованию владельца статьи больше не «статичные страницы», а полноценная система по образцу каталога с концепцией WordPress (posts vs pages, категории, теги, черновики): таблицы `content_article_categories` (дерево), `content_articles` (slug, анонс, тело, обложка, meta, status draft/published, published_at, FULLTEXT), `content_article_tags` + линк-таблица. `content_pages` остаются статичными страницами (политика, доставка). URL: `/stati` (лента с пагинацией), `/stati/{slug}`, `/stati/kategoriya/{slug}`, `/stati/tag/{slug}`; старые `/stranica/{article}` отдают 301 на журнал. Админка `/admin/articles` — тот же паттерн, что каталог (решение 17): дерево категорий слева, список статей справа, всё в модалках (WYSIWYG, обложка, теги строкой через запятую, статус). Журнал на главной — последние три статьи живьём; в подвале ссылка «Журнал»; sitemap включает статьи и архивы. Кеш (решение 24): теги `articles`, `article:{id}`, `article-cat:{id}`, сбросы из всех мутаций. Миграция живой БД — `scripts/migrate-articles.php` (переносит три статьи-страницы по slug, идемпотентна); чистая установка сеет журнал в `demo-data.sql`.

26. **Middleware-конвейер в стиле PSR-15 (22.12.2026):** реализован собственный минимальный конвейер в `kernel/Modules/Main/classes/Http` без внешних PSR-7/PSR-15 пакетов (запрет Composer-зависимостей, SPEC п.2): `Http\Request`, `Http\Response`, `MiddlewareInterface`, `RequestHandlerInterface`, `MiddlewarePipeline`, `ControllerHandler`. `Router` берёт список middleware из третьего элемента маршрута (`admin`, `customer`, `post`, `csrf`, `csrf_json`) и выполняет их по порядку; короткое замыкание возвращает `Response` без вызова контроллера. `admin`/`customer` заменяют инлайн-проверки авторизации, `post` отдаёт 405 на не-POST мутации, `csrf` проверяет токен на мутациях (403), `csrf_json` сохраняет JSON-ответ для AJAX корзины. Page-cache остаётся в `ControllerHandler` после middleware, поэтому редиректы и ошибки не кешируются. Выходы (`/logout`, `/admin/logout`) переведены в POST-формы с CSRF; `Auth::requireAdmin()` удалён. Объектная проверка принадлежности заказа (`Order::isOwnedBy`) намеренно осталась в контроллере Sales. Живые HTTP-проверки и снимки витрины — в отчёте прохода.

27. **Типизированные свойства товаров и автозаполнение метатегов (22.12.2026):** по требованию владельца. (а) Свойства товара выбираются в карточке из справочника `catalog_properties_dict` (селект вместо свободного текста); справочник пополняется прямо из карточки («+ Создать свойство», POST `/admin/properties/create`, middleware `admin`+`post`+`csrf_json`, ответ JSON) и после создания доступен всем товарам. (б) Типы свойств: «Текст» (string), «Число» (number), «Список (несколько)» (checkbox) — у checkbox в справочнике хранятся варианты значений (`options_json`), товару можно проставить несколько; в БД это несколько строк `catalog_product_properties` с одним ключом (хранение не менялось). Витрина показывает значения одного свойства одной строкой через запятую; фильтры категории работают как прежде. (в) Свободные ключи из свободной формы мигрируют в справочник типом string — `scripts/migrate-properties.php` (идемпотентен, ALTER + INSERT IGNORE). (г) Meta title/description в карточках товара и статьи заполняются автоматически по мере ввода (товар: «Купить {название} за {цена} — {категория}», описание — развёрнутый вариант с кратким описанием; статья: title из заголовка, description из анонса или заглушка с категорией); если пользователь отредактировал поле руками — автозаполнение его не трогает.

28. **CRM как отдельный модуль `Crm` (22.12.2026):** по утверждённому владельцем ТЗ `crm.md` (корень репозитория). Новый модуль `kernel/Modules/Crm` (манифест, маршруты, админ-меню: Клиенты, Аналитика, Корзины, Задачи), таблицы с префиксом `crm_`. (а) **Клиенты «360°»**: список с метриками из `sales_orders` (LTV, число заказов, средний чек, первый/последний заказ — вычисляемые, в БД не хранятся) и фильтрами (поиск по имени/email/телефону, сегмент, тег); карточка — вкладки «Заказы», «Лента» (заметки и заказы одним хронологическим потоком), «Адреса» (адресная книга, один адрес по умолчанию), «Задачи». (б) **Сегменты** автосчитываются чистой функцией `Segment::classify` (VIP > Разовый > Новый > Уснувший > Постоянный > Без заказов; пороги — настройки `crm_new_days`=90 дней и `crm_vip_sum`=30000 ₽, редактируются в настройках сайта); **теги** ручные, создаются на лету строкой через запятую (образец — теги статей). (в) **Аналитика** `/admin/analytics`: период 7/30/90/365 дней (свыше 31 — группировка по месяцам), выручка, средний чек, отмены, новые/повторные покупатели, отток, доля повторных покупок, конверсия по статусам. (г) **Брошенные корзины**: гостевая корзина переведена с сессии на БД — `sales_guest_carts` + `sales_guest_cart_items`, токен в cookie `SSITE_CART` (30 дней, HttpOnly, SameSite=Lax); хранилище — домен Sales (модель `Sales\GuestCart`, зависимость Crm → Sales однонаправленная, ацикличность SPEC п.6.3 сохранена); корзина переживает закрытие браузера, при оформлении заказа помечается конвертированной (связь с заказом, cookie гаснет), при входе мигрирует в аккаунт (cookie гаснет только после успешного commit); в админку Crm `/admin/carts` попадают корзины без заказа старше 24 часов. Page-cache обходится по наличию cookie корзины (`Kernel\Modules\Main\Caching\Cache`). (д) **Задачи** `/admin/tasks`: текст, дедлайн, выполнение, привязка к клиенту и/или заказу; создаются из карточки клиента и карточки заказа. (е) **Уведомления** (механика, почта по умолчанию выключена решением 22/43): смена статуса заказа → `Sales\Services\OrderMailer::notifyStatusChange` через `Main\Mail\Mailer` (вызывается после commit; при `Mailer::isEnabled() = false` отправка не выполняется). (ж) **GDPR** (решение 23): обезличивание клиента чистит его CRM-данные (`Crm\Customer::deletePersonalData` в транзакции `Main\Services\PrivacyService`), удаление — каскадом FK; админ-контроллер раздела — `Main\Controllers\Admin\Privacy`. Попутно исправлены три существующих бага: в `install/schema.sql` `customers_consents` создавалась до `sales_orders` (FK errno 150), в `install/demo-data.sql` седьмая строка `content_pages` была с битым синтаксисом (лишняя кавычка, пропущены `is_visible, sort`) — чистая установка падала; маршруты `/admin/privacy/{anonymize,purge}` указывали на несуществующие методы `Privacy::anonymize/purge` (фактические имена — `anonymizeCustomer/purgeCustomer`) и отдавали 500. Миграция живой БД — `scripts/migrate-crm.php` (идемпотентна). Витрины у модуля нет — только бэк-офис.

29. **Утилитарный редизайн админки (22.12.2026):** по просьбе владельца интерфейс сделан ориентированным на быструю работу, без переноса визуальной темы витрины. Единый нейтральный стиль в `kernel/Modules/Main/scss/admin.scss`: светлый канвас, белые поверхности, тёмный сайдбар, понятные состояния кнопок и форм, табличные цифры, аккуратные модалки и пустые состояния. Сайдбар 260 px на десктопе и компактный offcanvas на мобильных; широкие таблицы получают горизонтальный скролл вместо сжатия колонок. Деньги форматируются с неразрывными пробелами, метрики и контакты не разрываются посередине. Добавлены `aria-current`, ссылка к содержанию, видимый фокус и `prefers-reduced-motion`; иконочные действия получили подписи для скринридеров. Маршруты, данные и бизнес-логика не изменились. Исходники и собранные `admin.css`/`admin.min.css` лежат в привычных местах.

30. **Группы меню и название системы Site-S (22.12.2026):** по просьбе владельца админка названа **Site-S** — это общая система управления, а не название конкретного сайта; `site_name` по-прежнему используется только для витрины и его настроек. Верхнее меню: **CRM** (Заказы, Клиенты, Аналитика, Корзины, Задачи, Персональные данные), **Контент** (Каталог, Страницы, Блог, Медиа), затем отдельно Настройки и Модули. Группы определяются в `Main/module.php` через `admin_menu_groups`, пункты модулей получают `group`; `ModuleRegistry::getAdminMenu()` собирает и сортирует группы и их `children`, layout только отрисовывает их как нативные `details/summary`. Раздел статей в админке переименован из «Журнал» в «Блог», URL и публичная витрина не менялись.

31. **Раздел «Настройки» с отдельными экранами (22.12.2026):** корневая группа меню **Настройки** содержит **Основные настройки** (`/admin/settings`: название, email, телефон, адрес, доставка, акцент, логотип/favicon), **SMTP** (`/admin/settings/smtp`: хост, порт, логин, пароль, шифрование, email отправителя и тест письма), **CRM** (`/admin/settings/crm`: `crm_new_days`, `crm_vip_sum`) и **Модули** (`/admin/modules`). Форма сохранения `/admin/settings/save` получает `section`; старые формы без него продолжают сохранять все пришедшие известные поля. Тест письма возвращается на экран SMTP. Активный пункт «Основные настройки» определяется по точному пути, чтобы не подсвечивался на SMTP/CRM.

32. **Таблицы клиентов без переносов (22.12.2026):** список клиентов и таблицы персональных данных получили класс `admin-table-nowrap`: текст внутри ячеек не переносится, широкая таблица прокручивается по горизонтали через штатный `table-responsive`.

33. **Модальная карточка клиента (22.12.2026):** имя клиента в заказах (таблица, канбан, карточка), списке клиентов, задачах, персональных данных и корзинах получает `data-customer-open`. Общая модалка `Main/views/partials/customer-modal.php` загружает существующую страницу `/admin/customers/view?id=...` в iframe; без JS ссылка открывает ту же страницу обычным переходом. При открытии из модалки заказа она закрывается перед показом клиентской. Клик по customer-link не перехватывается обработчиком модалки заказа. (Iframe заменён настоящей модалкой 25.12.2026 — см. решение 34.)

34. **Карточка клиента без iframe, проход по CRM и админке (25.12.2026):** `#customerModal` больше не использует iframe: `/admin/customers/view?id=...&fragment=1` рендерит `Crm/views/customer.php` без layout, и фрагмент вставляется в `modal-body` Bootstrap-модалки. Шапка окна показывает имя, контакты и сегмент, в подвале есть ссылка «Открыть отдельной страницей». Формы карточки (теги, заметки, адреса, задачи) отправляются через `fetch` с заголовком `X-Requested-With: XMLHttpRequest`; CRM-контроллеры на этот заголовок отвечают `204`, после чего фрагмент перезагружается с сохранением активной вкладки и прокрутки. Карточка открывается из заказов, клиентов, корзин, задач и персональных данных; при открытии из модалки заказа сначала закрывается она. В коде CRM исправлено редактирование чужого адреса по подменённому id (проверка владельца и транзакция), убраны дубли бейджей сегментов и проверки просрочки задач, добавлены юнит-проверки `Task::isOverdue`. В админке унифицированы заголовки с пояснениями, панели фильтров, кнопки-иконки и подписи форм, карточки метрик с ведущей метрикой, модалки заказа и клиента, адаптивные сетки; в широких таблицах колонка действий закреплена справа при горизонтальной прокрутке; CSS вынесен в общие классы `admin.scss`.

35. **Ядро перенесено в модуль Main (25.12.2026):** по решению владельца Main — это CMS-ядро, поэтому отдельный `kernel/Core` упразднён. Первым шагом платформенные классы перенесены внутрь Main, HTML-шаблоны писем — в `Main/resources/mail-templates/`, автозагрузка в `kernel/bootstrap.php` сведена к одному PSR-4 правилу `Kernel\Modules\<Name>\<Путь>` без отдельной ветки для Core; `bootstrap.php` остаётся точкой загрузки приложения вне модулей. Удалена пустая старая папка `kernel/Modules/admin`. Затем вложенный `Core` был заменён разнесением по назначениям и развязкой зависимостей — см. решение 36.

36. **Полный рефакторинг ядра: namespace по назначениям и ацикличные модули (25.12.2026):** по решению владельца общий `Main/classes/Core` упразднён, платформа разложена по namespace прямо в `Main/classes/`: `Http` (Request, Response, Router, ControllerHandler, MiddlewarePipeline, интерфейсы и `Middleware/*`), `Auth` (Auth), `Security` (Csrf, LoginThrottle), `Text` (HtmlSanitizer, Slug), `Mail` (Mailer — только транспорт и рендер HTML-шаблонов), `Database` (Database, Model), `View`, `Caching`, `Settings`, `Storage`, `Modules` (ModuleRegistry), `Ui` (Icon). `kernel/helpers.php` содержит только общие шаблонные хелперы `e()`, `t()`, `money()`; доменные хелперы перенесены в свои модули: `Sales\Support\OrderStatus`, `Sales\Services\OrderMailer`, `Customers\Services\PasswordResetMailer`, `Catalog\Services\ProductBadges`, `Content\Services\ArticleCover`, `Main\Ui\Icon`, `Main\Text\Slug`. Шаблоны писем разнесены по владельцам (`Sales/resources/mail-templates/order-*.html`, `Customers/resources/mail-templates/password-reset.html`), общий `mail-layout.html` остался в Main. Сквозные сценарии, затрагивающие несколько доменов, вынесены в `Main` и не создают циклов: `Main\Controllers\Home` (Catalog + Content, маршрут `/`), `Main\Controllers\Checkout` (Sales + Customers, `/oformlenie`), `Main\Controllers\Admin\Orders` (Sales + Crm, `/admin/orders/*`), `Main\Controllers\Admin\Privacy` + `Main\Services\PrivacyService` (Customers + Sales + Crm, `/admin/privacy*`, транзакция и обезличивание/удаление). Граф зависимостей прикладных модулей направлен вниз и ацикличен: Catalog самостоятелен; Content → Catalog; Sales → Catalog; Customers → Sales; Crm → Sales; Main → все. Это закреплено архитектурными тестами в `scripts/test-unit.php` (PSR-4, отсутствие `Core`, граф зависимостей, ключевые автозагрузки). Поведение, URL, схема БД и публичные контракты сохранены.

37. **Глубокий рефакторинг прикладных модулей, темы, скриптов и установщика (25.12.2026):** продолжение прохода 36 без изменения поведения, URL и схемы БД. Общие правила подняты в платформу: `Upload::IMAGE_MIMES`/`IMAGE_MAX_BYTES` вместо копий MIME-списков в контроллерах каталога, статей, медиа и настроек; `Slug::normalize()` вместо локальных `buildSlug()` в товарах/статьях; `Text\Slug` переиспользуется в CRM-тегах. Убраны ручные FQCN в пользу `use` (контроллеры, модели, скрипты) и подавления `@` (медиа, установщик, генератор демо-картинок, бэкап) — ошибки файловых операций теперь проверяются и логируются. Все запросы переведены на prepared statements (`ArticleTag::ensureTag`, миграция статей), `Product::getByIds` и скрипты получили корректные комментарии/CLI-защиту, `Account` свёл дублирующийся вход в `completeLogin()`. Защитные правки: обход цикла в `Category::getBreadcrumbs`, удаление медиафайла только из `/uploads/media/`, проверка создания каталогов. Письма экранируются через общий `e()`. Проверено: синтаксис всех PHP-файлов, 57 юнит-проверок `scripts/test-unit.php`, побайтовое совпадение нормализованных публичных страниц с baseline до/после, живые админ-страницы 200 без ошибок; временные тестовые данные удалены.

38. **Редизайн публичной витрины (25.12.2026):** тема `themes/default/` переработана в цельную «тёплую редакционную витрину мастерской» на дизайн-скиллах библиотеки и MCP `ux-ui-gates`. Токены темы (`--color-*`, `--font-*`, `--space-*`, `--radius-*`, `--shadow-*`, `--duration-*`, `--ease-*`) собраны в `:root` в `themes/default/scss/main.scss`; стиль mobile-first с `min-width`-слоями, фокус-кольца, `prefers-reduced-motion`, без эмодзи. Вместо эмодзи и точечных символов — inline-SVG иконки (`partials/icons.php`, единый штрих, `currentColor`). Убраны остатки Bootstrap-классов и нативный `<select>` в фильтрах: свойства категории переведены на радиогруппы, метки на чекбоксы; в корзине и оформлении новая структура (карточки товара, липкая сводка заказа, поля с `autocomplete`), единый блок входа/регистрации с декоративной колонкой (`partials/auth-aside.php`), журнал и статьи без Bootstrap-кнопок, пустые состояния с одним действием, 404/500 в едином стиле. Главная: короткий герой «Праздник, сделанный вручную», полоса обещаний, bento категорий, карточки товаров с ценой и действием, блок мастерской со статистикой, тёмная секция отзывов с лидирующим отзывом, журнал с featured-статьёй и CTA. Кнопка «В корзину» показывает состояние загрузки и подтверждение «Добавлено», счётчик корзины обновляется с `aria-live`; мобильное меню закрывается по Escape/клику вне и возвращает фокус. Настройка `accent_color` теперь выводится после основного CSS и реально перекрывает `--accent`/`--accent-deep`. Демо-тексты без длинных тире (доставка, статья про ёлку, анонс журнала) поправлены в `install/demo-data.sql` и на стенде. Проверено MCP `ux-ui-gates`: `review_ui` (файловые гейты) — 4/4 PASS; браузерные гейты `measure_render`, `verify_states`, `axe_audit`, `verify_spacing`, `verify_responsive`, `verify_screen_economy`, `verify_overflow`, `verify_reduced_motion`, `verify_keyboard`, `verify_target_size`, `verify_mobile_first`, `verify_rtl`, `lint_intent`, `verify_interactive`, `slop_tells`, `verify_thai` — 0 падений на 10 публичных страницах; визуально проверены скриншоты десктопа и мобильной версии.

39. **Перевод приложения на микро-ORM (25.12.2026):** по замечанию владельца (`Analytics` и другие модели использовали прямые SQL/PDO-запросы) ORM расширена в `Main\Database`: добавлен построитель `Query` (select/алиасы, where/whereIn/whereAny/whereNull/whereInSubquery/FULLTEXT/whereOlderThan, join/leftJoin, groupBy, orderBy/orderByNullsFirst/orderByNullsLast, limit/offset/FOR UPDATE, агрегаты `selectCount/selectSum/selectMin/selectMax/selectSumWhere/selectCountWhere`, периоды `selectDatePeriod/groupByDatePeriod`, вставка/upsert/insertIgnore/insertOrIncrement/update/increment/delete, `distinct`), в `Model` — `query()`, `transaction()`, `now()`. Все модели (`Catalog`, `Content`, `Crm`, `Customers`, `Sales`), `Settings`, `PrivacyService`, `Admin\Orders`, `Backup`, `ModuleRegistry` переведены на ORM; `GuestCart`, `Cart`, `Consent`, `Crm\Customer`, `Analytics` стали наследниками `Model`/используют `Query`; `Analytics` считает агрегаты методами ORM; `Product` собирает `image/tags` пакетными запросами вместо коррелированных SQL-подзапросов. Скрипты миграций и демо-наполнения переведены на `Query`/`Database::executeSql/renameTable/tableNames`; прямой PDO остался только в `install/index.php` (установщик работает до `config.php` и автозагрузки), DDL-строки — в миграциях. Добавлены юнит-тесты генерации SQL/плейсхолдеров и архитектурный запрет прямого SQL вне `Main\Database` (`scripts/test-unit.php`, 64 `ok`). Проверено на стенде: публичные и админ-страницы 200, `Analytics::report`, CRUD-операции моделей, заказ/возврат остатков, корзины, теги, задачи, настройки, бэкап-дамп; временные данные удалены, кеш сброшен.

40. **Встроенная документация в админке (25.12.2026):** внизу сайдбара админки добавлены две ссылки: «Документация для пользователей» (`/admin/docs`) и «Документация для разработчиков» (`/admin/docs/developer`). Документация хранится не в БД, а в Markdown-файлах репозитория: `docs/user/*.md` (8 глав) и `docs/developer/*.md` (добавлены решением 41). Порядок глав задаёт имя файла (`01-...`), заголовок берётся из первого `#`, краткое описание — из первого абзаца. Рендер Markdown (GitHub Flavored Markdown) свой, без зависимостей: `Main\Text\Markdown` поддерживает заголовки с якорями и оглавлением, абзацы, списки, таблицы, цитаты, блоки кода, ссылки, изображения с подписями (`figure`), выделение; HTML экранируется, URL проходят whitelist (исполнение скриптов и javascript-ссылок исключено). Сервис `Main\Services\Docs` читает файлы из `APP_ROOT/docs/<type>/` с защитой от обхода пути, контроллер `Main\Controllers\Admin\Docs` отдаёт главы только после middleware `admin`; маршруты `/admin/docs`, `/admin/docs/user/{section}`, `/admin/docs/developer`, `/admin/docs/developer/{section}`. Интерфейс: переключатель «Пользователям / Разработчикам», список глав, оглавление страницы, навигация «предыдущая/следующая глава», оформление в стиле админки (`.admin-doc-*`). Пользовательские главы: обзор панели, заказы и канбан, клиенты и CRM (сегменты, теги, заметки, адреса, задачи), аналитика, брошенные корзины и задачи, каталог, страницы/блог/медиа, настройки/модули/бэкап, персональные данные и безопасность; 20 скриншотов админки с маскировкой тестовых персональных данных лежат в `public/assets/img/docs/user/*.webp`. Дизайн-гейты: `review_ui` и браузерные проверки пройдены на публичной витрине; для документации проверены рендер, ссылки, картинки, мобильная вёрстка и отсутствие эмодзи/длинных тире в `docs/`. Юнит-тесты Markdown/Docs добавлены в `scripts/test-unit.php`.

41. **Документация для разработчиков (25.12.2026):** раздел `docs/developer/` заполнен 9 главами: архитектура и структура проекта (граф модулей, namespace Main, путь запроса, конфиг, соглашения кода); маршруты, middleware и контроллеры (формат `routes.php`, middleware `admin/customer/post/csrf/csrf_json`, JSON и редиректы); база данных и микро-ORM (полный справочник `Model` и `Query` с примерами, транзакции, как расширять ORM, миграции и синхронизация схемы); модули (манифест, группы меню, активности, зависимости, `install.sql`, чек-лист); практический пример собственного модуля `News` с полным кодом модели, контроллеров, вьюх, маршрутов и манифеста; вьюхи, тема и фронтенд (View, layout, SCSS-токены, сборка ассетов, JS, CSP, иконки); кеш, настройки, почта, загрузки и встроенная документация; безопасность, тесты и рабочий процесс; рецепты типовых доработок и таблица частых проблем. Страница документации для разработчиков доступна из нижней части сайдбара и по `/admin/docs/developer`; порядок глав, оглавление и навигация строятся автоматически из Markdown-файлов. Тесты `scripts/test-unit.php` дополнены проверкой загрузки всех глав и наличия примеров ORM и модуля (72 `ok`), `check_no_emoji.py docs` — чисто. Проверено на стенде: все 9 глав открываются под админом, мобильная вёрстка без горизонтального скролла, навигация и якоря работают.

42. **Аудит безопасности и закрытие находок (25.12.2026):** проведён полный read-only аудит ядра, модулей, темы, установщика, скриптов и зависимостей (отчёт в чате 25.12.2026), затем все находки закрыты в fix mode:
   - **H-1, зависимость:** TinyMCE 6.8.6 (EOL, High XSS CVE-2026-47759/60/61/62 и CVE-2024-29881) заменён на **Editor42 42.0.0 compat** (MIT-форк TinyMCE 6 с закрытыми CVE, совместимый `window.tinymce`, русская локаль сохранена) в `public/assets/vendor/editor42/`; старый `tinymce` удалён.
   - **CSP и заголовки:** `script-src 'self' 'nonce-…'` без `unsafe-inline`, nonce в `CSP_NONCE`; inline-скрипты админки помечены nonce, inline-обработчики `onsubmit`/`onclick` заменены на `data-confirm`/`data-select-on-click` с общим делегированным скриптом; добавлены `frame-ancestors 'self'`, `Permissions-Policy`, HSTS при HTTPS.
   - **Заказы и остатки:** `Order::applyStatus` пересчитывает остаток при любом переходе: отмена возвращает, возврат из отмены снова резервирует с проверкой под `FOR UPDATE`; повторная отмена идемпотентна. В `sales_orders` добавлен `checkout_token` UNIQUE, `Checkout` проверяет одноразовый токен формы и фиксирует согласие + очистку/конвертацию корзины в той же транзакции, что и заказ; конкурентная повторная отправка не создаёт дубль (идемпотентный возврат существующего заказа). `GuestCart::markConverted` блокирует строку корзины и отклоняет повторную конвертацию.
   - **Аутентификация и сессии:** пароли 10–72 байт (`Password`), `password_hash/verify`, выравнивание времени входа `dummyVerify`; токен сброса хранится как SHA-256, старые токены инвалидированы миграцией; `auth_version` в `main_users`/`customers_accounts` отзывает остальные сессии при смене/сбросе пароля и обезличивании; `Auth` проверяет версию, роль `admin`, idle-timeout (2 ч админ, 7 дней покупатель), logout уничтожает старую сессию и CSRF; включён `session.use_strict_mode`.
   - **Rate limiting:** `RateLimiter` (атомарные файлы под `flock`) + `LoginThrottle` (IP и логин/email): вход, регистрация (10/ч), сброс пароля (5/15 мин), оформление заказа (20/ч), поиск (120/мин); `requestReset` при включённой почте ограничен, ответы единые.
   - **Ввод и ошибки:** класс `Text\Input` для безопасного чтения строк/чисел (массивы и превышение длины не дают TypeError/500), лимиты длины в оформлении, регистрации, профиле заказа; `Checkout` ловит `PDOException` отдельно и не раскрывает SQL; `e()` безопасно принимает mixed.
   - **Секреты и бэкапы:** SMTP-пароль шифруется `Security\Secret` (AES-256-GCM, ключ из `config/config.php`), в форме не выводится (пустое поле = не менять), миграция шифрует существующее значение; кеш настроек `0660`, `config.php` установщика `0640`, бэкап создаётся с `0600`, случайным именем и удаляется по shutdown; `Database::dumpSql` валидирует имена таблиц; `deploy.sh` не удаляет `install/lock`.
   - **Установщик и Host:** cookie-флаги и CSRF на шагах 2–3, отказ при webroot на корень проекта, валидация `db_host`/`db_name`, безопасный Host для `site_url`/`robots.txt`, запрет записи Host в существующий `site_url`; `Seo::hostFromRequest` валидирует Host, page-cache включает Host в ключ и не кеширует `/reset`.
   - **XSS в админке и загрузки:** JSON в `<script>` кодируется с `JSON_HEX_*`, `cover_path` вставляется через DOM, `HtmlSanitizer` отклоняет protocol-relative и опасные схемы, добавляет `rel="noopener noreferrer"` к `target=_blank`; `/uploads` отдаёт только растровые MIME/ico с `CSP sandbox`; модули сбрасывают кеш меню/настроек.
   - **Проверки:** `scripts/migrate-security.php` (идемпотентная миграция живой БД: auth_version, checkout_token, очистка старых reset-токенов, шифрование SMTP-пароля, сброс кеша настроек); `scripts/test-unit.php` дополнен проверками `Password`, `Secret`, `Input`, `RateLimiter`, `HtmlSanitizer`, SHA-256 токена, остатков при переходах статусов — 87 `ok`; живой тест: CSP-nonce и Editor42 (русская локаль, 0 ошибок консоли), оформление заказа (согласие и checkout_token в БД, очистка корзины, возврат остатка при уборке теста), деплой и миграция на стенде.

43. **Готовность к продаже (25.12.2026):** перед продажей закрыты эксплуатационные пробелы: веб-установщик доступен по `/install.php` при webroot `public/` (`public/install.php` подключает `install/index.php`, после установки 403); требование снижено до PHP 8.3+ (проверено на PHP 8.3.38 и 8.5/8.6: lint и 87 юнит-проверок, в коде нет возможностей новее 8.3); почта стала управляемой из админки (`mail_enabled` в `main_settings`, переключатель в **Настройки → SMTP**, `Mailer::isEnabled()`), по умолчанию выключена; пустое `smtp_encryption` теперь означает отсутствие шифрования (раньше принудительно включался STARTTLS), таймаут SMTP 10 с; в README добавлены инструкция восстановления из ZIP-бэкапа, требования и раздел условий продажи/ответственности (MIT «как есть», неисключительная лицензия, что удалить из архива перед передачей, права на демо-контент, границы поддержки, что не входит в MVP); добавлен `scripts/make-release.sh` (zip из HEAD без служебных файлов и адресов стенда). Проверено: установка с нуля на MariaDB 10.11/PHP 8.5, Apache 2.4 + PHP 8.3 + `.htaccess` (маршруты, статика, установщик), SMTP-отправка на локальный тестовый SMTP-сервер (письма, ссылка сброса), хеширование и одноразовость токена сброса, восстановление БД и uploads из ZIP на чистую БД.
