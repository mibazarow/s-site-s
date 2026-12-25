<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Auth;

use Kernel\Modules\Main\Database\Query;
use Throwable;

/**
 * Аутентификация: сессия, idle-timeout и проверка актуальности версии сессии.
 * Смена/сброс пароля увеличивает auth_version и завершает остальные сессии.
 */
class Auth
{
    private const ADMIN_IDLE = 7200;        // 2 часа
    private const CUSTOMER_IDLE = 604800;   // 7 дней

    private static ?bool $adminChecked = null;
    private static ?bool $customerChecked = null;

    public static function isAdmin(): bool
    {
        return self::adminValid();
    }

    public static function getAdminId(): ?int
    {
        return self::adminValid() ? (int)$_SESSION['admin_id'] : null;
    }

    public static function setAdmin(int $id, int $authVersion = 1): void
    {
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['admin_id'] = $id;
        $_SESSION['admin_auth_version'] = $authVersion;
        $_SESSION['admin_last_seen'] = time();
        self::$adminChecked = null;
    }

    public static function logoutAdmin(): void
    {
        self::clearAdmin();
        unset($_SESSION['csrf']);
        session_regenerate_id(true);
        self::$adminChecked = null;
    }

    public static function getCustomerId(): ?int
    {
        return self::customerValid() ? (int)$_SESSION['customer_id'] : null;
    }

    public static function isCustomer(): bool
    {
        return self::customerValid();
    }

    public static function setCustomer(int $id, int $authVersion = 1): void
    {
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['customer_id'] = $id;
        $_SESSION['customer_auth_version'] = $authVersion;
        $_SESSION['customer_last_seen'] = time();
        self::$customerChecked = null;
    }

    public static function logoutCustomer(): void
    {
        self::clearCustomer();
        unset($_SESSION['csrf']);
        session_regenerate_id(true);
        self::$customerChecked = null;
    }

    private static function adminValid(): bool
    {
        if (self::$adminChecked !== null) {
            return self::$adminChecked;
        }
        $id = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0;
        if ($id <= 0) {
            return self::$adminChecked = false;
        }
        $last = (int)($_SESSION['admin_last_seen'] ?? 0);
        if ($last > 0 && time() - $last > self::ADMIN_IDLE) {
            self::clearAdmin();
            return self::$adminChecked = false;
        }
        try {
            $row = Query::table('main_users')
                ->select(['auth_version'])
                ->where('id', $id)
                ->where('role', 'admin')
                ->first();
        } catch (Throwable) {
            return self::$adminChecked = false;
        }
        if ($row === null || (int)$row['auth_version'] !== (int)($_SESSION['admin_auth_version'] ?? 0)) {
            self::clearAdmin();
            return self::$adminChecked = false;
        }
        $_SESSION['admin_last_seen'] = time();
        return self::$adminChecked = true;
    }

    private static function customerValid(): bool
    {
        if (self::$customerChecked !== null) {
            return self::$customerChecked;
        }
        $id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;
        if ($id <= 0) {
            return self::$customerChecked = false;
        }
        $last = (int)($_SESSION['customer_last_seen'] ?? 0);
        if ($last > 0 && time() - $last > self::CUSTOMER_IDLE) {
            self::clearCustomer();
            return self::$customerChecked = false;
        }
        try {
            $row = Query::table('customers_accounts')
                ->select(['auth_version'])
                ->where('id', $id)
                ->first();
        } catch (Throwable) {
            return self::$customerChecked = false;
        }
        if ($row === null || (int)$row['auth_version'] !== (int)($_SESSION['customer_auth_version'] ?? 0)) {
            self::clearCustomer();
            return self::$customerChecked = false;
        }
        $_SESSION['customer_last_seen'] = time();
        return self::$customerChecked = true;
    }

    private static function clearAdmin(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_auth_version'], $_SESSION['admin_last_seen']);
        self::$adminChecked = null;
    }

    private static function clearCustomer(): void
    {
        unset($_SESSION['customer_id'], $_SESSION['customer_auth_version'], $_SESSION['customer_last_seen']);
        self::$customerChecked = null;
    }
}
