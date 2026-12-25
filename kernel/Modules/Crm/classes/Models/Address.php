<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Адресная книга клиента (crm.md п.3.1): несколько адресов доставки, один «по умолчанию».
 */
class Address extends Model
{
    protected static string $table = 'crm_addresses';

    /**
     * Адреса клиента: сначала «по умолчанию», потом по дате добавления.
     */
    public static function forCustomer(int $customerId): array
    {
        return self::query()
            ->where('customer_id', $customerId)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'ASC')
            ->get();
    }

    /**
     * Сохранение адреса (id = 0 — новый). Новый «по умолчанию» снимает признак у остальных.
     * Чужой адрес по подменённому id не меняется; false — адрес не принадлежит клиенту.
     */
    public static function save(int $id, int $customerId, array $data): bool
    {
        if ($id > 0) {
            $existing = self::findById($id);
            if ($existing === null || (int)$existing['customer_id'] !== $customerId) {
                return false;
            }
        }
        return self::transaction(static function () use ($id, $customerId, $data): bool {
            if ((int)$data['is_default'] === 1) {
                self::query()
                    ->where('customer_id', $customerId)
                    ->where('id', '<>', $id)
                    ->update(['is_default' => 0]);
            }
            if ($id > 0) {
                self::updateRow($id, $data);
            } else {
                self::insertRow($data + ['customer_id' => $customerId]);
            }
            return true;
        });
    }
}
