<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Security;

use RuntimeException;

/**
 * Шифрование секретов настроек (SMTP-пароль) ключом, производным от
 * данных подключения config/config.php. Дамп БД без конфига секрет не раскрывает.
 */
final class Secret
{
    private const PREFIX = 'enc:v1:';

    public static function encrypt(string $plain, ?string $rawKey = null): string
    {
        if ($plain === '') {
            return '';
        }
        $key = $rawKey ?? self::key();
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Не удалось зашифровать секрет');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    /**
     * Расшифровать значение; старые открытые значения возвращаются как есть.
     */
    public static function decrypt(string $value, ?string $rawKey = null): string
    {
        if (!self::isEncrypted($value)) {
            return $value;
        }
        $blob = base64_decode(substr($value, strlen(self::PREFIX)), true);
        if ($blob === false || strlen($blob) < 28) {
            return '';
        }
        $iv = substr($blob, 0, 12);
        $tag = substr($blob, 12, 16);
        $cipher = substr($blob, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $rawKey ?? self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? '' : $plain;
    }

    public static function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::PREFIX);
    }

    private static function key(): string
    {
        $cfg = require APP_ROOT . '/config/config.php';
        $db = $cfg['db'] ?? [];
        $material = (string)($db['user'] ?? '') . '|' . (string)($db['pass'] ?? '') . '|'
            . (string)($db['name'] ?? '') . '|ssite-settings';
        return hash('sha256', $material, true);
    }
}
