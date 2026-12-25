<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Controllers\Admin;

use Kernel\Modules\Main\View\View;
use Kernel\Modules\Sales\Models\GuestCart;

/**
 * Админка Crm: брошенные корзины гостей (crm.md п.3.5).
 * Хранилище корзин — Sales (sales_guest_carts), список отдаёт публичный API модели.
 */
class Carts
{
    private const STATES = ['abandoned', 'converted', ''];

    public function showList(array $params = []): void
    {
        $state = (string)($_GET['state'] ?? 'abandoned');
        if (!in_array($state, self::STATES, true)) {
            $state = 'abandoned';
        }

        View::renderWithLayout('carts', [
            'carts' => GuestCart::listAbandoned($state),
            'state' => $state,
            'thresholdHours' => GuestCart::ABANDONED_HOURS,
        ], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
    }
}
