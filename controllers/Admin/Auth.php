<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Csrf;
use View;

class Auth
{
    public function loginForm(array $params = []): void
    {
        if (\Auth::isAdmin()) {
            header('Location: /admin');
            exit;
        }
        View::render('login', ['error' => ''], 'admin/views', false);
    }

    public function login(array $params = []): void
    {
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        if (\Auth::loginAdmin(trim($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''))) {
            header('Location: /admin');
            exit;
        }

        View::render('login', ['error' => 'Неверный логин или пароль'], 'admin/views', false);
    }

    public function logout(array $params = []): void
    {
        \Auth::logoutAdmin();
        header('Location: /admin/login');
        exit;
    }

    public function passwordForm(array $params = []): void
    {
        \Auth::requireAdmin();
        View::render('password', ['error' => '', 'saved' => !empty($_GET['saved'])], 'admin/views');
    }

    public function changePassword(array $params = []): void
    {
        \Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $current = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        $new2 = (string)($_POST['password2'] ?? '');
        $adminId = (int)($_SESSION['admin_id'] ?? 0);

        $stmt = \Database::conn()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$adminId]);
        $hash = (string)$stmt->fetchColumn();

        if ($hash === '' || !password_verify($current, $hash)) {
            View::render('password', ['error' => 'Текущий пароль неверен', 'saved' => false], 'admin/views');
            return;
        }
        if (strlen($new) < 6) {
            View::render('password', ['error' => 'Новый пароль — минимум 6 символов', 'saved' => false], 'admin/views');
            return;
        }
        if ($new !== $new2) {
            View::render('password', ['error' => 'Новые пароли не совпадают', 'saved' => false], 'admin/views');
            return;
        }

        \Database::conn()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $adminId]);

        session_regenerate_id(true);
        header('Location: /admin/password?saved=1');
        exit;
    }
}