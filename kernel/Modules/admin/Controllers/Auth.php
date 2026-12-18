<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Csrf;
use Kernel\Core\View;

class Auth
{
    public function loginForm(array $params = []): void
    {
        if (\Kernel\Core\Auth::isAdmin()) {
            header('Location: /admin');
            exit;
        }
        View::render('login', ['error' => ''], 'kernel/Modules/admin/views', false);
    }

    public function login(array $params = []): void
    {
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        if (\Kernel\Core\Auth::loginAdmin(trim($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''))) {
            header('Location: /admin');
            exit;
        }

        View::render('login', ['error' => 'Неверный логин или пароль'], 'kernel/Modules/admin/views', false);
    }

    public function logout(array $params = []): void
    {
        \Kernel\Core\Auth::logoutAdmin();
        header('Location: /admin/login');
        exit;
    }

    public function passwordForm(array $params = []): void
    {
        \Kernel\Core\Auth::requireAdmin();
        View::render('password', ['error' => '', 'saved' => !empty($_GET['saved'])], 'kernel/Modules/admin/views');
    }

    public function changePassword(array $params = []): void
    {
        \Kernel\Core\Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $current = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        $new2 = (string)($_POST['password2'] ?? '');
        $adminId = (int)($_SESSION['admin_id'] ?? 0);

        $stmt = \Kernel\Core\Database::conn()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$adminId]);
        $hash = (string)$stmt->fetchColumn();

        if ($hash === '' || !password_verify($current, $hash)) {
            View::render('password', ['error' => 'Текущий пароль неверен', 'saved' => false], 'kernel/Modules/admin/views');
            return;
        }
        if (strlen($new) < 6) {
            View::render('password', ['error' => 'Новый пароль — минимум 6 символов', 'saved' => false], 'kernel/Modules/admin/views');
            return;
        }
        if ($new !== $new2) {
            View::render('password', ['error' => 'Новые пароли не совпадают', 'saved' => false], 'kernel/Modules/admin/views');
            return;
        }

        \Kernel\Core\Database::conn()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $adminId]);

        session_regenerate_id(true);
        header('Location: /admin/password?saved=1');
        exit;
    }
}