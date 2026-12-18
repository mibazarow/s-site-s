<?php
declare(strict_types=1);

namespace Kernel\Core;

use RuntimeException;

/**
 * SEO: генерация sitemap.xml (SPEC п.4.10).
 * Базовый URL — из настройки site_url; для cron без веба она обязательна.
 */

class Seo
{
    public static function baseUrl(): string
    {
        $url = Settings::get('site_url', '');
        if ($url === '' && isset($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $scheme . '://' . $_SERVER['HTTP_HOST'];
        }
        return rtrim($url, '/');
    }

    /**
     * Собирает sitemap.xml из главной, категорий, товаров и страниц.
     * Возвращает путь к записанному файлу.
     */
    public static function generateSitemap(): string
    {
        $base = self::baseUrl();
        $pdo = Database::conn();

        $urls = ['/' => true];

        foreach ($pdo->query('SELECT slug FROM categories WHERE is_active = 1 ORDER BY sort') as $row) {
            $urls['/kategoriya/' . $row['slug']] = true;
        }
        foreach ($pdo->query('SELECT slug FROM products WHERE is_active = 1 ORDER BY id') as $row) {
            $urls['/tovar/' . $row['slug']] = true;
        }
        foreach ($pdo->query('SELECT slug FROM pages WHERE is_visible = 1 ORDER BY sort') as $row) {
            $urls['/stranica/' . $row['slug']] = true;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_keys($urls) as $path) {
            $xml .= '  <url><loc>' . htmlspecialchars($base . $path, ENT_XML1) . '</loc></url>' . "\n";
        }
        $xml .= '</urlset>' . "\n";

        $file = APP_ROOT . '/public/sitemap.xml';
        if (file_put_contents($file, $xml) === false) {
            throw new RuntimeException('Не удалось записать public/sitemap.xml');
        }
        return $file;
    }
}