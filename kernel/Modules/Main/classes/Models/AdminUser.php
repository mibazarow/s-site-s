<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Администраторы сайта (модуль Main): учётные записи панели управления.
 */
class AdminUser extends Model
{
    protected static string $table = 'main_users';

    public static function getByLogin(string $login): ?array
    {
        return self::findFirst(['login' => $login]);
    }

    /**
     * Проверка логина/пароля админа: возвращает строку пользователя при успехе, иначе null.
     */
    public static function verifyPassword(string $login, string $password): ?array
    {
        $user = self::getByLogin($login);
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }

    public static function updatePassword(int $id, string $password): bool
    {
        return self::updateRow($id, ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    }
}