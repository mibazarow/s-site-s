<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Text;

/**
 * Минимальный безопасный рендер Markdown (GitHub Flavored Markdown) для встроенной документации:
 * заголовки, абзацы, списки, таблицы, цитаты, блоки кода, ссылки, изображения, выделение.
 * HTML из файла не исполняется; ссылки и картинки проходят whitelist URL.
 */
final class Markdown
{
    /**
     * @return array{html: string, headings: array<int, array{level: int, title: string, id: string}>}
     */
    public static function parse(string $markdown): array
    {
        $lines = preg_split('/\R/u', str_replace(["\r\n", "\r"], "\n", $markdown)) ?: [];
        $html = [];
        $headings = [];
        $headingCounter = 0;
        $count = count($lines);
        $i = 0;

        while ($i < $count) {
            $line = $lines[$i];
            $trim = trim($line);
            if ($trim === '') {
                $i++;
                continue;
            }

            // Блок кода
            if (str_starts_with($trim, '```')) {
                $lang = trim(substr($trim, 3));
                $code = [];
                $i++;
                while ($i < $count && !str_starts_with(trim($lines[$i]), '```')) {
                    $code[] = $lines[$i];
                    $i++;
                }
                if ($i < $count) {
                    $i++;
                }
                $class = preg_match('/^[A-Za-z0-9_-]+$/', $lang) === 1 ? ' class="language-' . $lang . '"' : '';
                $html[] = '<pre><code' . $class . '>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES, 'UTF-8') . '</code></pre>';
                continue;
            }

            // Заголовок
            if (preg_match('/^(#{1,4})\s+(.+)$/u', $trim, $m) === 1) {
                $level = strlen($m[1]);
                $headingCounter++;
                $id = 'h-' . $headingCounter;
                $title = self::plainTitle($m[2]);
                $html[] = '<h' . $level . ' id="' . $id . '">' . self::inline($m[2]) . '</h' . $level . '>';
                if ($level >= 2 && $level <= 3) {
                    $headings[] = ['level' => $level, 'title' => $title, 'id' => $id];
                }
                $i++;
                continue;
            }

            // Горизонтальная линия
            if (preg_match('/^(-{3,}|\*{3,})$/u', $trim) === 1) {
                $html[] = '<hr>';
                $i++;
                continue;
            }

            // Картинка отдельным блоком: figure с подписью
            if (preg_match('/^!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)$/u', $trim, $m) === 1) {
                $src = self::safeUrl($m[2], true);
                if ($src !== null) {
                    $caption = isset($m[3]) && trim($m[3]) !== '' ? '<figcaption>' . self::inline($m[3]) . '</figcaption>' : '';
                    $html[] = '<figure class="admin-doc-figure"><img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8')
                        . '" alt="' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '" loading="lazy">' . $caption . '</figure>';
                } else {
                    $html[] = '<p>' . htmlspecialchars($trim, ENT_QUOTES, 'UTF-8') . '</p>';
                }
                $i++;
                continue;
            }

            // Таблица
            if (str_contains($trim, '|') && isset($lines[$i + 1]) && self::isTableSeparator($lines[$i + 1])) {
                $headers = self::splitTableRow($trim);
                $i += 2;
                $rows = [];
                while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $rows[] = self::splitTableRow($lines[$i]);
                    $i++;
                }
                $table = '<div class="admin-doc-table-wrap"><table><thead><tr>';
                foreach ($headers as $cell) {
                    $table .= '<th>' . self::inline($cell) . '</th>';
                }
                $table .= '</tr></thead><tbody>';
                foreach ($rows as $row) {
                    $table .= '<tr>';
                    for ($c = 0; $c < count($headers); $c++) {
                        $table .= '<td>' . self::inline($row[$c] ?? '') . '</td>';
                    }
                    $table .= '</tr>';
                }
                $table .= '</tbody></table></div>';
                $html[] = $table;
                continue;
            }

            // Цитата / совет
            if (preg_match('/^>\s?/', $trim) === 1) {
                $quoteLines = [];
                while ($i < $count && preg_match('/^\s*>\s?/', $lines[$i]) === 1) {
                    $quoteLines[] = preg_replace('/^\s*>\s?/', '', $lines[$i]) ?? '';
                    $i++;
                }
                $paragraphs = [];
                $buffer = [];
                foreach ($quoteLines as $ql) {
                    if (trim($ql) === '') {
                        if ($buffer !== []) {
                            $paragraphs[] = implode(' ', array_map('trim', $buffer));
                            $buffer = [];
                        }
                    } else {
                        $buffer[] = $ql;
                    }
                }
                if ($buffer !== []) {
                    $paragraphs[] = implode(' ', array_map('trim', $buffer));
                }
                $body = '';
                foreach ($paragraphs as $p) {
                    $body .= '<p>' . self::inline($p) . '</p>';
                }
                $html[] = '<blockquote>' . $body . '</blockquote>';
                continue;
            }

            // Маркированный список
            if (preg_match('/^\s*[-*]\s+/u', $line) === 1) {
                $items = [];
                while ($i < $count) {
                    if (preg_match('/^\s*[-*]\s+(.*)$/u', $lines[$i], $m) === 1) {
                        $items[] = $m[1];
                        $i++;
                        while ($i < $count && preg_match('/^\s{2,}\S/', $lines[$i]) === 1) {
                            $items[count($items) - 1] .= ' ' . trim($lines[$i]);
                            $i++;
                        }
                    } else {
                        break;
                    }
                }
                $html[] = '<ul>' . implode('', array_map(static fn(string $item): string => '<li>' . self::inline($item) . '</li>', $items)) . '</ul>';
                continue;
            }

            // Нумерованный список
            if (preg_match('/^\s*\d+\.\s+/u', $line) === 1) {
                $items = [];
                while ($i < $count) {
                    if (preg_match('/^\s*\d+\.\s+(.*)$/u', $lines[$i], $m) === 1) {
                        $items[] = $m[1];
                        $i++;
                        while ($i < $count && preg_match('/^\s{2,}\S/', $lines[$i]) === 1) {
                            $items[count($items) - 1] .= ' ' . trim($lines[$i]);
                            $i++;
                        }
                    } else {
                        break;
                    }
                }
                $html[] = '<ol>' . implode('', array_map(static fn(string $item): string => '<li>' . self::inline($item) . '</li>', $items)) . '</ol>';
                continue;
            }

            // Абзац
            $paragraph = [];
            while ($i < $count) {
                $current = $lines[$i];
                if (trim($current) === '') {
                    break;
                }
                if ($paragraph !== [] && self::startsBlock($current, $lines[$i + 1] ?? null)) {
                    break;
                }
                $paragraph[] = trim($current);
                $i++;
            }
            if ($paragraph !== []) {
                $html[] = '<p>' . self::inline(implode(' ', $paragraph)) . '</p>';
            }
        }

        return ['html' => implode("\n", $html), 'headings' => $headings];
    }

    public static function render(string $markdown): string
    {
        return self::parse($markdown)['html'];
    }

    private static function startsBlock(string $line, ?string $next): bool
    {
        $trim = trim($line);
        if ($trim === '') {
            return true;
        }
        if (str_starts_with($trim, '```') || preg_match('/^(#{1,4})\s+/u', $trim) === 1 || preg_match('/^>\s?/', $trim) === 1) {
            return true;
        }
        if (preg_match('/^(-{3,}|\*{3,})$/u', $trim) === 1 || preg_match('/^\s*[-*]\s+/u', $line) === 1 || preg_match('/^\s*\d+\.\s+/u', $line) === 1) {
            return true;
        }
        return str_contains($trim, '|') && $next !== null && self::isTableSeparator($next);
    }

    private static function isTableSeparator(string $line): bool
    {
        return preg_match('/^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?\s*$/u', $line) === 1;
    }

    /**
     * @return string[]
     */
    private static function splitTableRow(string $line): array
    {
        $line = trim($line);
        $line = trim($line, '|');
        $cells = preg_split('/(?<!\\\\)\|/', $line) ?: [];
        return array_map(static fn(string $cell): string => trim(str_replace('\|', '|', $cell)), $cells);
    }

    private static function inline(string $text): string
    {
        $tokens = [];
        $stash = static function (string $html) use (&$tokens): string {
            $key = "\x02" . count($tokens) . "\x03";
            $tokens[$key] = $html;
            return $key;
        };

        // Инлайн-код
        $text = preg_replace_callback('/(`+)(.+?)\1/su', static function (array $m) use ($stash): string {
            return $stash('<code>' . htmlspecialchars(trim($m[2]), ENT_QUOTES, 'UTF-8') . '</code>');
        }, $text) ?? $text;

        // Картинки
        $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/u', static function (array $m) use ($stash): string {
            $src = self::safeUrl($m[2], true);
            if ($src === null) {
                return $stash(htmlspecialchars($m[0], ENT_QUOTES, 'UTF-8'));
            }
            $title = isset($m[3]) && trim($m[3]) !== '' ? ' title="' . htmlspecialchars($m[3], ENT_QUOTES, 'UTF-8') . '"' : '';
            return $stash('<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" alt="'
                . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '"' . $title . ' loading="lazy">');
        }, $text) ?? $text;

        // Ссылки
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/u', static function (array $m) use ($stash): string {
            $url = self::safeUrl($m[2], false);
            if ($url === null) {
                return $stash(htmlspecialchars($m[0], ENT_QUOTES, 'UTF-8'));
            }
            $title = isset($m[3]) && trim($m[3]) !== '' ? ' title="' . htmlspecialchars($m[3], ENT_QUOTES, 'UTF-8') . '"' : '';
            $attrs = preg_match('#^https?://#i', $url) === 1 ? ' target="_blank" rel="noopener noreferrer"' : '';
            return $stash('<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $attrs . $title . '>'
                . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '</a>');
        }, $text) ?? $text;

        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\*\*(.+?)\*\*/us', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/us', '<em>$1</em>', $text) ?? $text;
        $text = preg_replace('/~~(.+?)~~/us', '<del>$1</del>', $text) ?? $text;

        for ($pass = 0; $pass < 3; $pass++) {
            $next = strtr($text, $tokens);
            if ($next === $text) {
                break;
            }
            $text = $next;
        }
        return $text;
    }

    private static function safeUrl(string $url, bool $image = false): ?string
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//')) {
            return null;
        }
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return $url;
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }
        if (!$image && preg_match('#^mailto:#i', $url) === 1) {
            return $url;
        }
        return null;
    }

    private static function plainTitle(string $text): string
    {
        $text = preg_replace('/!\[([^\]]*)\]\([^)]*\)/u', '$1', $text) ?? $text;
        $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $text) ?? $text;
        $text = str_replace(['**', '__', '~~', '`'], '', $text);
        $text = preg_replace('/(?<!\*)\*(?!\*)/u', '', $text) ?? $text;
        return trim($text);
    }
}
