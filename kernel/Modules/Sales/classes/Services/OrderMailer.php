<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Services;

use Kernel\Modules\Main\Mail\Mailer;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Sales\Support\OrderStatus;

/**
 * Письма о заказах: новом заказе (продавцу и покупателю) и смене статуса (crm.md п.3.7).
 * Ошибки почты не блокируют заказ; при отключённой почте письма не уходят (решение 22).
 */
class OrderMailer
{
    public static function notifyOrder(array $order, array $items): void
    {
        try {
            $sellerEmail = Settings::getSetting('site_email', '');
            if ($sellerEmail !== '') {
                Mailer::sendMail(
                    $sellerEmail,
                    'Новый заказ ' . $order['number'] . ' — ' . Settings::getSetting('site_name', ''),
                    self::buildSellerTemplate($order, $items)
                );
            }
            if (!empty($order['email'])) {
                Mailer::sendMail(
                    $order['email'],
                    'Заказ ' . $order['number'] . ' принят',
                    self::buildBuyerTemplate($order, $items)
                );
            }
        } catch (\Throwable $ex) {
            // уведомление не должно ронять уже оформленный заказ — логируем и идём дальше
            error_log('[Mailer] notifyOrder: ' . $ex->getMessage());
        }
    }

    public static function notifyStatusChange(array $order, string $status): void
    {
        try {
            if (empty($order['email'])) {
                return;
            }
            $title = OrderStatus::label($status);
            $content = '<p>Здравствуйте! Статус вашего заказа <strong>' . htmlspecialchars((string)$order['number'])
                . '</strong>: <strong>' . htmlspecialchars($title) . '</strong>.</p>';
            Mailer::sendMail(
                $order['email'],
                'Заказ ' . $order['number'] . ' — ' . $title,
                Mailer::renderLayout('Статус заказа ' . htmlspecialchars((string)$order['number']), $content)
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
        $content = self::renderTemplate('order-seller', [
            '{number}' => htmlspecialchars((string)$order['number']),
            '{customer}' => htmlspecialchars((string)$order['customer_name']),
            '{phone}' => htmlspecialchars((string)$order['phone']),
            '{email}' => htmlspecialchars((string)$order['email']),
            '{address}' => htmlspecialchars((string)$order['address']),
            '{comment}' => $comment,
            '{items}' => $rows,
            '{total}' => number_format((float)$order['total'], 0, '', ' ') . ' ₽',
        ]);
        return Mailer::renderLayout('Новый заказ ' . htmlspecialchars((string)$order['number']), $content);
    }

    private static function buildBuyerTemplate(array $order, array $items): string
    {
        $rows = '';
        foreach ($items as $item) {
            $rows .= '<li>' . htmlspecialchars((string)$item['name_snapshot']) . ' — ' . (int)$item['qty'] . ' шт</li>';
        }
        $content = self::renderTemplate('order-buyer', [
            '{number}' => htmlspecialchars((string)$order['number']),
            '{items}' => $rows,
            '{total}' => number_format((float)$order['total'], 0, '', ' ') . ' ₽',
        ]);
        return Mailer::renderLayout('Заказ ' . htmlspecialchars((string)$order['number']) . ' принят', $content);
    }

    /**
     * @param array<string, string> $vars
     */
    private static function renderTemplate(string $name, array $vars): string
    {
        return Mailer::render(__DIR__ . '/../../resources/mail-templates/' . $name . '.html', $vars);
    }
}
