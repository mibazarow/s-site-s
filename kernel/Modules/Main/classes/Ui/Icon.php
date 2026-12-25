<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Ui;

/**
 * Компактные inline-SVG иконки админки без внешних наборов и шрифтов.
 */
final class Icon
{
    private const PATHS = [
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v5M14 11v5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'external' => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/>',
    ];

    public static function render(string $name): string
    {
        return '<svg class="admin-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . (self::PATHS[$name] ?? '') . '</svg>';
    }
}
