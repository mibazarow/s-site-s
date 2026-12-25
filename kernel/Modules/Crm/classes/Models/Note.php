<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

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
        $query = Query::table('crm_notes', 'n')
            ->leftJoin('main_users', 'u', 'u.id', 'n.author_id')
            ->select(['n.id', 'n.text', 'n.created_at', 'author' => 'u.login'])
            ->where('n.customer_id', $customerId)
            ->orderBy('n.id', 'DESC');
        if ($limit > 0) {
            $query->limit(max(1, $limit));
        }
        return $query->get();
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
