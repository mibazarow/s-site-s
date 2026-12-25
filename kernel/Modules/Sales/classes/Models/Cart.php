<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Catalog\Models\Product;

/**
 * Корзина (модуль Sales): гость — БД через GuestCart (crm.md п.3.5,
 * корзина переживает закрытие браузера), авторизованный — sales_cart_items.
 * Данные товаров берёт из публичного API Catalog (Product::getByIds).
 * При входе гостевая корзина мигрирует в аккаунт (SPEC п.4.7).
 */
class Cart extends Model
{
    protected static string $table = 'sales_cart_items';

    public static function getCount(): int
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            return (int)array_sum(self::query()->where('customer_id', $cid)->pluck('qty'));
        }
        $token = GuestCart::tokenFromCookie();
        return $token !== null ? GuestCart::countItems($token) : 0;
    }

    public static function getItems(): array
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            $rows = self::query()->select(['product_id', 'qty'])->where('customer_id', $cid)->get();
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
            self::query()->insertOrIncrement([
                'customer_id' => $cid,
                'product_id' => $productId,
                'qty' => $qty,
            ], 'qty');
            return;
        }
        GuestCart::addItem(self::guestToken(), $productId, $qty);
    }

    /**
     * Очистка корзины. Для гостя с $orderId — корзина считается конвертированной
     * (связь с заказом, crm.md п.3.5); без заказа — просто удаляет позиции.
     */
    public static function clearCart(?int $orderId = null, bool $clearCookie = true, int $expectedCount = 0): void
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            $deleted = self::query()->where('customer_id', $cid)->delete();
            if ($expectedCount > 0 && $deleted < $expectedCount) {
                throw new \RuntimeException('Корзина уже изменена. Обновите страницу.');
            }
            return;
        }
        $token = GuestCart::tokenFromCookie();
        if ($token === null) {
            return;
        }
        if ($orderId !== null) {
            GuestCart::markConverted($token, $orderId, $clearCookie);
        } else {
            GuestCart::clearItems($token);
        }
    }

    public static function updateQuantity(int $productId, int $qty): void
    {
        $cid = Auth::getCustomerId();
        if ($cid) {
            if ($qty <= 0) {
                self::query()->where('customer_id', $cid)->where('product_id', $productId)->delete();
                return;
            }
            self::query()
                ->where('customer_id', $cid)
                ->where('product_id', $productId)
                ->update(['qty' => $qty]);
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
        self::transaction(static function () use ($customerId, $token): void {
            $guest = GuestCart::takeForMigration($token);
            foreach ($guest as $productId => $qty) {
                Query::table('sales_cart_items')->insertOrIncrement([
                    'customer_id' => $customerId,
                    'product_id' => (int)$productId,
                    'qty' => (int)$qty,
                ], 'qty');
            }
        });
        GuestCart::clearCookie();
    }

    /**
     * Токен текущей гостевой корзины; при первом добавлении выдаётся новый (cookie).
     */
    private static function guestToken(): string
    {
        return GuestCart::tokenFromCookie() ?? GuestCart::issueToken();
    }
}
