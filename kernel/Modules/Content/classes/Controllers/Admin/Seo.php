<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Content\Services\Seo as SeoService;

/**
 * Админка Content: форс-регенерация sitemap из админки; сохраняет site_url для cron.
 */
class Seo
{
    public function regenerateSitemap(array $params = []): void
    {
        if (Settings::getSetting('site_url', '') === '') {
            $host = SeoService::hostFromRequest();
            if ($host !== '') {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                Settings::saveValue('site_url', $scheme . '://' . $host);
                Settings::clearCache();
            }
        }

        SeoService::generateSitemap();
        header('Location: /admin?sitemap=1');
        exit;
    }
}