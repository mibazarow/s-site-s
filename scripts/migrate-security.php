<?php
declare(strict_types=1);

/**
 * Миграция безопасности (SPEC решение 42):
 * - auth_version для отзыва сессий при смене/сбросе пароля;
 * - checkout_token для идемпотентности оформления заказа;
 * - инвалидация старых открытых токенов сброса (теперь хранится SHA-256);
 * - шифрование сохранённого в настройках SMTP-пароля.
 * Идемпотентна. Запуск: php scripts/migrate-security.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Main\Security\Secret;
use Kernel\Modules\Main\Settings\Settings;

Database::executeSql('ALTER TABLE main_users ADD COLUMN IF NOT EXISTS auth_version INT UNSIGNED NOT NULL DEFAULT 1');
Database::executeSql('ALTER TABLE customers_accounts ADD COLUMN IF NOT EXISTS auth_version INT UNSIGNED NOT NULL DEFAULT 1');
Database::executeSql('ALTER TABLE sales_orders ADD COLUMN IF NOT EXISTS checkout_token VARCHAR(64) NULL');
try {
    Database::executeSql('ALTER TABLE sales_orders ADD UNIQUE KEY uq_checkout_token (checkout_token)');
} catch (\PDOException $ex) {
    if ((int)($ex->errorInfo[1] ?? 0) !== 1061) { // duplicate key name — индекс уже есть
        throw $ex;
    }
}

// Старые токены сброса были открытым текстом — инвалидируем их.
$resetCleared = Query::table('customers_accounts')
    ->whereNotNull('reset_token')
    ->update(['reset_token' => null, 'reset_expires' => null]);

$smtpEncrypted = false;
$smtpPass = Settings::getSetting('smtp_pass', '');
if ($smtpPass !== '' && !Secret::isEncrypted($smtpPass)) {
    Settings::saveValue('smtp_pass', Secret::encrypt($smtpPass));
    $smtpEncrypted = true;
}
Settings::clearCache();

echo "Миграция безопасности выполнена: токены сброса очищены ({$resetCleared}), "
    . 'SMTP-пароль ' . ($smtpEncrypted ? 'зашифрован' : 'не требует изменений') . ".\n";
