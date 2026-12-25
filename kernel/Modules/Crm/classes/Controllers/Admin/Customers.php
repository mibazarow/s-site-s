<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Controllers\Admin;

use Kernel\Modules\Main\Core\Auth;
use Kernel\Modules\Main\Core\View;
use Kernel\Modules\Crm\Models\Address;
use Kernel\Modules\Crm\Models\Customer;
use Kernel\Modules\Crm\Models\Note;
use Kernel\Modules\Crm\Models\Segment;
use Kernel\Modules\Crm\Models\Tag;
use Kernel\Modules\Crm\Models\Task;
use Kernel\Modules\Sales\Models\Order;

/**
 * Админка Crm: список клиентов с метриками и карточка «360°»
 * (crm.md п.3.1–3.3): адреса, заметки, теги, задачи, лента взаимодействий.
 */
class Customers
{
    public function showList(array $params = []): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $segment = (string)($_GET['segment'] ?? '');
        if (!array_key_exists($segment, Segment::TITLES)) {
            $segment = '';
        }
        $tagId = (int)($_GET['tag'] ?? 0);

        View::renderWithLayout('customers', [
            'result' => Customer::list($search, $segment, $tagId),
            'search' => $search,
            'segment' => $segment,
            'tagId' => $tagId,
            'tags' => Tag::all(),
        ], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
    }

    public function showCard(array $params = []): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $isModal = !empty($_GET['fragment']);
        $customer = $id > 0 ? Customer::getCard($id) : null;
        if ($customer === null) {
            http_response_code(404);
            if ($isModal) {
                exit('Клиент не найден');
            }
            View::renderWithLayout('errors/404', [], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
            return;
        }

        $orders = Order::getCustomerOrders($id);
        $notes = Note::forCustomer($id);

        // Лента взаимодействий: заказы и заметки в одном хронологическом потоке (crm.md п.3.2)
        $feed = [];
        foreach ($orders as $order) {
            $feed[] = ['type' => 'order', 'ts' => (string)$order['created_at'], 'data' => $order];
        }
        foreach ($notes as $note) {
            $feed[] = ['type' => 'note', 'ts' => (string)$note['created_at'], 'data' => $note];
        }
        usort($feed, static fn(array $a, array $b): int => strcmp($b['ts'], $a['ts']));

        $data = [
            'customer' => $customer,
            'orders' => $orders,
            'feed' => $feed,
            'addresses' => Address::forCustomer($id),
            'customerTags' => Tag::forCustomer($id),
            'tasks' => Task::forCustomer($id),
            'allTags' => Tag::all(),
            'isModal' => $isModal,
        ];
        if ($isModal) {
            // Фрагмент для настоящей модалки: без layout, шапки и сайдбара админки
            View::renderView('customer', $data, 'kernel/Modules/Crm/views', false);
            return;
        }
        View::renderWithLayout('customer', $data, 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
    }

    public function saveAddress(array $params = []): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'recipient' => mb_substr(trim((string)($_POST['recipient'] ?? '')), 0, 255),
            'phone' => mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 50),
            'city' => mb_substr(trim((string)($_POST['city'] ?? '')), 0, 255),
            'street' => mb_substr(trim((string)($_POST['street'] ?? '')), 0, 500),
            'postal_code' => mb_substr(trim((string)($_POST['postal_code'] ?? '')), 0, 20),
            'is_default' => isset($_POST['is_default']) ? 1 : 0,
        ];
        if ($customerId > 0 && $data['city'] !== '' && $data['street'] !== '') {
            Address::save($id, $customerId, $data);
        }
        $this->redirectBack($customerId);
    }

    public function deleteAddress(array $params = []): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $id = (int)($_POST['id'] ?? 0);
        // адрес удаляется только если принадлежит указанному клиенту
        $address = $id > 0 ? Address::findById($id) : null;
        if ($address !== null && (int)$address['customer_id'] === $customerId) {
            Address::deleteRow($id);
        }
        $this->redirectBack($customerId);
    }

    public function addNote(array $params = []): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $text = trim((string)($_POST['text'] ?? ''));
        if ($customerId > 0 && $text !== '') {
            Note::add($customerId, Auth::getAdminId() ?? 0, mb_substr($text, 0, 5000));
        }
        $this->redirectBack($customerId);
    }

    public function deleteNote(array $params = []): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $id = (int)($_POST['id'] ?? 0);
        $note = $id > 0 ? Note::findById($id) : null;
        if ($note !== null && (int)$note['customer_id'] === $customerId) {
            Note::deleteRow($id);
        }
        $this->redirectBack($customerId);
    }

    public function saveTags(array $params = []): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        if ($customerId > 0) {
            Tag::setForCustomer($customerId, (string)($_POST['tags'] ?? ''));
        }
        $this->redirectBack($customerId);
    }

    /**
     * Возврат: на страницу-источник (форма заметки живёт и в карточке заказа),
     * по умолчанию — карточка клиента; только пути внутри /admin.
     */
    private function redirectBack(int $customerId): void
    {
        if (strcasecmp((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest') === 0) {
            http_response_code(204);
            exit;
        }
        $back = (string)($_POST['back'] ?? '');
        if ($back !== '' && str_starts_with($back, '/admin')) {
            header('Location: ' . $back);
        } else {
            header('Location: /admin/customers/view?id=' . $customerId);
        }
        exit;
    }
}
