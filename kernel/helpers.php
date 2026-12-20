<?php
declare(strict_types=1);

/**
 * Хелперы: экранирование, URL, перевод, деньги.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function t(string $key): string
{
    static $lang = null;
    if ($lang === null) {
        $lang = is_file(APP_ROOT . '/lang/ru.php') ? require APP_ROOT . '/lang/ru.php' : [];
    }
    return $lang[$key] ?? $key;
}

function money(float|string $amount): string
{
    return number_format((float)$amount, 0, '', ' ') . ' ₽';
}

/**
 * Обложка статьи витрины. Файлы лежат вне git (как фото каталога), едут rsync-деплоем;
 * на чистой установке обложки нет — вьюха рисует градиентную заглушку.
 */
function article_cover(string $slug): ?string
{
    $map = [
        'kak-vybrat-elochnuyu-igrushku' => '/assets/img/catalog/3740_0.webp',
        'girlyandy-i-svet' => '/assets/img/catalog/3722_0.webp',
        'kak-naryadit-elku' => '/assets/img/sections/hero-tree.webp',
    ];
    $path = $map[$slug] ?? null;
    return ($path !== null && is_file(APP_ROOT . '/public' . $path)) ? $path : null;
}

/**
 * Метки товара для карточки: «Новинка» (добавлен за последние 14 дней) и «Хит» (тег hit).
 * @return array<int, array{0: string, 1: string}> [css-модификатор, подпись]
 */
function product_badges(array $product): array
{
    $badges = [];
    $created = strtotime((string)($product['created_at'] ?? ''));
    if ($created !== false && $created >= strtotime('-14 days')) {
        $badges[] = ['new', 'Новинка'];
    }
    if (in_array('hit', explode(',', (string)($product['tags'] ?? '')), true)) {
        $badges[] = ['hit', 'Хит'];
    }
    return $badges;
}

/**
 * Транслит кириллицы в латиницу (для slug'ов, SPEC: ё→e).
 */
function order_status(string $status): string
{
    $labels = ['new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен', 'delivered' => 'Доставлен', 'cancelled' => 'Отменён'];
    return $labels[$status] ?? $status;
}

function translit(string $text): string
{
    $map = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];
    $text = mb_strtolower($text, 'UTF-8');
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string)$text, '-');
}