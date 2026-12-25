<?php
declare(strict_types=1);

/**
 * Общие шаблонные хелперы: экранирование, перевод интерфейса, формат денег.
 * Доменные операции живут в своих модулях.
 */

function e(mixed $value): string
{
    return is_scalar($value) ? htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') : '';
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
    return number_format((float)$amount, 0, '', "\u{00A0}") . "\u{00A0}₽";
}
