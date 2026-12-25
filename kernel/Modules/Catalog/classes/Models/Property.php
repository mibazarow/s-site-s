<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Models;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;

/**
 * Справочник свойств товаров (модуль Catalog): типизированные ключи
 * (строка/число/список множественный) и варианты значений для checkbox.
 * Значения свойств хранятся в catalog_product_properties; у checkbox-свойства
 * у товара может быть несколько значений — несколько строк с одним ключом.
 */
class Property extends Model
{
    protected static string $table = 'catalog_properties_dict';

    public const TYPES = ['string', 'number', 'checkbox'];

    /**
     * Справочник для админ-селекта: prop_key => ['type' => ..., 'options' => [...]].
     */
    public static function listAll(): array
    {
        $map = [];
        foreach (Database::getConnection()->query('SELECT prop_key, prop_type, options_json FROM catalog_properties_dict ORDER BY prop_key')->fetchAll() as $row) {
            $map[(string)$row['prop_key']] = self::decodeRow($row);
        }
        return $map;
    }

    /**
     * Получить или создать свойство справочника (создание прямо из карточки товара).
     * Если ключ уже есть — вернуть существующее (идемпотентно).
     */
    public static function ensure(string $key, string $type = 'string', array $options = []): array
    {
        $key = trim($key);
        $existing = self::findFirst(['prop_key' => $key]);
        if ($existing) {
            return self::decodeRow($existing);
        }

        $type = in_array($type, self::TYPES, true) ? $type : 'string';
        $options = $type === 'checkbox'
            ? array_values(array_unique(array_filter(array_map('trim', $options), static fn ($v): bool => $v !== '')))
            : [];
        self::insertRow([
            'prop_key' => $key,
            'prop_type' => $type,
            'options_json' => $options === [] ? null : json_encode($options, JSON_UNESCAPED_UNICODE),
        ]);
        return ['type' => $type, 'options' => $options];
    }

    /**
     * Валидация значения свойства по типу (чистая функция — покрыта юнит-тестами).
     */
    public static function validateValue(string $type, string $value, array $options): bool
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > 255) {
            return false;
        }
        return match ($type) {
            'number' => is_numeric($value),
            'checkbox' => in_array($value, $options, true),
            default => true,
        };
    }

    private static function decodeRow(array $row): array
    {
        return [
            'type' => (string)$row['prop_type'],
            'options' => json_decode((string)($row['options_json'] ?? ''), true) ?: [],
        ];
    }
}
