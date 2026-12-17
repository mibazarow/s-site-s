<?php
declare(strict_types=1);

namespace Controllers;

use Auth;
use Csrf;
use Database;
use View;

class Account
{
    public function registerForm(array $params = []): void
    {
        View::render('account/register', ['error' => '', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function loginForm(array $params = []): void
    {
        View::render('account/login', ['error' => '', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function register(array $params = []): void
    {
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некорректный email';
        if (strlen($password) < 6) $errors[] = 'Пароль минимум 6 символов';
        if ($name === '') $errors[] = 'Укажите имя';
        if (\Customer::emailExists($email)) $errors[] = 'Такой email уже зарегистрирован';

        if ($errors) {
            View::render('account/register', ['error' => implode('; ', $errors), 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
            return;
        }

        $id = \Customer::create($email, $password, $name, $phone);
        $_SESSION['customer_id'] = $id;
        \Cart::migrateGuestToCustomer($id);

        header('Location: /account');
        exit;
    }

    public function login(array $params = []): void
    {
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        if (Auth::loginCustomer(trim($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
            \Cart::migrateGuestToCustomer(Auth::customerId());
            header('Location: /account');
            exit;
        }

        View::render('account/login', ['error' => 'Неверный email или пароль', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function logout(array $params = []): void
    {
        Auth::logoutCustomer();
        header('Location: /');
        exit;
    }

    public function forgotForm(array $params = []): void
    {
        View::render('account/forgot', ['sent' => false, 'error' => '', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function forgot(array $params = []): void
    {
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }
        $email = trim($_POST['email'] ?? '');
        $token = filter_var($email, FILTER_VALIDATE_EMAIL) ? \Customer::createPasswordReset($email) : null;
        if ($token !== null) {
            $customer = \Customer::byEmail($email);
            $link = rtrim(\Settings::get('site_url', ''), '/') . '/reset?token=' . $token;
            \Mailer::sendPasswordReset($email, (string)($customer['name'] ?? ''), $link);
        }
        // Не раскрываем, существует ли email — всегда «письмо отправлено» (анти-перебор)
        View::render('account/forgot', ['sent' => true, 'error' => '', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function resetForm(array $params = []): void
    {
        $token = (string)($_GET['token'] ?? '');
        if (\Customer::byResetToken($token) === null) {
            View::render('account/forgot', ['sent' => false, 'error' => 'Ссылка недействительна или истекла. Запросите новую.', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
            return;
        }
        View::render('account/reset', ['token' => $token, 'error' => '', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function reset(array $params = []): void
    {
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }
        $token = (string)($_POST['token'] ?? '');
        $customer = \Customer::byResetToken($token);
        if ($customer === null) {
            View::render('account/forgot', ['sent' => false, 'error' => 'Ссылка недействительна или истекла.', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
            return;
        }
        $password = (string)($_POST['password'] ?? '');
        $password2 = (string)($_POST['password2'] ?? '');
        if (strlen($password) < 6) {
            View::render('account/reset', ['token' => $token, 'error' => 'Пароль минимум 6 символов', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
            return;
        }
        if ($password !== $password2) {
            View::render('account/reset', ['token' => $token, 'error' => 'Пароли не совпадают', 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
            return;
        }
        \Customer::updatePassword((int)$customer['id'], $password);
        $_SESSION['customer_id'] = (int)$customer['id'];
        \Cart::migrateGuestToCustomer((int)$customer['id']);
        header('Location: /account');
        exit;
    }

    public function index(array $params = []): void
    {
        if (!Auth::isCustomer()) {
            header('Location: /login');
            exit;
        }

        $customer = \Customer::byId(Auth::customerId());
        View::render('account/index', ['customer' => $customer, 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function orders(array $params = []): void
    {
        if (!Auth::isCustomer()) {
            header('Location: /login');
            exit;
        }

        $stmt = Database::conn()->prepare(
            'SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC'
        );
        $stmt->execute([Auth::customerId()]);

        View::render('account/orders', ['orders' => $stmt->fetchAll(), 'menu' => \Category::menu(), 'cart_count' => \Cart::count()], 'themes/default');
    }

    public function reorder(array $params = []): void
    {
        if (!Auth::isCustomer()) {
            header('Location: /login');
            exit;
        }
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        $stmt = Database::conn()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);

        foreach ($stmt->fetchAll() as $item) {
            if ($item['product_id']) {
                \Cart::add((int)$item['product_id'], (int)$item['qty']);
            }
        }

        header('Location: /korzina');
        exit;
    }
}