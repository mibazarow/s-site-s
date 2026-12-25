<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Services;

use Kernel\Modules\Main\Text\Markdown;

/**
 * Встроенная документация: читает Markdown-файлы из /docs/<user|developer>/.
 * Файлы не хранятся в БД; порядок глав — по имени файла (01-..., 02-...).
 */
final class Docs
{
    public const TYPES = [
        'user' => 'Документация для пользователей',
        'developer' => 'Документация для разработчиков',
    ];

    /**
     * Список глав раздела: [['slug' => ..., 'title' => ..., 'summary' => ...], ...].
     */
    public static function chapters(string $type): array
    {
        $dir = self::dir($type);
        if ($dir === null) {
            return [];
        }
        $files = glob($dir . '/*.md') ?: [];
        sort($files, SORT_STRING);
        $chapters = [];
        foreach ($files as $file) {
            $slug = basename($file, '.md');
            $raw = (string)file_get_contents($file);
            [$title, $body] = self::splitTitle($raw, $slug);
            $chapters[] = [
                'slug' => $slug,
                'title' => $title,
                'summary' => self::summary($body),
            ];
        }
        return $chapters;
    }

    /**
     * Глава по slug (пустой slug = первая глава); null, если раздела/файла нет.
     */
    public static function chapter(string $type, ?string $slug = null): ?array
    {
        $dir = self::dir($type);
        if ($dir === null) {
            return null;
        }
        $chapters = self::chapters($type);
        if ($chapters === []) {
            return null;
        }
        $target = $slug === null || $slug === '' ? $chapters[0]['slug'] : $slug;
        $index = null;
        foreach ($chapters as $i => $item) {
            if ($item['slug'] === $target) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            return null;
        }
        $file = $dir . '/' . $target . '.md';
        if (!is_file($file)) {
            return null;
        }
        $raw = (string)file_get_contents($file);
        [$title, $body] = self::splitTitle($raw, $target);
        $parsed = Markdown::parse($body);
        return [
            'slug' => $target,
            'title' => $title,
            'summary' => $chapters[$index]['summary'],
            'html' => $parsed['html'],
            'headings' => $parsed['headings'],
            'index' => $index,
            'prev' => $chapters[$index - 1] ?? null,
            'next' => $chapters[$index + 1] ?? null,
        ];
    }

    public static function url(string $type, string $slug = ''): string
    {
        $base = $type === 'developer' ? '/admin/docs/developer' : '/admin/docs';
        if ($slug === '') {
            return $base;
        }
        return $type === 'developer' ? $base . '/' . rawurlencode($slug) : $base . '/user/' . rawurlencode($slug);
    }

    private static function dir(string $type): ?string
    {
        if (!isset(self::TYPES[$type])) {
            return null;
        }
        $dir = APP_ROOT . '/docs/' . $type;
        return is_dir($dir) ? $dir : null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function splitTitle(string $raw, string $slug): array
    {
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        if (preg_match('/^\s*#\s+(.+)$/m', $raw, $m, PREG_OFFSET_CAPTURE) === 1) {
            $title = trim($m[1][0]);
            $offset = (int)$m[0][1];
            $length = strlen($m[0][0]);
            $body = ltrim(substr($raw, 0, $offset) . substr($raw, $offset + $length), "\n");
            return [$title, $body];
        }
        $fallback = ucfirst(trim(str_replace('-', ' ', preg_replace('/^\d+-/', '', $slug) ?? $slug)));
        return [$fallback, $raw];
    }

    private static function summary(string $body): string
    {
        foreach (preg_split('/\R/u', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '```') || str_starts_with($line, '![')) {
                continue;
            }
            $line = preg_replace('/!\[([^\]]*)\]\([^)]*\)/u', '$1', $line) ?? $line;
            $line = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $line) ?? $line;
            $line = preg_replace('/^>\s*/', '', $line) ?? $line;
            $line = str_replace(['**', '__', '`', '*'], '', $line);
            $line = trim($line);
            if ($line !== '') {
                if (mb_strlen($line) <= 180) {
                    return $line;
                }
                $cut = mb_substr($line, 0, 180);
                $space = mb_strrpos($cut, ' ');
                if ($space !== false && $space > 80) {
                    $cut = mb_substr($cut, 0, $space);
                }
                return rtrim($cut, " \t\n\r\0\x0B.,;:") . '…';
            }
        }
        return '';
    }
}
