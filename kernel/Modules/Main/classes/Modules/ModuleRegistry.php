<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Modules;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Settings\Settings;

/**
 * Реестр модулей (SPEC п.6.3): сканирует каталоги модулей и их манифесты module.php.
 * Новый модуль = новая папка с манифестом; регистрация нигде вручную не нужна.
 * Манифест: name, title, version, description, requires, routes, admin_menu, admin_menu_groups, install.
 */
class ModuleRegistry
{
    /** @var array<string, array>|null */
    private static ?array $manifests = null;

    /**
     * Все найденные манифесты, ключ — имя модуля (PascalCase, как каталог).
     */
    public static function getManifests(): array
    {
        if (self::$manifests !== null) {
            return self::$manifests;
        }
        self::$manifests = [];
        foreach (glob(APP_ROOT . '/kernel/Modules/*/module.php') as $file) {
            $name = basename(dirname($file));
            $data = require $file;
            if (is_array($data)) {
                self::$manifests[$name] = $data;
            }
        }
        return self::$manifests;
    }

    public static function getManifest(string $name): ?array
    {
        return self::getManifests()[$name] ?? null;
    }

    /**
     * Модуль активен? Main (ядро управления) всегда активен; прочие — по настройке
     * module_<Name>_enabled в main_settings (по умолчанию включён).
     */
    public static function isEnabled(string $name): bool
    {
        if ($name === 'Main') {
            return true;
        }
        try {
            return Settings::getSetting('module_' . $name . '_enabled', '1') !== '0';
        } catch (\Throwable) {
            return true; // БД ещё нет (установка) — считаем активным
        }
    }

    /**
     * Активные модули, ключ — имя.
     *
     * @return array<string, array>
     */
    public static function getActiveManifests(): array
    {
        return array_filter(
            self::getManifests(),
            static fn(string $name): bool => self::isEnabled($name),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Пункты админ-меню всех активных модулей, отсортированные по sort.
     * Элемент с group попадает в соответствующую группу admin_menu_groups;
     * у группы появляется children. Обычные пункты остаются сверху.
     *
     * @return array<int, array>
     */
    public static function getAdminMenu(): array
    {
        $groups = [];
        $items = [];
        $manifests = self::getActiveManifests();
        foreach ($manifests as $m) {
            foreach ((array)($m['admin_menu_groups'] ?? []) as $key => $group) {
                $groups[(string)$key] = $group;
                $groups[(string)$key]['children'] = [];
            }
        }
        foreach ($manifests as $m) {
            foreach ((array)($m['admin_menu'] ?? []) as $item) {
                $groupKey = (string)($item['group'] ?? '');
                if ($groupKey !== '' && isset($groups[$groupKey])) {
                    $groups[$groupKey]['children'][] = $item;
                } else {
                    $items[] = $item;
                }
            }
        }
        $sort = static fn(array $a, array $b): int => (int)($a['sort'] ?? 0) <=> (int)($b['sort'] ?? 0);
        foreach ($groups as &$group) {
            usort($group['children'], $sort);
            if ($group['children'] !== []) {
                $items[] = $group;
            }
        }
        unset($group);
        usort($items, $sort);
        return $items;
    }

    /**
     * Накатить install.sql модуля (создать его таблицы). True — файл накатан.
     */
    public static function installSql(string $name): bool
    {
        $manifest = self::getManifest($name);
        if ($manifest === null || empty($manifest['install']) || !is_file((string)$manifest['install'])) {
            return false;
        }
        Database::getConnection()->exec((string)file_get_contents((string)$manifest['install']));
        return true;
    }
}