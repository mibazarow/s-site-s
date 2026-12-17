<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Auth;

class Seo
{
    /**
     * Форс-регенерация sitemap из админки; сохраняет site_url для cron.
     */
    public function regenerate(array $params = []): void
    {
        Auth::requireAdmin();

        if (!empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $scheme . '://' . $_SERVER['HTTP_HOST'];
            \Database::conn()->prepare(
                'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
            )->execute(['site_url', $url]);
            \Settings::flush();
        }

        \Seo::generateSitemap();
        header('Location: /admin?sitemap=1');
        exit;
    }
}