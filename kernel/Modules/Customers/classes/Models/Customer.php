<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Security\Password;

/**
 * Модель покупателей (модуль Customers): регистрация, вход, профиль, сброс пароля.
 * Операции с ПДн, затрагивающие другие модули, оркестрирует Main\Services\PrivacyService.
 */
class Customer extends Model
{
    protected static string $table = 'customers_accounts';
    private const RESET_TTL = 3600; // токен сброса пароля живёт 1 час (SPEC п.4.7)

    public static function getByEmail(string $email): ?array
    {
        return self::findFirst(['email' => $email]);
    }

    public static function registerCustomer(string $email, string $password, string $name = '', string $phone = ''): int
    {
        return self::insertRow([
            'email' => $email,
            'password_hash' => Password::hash($password),
            'name' => $name,
            'phone' => $phone,
        ]);
    }

    public static function hasEmail(string $email): bool
    {
        return self::getByEmail($email) !== null;
    }

    /**
     * Покупатели для админ-раздела «Персональные данные» (свежие сверху).
     */
    public static function listAll(int $limit = 200): array
    {
        return self::query()
            ->select(['id', 'name', 'email', 'phone', 'created_at'])
            ->orderBy('id', 'DESC')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Обезличить собственные данные покупателя: контакты-заглушки, случайный пароль,
     * снятие идентификаторов из журнала согласий. Заказы и CRM чистит PrivacyService.
     */
    public static function anonymizeAccount(int $id, string $anonEmail): void
    {
        $customer = self::findById($id);
        $version = (int)($customer['auth_version'] ?? 1) + 1;
        self::updateRow($id, [
            'name' => 'Аноним',
            'email' => $anonEmail,
            'phone' => '',
            'password_hash' => Password::hash(bin2hex(random_bytes(16))),
            'reset_token' => null,
            'reset_expires' => null,
            'auth_version' => $version,
        ]);
        Consent::query()->where('customer_id', $id)->update([
            'customer_id' => null,
            'ip' => '',
            'user_agent' => '',
        ]);
    }

    /**
     * Удалить аккаунт и его записи журнала согласий. CRM-данные удаляются каскадом FK.
     */
    public static function purgeAccount(int $id): void
    {
        Consent::query()->where('customer_id', $id)->delete();
        self::deleteRow($id);
    }

    /**
     * Проверка учётных данных: возвращает строку покупателя при успехе, иначе null.
     * Сессию поднимает контроллер (Auth::setCustomer).
     */
    public static function verifyPassword(string $email, string $password): ?array
    {
        $customer = self::getByEmail($email);
        if ($customer && Password::verify($password, (string)$customer['password_hash'])) {
            return $customer;
        }
        if ($customer === null) {
            Password::dummyVerify($password);
        }
        return null;
    }

    /**
     * Создаёт токен сброса пароля (если email зарегистрирован) и возвращает его; иначе null.
     * В БД хранится только SHA-256 хеш токена. Токен живёт 1 час (SPEC п.4.7).
     */
    public static function createPasswordReset(string $email): ?string
    {
        $customer = self::getByEmail($email);
        if ($customer === null) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        self::updateRow((int)$customer['id'], [
            'reset_token' => self::hashResetToken($token),
            'reset_expires' => date('Y-m-d H:i:s', time() + self::RESET_TTL),
        ]);
        return $token;
    }

    public static function hashResetToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Покупатель по валидному (не истёкшему) токену сброса; иначе null.
     */
    public static function getByResetToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $customer = self::findFirst(['reset_token' => self::hashResetToken($token)]);
        if ($customer === null || empty($customer['reset_expires'])) {
            return null;
        }
        if (strtotime((string)$customer['reset_expires']) < time()) {
            return null;
        }
        return $customer;
    }

    /**
     * Сменить пароль, сбросить токен и увеличить auth_version (остальные сессии завершатся).
     * Возвращает новую версию сессии.
     */
    public static function updatePassword(int $id, string $password): int
    {
        $customer = self::findById($id);
        $version = (int)($customer['auth_version'] ?? 1) + 1;
        self::updateRow($id, [
            'password_hash' => Password::hash($password),
            'reset_token' => null,
            'reset_expires' => null,
            'auth_version' => $version,
        ]);
        return $version;
    }
}
