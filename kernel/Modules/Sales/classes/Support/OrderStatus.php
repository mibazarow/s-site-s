<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Support;

/**
 * Статусы заказа: допустимые значения, подписи и классы бейджей — единый источник для Sales и Crm.
 */
final class OrderStatus
{
    public const ALL = ['new', 'collecting', 'shipped', 'delivered', 'cancelled'];

    private const LABELS = [
        'new' => 'Новый',
        'collecting' => 'Собирается',
        'shipped' => 'Отправлен',
        'delivered' => 'Доставлен',
        'cancelled' => 'Отменён',
    ];

    private const BADGES = [
        'new' => 'text-bg-warning',
        'collecting' => 'text-bg-info',
        'shipped' => 'text-bg-primary',
        'delivered' => 'text-bg-success',
        'cancelled' => 'text-bg-danger',
    ];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function badge(string $status): string
    {
        return self::BADGES[$status] ?? 'text-bg-secondary';
    }
}
