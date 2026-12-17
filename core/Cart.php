<?php
/**
 * Корзина: гость — сессия, авторизованный — БД (user_carts).
 */

class Cart
{
    public static function count(): int
    {
        $items = $_SESSION['cart'] ?? [];
        $n = 0;
        foreach ($items as $qty) {
            $n += (int)$qty;
        }
        return $n;
    }

    public static function items(): array
    {
        $items = $_SESSION['cart'] ?? [];
        if (!$items) {
            return [];
        }
        $ids = array_map('intval', array_keys($items));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::conn()->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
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
        $_SESSION['cart'][$productId] = (int)(($_SESSION['cart'][$productId] ?? 0) + $qty);
    }
}