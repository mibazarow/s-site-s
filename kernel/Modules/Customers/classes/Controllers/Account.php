<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Controllers;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Mail\Mailer;
use Kernel\Modules\Main\Security\LoginThrottle;
use Kernel\Modules\Main\Security\Password;
use Kernel\Modules\Main\Security\RateLimiter;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\Text\Input;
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
    private const REGISTER_MAX = 10; // попыток регистрации с IP за час
    private const FORGOT_MAX = 5;     // запросов сброса с IP за 15 минут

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
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if (RateLimiter::isLimited('register', $ip, self::REGISTER_MAX, 3600)) {
            View::renderView('account/register', ['error' => 'Слишком много попыток регистрации. Попробуйте позже.']);
            return;
        }
        RateLimiter::hit('register', $ip, 3600);

        $email = Input::str($_POST['email'] ?? '', 255);
        $password = is_string($_POST['password'] ?? null) ? (string)$_POST['password'] : '';
        $name = Input::str($_POST['name'] ?? '', 255);
        $phone = Input::str($_POST['phone'] ?? '', 50);

        $errors = [];
        if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некорректный email';
        if ($name === null || $name === '') $errors[] = 'Укажите имя';
        if ($phone === null) $errors[] = 'Слишком длинный телефон';
        $policyError = Password::validate($password);
        if ($policyError !== null) $errors[] = $policyError;
        if ($email !== null && $email !== '' && Customer::hasEmail($email)) {
            $errors[] = 'Не удалось создать аккаунт. Если email уже используется, войдите или восстановите пароль.';
        }
        if (empty($_POST['consent'])) $errors[] = 'Нужно согласие на обработку персональных данных';

        if ($errors) {
            View::renderView('account/register', ['error' => implode('; ', $errors)]);
            return;
        }

        try {
            $id = Model::transaction(static function () use ($email, $password, $name, $phone): int {
                $id = Customer::registerCustomer((string)$email, $password, (string)$name, (string)$phone);
                Consent::logConsent($id, null, 'registration');
                return $id;
            });
        } catch (\PDOException $ex) {
            error_log('[Account] ошибка регистрации: ' . $ex->getMessage());
            View::renderView('account/register', ['error' => 'Не удалось создать аккаунт. Проверьте данные или войдите в существующий аккаунт.']);
            return;
        }
        $this->completeLogin($id, 1);
    }

    public function loginCustomer(array $params = []): void
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $email = Input::str($_POST['email'] ?? '', 255) ?? '';
        $password = is_string($_POST['password'] ?? null) ? (string)$_POST['password'] : '';
        if (LoginThrottle::isBlocked('customer', $ip, $email)) {
            View::renderView('account/login', ['error' => 'Слишком много неудачных попыток входа. Попробуйте через 15 минут.']);
            return;
        }

        $customer = $email !== '' ? Customer::verifyPassword($email, $password) : null;
        if ($customer === null && $email === '') {
            Password::dummyVerify($password);
        }
        if ($customer) {
            LoginThrottle::reset('customer', $ip, $email);
            $this->completeLogin((int)$customer['id'], (int)($customer['auth_version'] ?? 1));
        }

        LoginThrottle::recordFailure('customer', $ip, $email);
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
        // почта выключена в настройках: токены не создаём, показываем честную заглушку
        if (!Mailer::isEnabled()) {
            View::renderView('account/forgot', ['sent' => false, 'error' => 'Почта временно недоступна: сброс по email приостановлен. Попробуйте позже.']);
            return;
        }
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $email = Input::str($_POST['email'] ?? '', 255) ?? '';
        $emailKey = mb_strtolower($email);
        $limited = RateLimiter::isLimited('forgot', $ip, self::FORGOT_MAX, 900)
            || ($emailKey !== '' && RateLimiter::isLimited('forgot:email', $emailKey, 3, 900));
        if (!$limited) {
            RateLimiter::hit('forgot', $ip, 900);
            if ($emailKey !== '') {
                RateLimiter::hit('forgot:email', $emailKey, 900);
            }
            $token = filter_var($email, FILTER_VALIDATE_EMAIL) ? Customer::createPasswordReset($email) : null;
            if ($token !== null) {
                $customer = Customer::getByEmail($email);
                $link = rtrim(Settings::getSetting('site_url', ''), '/') . '/reset?token=' . $token;
                PasswordResetMailer::send($email, (string)($customer['name'] ?? ''), $link);
            }
        }
        // Не раскрываем, существует ли email — всегда «письмо отправлено» (анти-перебор)
        View::renderView('account/forgot', ['sent' => true, 'error' => '']);
    }

    public function showResetForm(array $params = []): void
    {
        $token = Input::str($_GET['token'] ?? '', 128) ?? '';
        if (Customer::getByResetToken($token) === null) {
            View::renderView('account/forgot', ['sent' => false, 'error' => 'Ссылка недействительна или истекла. Запросите новую.']);
            return;
        }
        View::renderView('account/reset', ['token' => $token, 'error' => '']);
    }

    public function resetPassword(array $params = []): void
    {
        $token = Input::str($_POST['token'] ?? '', 128) ?? '';
        $customer = Customer::getByResetToken($token);
        if ($customer === null) {
            View::renderView('account/forgot', ['sent' => false, 'error' => 'Ссылка недействительна или истекла.']);
            return;
        }
        $password = is_string($_POST['password'] ?? null) ? (string)$_POST['password'] : '';
        $password2 = is_string($_POST['password2'] ?? null) ? (string)$_POST['password2'] : '';
        $policyError = Password::validate($password);
        if ($policyError !== null) {
            View::renderView('account/reset', ['token' => $token, 'error' => $policyError]);
            return;
        }
        if ($password !== $password2) {
            View::renderView('account/reset', ['token' => $token, 'error' => 'Пароли не совпадают']);
            return;
        }
        $version = Customer::updatePassword((int)$customer['id'], $password);
        $this->completeLogin((int)$customer['id'], $version);
    }

    public function showAccount(array $params = []): void
    {
        $customer = Customer::findById((int)Auth::getCustomerId());
        View::renderView('account/index', ['customer' => $customer]);
    }

    /**
     * Общий вход после регистрации/логина/сброса: сессия, перенос гостевой корзины, редирект.
     */
    private function completeLogin(int $customerId, int $authVersion = 1): void
    {
        Auth::setCustomer($customerId, $authVersion);
        Cart::migrateGuestCart($customerId);
        header('Location: /account');
        exit;
    }
}
