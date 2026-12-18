<?php
declare(strict_types=1);

namespace Kernel\Controllers;

use Kernel\Core\View;

class Home
{
    public function index(array $params = []): void
    {
        $sections = \Kernel\Core\Database::conn()
            ->query('SELECT * FROM home_sections WHERE is_active = 1 ORDER BY sort')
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
                    ? \Kernel\Models\Product::byTag((string)$settings['tag'], (int)($settings['limit'] ?? 4))
                    : \Kernel\Models\Product::latest((int)($settings['limit'] ?? 4));
            }
            if ($section['type'] === 'text') {
                $section['html'] = $settings['html'] ?? '';
            }
        }

        View::render('home', [
            'menu' => \Kernel\Models\Category::menu(),
            'sections' => $sections,
            'banner' => $banner,
            'cart_count' => \Kernel\Core\Cart::count(),
            'meta_title' => \Kernel\Core\Settings::get('site_name', 'Ёлочный дворик'),
        ]);
    }
}