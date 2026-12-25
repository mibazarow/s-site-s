<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Services\PrivacyService;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Customers\Models\Consent;

/**
 * Бэк-офис Main: раздел «Персональные данные» (SPEC решение 23).
 * Журнал согласий и операции по запросу субъекта; оркестрация — PrivacyService.
 */
class Privacy
{
    public function showPrivacy(array $params = []): void
    {
        View::renderWithLayout('privacy', [
            'consents' => Consent::journal(),
            'customers' => PrivacyService::listCustomersWithOrderCounts(),
            'notice' => is_string($_GET['msg'] ?? null) ? $_GET['msg'] : '',
        ], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
    }

    public function deleteConsent(array $params = []): void
    {
        Consent::deleteById((int)($_POST['id'] ?? 0));
        header('Location: /admin/privacy');
        exit;
    }

    public function anonymizeCustomer(array $params = []): void
    {
        PrivacyService::anonymizeCustomer((int)($_POST['id'] ?? 0));
        header('Location: /admin/privacy?msg=' . urlencode('Данные клиента обезличены'));
        exit;
    }

    public function purgeCustomer(array $params = []): void
    {
        PrivacyService::purgeCustomer((int)($_POST['id'] ?? 0));
        header('Location: /admin/privacy?msg=' . urlencode('Аккаунт и журнал его согласий удалены'));
        exit;
    }
}
