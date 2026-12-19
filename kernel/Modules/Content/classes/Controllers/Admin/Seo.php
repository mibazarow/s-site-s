<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Database;
use Kernel\Core\Settings;
use Kernel\Modules\Content\Services\Seo as SeoService;

/**
 * Админка Content: форс-регенерация sitemap из админки; сохраняет site_url для cron.
 */
class Seo
{
    public function regenerateSitemap(array $params = []): void
    {
        Auth::requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit;
        }

        if (!empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $scheme . '://' . $_SERVER['HTTP_HOST'];
            Database::getConnection()->prepare(
                'INSERT INTO main_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
            )->execute(['site_url', $url]);
            Settings::flush();
        }

        SeoService::generateSitemap();
        header('Location: /admin?sitemap=1');
        exit;
    }
}