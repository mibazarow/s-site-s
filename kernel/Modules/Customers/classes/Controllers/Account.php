<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Controllers;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Security\LoginThrottle;
use Kernel\Modules\Main\Mail\Mailer;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Customers\Models\Consent;
use Kernel\Modules\Customers\Models\Customer;
use Kernel\Modules\Customers\Services\PasswordResetMailer;
use Kernel\Modules\Sales\Models\Cart;

/**
 * Витрина Customers: регистрация, вход, выход, сброс пароля, профиль кабинета.
 * История заказов и повтор — зона модуля Sales (маршруты /account/orders, /account/reorder).
 * При входе/регистрации гостевая корзина мигрирует в аккаунт (Sales\Models\Cart::migrateGuestCart).
 */
class Account
{
    private const MIN_PASSWORD = 6;

    public function showRegisterForm(array $params = []): void
    {
        View::renderView('account/register', ['error' => '']);
    }

    public function showLoginForm(array $params = []): void
    {
        View::renderView('account/login', ['error' => '']);
    }

    public function registerCustomer(array $params = []): void
    {
        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некорректный email';
        if (strlen($password) < self::MIN_PASSWORD) $errors[] = 'Пароль минимум ' . self::MIN_PASSWORD . ' символов';
        if ($name === '') $errors[] = 'Укажите имя';
        if (Customer::hasEmail($email)) $errors[] = 'Такой email уже зарегистрирован';
        if (empty($_POST['consent'])) $errors[] = 'Нужно согласие на обработку персональных данных';

        if ($errors) {
            View::renderView('account/register', ['error' => implode('; ', $errors)]);
            return;
        }

        $id = Customer::registerCustomer($email, $password, $name, $phone);
        Consent::logConsent($id, null, 'registration');
        $this->completeLogin($id);
    }

    public function loginCustomer(array $params = []): void
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if (LoginThrottle::isBlocked('customer', $ip)) {
            View::renderView('account/login', ['error' => 'Слишком много неудачных попыток входа. Попробуйте через 15 минут.']);
            return;
        }

        $customer = Customer::verifyPassword(trim($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($customer) {
            LoginThrottle::reset('customer', $ip);
            $this->completeLogin((int)$customer['id']);
        }

        LoginThrottle::recordFailure('customer', $ip);
        View::renderView('account/login', ['error' => 'Неверный email или пароль']);
    }

    public function logoutCustomer(array $params = []): void
    {
        Auth::logoutCustomer();
        header('Location: /');
        exit;
    }

    public function showForgotForm(array $params = []): void
    {
        View::renderView('account/forgot', ['sent' => false, 'error' => '']);
    }

    public function requestReset(array $params = []): void
    {
        // почта отложена (решение 22): токены не создаём, показываем честную заглушку
        if (!Mailer::ENABLED) {
            View::renderView('account/forgot', ['sent' => false, 'error' => 'Почта временно недоступна: сброс по email приостановлен. Попробуйте позже.']);
            return;
        }
        $email = trim($_POST['email'] ?? '');
        $token = filter_var($email, FILTER_VALIDATE_EMAIL) ? Customer::createPasswordReset($email) : null;
        if ($token !== null) {
            $customer = Customer::getByEmail($email);
            $link = rtrim(Settings::getSetting('site_url', ''), '/') . '/reset?token=' . $token;
            PasswordResetMailer::send($email, (string)($customer['name'] ?? ''), $link);
        }
        // Не раскрываем, существует ли email — всегда «письмо отправлено» (анти-перебор)
        View::renderView('account/forgot', ['sent' => true, 'error' => '']);
    }

    public function showResetForm(array $params = []): void
    {
        $token = (string)($_GET['token'] ?? '');
        if (Customer::getByResetToken($token) === null) {
            View::renderView('account/forgot', ['sent' => false, 'error' => 'Ссылка недействительна или истекла. Запросите новую.']);
            return;
        }
        View::renderView('account/reset', ['token' => $token, 'error' => '']);
    }

    public function resetPassword(array $params = []): void
    {
        $token = (string)($_POST['token'] ?? '');
        $customer = Customer::getByResetToken($token);
        if ($customer === null) {
            View::renderView('account/forgot', ['sent' => false, 'error' => 'Ссылка недействительна или истекла.']);
            return;
        }
        $password = (string)($_POST['password'] ?? '');
        $password2 = (string)($_POST['password2'] ?? '');
        if (strlen($password) < self::MIN_PASSWORD) {
            View::renderView('account/reset', ['token' => $token, 'error' => 'Пароль минимум ' . self::MIN_PASSWORD . ' символов']);
            return;
        }
        if ($password !== $password2) {
            View::renderView('account/reset', ['token' => $token, 'error' => 'Пароли не совпадают']);
            return;
        }
        Customer::updatePassword((int)$customer['id'], $password);
        $this->completeLogin((int)$customer['id']);
    }

    public function showAccount(array $params = []): void
    {
        $customer = Customer::findById((int)Auth::getCustomerId());
        View::renderView('account/index', ['customer' => $customer]);
    }

    /**
     * Общий вход после регистрации/логина/сброса: сессия, перенос гостевой корзины, редирект.
     */
    private function completeLogin(int $customerId): void
    {
        Auth::setCustomer($customerId);
        Cart::migrateGuestCart($customerId);
        header('Location: /account');
        exit;
    }
}