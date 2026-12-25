<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Security\RateLimiter;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\Text\Input;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Customers\Models\Consent;
use Kernel\Modules\Sales\Models\Cart as CartModel;
use Kernel\Modules\Sales\Models\GuestCart;
use Kernel\Modules\Sales\Models\Order;
use Kernel\Modules\Sales\Services\OrderMailer;

/**
 * Оформление заказа: оркестрация Sales (заказ, корзина), Customers (согласие ПДн) и уведомлений.
 * Вынесено в Main, чтобы Sales не зависел от Customers.
 */
class Checkout
{
    private const CHECKOUT_MAX = 20; // попыток оформления с IP за час

    public function processCheckout(array $params = []): void
    {
        $items = CartModel::getItems();
        $token = $this->checkoutToken();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (empty($items)) {
                header('Location: /korzina');
                exit;
            }

            $postedToken = Input::str($_POST['checkout_token'] ?? '', 64) ?? '';
            if ($postedToken === '' || !hash_equals($token, $postedToken)) {
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => ['Форма устарела. Проверьте данные и подтвердите заказ ещё раз.'],
                    'form' => [],
                    'checkout_token' => $token,
                ]);
                return;
            }

            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            if (RateLimiter::isLimited('checkout', $ip, self::CHECKOUT_MAX, 3600)) {
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => ['Слишком много попыток оформления. Попробуйте позже.'],
                    'form' => [],
                    'checkout_token' => $token,
                ]);
                return;
            }

            $data = [
                'customer_name' => Input::str($_POST['customer_name'] ?? '', 255),
                'phone' => Input::str($_POST['phone'] ?? '', 50),
                'email' => Input::str($_POST['email'] ?? '', 255),
                'address' => Input::str($_POST['address'] ?? '', 500),
                'comment' => Input::str($_POST['comment'] ?? '', 5000),
            ];
            $form = array_map(static fn($value): string => is_string($value) ? $value : '', $data);

            $errors = [];
            if ($data['customer_name'] === null || $data['customer_name'] === '') $errors[] = 'Укажите имя';
            if ($data['phone'] === null || $data['phone'] === '') $errors[] = 'Укажите телефон';
            if ($data['email'] === null || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Укажите корректный email';
            if ($data['address'] === null || $data['address'] === '') $errors[] = 'Укажите адрес доставки';
            if ($data['comment'] === null) $errors[] = 'Слишком длинный комментарий';
            // согласие на обработку ПДн обязательно и по умолчанию не проставлено (SPEC решение 23)
            if (empty($_POST['consent'])) $errors[] = 'Нужно согласие на обработку персональных данных';

            if ($errors) {
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => $errors,
                    'form' => $form,
                    'checkout_token' => $token,
                ]);
                return;
            }

            RateLimiter::hit('checkout', $ip, 3600);
            $customerId = Auth::getCustomerId();
            $isGuest = $customerId === null;
            try {
                $orderId = Order::placeOrder(
                    $data,
                    array_map(static fn($item) => ['product' => $item, 'qty' => $item['qty']], $items),
                    static function (int $orderId) use ($customerId, $isGuest, $items): void {
                        // согласие и очистка корзины входят в ту же транзакцию, что и заказ
                        Consent::logConsent($customerId, $orderId, 'checkout');
                        CartModel::clearCart($orderId, !$isGuest, count($items));
                    },
                    $token
                );
                if ($isGuest) {
                    GuestCart::clearCookie();
                }
                unset($_SESSION['checkout_token']);

                $order = Order::findById($orderId);
                $orderItems = Order::getItems($orderId);
                if ($order === null) {
                    throw new \RuntimeException('Не удалось прочитать оформленный заказ.');
                }
                OrderMailer::notifyOrder($order, $orderItems);
                View::renderView('cart/success', [
                    'order' => $order,
                    'items' => $orderItems,
                ]);
            } catch (\PDOException $ex) {
                error_log('[Checkout] ошибка оформления заказа: ' . $ex->getMessage());
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => ['Не удалось оформить заказ. Попробуйте ещё раз.'],
                    'form' => $form,
                    'checkout_token' => $token,
                ]);
            } catch (\RuntimeException $ex) {
                if (CartModel::getItems() === []) {
                    header('Location: /korzina');
                    exit;
                }
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => [$ex->getMessage()],
                    'form' => $form,
                    'checkout_token' => $token,
                ]);
            }
            return;
        }

        View::renderView('cart/checkout', [
            'items' => $items,
            'delivery_price' => Settings::getSetting('delivery_price', '0'),
            'checkout_token' => $token,
        ]);
    }

    private function checkoutToken(): string
    {
        if (empty($_SESSION['checkout_token']) || !is_string($_SESSION['checkout_token'])) {
            $_SESSION['checkout_token'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['checkout_token'];
    }
}
