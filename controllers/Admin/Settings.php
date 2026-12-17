<?php

namespace Controllers\Admin;

use Auth;
use Csrf;
use View;

class Settings
{
    private const KEYS = [
        'site_name' => 'Название сайта',
        'site_email' => 'Email продавца',
        'phone' => 'Телефон',
        'address' => 'Адрес',
        'delivery_price' => 'Стоимость доставки, ₽',
        'delivery_method' => 'Способ доставки',
        'accent_color' => 'Акцентный цвет',
    ];

    public function index(array $params = []): void
    {
        Auth::requireAdmin();
        View::render('settings/index', [
            'labels' => self::KEYS,
            'values' => \Settings::all(),
            'saved' => !empty($_GET['saved']),
        ], 'admin/views');
    }

    public function save(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $stmt = \Database::conn()->prepare(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
        );
        foreach (array_keys(self::KEYS) as $key) {
            if (isset($_POST[$key])) {
                $stmt->execute([$key, trim((string)$_POST[$key])]);
            }
        }

        \Settings::flush();
        header('Location: /admin/settings?saved=1');
        exit;
    }
}