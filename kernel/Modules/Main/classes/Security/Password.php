<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Security;

/**
 * Пароли: единая политика длины и хеширование. Допустимая длина 10..72 байт
 * (bcrypt не использует хвост длиннее 72 байт, поэтому длиннее не принимаем).
 */
final class Password
{
    public const MIN_LENGTH = 10;
    public const MAX_BYTES = 72;

    /** Валидный bcrypt-хеш-пустышка для выравнивания времени входа. */
    private const DUMMY_HASH = '$2y$12$U4UAiajUIcfsgK9XUVXu/ubXiISqOYl1oPag3SpxaN0RVzDxkVZDe';

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verify(string $password, string $hash): bool
    {
        return $hash !== '' && password_verify($password, $hash);
    }

    /**
     * Проверка политики пароля: null — пароль подходит, иначе текст ошибки.
     */
    public static function validate(string $password): ?string
    {
        $length = strlen($password);
        if ($length < self::MIN_LENGTH) {
            return 'Пароль должен содержать не менее ' . self::MIN_LENGTH . ' символов';
        }
        if ($length > self::MAX_BYTES) {
            return 'Пароль слишком длинный (не более ' . self::MAX_BYTES . ' байт)';
        }
        return null;
    }

    /**
     * Холостая проверка для несуществующего логина, чтобы время ответа
     * не отличалось от проверки существующего пользователя.
     */
    public static function dummyVerify(string $password): void
    {
        password_verify($password, self::DUMMY_HASH);
    }
}
