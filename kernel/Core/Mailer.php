<?php
declare(strict_types=1);

namespace Kernel\Core;

use RuntimeException;

/**
 * Почта: PHPMailer (vendored) + fallback на mail(). Настройки — в БД (SPEC п.4.9).
 * ВРЕМЕННО ОТЛОЖЕНА (решение 22 от 21.12.2026): сайт живёт без почты.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    /** Почта отложена решением владельца (21.12.2026). При подключении SMTP — true и креды в конфиг сервера. */
    public const ENABLED = false;

    private static string $lastError = '';

    /**
     * Отправить письмо. true — успех; иначе false и Mailer::getLastError().
     */
    public static function send(string $to, string $subject, string $html): bool
    {
        self::$lastError = '';
        if (!self::ENABLED) {
            // отложенная почта: не дёргаем PHPMailer и не засоряем лог
            self::$lastError = 'Почта временно отключена (Mailer::ENABLED = false)';
            return false;
        }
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

    public static function getLastError(): string
    {
        return self::$lastError;
    }

    /**
     * Письмо со ссылкой на смену пароля (SPEC п.4.7).
     */
    public static function sendPasswordReset(string $to, string $name, string $link): bool
    {
        $hello = $name !== '' ? '<p>Здравствуйте, ' . htmlspecialchars($name) . '!</p>' : '';
        $content = self::template('password-reset', [
            '{name}' => $hello,
            '{link}' => htmlspecialchars($link),
        ]);
        return self::send(
            $to,
            'Восстановление пароля — ' . Settings::get('site_name', ''),
            self::wrap('Смена пароля', $content)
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
            $rows .= '<tr><td style="padding:6px;border-bottom:1px solid #eee">' . htmlspecialchars((string)$item['name_snapshot']) . '</td>'
                . '<td style="padding:6px;border-bottom:1px solid #eee">' . (int)$item['qty'] . ' шт</td>'
                . '<td style="padding:6px;border-bottom:1px solid #eee">' . number_format($sum, 0, '', ' ') . ' ₽</td></tr>';
        }
        $comment = !empty($order['comment'])
            ? '<p><strong>Комментарий:</strong> ' . htmlspecialchars((string)$order['comment']) . '</p>'
            : '';
        $content = self::template('order-seller', [
            '{number}' => htmlspecialchars((string)$order['number']),
            '{customer}' => htmlspecialchars((string)$order['customer_name']),
            '{phone}' => htmlspecialchars((string)$order['phone']),
            '{email}' => htmlspecialchars((string)$order['email']),
            '{address}' => htmlspecialchars((string)$order['address']),
            '{comment}' => $comment,
            '{items}' => $rows,
            '{total}' => number_format((float)$order['total'], 0, '', ' ') . ' ₽',
        ]);
        return self::wrap('Новый заказ ' . htmlspecialchars((string)$order['number']), $content);
    }

    private static function buyerTemplate(array $order, array $items): string
    {
        $rows = '';
        foreach ($items as $item) {
            $rows .= '<li>' . htmlspecialchars((string)$item['name_snapshot']) . ' — ' . (int)$item['qty'] . ' шт</li>';
        }
        $content = self::template('order-buyer', [
            '{number}' => htmlspecialchars((string)$order['number']),
            '{items}' => $rows,
            '{total}' => number_format((float)$order['total'], 0, '', ' ') . ' ₽',
        ]);
        return self::wrap('Заказ ' . htmlspecialchars((string)$order['number']) . ' принят', $content);
    }

    private static function wrap(string $title, string $content): string
    {
        return self::template('mail-layout', [
            '{title}' => $title,
            '{content}' => $content,
            '{sitename}' => htmlspecialchars(Settings::get('site_name', '')),
        ]);
    }

    /**
     * Загружает HTML-шаблон из /kernel/Core/mail-templates/ и подставляет {плейсхолдеры} (SPEC п.4.9).
     */
    private static function template(string $name, array $vars): string
    {
        $file = APP_ROOT . '/kernel/Core/mail-templates/' . $name . '.html';
        $html = is_file($file) ? (string)file_get_contents($file) : '';
        if (trim($html) === '') {
            throw new RuntimeException('Шаблон письма не найден или пуст: ' . $name);
        }
        return strtr($html, $vars);
    }
}