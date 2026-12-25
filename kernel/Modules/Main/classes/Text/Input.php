<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Text;

/**
 * Безопасное чтение строк/чисел из суперглобалов: массивы и слишком длинные
 * значения не должны превращаться в TypeError и SQL-ошибки.
 */
final class Input
{
    /**
     * Строка из запроса или null, если пришёл не скаляр/превышен лимит.
     */
    public static function str(mixed $value, int $maxLength = 0): ?string
    {
        if ($value === null) {
            return '';
        }
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($maxLength > 0 && mb_strlen($value, 'UTF-8') > $maxLength) {
            return null;
        }
        return $value;
    }

    public static function int(mixed $value): int
    {
        return is_int($value) || is_string($value) ? (int)$value : 0;
    }
}
