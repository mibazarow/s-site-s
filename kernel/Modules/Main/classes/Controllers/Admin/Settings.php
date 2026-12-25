<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Mail\Mailer;
use Kernel\Modules\Main\Security\Secret;
use Kernel\Modules\Main\Settings\Settings as SettingsStore;
use Kernel\Modules\Main\Storage\Upload;
use Kernel\Modules\Main\View\View;

/**
 * Админка Main: отдельные настройки сайта, SMTP и CRM.
 * Хранение — main_settings; чтение — Kernel\Modules\Main\Settings\Settings (кеш в storage/cache).
 */
class Settings
{
    /**
     * Поля каждого экрана настроек. Ключи совпадают с main_settings.
     */
    private static function keysFor(string $section): array
    {
        return match ($section) {
            'smtp' => [
                'mail_enabled' => 'Отправка писем',
                'smtp_host' => 'SMTP-хост (пусто — fallback на mail())',
                'smtp_port' => 'SMTP-порт',
                'smtp_user' => 'SMTP-логин',
                'smtp_pass' => 'SMTP-пароль',
                'smtp_encryption' => 'Шифрование (tls / ssl / пусто)',
                'smtp_from_email' => 'Email отправителя (пусто — site_email)',
            ],
            'crm' => [
                'crm_new_days' => 'Окно «новизны» и «уснул», дней',
                'crm_vip_sum' => 'Порог VIP, ₽',
            ],
            default => [
                'site_name' => 'Название сайта',
                'site_email' => 'Email продавца',
                'phone' => 'Телефон',
                'address' => 'Адрес',
                'delivery_price' => 'Стоимость доставки, ₽',
                'delivery_method' => 'Способ доставки',
                'accent_color' => 'Акцентный цвет',
            ],
        };
    }

    public function showSettings(array $params = []): void
    {
        $this->showSection('site');
    }

    public function showSmtpSettings(array $params = []): void
    {
        $this->showSection('smtp');
    }

    public function showCrmSettings(array $params = []): void
    {
        $this->showSection('crm');
    }

    private function showSection(string $section): void
    {
        View::renderWithLayout('settings/index', [
            'section' => $section,
            'labels' => self::keysFor($section),
            'values' => SettingsStore::getAll(),
            'saved' => !empty($_GET['saved']),
            'test' => $_GET['test'] ?? '',
            'testMsg' => $_GET['msg'] ?? '',
        ], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
    }

    public function saveSettings(array $params = []): void
    {
        $section = (string)($_POST['section'] ?? 'site');
        if (!in_array($section, ['site', 'smtp', 'crm'], true)) {
            $section = 'site';
        }

        // Сохраняем все пришедшие известные поля: старая форма без section тоже работает.
        $pairs = [];
        $allKeys = array_merge(self::keysFor('site'), self::keysFor('smtp'), self::keysFor('crm'));
        foreach (array_keys($allKeys) as $key) {
            if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
                continue;
            }
            $value = trim($_POST[$key]);
            if ($key === 'smtp_pass') {
                if ($value === '') {
                    continue; // пустое поле означает «не менять сохранённый пароль»
                }
                $value = Secret::encrypt($value);
            }
            if ($key === 'mail_enabled') {
                $value = $value === '1' ? '1' : '0';
            }
            $pairs[$key] = $value;
        }
        SettingsStore::saveAll($pairs);

        if ($section === 'site') {
            // Логотип и favicon (SPEC п.5): загрузка файла + сохранение пути
            $this->saveUpload('logo', 'logo_path');
            $this->saveUpload('favicon', 'favicon_path');
        }

        SettingsStore::clearCache();
        // кеш: настройки видны во всех публичных страницах (шапка, подвал, мета)
        Cache::invalidateTags('settings');
        $locations = [
            'site' => '/admin/settings',
            'smtp' => '/admin/settings/smtp',
            'crm' => '/admin/settings/crm',
        ];
        header('Location: ' . $locations[$section] . '?saved=1');
        exit;
    }

    /**
     * Загружает изображение (логотип/favicon): проверка MIME и лимит 5 МБ, своё имя, путь в настройки.
     * SVG не принимается (риск XSS при отдаче из того же домена).
     */
    private function saveUpload(string $field, string $settingKey): void
    {
        if (empty($_FILES[$field]['name'])) {
            return;
        }
        $allowed = Upload::IMAGE_MIMES + ['image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
        $saved = Upload::accept($_FILES[$field], $allowed, Upload::IMAGE_MAX_BYTES, 'settings', $field . '-');
        if ($saved !== null) {
            SettingsStore::saveValue($settingKey, $saved['path']);
        }
    }

    public function sendTestEmail(array $params = []): void
    {
        $to = SettingsStore::getSetting('site_email', '');
        if ($to === '') {
            header('Location: /admin/settings/smtp?test=error&msg=' . urlencode('Сначала укажите email продавца и сохраните его в основных настройках'));
            exit;
        }

        $ok = Mailer::sendMail($to, 'Тестовое письмо — ' . SettingsStore::getSetting('site_name', ''), '<p>Если вы получили это письмо, почта настроена верно.</p>');
        if ($ok) {
            header('Location: /admin/settings/smtp?test=ok');
        } else {
            header('Location: /admin/settings/smtp?test=error&msg=' . urlencode(Mailer::getLastError()));
        }
        exit;
    }
}
