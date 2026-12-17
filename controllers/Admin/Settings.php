<?php
declare(strict_types=1);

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
        'smtp_host' => 'SMTP-хост (пусто — fallback на mail())',
        'smtp_port' => 'SMTP-порт',
        'smtp_user' => 'SMTP-логин',
        'smtp_pass' => 'SMTP-пароль',
        'smtp_encryption' => 'Шифрование (tls / ssl / пусто)',
        'smtp_from_email' => 'Email отправителя (пусто — site_email)',
    ];

    public function index(array $params = []): void
    {
        Auth::requireAdmin();
        View::render('settings/index', [
            'labels' => self::KEYS,
            'values' => \Settings::all(),
            'saved' => !empty($_GET['saved']),
            'test' => $_GET['test'] ?? '',
            'testMsg' => $_GET['msg'] ?? '',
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

    public function testEmail(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $to = \Settings::get('site_email', '');
        if ($to === '') {
            header('Location: /admin/settings?test=error&msg=' . urlencode('Сначала укажите email продавца (site_email) и сохраните'));
            exit;
        }

        $ok = \Mailer::send($to, 'Тестовое письмо — ' . \Settings::get('site_name', ''), '<p>Если вы получили это письмо, почта настроена верно.</p>');
        if ($ok) {
            header('Location: /admin/settings?test=ok');
        } else {
            header('Location: /admin/settings?test=error&msg=' . urlencode(\Mailer::lastError()));
        }
        exit;
    }
}