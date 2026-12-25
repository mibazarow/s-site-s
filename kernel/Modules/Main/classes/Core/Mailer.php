<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Core;

use RuntimeException;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Почта: PHPMailer (vendored) + fallback на mail(). Настройки — в БД (SPEC п.4.9).
 * ВРЕМЕННО ОТЛОЖЕНА (решение 22 от 21.12.2026): сайт живёт без почты.
 */
class Mailer
{
    /** Почта отложена решением владельца (21.12.2026). При подключении SMTP — true и креды в конфиг сервера. */
    public const ENABLED = false;

    private static string $lastError = '';

    /**
     * Отправить письмо. true — успех; иначе false и Mailer::getLastError().
     */
    public static function sendMail(string $to, string $subject, string $html): bool
    {
        self::$lastError = '';
        if (!self::ENABLED) {
            // отложенная почта: не дёргаем PHPMailer и не засоряем лог
            self::$lastError = 'Почта временно отключена (Mailer::ENABLED = false)';
            return false;
        }
        $mail = new PHPMailer(true);
        try {
            $host = Settings::getSetting('smtp_host', '');
            if ($host !== '') {
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->Port = (int)Settings::getSetting('smtp_port', '587');
                $mail->SMTPAuth = Settings::getSetting('smtp_user', '') !== '';
                if ($mail->SMTPAuth) {
                    $mail->Username = Settings::getSetting('smtp_user', '');
                    $mail->Password = Settings::getSetting('smtp_pass', '');
                }
                $enc = Settings::getSetting('smtp_encryption', 'tls');
                $mail->SMTPSecure = $enc !== '' ? $enc : PHPMailer::ENCRYPTION_STARTTLS;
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
     * Письмо со ссылкой на смену пароля (SPEC п.4.7).
     */
    public static function sendPasswordReset(string $to, string $name, string $link): bool
    {
        $hello = $name !== '' ? '<p>Здравствуйте, ' . htmlspecialchars($name) . '!</p>' : '';
        $content = self::buildTemplate('password-reset', [
            '{name}' => $hello,
            '{link}' => htmlspecialchars($link),
        ]);
        return self::sendMail(
            $to,
            'Восстановление пароля — ' . Settings::getSetting('site_name', ''),
            self::wrapMessage('Смена пароля', $content)
        );
    }

    /**
     * Уведомления о новом заказе: продавцу и покупателю. Ошибки не блокируют заказ.
     */
    public static function notifyOrder(array $order, array $items): void
    {
        try {
            $sellerEmail = Settings::getSetting('site_email', '');
            if ($sellerEmail !== '') {
                self::sendMail($sellerEmail, 'Новый заказ ' . $order['number'] . ' — ' . Settings::getSetting('site_name', ''), self::buildSellerTemplate($order, $items));
            }
            if (!empty($order['email'])) {
                self::sendMail($order['email'], 'Заказ ' . $order['number'] . ' принят', self::buildBuyerTemplate($order, $items));
            }
        } catch (\Throwable $ex) {
            // уведомление не должно ронять уже оформленный заказ — логируем и идём дальше
            error_log('[Mailer] notifyOrder: ' . $ex->getMessage());
        }
    }

    /**
     * Уведомление покупателю о смене статуса заказа (crm.md п.3.7).
     * Ошибки не блокируют смену статуса; при отключённой почте (решение 22) sendMail
     * сразу возвращает false — вызывающий код дополнительно проверяет Mailer::ENABLED.
     */
    public static function notifyStatusChange(array $order, string $status): void
    {
        try {
            if (empty($order['email'])) {
                return;
            }
            $title = order_status($status);
            $content = '<p>Здравствуйте! Статус вашего заказа <strong>' . htmlspecialchars((string)$order['number']) . '</strong>: <strong>' . htmlspecialchars($title) . '</strong>.</p>';
            self::sendMail(
                $order['email'],
                'Заказ ' . $order['number'] . ' — ' . $title,
                self::wrapMessage('Статус заказа ' . htmlspecialchars((string)$order['number']), $content)
            );
        } catch (\Throwable $ex) {
            error_log('[Mailer] notifyStatusChange: ' . $ex->getMessage());
        }
    }

    private static function buildSellerTemplate(array $order, array $items): string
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
        $content = self::buildTemplate('order-seller', [
            '{number}' => htmlspecialchars((string)$order['number']),
            '{customer}' => htmlspecialchars((string)$order['customer_name']),
            '{phone}' => htmlspecialchars((string)$order['phone']),
            '{email}' => htmlspecialchars((string)$order['email']),
            '{address}' => htmlspecialchars((string)$order['address']),
            '{comment}' => $comment,
            '{items}' => $rows,
            '{total}' => number_format((float)$order['total'], 0, '', ' ') . ' ₽',
        ]);
        return self::wrapMessage('Новый заказ ' . htmlspecialchars((string)$order['number']), $content);
    }

    private static function buildBuyerTemplate(array $order, array $items): string
    {
        $rows = '';
        foreach ($items as $item) {
            $rows .= '<li>' . htmlspecialchars((string)$item['name_snapshot']) . ' — ' . (int)$item['qty'] . ' шт</li>';
        }
        $content = self::buildTemplate('order-buyer', [
            '{number}' => htmlspecialchars((string)$order['number']),
            '{items}' => $rows,
            '{total}' => number_format((float)$order['total'], 0, '', ' ') . ' ₽',
        ]);
        return self::wrapMessage('Заказ ' . htmlspecialchars((string)$order['number']) . ' принят', $content);
    }

    private static function wrapMessage(string $title, string $content): string
    {
        return self::buildTemplate('mail-layout', [
            '{title}' => $title,
            '{content}' => $content,
            '{sitename}' => htmlspecialchars(Settings::getSetting('site_name', '')),
        ]);
    }

    /**
     * Загружает HTML-шаблон из /kernel/Modules/Main/resources/mail-templates/ и подставляет {плейсхолдеры} (SPEC п.4.9).
     */
    private static function buildTemplate(string $name, array $vars): string
    {
        $file = APP_ROOT . '/kernel/Modules/Main/resources/mail-templates/' . $name . '.html';
        $html = is_file($file) ? (string)file_get_contents($file) : '';
        if (trim($html) === '') {
            throw new RuntimeException('Шаблон письма не найден или пуст: ' . $name);
        }
        return strtr($html, $vars);
    }
}