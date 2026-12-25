<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Modules\ModuleRegistry;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\View\View;

/**
 * Админка Main: реестр модулей — список, версии, вкл/выкл, накатка install.sql.
 * Новый модуль (папка с манифестом) появляется здесь автоматически.
 */
class Modules
{
    public function showModules(array $params = []): void
    {
        $rows = [];
        foreach (ModuleRegistry::getManifests() as $name => $m) {
            $rows[] = [
                'name'        => $name,
                'title'       => $m['title'] ?? $name,
                'version'     => $m['version'] ?? '',
                'description' => $m['description'] ?? '',
                'requires'    => $m['requires'] ?? [],
                'enabled'     => ModuleRegistry::isEnabled($name),
                'has_install' => !empty($m['install']) && is_file((string)$m['install']),
            ];
        }

        View::renderWithLayout('modules/index', ['modules' => $rows], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
    }

    /**
     * Накатить install.sql модуля (создать его таблицы).
     */
    public function installModule(array $params = []): void
    {
        $m = ModuleRegistry::getManifest((string)($_POST['module'] ?? ''));
        if ($m !== null && ModuleRegistry::installSql((string)($_POST['module'] ?? ''))) {
            Settings::clearCache();
            Cache::invalidateTags('menu', 'settings');
        }

        header('Location: /admin/modules');
        exit;
    }

    /**
     * Вкл/выкл модуля (настройка module_<Name>_enabled). Main выключить нельзя.
     */
    public function toggleModule(array $params = []): void
    {
        $name = (string)($_POST['module'] ?? '');
        if ($name === '' || $name === 'Main') {
            header('Location: /admin/modules');
            exit;
        }

        $key = 'module_' . $name . '_enabled';
        $new = Settings::getSetting($key, '1') === '0' ? '1' : '0';
        Settings::saveValue($key, $new);
        Settings::clearCache();
        Cache::invalidateTags('menu', 'settings');

        header('Location: /admin/modules');
        exit;
    }
}