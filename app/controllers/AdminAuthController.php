<?php

declare(strict_types=1);

final class AdminAuthController
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function showLogin(): void
    {
        if ($this->auth->hasRole('admin')) {
            header('Location: ' . base_url('/admin'));
            exit;
        }
        $pageTitle = 'ورود مدیر';
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);
        require dirname(__DIR__) . '/views/admin/login.php';
    }

    public function login(): void
    {
        Csrf::requireValid(isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : null);
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (!is_string($email) || !$this->auth->attempt($email, $password) || !$this->auth->hasRole('admin')) {
        if (RateLimiter::tooManyAttempts('admin-login', 5, 900)) {
            $_SESSION['login_error'] = 'تعداد تلاش‌های ورود بیش از حد مجاز است. ۱۵ دقیقه بعد دوباره تلاش کنید.';
            header('Location: ' . base_url('/admin/login'));
            exit;
        }
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (!is_string($email) || !$this->auth->attempt($email, $password) || !$this->auth->hasRole('admin')) {
            RateLimiter::hit('admin-login');
            $this->auth->logout();
            $_SESSION['login_error'] = 'ایمیل یا رمز عبور نادرست است.';
            header('Location: ' . base_url('/admin/login'));
            exit;
        }
        header('Location: ' . base_url('/admin'));
        exit;
    }

    public function logout(): void
    {
        Csrf::requireValid(isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : null);
        $this->auth->logout();
        header('Location: ' . base_url('/admin/login'));
        exit;
    }
}
