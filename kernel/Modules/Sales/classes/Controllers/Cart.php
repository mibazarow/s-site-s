<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers;

use Kernel\Modules\Main\Text\Input;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Sales\Models\Cart as CartModel;

/**
 * Витрина Sales: корзина (добавление, изменение количества, удаление).
 * Оформление заказа оркестрирует Main\Controllers\Checkout.
 */
class Cart
{
    public function addToCart(array $params = []): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = Input::int($_POST['id'] ?? 0);
        $product = Product::getById($id);
        if (!$product || (int)$product['quantity'] <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not_found']);
            return;
        }

        CartModel::addProduct($id, 1);
        echo json_encode(['count' => CartModel::getCount()]);
    }

    public function showCart(array $params = []): void
    {
        View::renderView('cart/index', [
            'items' => CartModel::getItems(),
        ]);
    }

    public function updateCart(array $params = []): void
    {
        $id = Input::int($_POST['id'] ?? 0);
        $qty = max(0, min(99, Input::int($_POST['qty'] ?? 0)));
        if ($id > 0) {
            CartModel::updateQuantity($id, $qty);
        }

        header('Location: /korzina');
        exit;
    }

    public function removeFromCart(array $params = []): void
    {
        $id = Input::int($_POST['id'] ?? 0);
        if ($id > 0) {
            CartModel::removeProduct($id);
        }

        header('Location: /korzina');
        exit;
    }
}
