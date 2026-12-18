<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Database;
use Kernel\Core\View;

class Dashboard
{
    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $pdo = Database::conn();
        View::render('dashboard', [
            'counts' => [
                'Товары' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
                'Заказы' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
                'Новые заказы' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "new"')->fetchColumn(),
                'Покупатели' => (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
            ],
            'recent_orders' => $pdo->query('SELECT id, number, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 5')->fetchAll(),
        ], 'kernel/Modules/admin/views');
    }
}