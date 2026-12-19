<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers;

use Kernel\Core\Settings;
use Kernel\Core\View;
use Kernel\Modules\Catalog\Models\Product;

/**
 * Витрина Catalog: главная страница (баннер + секции товаров из catalog_home_sections).
 */
class Home
{
    public function showHome(array $params = []): void
    {
        $sections = \Kernel\Core\Database::getConnection()
            ->query('SELECT * FROM catalog_home_sections WHERE is_active = 1 ORDER BY sort')
            ->fetchAll();

        $banner = ['title' => 'Наряди ёлку к Новому году!', 'subtitle' => 'Добавь игрушки в корзину — ёлка засияет'];

        foreach ($sections as &$section) {
            $settings = json_decode((string)($section['settings_json'] ?? '{}'), true) ?: [];
            if ($section['type'] === 'banner') {
                $banner = [
                    'title' => $settings['title'] ?? $banner['title'],
                    'subtitle' => $settings['subtitle'] ?? $banner['subtitle'],
                ];
            }
            if ($section['type'] === 'products') {
                $section['title'] = $settings['title'] ?? '';
                $section['products'] = !empty($settings['tag'])
                    ? Product::getByTag((string)$settings['tag'], (int)($settings['limit'] ?? Product::DEFAULT_LIMIT))
                    : Product::getLatest((int)($settings['limit'] ?? Product::DEFAULT_LIMIT));
            }
            if ($section['type'] === 'text') {
                // HTML секции прогоняем через whitelist-фильтр (как контент страниц)
                $section['html'] = \Kernel\Core\Html::filter((string)($settings['html'] ?? ''));
            }
        }

        View::render('home/index', [
            'sections' => $sections,
            'banner' => $banner,
            'meta_title' => Settings::get('site_name', 'Ёлочный дворик'),
        ]);
    }
}