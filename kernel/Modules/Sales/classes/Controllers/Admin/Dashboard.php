<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Database;
use Kernel\Core\View;
use Kernel\Modules\Sales\Models\Order;

/**
 * Админка Sales: CRM — список заказов с фильтром по статусу, канбан/таблица,
 * кнопки регенерации sitemap и бэкапа (формы ведут в маршруты Main/Content).
 */
class Dashboard
{
    private const ORDERS_LIMIT = 200;

    public function showDashboard(array $params = []): void
    {
        Auth::requireAdmin();

        $pdo = Database::getConnection();
        $status = (string)($_GET['status'] ?? '');
        if ($status !== '' && in_array($status, Order::STATUSES, true)) {
            $stmt = $pdo->prepare('SELECT * FROM sales_orders WHERE status = ? ORDER BY id DESC LIMIT ' . self::ORDERS_LIMIT);
            $stmt->execute([$status]);
        } else {
            $stmt = $pdo->query('SELECT * FROM sales_orders ORDER BY id DESC LIMIT ' . self::ORDERS_LIMIT);
        }

        View::renderWithLayout('dashboard', [
            'orders' => $stmt->fetchAll(),
            'statuses' => Order::STATUSES,
            'filter' => $status,
        ], 'kernel/Modules/Sales/views', 'kernel/Modules/Main/views');
    }
}