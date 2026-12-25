<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Security\LoginThrottle;
use Kernel\Modules\Main\Security\Password;
use Kernel\Modules\Main\Text\Input;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Main\Auth\Auth as AuthGuard;
use Kernel\Modules\Main\Models\AdminUser;

/**
 * Админка Main: вход, выход, смена пароля администратора.
 */
class Auth
{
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
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $login = Input::str($_POST['login'] ?? '', 100) ?? '';
        $password = is_string($_POST['password'] ?? null) ? (string)$_POST['password'] : '';
        if (LoginThrottle::isBlocked('admin', $ip, $login)) {
            View::renderView('login', ['error' => 'Слишком много неудачных попыток входа. Попробуйте через 15 минут.'], 'kernel/Modules/Main/views', false);
            return;
        }

        $user = $login !== '' ? AdminUser::verifyPassword($login, $password) : null;
        if ($user === null && $login === '') {
            Password::dummyVerify($password);
        }
        if ($user) {
            LoginThrottle::reset('admin', $ip, $login);
            AuthGuard::setAdmin((int)$user['id'], (int)($user['auth_version'] ?? 1));
            header('Location: /admin');
            exit;
        }

        LoginThrottle::recordFailure('admin', $ip, $login);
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
        View::renderView('password', ['error' => '', 'saved' => !empty($_GET['saved'])], 'kernel/Modules/Main/views');
    }

    public function changePassword(array $params = []): void
    {
        $current = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        $new2 = (string)($_POST['password2'] ?? '');
        $adminId = AuthGuard::getAdminId();

        $user = $adminId !== null ? AdminUser::findById($adminId) : null;
        $hash = (string)($user['password_hash'] ?? '');

        if ($hash === '' || !Password::verify($current, $hash)) {
            View::renderView('password', ['error' => 'Текущий пароль неверен', 'saved' => false], 'kernel/Modules/Main/views');
            return;
        }
        $policyError = Password::validate($new);
        if ($policyError !== null) {
            View::renderView('password', ['error' => $policyError, 'saved' => false], 'kernel/Modules/Main/views');
            return;
        }
        if ($new !== $new2) {
            View::renderView('password', ['error' => 'Новые пароли не совпадают', 'saved' => false], 'kernel/Modules/Main/views');
            return;
        }

        $version = AdminUser::updatePassword((int)$adminId, $new);
        AuthGuard::setAdmin((int)$adminId, $version);
        header('Location: /admin/password?saved=1');
        exit;
    }
}