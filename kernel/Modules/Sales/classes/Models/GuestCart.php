<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

/**
 * Гостевые корзины (crm.md п.3.5, SPEC решение 28): содержимое корзины гостя живёт в БД
 * и переживает закрытие браузера; постоянный токен в cookie. Домен — Sales (корзина),
 * список «брошенных» для CRM отдаёт модуль Crm через этот публичный API.
 * Авторизованные корзины остаются в sales_cart_items.
 */
class GuestCart extends Model
{
    protected static string $table = 'sales_guest_carts';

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
        return self::query()
            ->select(['id', 'token', 'email', 'converted_order_id'])
            ->where('token', $token)
            ->first();
    }

    /**
     * Добавить/увеличить количество товара в корзине гостя.
     */
    public static function addItem(string $token, int $productId, int $qty): void
    {
        $cart = self::requireCart($token);
        Query::table('sales_guest_cart_items')->insertOrIncrement([
            'cart_id' => (int)$cart['id'],
            'product_id' => $productId,
            'qty' => $qty,
        ], 'qty');
        self::touch((int)$cart['id']);
    }

    /**
     * Установить количество (0 — удалить позицию).
     */
    public static function setItemQty(string $token, int $productId, int $qty): void
    {
        $cart = self::requireCart($token);
        if ($qty <= 0) {
            Query::table('sales_guest_cart_items')
                ->where('cart_id', (int)$cart['id'])
                ->where('product_id', $productId)
                ->delete();
        } else {
            Query::table('sales_guest_cart_items')->upsertValues([
                'cart_id' => (int)$cart['id'],
                'product_id' => $productId,
                'qty' => $qty,
            ], ['qty']);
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
        $rows = Query::table('sales_guest_cart_items')
            ->select(['product_id', 'qty'])
            ->where('cart_id', (int)$cart['id'])
            ->orderBy('product_id')
            ->get();
        $map = [];
        foreach ($rows as $row) {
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
    public static function markConverted(string $token, int $orderId, bool $clearCookie = true): void
    {
        $cart = self::query()
            ->select(['id', 'converted_order_id'])
            ->where('token', $token)
            ->lockForUpdate()
            ->first();
        if ($cart === null) {
            return;
        }
        if ($cart['converted_order_id'] !== null) {
            throw new \RuntimeException('Корзина уже оформлена.');
        }
        self::updateRow((int)$cart['id'], [
            'converted_order_id' => $orderId,
            'updated_at' => self::now(),
        ]);
        Query::table('sales_guest_cart_items')->where('cart_id', (int)$cart['id'])->delete();
        if ($clearCookie) {
            self::clearCookie();
        }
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
            self::deleteRow((int)$cart['id']);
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
            Query::table('sales_guest_cart_items')->where('cart_id', (int)$cart['id'])->delete();
            self::touch((int)$cart['id']);
        }
    }

    /**
     * Брошенные корзины: не оформлены и давно не менялись. $state: 'abandoned'|'converted'|''.
     * С позициями и товарами (названия из каталога) для списка в админке.
     */
    public static function listAbandoned(string $state, int $limit = 200): array
    {
        $query = Query::table('sales_guest_carts', 'c')
            ->leftJoin('sales_orders', 'o', 'o.id', 'c.converted_order_id')
            ->leftJoin('customers_accounts', 'a', 'a.email', 'c.email')
            ->select([
                'c.id', 'c.token', 'c.email', 'c.created_at', 'c.updated_at', 'c.converted_order_id',
                'order_number' => 'o.number',
                'customer_id' => 'a.id',
                'customer_name' => 'a.name',
            ]);
        if ($state === 'converted') {
            $query->whereNotNull('c.converted_order_id');
        } elseif ($state === 'abandoned') {
            $query->whereNull('c.converted_order_id')
                ->whereOlderThan('c.updated_at', self::ABANDONED_HOURS, 'HOUR');
        }
        $carts = $query
            ->orderBy('c.updated_at', 'DESC')
            ->limit(max(1, $limit))
            ->get();
        if ($carts === []) {
            return [];
        }

        $ids = array_map(static fn(array $c): int => (int)$c['id'], $carts);
        $rows = Query::table('sales_guest_cart_items', 'i')
            ->join('catalog_products', 'p', 'p.id', 'i.product_id')
            ->select(['i.cart_id', 'i.qty', 'p.name', 'p.price', 'p.is_active'])
            ->whereIn('i.cart_id', $ids)
            ->get();
        $itemsByCart = [];
        foreach ($rows as $row) {
            $itemsByCart[(int)$row['cart_id']][] = $row;
        }
        foreach ($carts as &$cart) {
            $cart['items'] = $itemsByCart[(int)$cart['id']] ?? [];
        }
        unset($cart);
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
        self::updateRow($cartId, ['updated_at' => self::now()]);
    }
}
