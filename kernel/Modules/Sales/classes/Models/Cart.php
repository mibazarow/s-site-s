<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use Kernel\Core\Auth;
use Kernel\Core\Database;
use Kernel\Modules\Catalog\Models\Product;

/**
 * Корзина (модуль Sales): гость — сессия, авторизованный — БД (sales_cart_items).
 * Данные товаров берёт из публичного API Catalog (Product::byIds).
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
        $n = 0;
        foreach (($_SESSION['cart'] ?? []) as $qty) {
            $n += (int)$qty;
        }
        return $n;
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

        $items = $_SESSION['cart'] ?? [];
        if (!$items) {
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
        $_SESSION['cart'][$productId] = (int)(($_SESSION['cart'][$productId] ?? 0) + $qty);
    }

    public static function clearCart(): void
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            Database::getConnection()->prepare('DELETE FROM sales_cart_items WHERE customer_id = ?')->execute([$cid]);
            return;
        }
        unset($_SESSION['cart']);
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
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }
        $_SESSION['cart'][$productId] = $qty;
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
        $guest = $_SESSION['cart'] ?? [];
        if (!$guest) {
            return;
        }
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO sales_cart_items (customer_id, product_id, qty) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)'
        );
        foreach ($guest as $productId => $qty) {
            $stmt->execute([$customerId, (int)$productId, (int)$qty]);
        }
        unset($_SESSION['cart']);
    }
}