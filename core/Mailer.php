<?php
declare(strict_types=1);

/**
 * Почта: PHPMailer (vendored) + fallback на mail(). Настройки — в БД (SPEC п.4.9).
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private static string $lastError = '';

    /**
     * Отправить письмо. true — успех; иначе false и Mailer::lastError().
     */
    public static function send(string $to, string $subject, string $html): bool
    {
        self::$lastError = '';
        $mail = new PHPMailer(true);
        try {
            $host = Settings::get('smtp_host', '');
            if ($host !== '') {
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->Port = (int)Settings::get('smtp_port', '587');
                $mail->SMTPAuth = Settings::get('smtp_user', '') !== '';
                if ($mail->SMTPAuth) {
                    $mail->Username = Settings::get('smtp_user', '');
                    $mail->Password = Settings::get('smtp_pass', '');
                }
                $enc = Settings::get('smtp_encryption', 'tls');
                $mail->SMTPSecure = $enc !== '' ? $enc : PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->isMail();
            }

            $fromEmail = Settings::get('smtp_from_email', '') ?: Settings::get('site_email', '');
            if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Не указан корректный email отправителя (smtp_from_email или site_email)');
            }
            $mail->setFrom($fromEmail, Settings::get('site_name', 'Интернет-магазин'));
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

    public static function lastError(): string
    {
        return self::$lastError;
    }

    /**
     * Письмо со ссылкой на смену пароля (SPEC п.4.7).
     */
    public static function sendPasswordReset(string $to, string $name, string $link): bool
    {
        $hello = $name !== '' ? '<p>Здравствуйте, ' . htmlspecialchars($name) . '!</p>' : '<p>Здравствуйте!</p>';
        return self::send(
            $to,
            'Восстановление пароля — ' . Settings::get('site_name', ''),
            self::wrap(
                'Смена пароля',
                $hello
                . '<p>Для смены пароля нажмите на кнопку (ссылка действительна 1 час):</p>'
                . '<p><a href="' . htmlspecialchars($link) . '" style="display:inline-block;padding:10px 18px;background:#2e7d32;color:#ffffff;text-decoration:none;border-radius:6px">Сменить пароль</a></p>'
                . '<p>Или скопируйте ссылку в браузер:</p>'
                . '<p>' . htmlspecialchars($link) . '</p>'
                . '<p>Если вы не запрашивали смену пароля — просто проигнорируйте это письмо.</p>'
            )
        );
    }

    /**
     * Уведомления о новом заказе: продавцу и покупателю. Ошибки не блокируют заказ.
     */
    public static function notifyOrder(array $order, array $items): void
    {
        $sellerEmail = Settings::get('site_email', '');
        if ($sellerEmail !== '') {
            self::send($sellerEmail, 'Новый заказ ' . $order['number'] . ' — ' . Settings::get('site_name', ''), self::sellerTemplate($order, $items));
        }
        if (!empty($order['email'])) {
            self::send($order['email'], 'Заказ ' . $order['number'] . ' принят', self::buyerTemplate($order, $items));
        }
    }

    private static function sellerTemplate(array $order, array $items): string
    {
        $rows = '';
        foreach ($items as $item) {
            $sum = (float)$item['price_snapshot'] * (int)$item['qty'];
            $rows .= '<tr><td style="padding:6px;border-bottom:1px solid #eee">' . htmlspecialchars($item['name_snapshot']) . '</td>'
                . '<td style="padding:6px;border-bottom:1px solid #eee">' . (int)$item['qty'] . ' шт</td>'
                . '<td style="padding:6px;border-bottom:1px solid #eee">' . number_format($sum, 0, '', ' ') . ' ₽</td></tr>';
        }
        return self::wrap(
            'Новый заказ ' . htmlspecialchars($order['number']),
            '<p><strong>Клиент:</strong> ' . htmlspecialchars($order['customer_name']) . ', ' . htmlspecialchars($order['phone']) . ', ' . htmlspecialchars($order['email']) . '</p>'
            . '<p><strong>Адрес:</strong> ' . htmlspecialchars($order['address']) . '</p>'
            . ($order['comment'] ? '<p><strong>Комментарий:</strong> ' . htmlspecialchars($order['comment']) . '</p>' : '')
            . '<table style="border-collapse:collapse;margin:12px 0">' . $rows
            . '<tr><th style="padding:6px;text-align:right">Итого</th><th colspan="2" style="padding:6px">' . number_format((float)$order['total'], 0, '', ' ') . ' ₽</th></tr></table>'
        );
    }

    private static function buyerTemplate(array $order, array $items): string
    {
        $rows = '';
        foreach ($items as $item) {
            $rows .= '<li>' . htmlspecialchars($item['name_snapshot']) . ' — ' . (int)$item['qty'] . ' шт</li>';
        }
        return self::wrap(
            'Заказ ' . htmlspecialchars($order['number']) . ' принят',
            '<p>Спасибо за покупку! Мы свяжемся с вами для подтверждения доставки.</p>'
            . '<ul>' . $rows . '</ul>'
            . '<p><strong>Сумма к оплате при получении:</strong> ' . number_format((float)$order['total'], 0, '', ' ') . ' ₽</p>'
        );
    }

    private static function wrap(string $title, string $body): string
    {
        return '<!DOCTYPE html><html><head><meta charset="UTF-8"></head>'
            . '<body style="font-family:system-ui,sans-serif;color:#263238;max-width:600px;margin:0 auto;padding:20px">'
            . '<h1 style="color:#1b5e20;font-size:1.4rem">' . $title . '</h1>'
            . $body
            . '<p style="color:#607d60;font-size:0.85rem;margin-top:24px">' . htmlspecialchars(Settings::get('site_name', '')) . '</p>'
            . '</body></html>';
    }
}