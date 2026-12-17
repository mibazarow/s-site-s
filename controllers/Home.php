<?php

namespace Controllers;

use View;

class Home
{
    public function index(array $params = []): void
    {
        $sections = \Database::conn()
            ->query('SELECT * FROM home_sections WHERE is_active = 1 ORDER BY sort')
            ->fetchAll();

        foreach ($sections as &$section) {
            $settings = json_decode((string)($section['settings_json'] ?? '{}'), true) ?: [];
            if ($section['type'] === 'products') {
                $section['title'] = $settings['title'] ?? '';
                $section['products'] = \Product::latest((int)($settings['limit'] ?? 4));
            }
            if ($section['type'] === 'text') {
                $section['html'] = $settings['html'] ?? '';
            }
        }

        View::render('home', [
            'menu' => \Category::menu(),
            'sections' => $sections,
            'cart_count' => \Cart::count(),
            'meta_title' => \Settings::get('site_name', 'Ёлочный дворик'),
        ]);
    }
}