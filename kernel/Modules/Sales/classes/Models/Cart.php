<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Catalog\Models\Product;

/**
 * Корзина (модуль Sales): гость — БД через GuestCart (crm.md п.3.5,
 * корзина переживает закрытие браузера), авторизованный — sales_cart_items.
 * Данные товаров берёт из публичного API Catalog (Product::getByIds).
 * При входе гостевая корзина мигрирует в аккаунт (SPEC п.4.7).
 */
class Cart
{
    public static function getCount(): int
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            $stmt = Database::getConnection()->prepare('SELECT COALESCE(SUM(qty), 0) FROM sales_cart_items WHERE customer_id = ?');
            $stmt->execute([$cid]);
            return (int)$stmt->fetchColumn();
        }
        $token = GuestCart::tokenFromCookie();
        return $token !== null ? GuestCart::countItems($token) : 0;
    }

    public static function getItems(): array
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            $stmt = Database::getConnection()->prepare('SELECT product_id, qty FROM sales_cart_items WHERE customer_id = ?');
            $stmt->execute([$cid]);
            $rows = $stmt->fetchAll();
            $byId = [];
            foreach (Product::getByIds(array_column($rows, 'product_id')) as $p) {
                $byId[(int)$p['id']] = $p;
            }
            $result = [];
            foreach ($rows as $row) {
                $p = $byId[(int)$row['product_id']] ?? null;
                if ($p !== null) {
                    $p['qty'] = (int)$row['qty'];
                    $result[] = $p;
                }
            }
            return $result;
        }

        $token = GuestCart::tokenFromCookie();
        $items = $token !== null ? GuestCart::items($token) : [];
        if ($items === []) {
            return [];
        }
        $result = [];
        foreach (Product::getByIds(array_keys($items)) as $product) {
            $product['qty'] = (int)$items[$product['id']];
            $result[] = $product;
        }
        return $result;
    }

    public static function addProduct(int $productId, int $qty = 1): void
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            Database::getConnection()->prepare(
                'INSERT INTO sales_cart_items (customer_id, product_id, qty) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)'
            )->execute([$cid, $productId, $qty]);
            return;
        }
        GuestCart::addItem(self::guestToken(), $productId, $qty);
    }

    /**
     * Очистка корзины. Для гостя с $orderId — корзина считается конвертированной
     * (связь с заказом, crm.md п.3.5); без заказа — просто удаляет позиции.
     */
    public static function clearCart(?int $orderId = null): void
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            Database::getConnection()->prepare('DELETE FROM sales_cart_items WHERE customer_id = ?')->execute([$cid]);
            return;
        }
        $token = GuestCart::tokenFromCookie();
        if ($token === null) {
            return;
        }
        if ($orderId !== null) {
            GuestCart::markConverted($token, $orderId);
        } else {
            GuestCart::clearItems($token);
        }
    }

    public static function updateQuantity(int $productId, int $qty): void
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            if ($qty <= 0) {
                Database::getConnection()->prepare('DELETE FROM sales_cart_items WHERE customer_id = ? AND product_id = ?')
                    ->execute([$cid, $productId]);
                return;
            }
            Database::getConnection()->prepare('UPDATE sales_cart_items SET qty = ? WHERE customer_id = ? AND product_id = ?')
                ->execute([$qty, $cid, $productId]);
            return;
        }
        GuestCart::setItemQty(self::guestToken(), $productId, $qty);
    }

    public static function removeProduct(int $productId): void
    {
        self::updateQuantity($productId, 0);
    }

    /**
     * Перенос гостевой корзины в аккаунт при входе/регистрации.
     */
    public static function migrateGuestCart(int $customerId): void
    {
        $token = GuestCart::tokenFromCookie();
        if ($token === null) {
            return;
        }
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $guest = GuestCart::takeForMigration($token);
            if ($guest !== []) {
                $stmt = $pdo->prepare(
                    'INSERT INTO sales_cart_items (customer_id, product_id, qty) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)'
                );
                foreach ($guest as $productId => $qty) {
                    $stmt->execute([$customerId, (int)$productId, (int)$qty]);
                }
            }
            $pdo->commit();
            GuestCart::clearCookie();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    /**
     * Токен текущей гостевой корзины; при первом добавлении выдаётся новый (cookie).
     */
    private static function guestToken(): string
    {
        return GuestCart::tokenFromCookie() ?? GuestCart::issueToken();
    }
}
