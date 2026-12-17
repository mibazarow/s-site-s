<?php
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