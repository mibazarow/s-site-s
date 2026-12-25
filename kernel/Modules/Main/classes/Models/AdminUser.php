<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Security\Password;

/**
 * Администраторы сайта (модуль Main): учётные записи панели управления.
 */
class AdminUser extends Model
{
    protected static string $table = 'main_users';

    public static function getByLogin(string $login): ?array
    {
        return self::findFirst(['login' => $login, 'role' => 'admin']);
    }

    /**
     * Проверка логина/пароля админа: возвращает строку пользователя при успехе, иначе null.
     */
    public static function verifyPassword(string $login, string $password): ?array
    {
        $user = self::getByLogin($login);
        if ($user && Password::verify($password, (string)$user['password_hash'])) {
            return $user;
        }
        if ($user === null) {
            Password::dummyVerify($password);
        }
        return null;
    }

    /**
     * Сменить пароль и увеличить auth_version (остальные сессии станут недействительны).
     * Возвращает новую версию сессии.
     */
    public static function updatePassword(int $id, string $password): int
    {
        $user = self::findById($id);
        $version = (int)($user['auth_version'] ?? 1) + 1;
        self::updateRow($id, [
            'password_hash' => Password::hash($password),
            'auth_version' => $version,
        ]);
        return $version;
    }
}
