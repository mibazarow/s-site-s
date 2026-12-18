<?php
declare(strict_types=1);

namespace Kernel\Core;

/**
 * Корзина: гость — сессия, авторизованный — БД (user_carts).
 * При входе гостевая корзина мигрирует в аккаунт (SPEC п.4.7).
 */

class Cart
{
    public static function count(): int
    {
        $cid = Auth::customerId();
        if ($cid) {
            $stmt = Database::conn()->prepare('SELECT COALESCE(SUM(qty), 0) FROM user_carts WHERE customer_id = ?');
            $stmt->execute([$cid]);
            return (int)$stmt->fetchColumn();
        }
        $n = 0;
        foreach (($_SESSION['cart'] ?? []) as $qty) {
            $n += (int)$qty;
        }
        return $n;
    }

    public static function items(): array
    {
        $cid = Auth::customerId();
        if ($cid) {
            $stmt = Database::conn()->prepare(
                'SELECT p.*, uc.qty, (SELECT path FROM product_images WHERE product_id = p.id ORDER BY sort LIMIT 1) AS image
                 FROM user_carts uc JOIN products p ON p.id = uc.product_id
                 WHERE uc.customer_id = ? AND p.is_active = 1'
            );
            $stmt->execute([$cid]);
            return $stmt->fetchAll();
        }

        $items = $_SESSION['cart'] ?? [];
        if (!$items) {
            return [];
        }
        $ids = array_map('intval', array_keys($items));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::conn()->prepare(
            'SELECT *, (SELECT path FROM product_images WHERE product_id = products.id ORDER BY sort LIMIT 1) AS image
             FROM products WHERE id IN (' . $placeholders . ')'
        );
        $stmt->execute($ids);
        $result = [];
        foreach ($stmt->fetchAll() as $product) {
            $product['qty'] = (int)$items[$product['id']];
            $result[] = $product;
        }
        return $result;
    }

    public static function add(int $productId, int $qty = 1): void
    {
        $cid = Auth::customerId();
        if ($cid) {
            Database::conn()->prepare(
                'INSERT INTO user_carts (customer_id, product_id, qty) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)'
            )->execute([$cid, $productId, $qty]);
            return;
        }
        $_SESSION['cart'][$productId] = (int)(($_SESSION['cart'][$productId] ?? 0) + $qty);
    }

    public static function clear(): void
    {
        $cid = Auth::customerId();
        if ($cid) {
            Database::conn()->prepare('DELETE FROM user_carts WHERE customer_id = ?')->execute([$cid]);
            return;
        }
        unset($_SESSION['cart']);
    }

    public static function update(int $productId, int $qty): void
    {
        $cid = Auth::customerId();
        if ($cid) {
            if ($qty <= 0) {
                Database::conn()->prepare('DELETE FROM user_carts WHERE customer_id = ? AND product_id = ?')
                    ->execute([$cid, $productId]);
                return;
            }
            Database::conn()->prepare('UPDATE user_carts SET qty = ? WHERE customer_id = ? AND product_id = ?')
                ->execute([$qty, $cid, $productId]);
            return;
        }
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }
        $_SESSION['cart'][$productId] = $qty;
    }

    public static function remove(int $productId): void
    {
        self::update($productId, 0);
    }

    /**
     * Перенос гостевой корзины в аккаунт при входе/регистрации.
     */
    public static function migrateGuestToCustomer(int $customerId): void
    {
        $guest = $_SESSION['cart'] ?? [];
        if (!$guest) {
            return;
        }
        $stmt = Database::conn()->prepare(
            'INSERT INTO user_carts (customer_id, product_id, qty) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)'
        );
        foreach ($guest as $productId => $qty) {
            $stmt->execute([$customerId, (int)$productId, (int)$qty]);
        }
        unset($_SESSION['cart']);
    }
}