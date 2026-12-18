<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Database;
use Kernel\Core\View;

class Dashboard
{
    /**
     * CRM: счётчики магазина + полный список заказов с фильтром по статусу.
     */
    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $pdo = Database::conn();
        $status = (string)($_GET['status'] ?? '');
        if ($status !== '' && in_array($status, Orders::STATUSES, true)) {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY id DESC LIMIT 200');
            $stmt->execute([$status]);
        } else {
            $stmt = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 200');
        }

        View::render('dashboard', [
            'counts' => [
                'Товары' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
                'Заказы' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
                'Новые заказы' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "new"')->fetchColumn(),
                'Покупатели' => (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
            ],
            'orders' => $stmt->fetchAll(),
            'statuses' => Orders::STATUSES,
            'filter' => $status,
        ], 'kernel/Modules/admin/views');
    }
}