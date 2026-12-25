<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Controllers\Admin;

use Kernel\Modules\Main\View\View;
use Kernel\Modules\Crm\Models\Analytics as AnalyticsModel;

/**
 * Админка Crm: аналитика заказов за период (crm.md п.3.4).
 */
class Analytics
{
    private const PERIODS = [7, 30, 90, 365];

    public function showReport(array $params = []): void
    {
        $days = (int)($_GET['days'] ?? 30);
        if (!in_array($days, self::PERIODS, true)) {
            $days = 30;
        }

        View::renderWithLayout('analytics', [
            'report' => AnalyticsModel::report($days),
            'days' => $days,
            'periods' => self::PERIODS,
        ], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
    }
}
