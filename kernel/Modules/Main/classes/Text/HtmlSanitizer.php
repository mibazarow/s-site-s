<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Text;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Whitelist-фильтр HTML из редактора (SPEC п.4.6, 6): защита от XSS.
 * Оставляет только безопасные теги и атрибуты из allowlist; script, iframe, inline-обработчики и javascript:-ссылки вырезаются.
 * Хранение — чистый HTML (интерфейс редактора сменяем, см. SPEC п.6).
 */

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'span', 'div', 'strong', 'b', 'em', 'i', 'u', 's',
        'small', 'sub', 'sup', 'mark',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'a', 'img',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    /** теги, которые удаляются целиком вместе с содержимым */
    private const DROP_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'link', 'meta'];

    /** тег => разрешённые атрибуты */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
    ];

    public static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_COMPACT
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $doc->getElementsByTagName('body')->item(0);
        if ($body === null) {
            return '';
        }

        self::cleanNode($doc, $body);

        $out = '';
        foreach (iterator_to_array($body->childNodes) as $node) {
            $out .= $doc->saveHTML($node);
        }
        return trim($out);
    }

    private static function cleanNode(DOMDocument $doc, DOMNode $node): void
    {
        $children = iterator_to_array($node->childNodes);
        foreach ($children as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue; // DOMText и прочее оставляем как есть
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Неизвестный тег: чистим содержимое и разворачиваем — сам тег убираем, текст сохраняем
                self::cleanNode($doc, $child);
                self::unwrapNode($node, $child);
                continue;
            }

            self::filterAttributes($child, $tag);
            self::cleanNode($doc, $child);
        }
    }

    private static function filterAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];
        $names = [];
        foreach (iterator_to_array($el->attributes) as $attr) {
            $names[] = strtolower($attr->nodeName);
        }
        foreach ($names as $name) {
            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($name);
                continue;
            }
            $attr = $el->getAttributeNode($name);
            if ($attr !== null && in_array($name, ['href', 'src'], true) && self::isUnsafeUrl($attr->value)) {
                $el->removeAttribute($name);
            }
        }
        if ($tag === 'a') {
            $target = strtolower(trim($el->getAttribute('target')));
            if ($target !== '_blank') {
                $el->removeAttribute('target');
            } else {
                $rel = strtolower($el->getAttribute('rel'));
                $tokens = preg_split('/\s+/', trim($rel)) ?: [];
                foreach (['noopener', 'noreferrer'] as $need) {
                    if (!in_array($need, $tokens, true)) {
                        $tokens[] = $need;
                    }
                }
                $el->setAttribute('rel', trim(implode(' ', array_filter($tokens))));
            }
        }
    }

    private static function isUnsafeUrl(string $url): bool
    {
        $clean = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $url) ?? '');
        if ($clean === '' || str_starts_with($clean, '//') || str_starts_with($clean, '\\\\')) {
            return true;
        }
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/', $clean, $m) === 1) {
            return !in_array($m[1], ['http', 'https', 'mailto'], true);
        }
        return false;
    }

    private static function unwrapNode(DOMNode $parent, DOMNode $child): void
    {
        while ($child->firstChild !== null) {
            $parent->insertBefore($child->firstChild, $child);
        }
        $parent->removeChild($child);
    }
}