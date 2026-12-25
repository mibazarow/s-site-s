<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Services;

/**
 * Метки товара для карточки: «Новинка» (добавлен за последние 14 дней) и «Хит» (тег hit).
 */
final class ProductBadges
{
    /**
     * @return array<int, array{0: string, 1: string}> [css-модификатор, подпись]
     */
    public static function forProduct(array $product): array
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
}
