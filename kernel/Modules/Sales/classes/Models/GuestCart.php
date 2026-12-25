<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use Kernel\Modules\Main\Database\Database;

/**
 * Гостевые корзины (crm.md п.3.5, SPEC решение 28): содержимое корзины гостя живёт в БД
 * и переживает закрытие браузера; постоянный токен в cookie. Домен — Sales (корзина),
 * список «брошенных» для CRM отдаёт модуль Crm через этот публичный API.
 * Авторизованные корзины остаются в sales_cart_items.
 */
class GuestCart
{
    public const COOKIE = 'SSITE_CART';
    public const COOKIE_TTL = 2592000; // 30 дней
    public const ABANDONED_HOURS = 24; // корзина без заказа старше этого — «брошенная»

    /**
     * Валидный ли токен корзины (32 hex-символа)? Чужие cookie не принимаем.
     */
    public static function isValidToken(?string $token): bool
    {
        return is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token) === 1;
    }

    /**
     * Текущий токен гостя из cookie; null, если cookie нет или невалиден.
     */
    public static function tokenFromCookie(): ?string
    {
        $token = isset($_COOKIE[self::COOKIE]) ? (string)$_COOKIE[self::COOKIE] : null;
        return self::isValidToken($token) ? $token : null;
    }

    /**
     * Выдать гостю новый токен корзины (cookie) и строку корзины; вернуть токен.
     */
    public static function issueToken(): string
    {
        $token = bin2hex(random_bytes(16));
        self::insertRow(['token' => $token]);
        self::setCookie($token);
        return $token;
    }

    public static function setCookie(string $token): void
    {
        setcookie(self::COOKIE, $token, [
            'expires' => time() + self::COOKIE_TTL,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        $_COOKIE[self::COOKIE] = $token;
    }

    public static function clearCookie(): void
    {
        setcookie(self::COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        unset($_COOKIE[self::COOKIE]);
    }

    /**
     * Строка корзины по токену (с id) или null.
     */
    public static function findByToken(string $token): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT id, token, email, converted_order_id FROM sales_guest_carts WHERE token = ?');
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public static function insertRow(array $data): void
    {
        $cols = '`' . implode('`, `', array_keys($data)) . '`';
        $ph = implode(', ', array_fill(0, count($data), '?'));
        Database::getConnection()
            ->prepare('INSERT INTO sales_guest_carts (' . $cols . ') VALUES (' . $ph . ')')
            ->execute(array_values($data));
    }

    /**
     * Добавить/увеличить количество товара в корзине гостя.
     */
    public static function addItem(string $token, int $productId, int $qty): void
    {
        $cart = self::requireCart($token);
        Database::getConnection()->prepare(
            'INSERT INTO sales_guest_cart_items (cart_id, product_id, qty) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)'
        )->execute([(int)$cart['id'], $productId, $qty]);
        self::touch((int)$cart['id']);
    }

    /**
     * Установить количество (0 — удалить позицию).
     */
    public static function setItemQty(string $token, int $productId, int $qty): void
    {
        $cart = self::requireCart($token);
        if ($qty <= 0) {
            Database::getConnection()->prepare('DELETE FROM sales_guest_cart_items WHERE cart_id = ? AND product_id = ?')
                ->execute([(int)$cart['id'], $productId]);
        } else {
            Database::getConnection()->prepare(
                'INSERT INTO sales_guest_cart_items (cart_id, product_id, qty) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE qty = VALUES(qty)'
            )->execute([(int)$cart['id'], $productId, $qty]);
        }
        self::touch((int)$cart['id']);
    }

    /**
     * Позиции корзины: [product_id => qty].
     */
    public static function items(string $token): array
    {
        $cart = self::findByToken($token);
        if ($cart === null || $cart['converted_order_id'] !== null) {
            return [];
        }
        $rows = Database::getConnection()->prepare(
            'SELECT product_id, qty FROM sales_guest_cart_items WHERE cart_id = ? ORDER BY product_id'
        );
        $rows->execute([(int)$cart['id']]);
        $map = [];
        foreach ($rows->fetchAll() as $row) {
            $map[(int)$row['product_id']] = (int)$row['qty'];
        }
        return $map;
    }

    public static function countItems(string $token): int
    {
        return array_sum(self::items($token));
    }

    /**
     * Отметить корзину оформленным заказом: связь с заказом, позиции удаляются, cookie гасится.
     */
    public static function markConverted(string $token, int $orderId): void
    {
        $cart = self::findByToken($token);
        if ($cart === null) {
            return;
        }
        Database::getConnection()->prepare(
            'UPDATE sales_guest_carts SET converted_order_id = ?, updated_at = NOW() WHERE id = ?'
        )->execute([$orderId, (int)$cart['id']]);
        Database::getConnection()->prepare('DELETE FROM sales_guest_cart_items WHERE cart_id = ?')->execute([(int)$cart['id']]);
        self::clearCookie();
    }

    /**
     * Перенести содержимое корзины гостя в аккаунт при входе/регистрации (SPEC п.4.7).
     * Возвращает [product_id => qty] для слияния; строка корзины удаляется (в транзакции
     * вызывающего). Cookie гасит вызывающий после успешного commit — иначе при откате
     * клиент потерял бы корзину безвозвратно.
     */
    public static function takeForMigration(string $token): array
    {
        $items = self::items($token);
        $cart = self::findByToken($token);
        if ($cart !== null) {
            Database::getConnection()->prepare('DELETE FROM sales_guest_carts WHERE id = ?')->execute([(int)$cart['id']]);
        }
        return $items;
    }

    /**
     * Удалить все позиции корзины гостя (строка и cookie сохраняются).
     */
    public static function clearItems(string $token): void
    {
        $cart = self::findByToken($token);
        if ($cart !== null) {
            Database::getConnection()->prepare('DELETE FROM sales_guest_cart_items WHERE cart_id = ?')->execute([(int)$cart['id']]);
            self::touch((int)$cart['id']);
        }
    }

    /**
     * Брошенные корзины: не оформлены и давно не менялись. $state: 'abandoned'|'converted'|''.
     * С позициями и товарами (названия из каталога) для списка в админке.
     */
    public static function listAbandoned(string $state, int $limit = 200): array
    {
        $where = match ($state) {
            'converted' => 'c.converted_order_id IS NOT NULL',
            'abandoned' => 'c.converted_order_id IS NULL AND c.updated_at < DATE_SUB(NOW(), INTERVAL ' . self::ABANDONED_HOURS . ' HOUR)',
            default => '1',
        };
        $carts = Database::getConnection()->query(
            "SELECT c.id, c.token, c.email, c.created_at, c.updated_at, c.converted_order_id,
                    o.number AS order_number, a.id AS customer_id, a.name AS customer_name
             FROM sales_guest_carts c
             LEFT JOIN sales_orders o ON o.id = c.converted_order_id
             LEFT JOIN customers_accounts a ON a.email = c.email
             WHERE $where
             ORDER BY c.updated_at DESC
             LIMIT " . max(1, $limit)
        )->fetchAll() ?: [];
        if ($carts === []) {
            return [];
        }

        $ids = array_map(static fn(array $c): int => (int)$c['id'], $carts);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::getConnection()->prepare(
            "SELECT i.cart_id, i.qty, p.name, p.price, p.is_active
             FROM sales_guest_cart_items i
             JOIN catalog_products p ON p.id = i.product_id
             WHERE i.cart_id IN ($ph)"
        );
        $stmt->execute($ids);
        $itemsByCart = [];
        foreach ($stmt->fetchAll() as $row) {
            $itemsByCart[(int)$row['cart_id']][] = $row;
        }
        foreach ($carts as &$cart) {
            $cart['items'] = $itemsByCart[(int)$cart['id']] ?? [];
        }
        return $carts;
    }

    private static function requireCart(string $token): array
    {
        $cart = self::findByToken($token);
        if ($cart === null) {
            // строка корзины пропала (например, перенос при входе), токен жив — заводим заново
            self::insertRow(['token' => $token]);
            return self::findByToken($token) ?? [];
        }
        if ($cart['converted_order_id'] !== null) {
            // корзина уже конвертирована заказом — гость оформлял; начинаем новую с новым токеном
            $newToken = bin2hex(random_bytes(16));
            self::insertRow(['token' => $newToken]);
            self::setCookie($newToken);
            return self::findByToken($newToken) ?? [];
        }
        return $cart;
    }

    private static function touch(int $cartId): void
    {
        Database::getConnection()->prepare('UPDATE sales_guest_carts SET updated_at = NOW() WHERE id = ?')->execute([$cartId]);
    }
}
