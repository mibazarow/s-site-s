<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;

class Seo
{
    /**
     * Форс-регенерация sitemap из админки; сохраняет site_url для cron.
     */
    public function regenerate(array $params = []): void
    {
        Auth::requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit;
        }

        if (!empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $scheme . '://' . $_SERVER['HTTP_HOST'];
            \Kernel\Core\Database::conn()->prepare(
                'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
            )->execute(['site_url', $url]);
            \Kernel\Core\Settings::flush();
        }

        \Kernel\Core\Seo::generateSitemap();
        header('Location: /admin?sitemap=1');
        exit;
    }
}