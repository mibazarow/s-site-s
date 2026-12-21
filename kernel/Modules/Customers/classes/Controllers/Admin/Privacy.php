<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\View;
use Kernel\Modules\Customers\Models\Consent;
use Kernel\Modules\Customers\Models\Customer;

/**
 * Админ-раздел «Персональные данные» (SPEC решение 23): журнал фактов согласия
 * и операции по запросу субъекта — обезличить или удалить аккаунт покупателя.
 * Заказы как хоззапись остаются, но их контакты при этом обезличиваются.
 */
class Privacy
{
    public function showPrivacy(array $params = []): void
    {
        Auth::requireAdmin();

        View::renderWithLayout('privacy', [
            'consents' => Consent::findAll(),
            'customers' => Customer::listWithOrders(),
            'notice' => (string)($_GET['msg'] ?? ''),
        ], 'kernel/Modules/Customers/views', 'kernel/Modules/Main/views');
    }

    public function deleteConsent(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }
        Consent::deleteById((int)($_POST['id'] ?? 0));
        header('Location: /admin/privacy');
        exit;
    }

    public function anonymizeCustomer(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }
        Customer::anonymizeCustomer((int)($_POST['id'] ?? 0));
        header('Location: /admin/privacy?msg=' . urlencode('Данные клиента обезличены'));
        exit;
    }

    public function purgeCustomer(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }
        Customer::purgeCustomer((int)($_POST['id'] ?? 0));
        header('Location: /admin/privacy?msg=' . urlencode('Аккаунт и журнал его согласий удалены'));
        exit;
    }
}