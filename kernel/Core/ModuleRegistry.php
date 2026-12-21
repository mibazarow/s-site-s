<?php
declare(strict_types=1);

namespace Kernel\Core;

/**
 * Реестр модулей (SPEC п.6.3): сканирует каталоги модулей и их манифесты module.php.
 * Новый модуль = новая папка с манифестом; регистрация нигде вручную не нужна.
 * Манифест: name, title, version, description, requires, routes, admin_menu, install.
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
     * Активные модули в порядке зависимостей (requires) — для накатки install.sql.
     *
     * @return array<string, array>
     */
    public static function getOrderedManifests(): array
    {
        $all  = self::getActiveManifests();
        $out  = [];
        $seen = [];
        $visit = static function (string $name) use (&$visit, &$out, &$seen, $all): void {
            if (isset($seen[$name]) || !isset($all[$name])) {
                return;
            }
            $seen[$name] = true;
            foreach ((array)($all[$name]['requires'] ?? []) as $dep) {
                $visit((string)$dep);
            }
            $out[$name] = $all[$name];
        };
        foreach (array_keys($all) as $name) {
            $visit($name);
        }
        return $out;
    }

    /**
     * Пункты админ-меню всех активных модулей, отсортированные по sort.
     * Каждый пункт: title, url, icon (svg path), sort.
     *
     * @return array<int, array>
     */
    public static function getAdminMenu(): array
    {
        $items = [];
        foreach (self::getActiveManifests() as $m) {
            foreach ((array)($m['admin_menu'] ?? []) as $item) {
                $items[] = $item;
            }
        }
        usort($items, static fn(array $a, array $b): int => (int)($a['sort'] ?? 0) <=> (int)($b['sort'] ?? 0));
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