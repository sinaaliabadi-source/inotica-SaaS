<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('فایل config/config.php پیدا نشد. config.sample.php را کپی و تنظیم کنید.');
}

$config = require $configFile;
$GLOBALS['config'] = $config;
date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Tehran');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name($config['session']['name'] ?? 'inotica_session');
session_set_cookie_params([
    'lifetime' => (int) ($config['session']['lifetime'] ?? 7200),
    'path' => '/',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require $root . '/app/core/helpers.php';
require $root . '/app/core/Database.php';
require $root . '/app/core/Router.php';
require $root . '/app/core/Csrf.php';
require $root . '/app/core/Auth.php';
require $root . '/app/controllers/AdminAuthController.php';

$db = Database::connection($config['database']);
$authController = new AdminAuthController(new Auth($db));
$router = new Router();
$router->get('/admin/login', [$authController, 'showLogin']);
$router->post('/admin/login', [$authController, 'login']);
$router->get('/product/{slug}', static function (string $slug): void {
    http_response_code(501);
    echo e('محصول «' . $slug . '» در فاز بعدی تکمیل می‌شود.');
});
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
