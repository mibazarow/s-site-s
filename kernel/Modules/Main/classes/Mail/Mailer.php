<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Mail;

use Kernel\Modules\Main\Security\Secret;
use Kernel\Modules\Main\Settings\Settings;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

/**
 * Почтовый транспорт CMS: PHPMailer (vendored) + fallback на mail().
 * Настройки — в main_settings (SPEC п.4.9). Составление писем — в сервисах модулей.
 * По умолчанию почта выключена (mail_enabled = 0), включается в Настройки → SMTP.
 */
class Mailer
{
    private static string $lastError = '';

    public static function isEnabled(): bool
    {
        try {
            return Settings::getSetting('mail_enabled', '0') === '1';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Отправить письмо. true — успех; иначе false и Mailer::getLastError().
     */
    public static function sendMail(string $to, string $subject, string $html): bool
    {
        self::$lastError = '';
        if (!self::isEnabled()) {
            self::$lastError = 'Почта отключена в настройках (Настройки → SMTP → Включить отправку писем)';
            return false;
        }
        $mail = new PHPMailer(true);
        try {
            $mail->Timeout = 10;
            $host = Settings::getSetting('smtp_host', '');
            if ($host !== '') {
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->Port = (int)Settings::getSetting('smtp_port', '587');
                $mail->SMTPAuth = Settings::getSetting('smtp_user', '') !== '';
                if ($mail->SMTPAuth) {
                    $mail->Username = Settings::getSetting('smtp_user', '');
                    $mail->Password = Secret::decrypt(Settings::getSetting('smtp_pass', ''));
                }
                $enc = strtolower(trim(Settings::getSetting('smtp_encryption', 'tls')));
                if (!in_array($enc, ['', 'tls', 'ssl'], true)) {
                    $enc = 'tls';
                }
                $mail->SMTPSecure = $enc;
                $mail->SMTPAutoTLS = $enc !== '';
            } else {
                $mail->isMail();
            }

            $fromEmail = Settings::getSetting('smtp_from_email', '') ?: Settings::getSetting('site_email', '');
            if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Не указан корректный email отправителя (smtp_from_email или site_email)');
            }
            $mail->setFrom($fromEmail, Settings::getSetting('site_name', 'Интернет-магазин'));
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->send();
            return true;
        } catch (Exception $e) {
            self::$lastError = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
            error_log('[Mailer] ' . self::$lastError);
            return false;
        }
    }

    public static function getLastError(): string
    {
        return self::$lastError;
    }

    /**
     * Загрузить HTML-шаблон письма и подставить {плейсхолдеры} (SPEC п.4.9).
     *
     * @param array<string, string> $vars
     */
    public static function render(string $templateFile, array $vars): string
    {
        $html = is_file($templateFile) ? (string)file_get_contents($templateFile) : '';
        if (trim($html) === '') {
            throw new RuntimeException('Шаблон письма не найден или пуст: ' . pathinfo($templateFile, PATHINFO_FILENAME));
        }
        return strtr($html, $vars);
    }

    /**
     * Обернуть содержимое письма в общий HTML-layout CMS.
     */
    public static function renderLayout(string $title, string $content): string
    {
        return self::render(APP_ROOT . '/kernel/Modules/Main/resources/mail-templates/mail-layout.html', [
            '{title}' => $title,
            '{content}' => $content,
            '{sitename}' => e(Settings::getSetting('site_name', '')),
        ]);
    }
}
