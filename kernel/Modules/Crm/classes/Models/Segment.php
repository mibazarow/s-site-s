<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Settings\Settings;

/**
 * Автосегментация клиентов по статистике заказов (crm.md п.3.3).
 * Сегменты не пересекаются и в БД не хранятся — вычисляются на лету.
 * LTV ≥ порога VIP важнее срока; для одного заказа новый/разовый решает дата первого,
 * для двух и более — дата последнего.
 */
class Segment
{
    public const TITLES = [
        'vip' => 'VIP',
        'one_time' => 'Разовый',
        'new' => 'Новый',
        'dormant' => 'Уснувший',
        'regular' => 'Постоянный',
        'none' => 'Без заказов',
    ];

    public const BADGES = [
        'vip' => 'text-bg-warning',
        'one_time' => 'text-bg-light',
        'new' => 'text-bg-info',
        'dormant' => 'text-bg-secondary',
        'regular' => 'text-bg-success',
        'none' => 'text-bg-light',
    ];

    /**
     * Пороги из настроек сайта: окно «новизны» в днях и сумма VIP (crm.md п.3.3).
     *
     * @return array{0: int, 1: float}
     */
    public static function thresholds(): array
    {
        $daysRaw = trim(Settings::getSetting('crm_new_days', '90'));
        $days = $daysRaw === '' ? 90 : (int)$daysRaw;
        $sumRaw = trim(Settings::getSetting('crm_vip_sum', '30000'));
        $sum = $sumRaw === '' ? 30000.0 : (float)str_replace(',', '.', $sumRaw);
        return [max(1, $days), max(0.0, $sum)];
    }

    /**
     * Сегмент клиента (чистая функция — покрыта юнит-тестами).
     *
     * @param int $paidOrders число не отменённых заказов
     * @param float $ltv сумма не отменённых заказов
     * @param string|null $first дата первого заказа (Y-m-d H:i:s) или null
     * @param string|null $last дата последнего заказа или null
     * @param int $newDays окно «новизны», дней
     * @param float $vipSum порог VIP
     * @param int|null $now текущий timestamp (для тестов)
     */
    public static function classify(int $paidOrders, float $ltv, ?string $first, ?string $last, int $newDays, float $vipSum, ?int $now = null): string
    {
        if ($paidOrders === 0) {
            return 'none';
        }
        if ($ltv >= $vipSum) {
            return 'vip';
        }
        $now ??= time();
        $threshold = $now - $newDays * 86400;
        $firstTs = $first !== null ? (int)strtotime($first) : 0;
        $lastTs = $last !== null ? (int)strtotime($last) : 0;

        if ($paidOrders === 1) {
            // один заказ: свежий — новый, старый — разовый (не вернулся)
            return $firstTs >= $threshold ? 'new' : 'one_time';
        }
        // два и более: давно не заказывал — уснувший, иначе постоянный
        return $lastTs < $threshold ? 'dormant' : 'regular';
    }
}
