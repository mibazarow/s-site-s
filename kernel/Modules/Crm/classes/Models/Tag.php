<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

/**
 * Ручные теги клиентов (crm.md п.3.3): справочник + привязка, по образцу тегов статей.
 * Теги создаются на лету при сохранении строки «через запятую» в карточке клиента.
 */
class Tag extends Model
{
    protected static string $table = 'crm_tags';

    /**
     * Весь справочник тегов для фильтра списка клиентов.
     */
    public static function all(): array
    {
        return Database::getConnection()->query('SELECT id, name FROM crm_tags ORDER BY name')->fetchAll() ?: [];
    }

    /**
     * Теги клиентов одним запросом: [customer_id => [tag_id, ...]].
     *
     * @param int[] $customerIds
     */
    public static function mapForCustomers(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($customerIds), '?'));
        $stmt = Database::getConnection()->prepare(
            "SELECT customer_id, tag_id FROM crm_tag_link WHERE customer_id IN ($ph)"
        );
        $stmt->execute(array_map('intval', $customerIds));
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int)$row['customer_id']][] = (int)$row['tag_id'];
        }
        return $map;
    }

    /**
     * Теги клиента: [tag_id => name].
     */
    public static function forCustomer(int $customerId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.id, t.name FROM crm_tags t
             JOIN crm_tag_link l ON l.tag_id = t.id
             WHERE l.customer_id = ? ORDER BY t.name'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Замена тегов клиента строкой «имя1, имя2»: новые имена создаются в справочнике
     * (slug — транслит, при коллизии — с числовым суффиксом), лишние отвязываются.
     */
    public static function setForCustomer(int $customerId, string $namesLine): void
    {
        $pdo = Database::getConnection();
        $wanted = [];
        foreach (explode(',', $namesLine) as $name) {
            $name = trim($name);
            if ($name !== '' && mb_strlen($name) <= 100) {
                $wanted[$name] = true;
            }
        }
        $pdo->beginTransaction();
        try {
            $ids = [];
            foreach (array_keys($wanted) as $name) {
                $ids[] = self::ensure($pdo, $name);
            }
            $pdo->prepare('DELETE FROM crm_tag_link WHERE customer_id = ?')->execute([$customerId]);
            $stmt = $pdo->prepare('INSERT IGNORE INTO crm_tag_link (customer_id, tag_id) VALUES (?, ?)');
            foreach ($ids as $tagId) {
                $stmt->execute([$customerId, $tagId]);
            }
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    private static function ensure(\PDO $pdo, string $name): int
    {
        $slug = translit($name);
        $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?: 'teg';
        $slug = trim($slug, '-') ?: 'teg';

        $stmt = $pdo->prepare('SELECT id FROM crm_tags WHERE slug = ?');
        $stmt->execute([$slug]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }
        // коллизия slug (разные написания) — добавляем числовой суффикс
        $base = $slug;
        $n = 2;
        while (true) {
            $stmt->execute([$slug]);
            if ($stmt->fetchColumn() === false) {
                break;
            }
            $slug = $base . '-' . $n++;
        }
        $pdo->prepare('INSERT INTO crm_tags (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
        return (int)$pdo->lastInsertId();
    }
}
