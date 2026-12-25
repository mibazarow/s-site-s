<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Main\Text\Slug;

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
        return self::query()->select(['id', 'name'])->orderBy('name')->get();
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
        $rows = Query::table('crm_tag_link')
            ->select(['customer_id', 'tag_id'])
            ->whereIn('customer_id', array_map('intval', $customerIds))
            ->get();
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['customer_id']][] = (int)$row['tag_id'];
        }
        return $map;
    }

    /**
     * Теги клиента: [tag_id => name].
     */
    public static function forCustomer(int $customerId): array
    {
        return Query::table('crm_tags', 't')
            ->join('crm_tag_link', 'l', 'l.tag_id', 't.id')
            ->select(['t.id', 't.name'])
            ->where('l.customer_id', $customerId)
            ->orderBy('t.name')
            ->get();
    }

    /**
     * Замена тегов клиента строкой «имя1, имя2»: новые имена создаются в справочнике
     * (slug — транслит; при совпадении slug тег переиспользуется), лишние отвязываются.
     */
    public static function setForCustomer(int $customerId, string $namesLine): void
    {
        $wanted = [];
        foreach (explode(',', $namesLine) as $name) {
            $name = trim($name);
            if ($name !== '' && mb_strlen($name) <= 100) {
                $wanted[$name] = true;
            }
        }
        self::transaction(static function () use ($customerId, $wanted): void {
            $ids = [];
            foreach (array_keys($wanted) as $name) {
                $ids[] = self::ensure((string)$name);
            }
            Query::table('crm_tag_link')->where('customer_id', $customerId)->delete();
            foreach ($ids as $tagId) {
                Query::table('crm_tag_link')->insertIgnore([
                    'customer_id' => $customerId,
                    'tag_id' => $tagId,
                ]);
            }
        });
    }

    private static function ensure(string $name): int
    {
        $slug = Slug::make($name) ?: 'teg';
        $id = self::query()->where('slug', $slug)->value('id');
        if ($id !== null) {
            return (int)$id;
        }
        return self::insertRow(['name' => $name, 'slug' => $slug]);
    }
}
