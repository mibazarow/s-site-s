<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\Mailer;
use Kernel\Core\Settings as SettingsStore;
use Kernel\Core\View;

/**
 * Админка Main: настройки сайта (контакты, доставка, акцент, SMTP, логотип/favicon).
 * Хранение — main_settings; чтение — Kernel\Core\Settings (кеш в storage/cache).
 */
class Settings
{
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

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

    public function showSettings(array $params = []): void
    {
        Auth::requireAdmin();
        View::renderWithLayout('settings/index', [
            'labels' => self::KEYS,
            'values' => SettingsStore::getAll(),
            'saved' => !empty($_GET['saved']),
            'test' => $_GET['test'] ?? '',
            'testMsg' => $_GET['msg'] ?? '',
        ], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
    }

    public function saveSettings(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $stmt = Database::getConnection()->prepare(
            'INSERT INTO main_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
        );
        foreach (array_keys(self::KEYS) as $key) {
            if (isset($_POST[$key])) {
                $stmt->execute([$key, trim((string)$_POST[$key])]);
            }
        }

        // Логотип и favicon (SPEC п.5): загрузка файла + сохранение пути
        $this->saveUpload('logo', 'logo_path', $stmt);
        $this->saveUpload('favicon', 'favicon_path', $stmt);

        SettingsStore::flush();
        // кеш: настройки видны во всех публичных страницах (шапка, подвал, мета)
        \Kernel\Core\Cache::invalidate('settings');
        header('Location: /admin/settings?saved=1');
        exit;
    }

    /**
     * Загружает изображение (логотип/favicon): проверка MIME и лимита 5 МБ, своё имя, путь в настройки.
     * SVG не принимается (риск XSS при отдаче из того же домена).
     */
    private function saveUpload(string $field, string $settingKey, \PDOStatement $stmt): void
    {
        if (empty($_FILES[$field]['name']) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return;
        }
        if ((int)$_FILES[$field]['size'] > self::MAX_UPLOAD_BYTES) {
            return;
        }
        $mime = (string)mime_content_type((string)$_FILES[$field]['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
            'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico',
        ];
        if (!isset($allowed[$mime])) {
            return;
        }
        $dir = APP_ROOT . '/storage/uploads/settings';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $field . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
        if (move_uploaded_file((string)$_FILES[$field]['tmp_name'], $dir . '/' . $name)) {
            $stmt->execute([$settingKey, '/uploads/settings/' . $name]);
        }
    }

    public function sendTestEmail(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $to = SettingsStore::get('site_email', '');
        if ($to === '') {
            header('Location: /admin/settings?test=error&msg=' . urlencode('Сначала укажите email продавца (site_email) и сохраните'));
            exit;
        }

        $ok = Mailer::send($to, 'Тестовое письмо — ' . SettingsStore::get('site_name', ''), '<p>Если вы получили это письмо, почта настроена верно.</p>');
        if ($ok) {
            header('Location: /admin/settings?test=ok');
        } else {
            header('Location: /admin/settings?test=error&msg=' . urlencode(Mailer::getLastError()));
        }
        exit;
    }
}