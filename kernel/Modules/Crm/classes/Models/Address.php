<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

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
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM crm_addresses WHERE customer_id = ? ORDER BY is_default DESC, id ASC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Сохранение адреса (id = 0 — новый). Новый «по умолчанию» снимает признак у остальных.
     */
    public static function save(int $id, int $customerId, array $data): void
    {
        $pdo = Database::getConnection();
        if ((int)$data['is_default'] === 1) {
            $pdo->prepare('UPDATE crm_addresses SET is_default = 0 WHERE customer_id = ? AND id != ?')
                ->execute([$customerId, $id]);
        }
        if ($id > 0) {
            self::updateRow($id, $data + ['customer_id' => $customerId]);
        } else {
            self::insertRow($data + ['customer_id' => $customerId]);
        }
    }
}
