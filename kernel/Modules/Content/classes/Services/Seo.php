<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Services;

use RuntimeException;

use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Catalog\Models\Category;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Content\Models\Article;
use Kernel\Modules\Content\Models\ArticleCategory;
use Kernel\Modules\Content\Models\ArticleTag;
use Kernel\Modules\Content\Models\Page;

/**
 * SEO (модуль Content): базовый URL и генерация sitemap.xml (SPEC п.4.10).
 * URL'ы собирает из публичных API Catalog (категории, товары) и своих страниц.
 * Базовый URL — из настройки site_url; для cron без веба она обязательна.
 */
class Seo
{
    public static function getBaseUrl(): string
    {
        $url = Settings::getSetting('site_url', '');
        if ($url === '') {
            $host = self::hostFromRequest();
            if ($host !== '') {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $url = $scheme . '://' . $host;
            }
        }
        return rtrim($url, '/');
    }

    /**
     * Безопасный Host из запроса (без переводов строк и посторонних символов).
     */
    public static function hostFromRequest(): string
    {
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        return preg_match('/^[A-Za-z0-9.\-]+(?::\d{1,5})?$/', $host) === 1 ? strtolower($host) : '';
    }

    /**
     * Собирает sitemap.xml из главной, категорий, товаров и страниц.
     * Возвращает путь к записанному файлу.
     */
    public static function generateSitemap(): string
    {
        $base = self::getBaseUrl();

        $urls = ['/' => true];
        foreach (Category::getActiveSlugs() as $slug) {
            $urls['/kategoriya/' . $slug] = true;
        }
        foreach (Product::getActiveSlugs() as $slug) {
            $urls['/tovar/' . $slug] = true;
        }
        foreach (Page::getVisibleSlugs() as $slug) {
            $urls['/stranica/' . $slug] = true;
        }
        $urls['/stati'] = true;
        foreach (Article::getPublishedSlugs() as $slug) {
            $urls['/stati/' . $slug] = true;
        }
        foreach (ArticleCategory::getActiveSlugs() as $slug) {
            $urls['/stati/kategoriya/' . $slug] = true;
        }
        foreach (ArticleTag::getSlugs() as $slug) {
            $urls['/stati/tag/' . $slug] = true;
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