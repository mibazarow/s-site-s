<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Core\Csrf;
use Kernel\Core\LoginThrottle;
use Kernel\Core\View;
use Kernel\Core\Auth as AuthGuard;
use Kernel\Modules\Main\Models\AdminUser;

/**
 * Админка Main: вход, выход, смена пароля администратора.
 */
class Auth
{
    private const MIN_PASSWORD = 6;

    public function showLoginForm(array $params = []): void
    {
        if (AuthGuard::isAdmin()) {
            header('Location: /admin');
            exit;
        }
        View::renderView('login', ['error' => ''], 'kernel/Modules/Main/views', false);
    }

    public function loginAdmin(array $params = []): void
    {
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if (LoginThrottle::isBlocked('admin', $ip)) {
            View::renderView('login', ['error' => 'Слишком много неудачных попыток входа. Попробуйте через 15 минут.'], 'kernel/Modules/Main/views', false);
            return;
        }

        $user = AdminUser::verifyPassword(trim($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($user) {
            LoginThrottle::reset('admin', $ip);
            AuthGuard::setAdmin((int)$user['id']);
            header('Location: /admin');
            exit;
        }

        LoginThrottle::recordFailure('admin', $ip);
        View::renderView('login', ['error' => 'Неверный логин или пароль'], 'kernel/Modules/Main/views', false);
    }

    public function logoutAdmin(array $params = []): void
    {
        AuthGuard::logoutAdmin();
        header('Location: /admin/login');
        exit;
    }

    public function showPasswordForm(array $params = []): void
    {
        AuthGuard::requireAdmin();
        View::renderView('password', ['error' => '', 'saved' => !empty($_GET['saved'])], 'kernel/Modules/Main/views');
    }

    public function changePassword(array $params = []): void
    {
        AuthGuard::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $current = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        $new2 = (string)($_POST['password2'] ?? '');
        $adminId = AuthGuard::getAdminId();

        $user = $adminId !== null ? AdminUser::findById($adminId) : null;
        $hash = (string)($user['password_hash'] ?? '');

        if ($hash === '' || !password_verify($current, $hash)) {
            View::renderView('password', ['error' => 'Текущий пароль неверен', 'saved' => false], 'kernel/Modules/Main/views');
            return;
        }
        if (strlen($new) < self::MIN_PASSWORD) {
            View::renderView('password', ['error' => 'Новый пароль — минимум ' . self::MIN_PASSWORD . ' символов', 'saved' => false], 'kernel/Modules/Main/views');
            return;
        }
        if ($new !== $new2) {
            View::renderView('password', ['error' => 'Новые пароли не совпадают', 'saved' => false], 'kernel/Modules/Main/views');
            return;
        }

        AdminUser::updatePassword((int)$adminId, $new);

        session_regenerate_id(true);
        header('Location: /admin/password?saved=1');
        exit;
    }
}