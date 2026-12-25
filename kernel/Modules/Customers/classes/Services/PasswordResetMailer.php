<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Services;

use Kernel\Modules\Main\Mail\Mailer;
use Kernel\Modules\Main\Settings\Settings;

/**
 * Письмо со ссылкой на смену пароля (SPEC п.4.7). Составление — в Customers, отправка — Mailer.
 */
class PasswordResetMailer
{
    public static function send(string $to, string $name, string $link): bool
    {
        $hello = $name !== '' ? '<p>Здравствуйте, ' . htmlspecialchars($name) . '!</p>' : '';
        $content = Mailer::render(
            __DIR__ . '/../../resources/mail-templates/password-reset.html',
            [
                '{name}' => $hello,
                '{link}' => htmlspecialchars($link),
            ]
        );
        return Mailer::sendMail(
            $to,
            'Восстановление пароля — ' . Settings::getSetting('site_name', ''),
            Mailer::renderLayout('Смена пароля', $content)
        );
    }
}
