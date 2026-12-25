<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;

/**
 * Заметки менеджера о клиенте (crm.md п.3.2): лента взаимодействий в карточке.
 */
class Note extends Model
{
    protected static string $table = 'crm_notes';

    /**
     * Заметки клиента со свежими сверху; если задан $limit — только последние.
     * С автором (логин админа из main_users).
     */
    public static function forCustomer(int $customerId, int $limit = 0): array
    {
        $sql = 'SELECT n.id, n.text, n.created_at, u.login AS author
                FROM crm_notes n
                LEFT JOIN main_users u ON u.id = n.author_id
                WHERE n.customer_id = ?
                ORDER BY n.id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    }

    public static function add(int $customerId, int $authorId, string $text): void
    {
        self::insertRow([
            'customer_id' => $customerId,
            'author_id' => $authorId,
            'text' => $text,
        ]);
    }
}
