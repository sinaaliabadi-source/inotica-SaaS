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
require $root . '/app/core/RateLimiter.php';
require $root . '/app/core/ZarinpalGateway.php';
require $root . '/app/core/Notifier.php';
require $root . '/app/models/Product.php';
require $root . '/app/models/Seller.php';
require $root . '/app/models/Need.php';
require $root . '/app/models/Lead.php';
require $root . '/app/models/AdminRepository.php';
require $root . '/app/models/Order.php';
require $root . '/app/controllers/AdminAuthController.php';
require $root . '/app/controllers/PublicController.php';
require $root . '/app/controllers/AdminController.php';
require $root . '/app/controllers/CheckoutController.php';

$db = Database::connection($config['database']);
$authController = new AdminAuthController(new Auth($db));
$auth = new Auth($db);
$publicController = new PublicController($db, $auth);
$adminController = new AdminController($db, $auth, $config);
$checkoutController = new CheckoutController($db, $config);
$router = new Router();
$router->get('/', [$publicController, 'home']);
$router->get('/products', [$publicController, 'products']);
$router->get('/product/{slug}', [$publicController, 'product']);
$router->post('/product/{slug}/question', [$publicController, 'askSeller']);
$router->get('/seller/{slug}', [$publicController, 'seller']);
$router->get('/needs', [$publicController, 'needs']);
$router->post('/needs', [$publicController, 'createNeed']);
$router->post('/needs/proposal', [$publicController, 'proposal']);
$router->get('/become-a-seller', [$publicController, 'becomeSeller']);
$router->post('/become-a-seller', [$publicController, 'sellerLead']);
$router->post('/consultation', [$publicController, 'consultation']);
$router->post('/checkout', [$checkoutController, 'checkout']);
$router->get('/payment/callback', [$checkoutController, 'callback']);
$router->get('/order/track', [$checkoutController, 'trackingForm']);
$router->post('/order/track', [$checkoutController, 'track']);
$router->get('/download/{token}', [$checkoutController, 'download']);
$router->get('/admin/login', [$authController, 'showLogin']);
$router->post('/admin/login', [$authController, 'login']);
$router->post('/admin/logout', [$authController, 'logout']);
$router->get('/admin', [$adminController, 'dashboard']);
$router->get('/admin/products', [$adminController, 'products']);
$router->get('/admin/products/create', [$adminController, 'createProduct']);
$router->post('/admin/products', [$adminController, 'storeProduct']);
$router->get('/admin/products/{id}/edit', [$adminController, 'editProduct']);
$router->post('/admin/products/{id}', [$adminController, 'updateProduct']);
$router->post('/admin/products/{id}/archive', [$adminController, 'archiveProduct']);
$router->post('/admin/products/{id}/file', [$adminController, 'uploadProductFile']);
$router->get('/admin/products/{id}/evaluation', [$adminController, 'evaluation']);
$router->post('/admin/products/{id}/evaluation', [$adminController, 'saveEvaluation']);
$router->get('/admin/sellers', [$adminController, 'sellers']);
$router->post('/admin/sellers/{id}/status', [$adminController, 'sellerStatus']);
$router->post('/admin/sellers/{id}/verification', [$adminController, 'sellerVerification']);
$router->get('/admin/orders', [$adminController, 'orders']);
$router->post('/admin/orders/{id}/status', [$adminController, 'orderStatus']);
$router->get('/admin/needs', [$adminController, 'needs']);
$router->post('/admin/needs/{id}/status', [$adminController, 'needStatus']);
$router->get('/admin/needs/{id}/proposals', [$adminController, 'proposals']);
$router->post('/admin/proposals/{id}/status', [$adminController, 'proposalStatus']);
$router->get('/admin/leads', [$adminController, 'leads']);
$router->post('/admin/leads/{id}/status', [$adminController, 'leadStatus']);
$router->get('/admin/reviews', [$adminController, 'reviews']);
$router->post('/admin/reviews/{id}/status', [$adminController, 'reviewStatus']);
$router->get('/admin/tickets', [$adminController, 'tickets']);
$router->get('/admin/tickets/{id}', [$adminController, 'ticket']);
$router->post('/admin/tickets/{id}/reply', [$adminController, 'replyTicket']);
$router->post('/admin/tickets/{id}/status', [$adminController, 'ticketStatus']);
$router->get('/admin/settings', [$adminController, 'settings']);
$router->post('/admin/settings', [$adminController, 'saveSettings']);
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
