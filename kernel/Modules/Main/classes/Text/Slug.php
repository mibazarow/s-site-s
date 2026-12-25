<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Text;

/**
 * Транслитерация и slug'и (SPEC: ё→e).
 */
final class Slug
{
    private const MAP = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];

    public static function make(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, self::MAP);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim((string)$text, '-');
    }

    /**
     * Нормализация уже подготовленного slug'а (латиница/цифры/дефис) с запасным именем.
     */
    public static function normalize(string $text, string $fallback): string
    {
        $text = mb_strtolower(trim($text));
        $text = strtr($text, ['ё' => 'e', 'ъ' => '', 'ь' => '', ' ' => '-', '—' => '-']);
        $text = (string)preg_replace('/[^a-z0-9-]+/', '-', $text);
        return trim($text, '-') ?: $fallback;
    }
}
