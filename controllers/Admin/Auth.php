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
}