<?php
/**
 * BloodLine Front Controller: routes all MVC pages through a single entry point.
 */

// Buffer output so stray whitespace in a host-only config file cannot stop sessions or redirects.
ob_start();
date_default_timezone_set('Asia/Kolkata');

// Optional settings: the site still works when these files are missing.
foreach (['app', 'razorpay'] as $optionalConfig) {
    if (is_file(__DIR__ . "/config/{$optionalConfig}.php")) {
        require_once __DIR__ . "/config/{$optionalConfig}.php";
    }
}
$isDebug = defined('APP_DEBUG') && APP_DEBUG === true;
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');

// On your own computer, config/database.local.php is used when it exists, so that
// config/database.php can keep the details of the live site.
$isLocalSite = preg_match('/^(localhost|127\.0\.0\.1|192\.168\.\d+\.\d+|\[::1\])(:\d+)?$/i', (string)($_SERVER['HTTP_HOST'] ?? '')) === 1;
require_once $isLocalSite && is_file(__DIR__ . '/config/database.local.php')
    ? __DIR__ . '/config/database.local.php'
    : __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/brevo.php';

require_once __DIR__ . '/app/Services/BrevoMailer.php';
require_once __DIR__ . '/app/Services/RazorpayClient.php';

require_once __DIR__ . '/app/Models/RateLimiter.php';
require_once __DIR__ . '/app/Models/BloodCompatibility.php';
require_once __DIR__ . '/app/Models/Donor.php';
require_once __DIR__ . '/app/Models/DonorDonation.php';
require_once __DIR__ . '/app/Models/BloodRequest.php';
require_once __DIR__ . '/app/Models/Admin.php';
require_once __DIR__ . '/app/Models/PasswordReset.php';
require_once __DIR__ . '/app/Models/PinSetupRequest.php';
require_once __DIR__ . '/app/Models/ContactMessage.php';
require_once __DIR__ . '/app/Models/Hospital.php';
require_once __DIR__ . '/app/Models/Payment.php';

require_once __DIR__ . '/app/Views/Ui.php';

require_once __DIR__ . '/app/Controllers/BaseController.php';
require_once __DIR__ . '/app/Controllers/HomeController.php';
require_once __DIR__ . '/app/Controllers/DonorController.php';
require_once __DIR__ . '/app/Controllers/RequestController.php';
require_once __DIR__ . '/app/Controllers/AdminController.php';
require_once __DIR__ . '/app/Controllers/HospitalController.php';
require_once __DIR__ . '/app/Controllers/PaymentController.php';

set_exception_handler(static function (Throwable $exception) use ($isDebug): void {
    error_log('BloodLine error: ' . $exception);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    $debugDetails = $isDebug ? (string)$exception : '';
    require __DIR__ . '/app/Views/pages/error.php';
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// No form sends lists, so "name[]=x" is always tampering. Dropping it here keeps text functions safe.
$_GET = array_filter($_GET, 'is_string');
$_POST = array_filter($_POST, 'is_string');

$routes = [
    'home'               => [HomeController::class, 'index'],
    'about'              => [HomeController::class, 'about'],
    'contact'            => [HomeController::class, 'contact'],
    'privacy'            => [HomeController::class, 'privacy'],
    'compatibility'      => [HomeController::class, 'compatibility'],
    'register'           => [DonorController::class, 'register'],
    'search'             => [DonorController::class, 'search'],
    'portal'             => [DonorController::class, 'portal'],
    'dashboard'          => [DonorController::class, 'dashboard'],
    'setup-pin'          => [DonorController::class, 'setupPin'],
    'forgot-password'    => [DonorController::class, 'forgotPassword'],
    'reset-password'     => [DonorController::class, 'resetPassword'],
    'requests'           => [RequestController::class, 'index'],
    'hospitals'          => [HospitalController::class, 'directory'],
    'hospital-register'  => [HospitalController::class, 'register'],
    'hospital-login'     => [HospitalController::class, 'login'],
    'hospital-dashboard' => [HospitalController::class, 'dashboard'],
    'hospital-forgot-password' => [HospitalController::class, 'forgotPassword'],
    'hospital-reset-password'  => [HospitalController::class, 'resetPassword'],
    'support'            => [PaymentController::class, 'support'],
    'payment-order'      => [PaymentController::class, 'createOrder'],
    'payment-verify'     => [PaymentController::class, 'verify'],
    'payment-result'     => [PaymentController::class, 'result'],
    'payment-receipt'    => [PaymentController::class, 'receipt'],
    'admin'              => [AdminController::class, 'index'],
];
// Every other page needs a login.
$publicPages = [
    'home', 'about', 'contact', 'privacy', 'compatibility', 'hospitals',
    'portal', 'register', 'setup-pin', 'forgot-password', 'reset-password',
    'hospital-register', 'hospital-login', 'hospital-forgot-password', 'hospital-reset-password', 'admin',
    'support', 'payment-order', 'payment-verify', 'payment-result', 'payment-receipt',
];

BaseController::ensureSession();

$page = (string)($_GET['page'] ?? 'home');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$conn = null;

/** Opened only when needed: the login page works without the database. */
$connect = static function () use (&$conn): mysqli {
    if ($conn === null) {
        $conn = Database::getConnection();
        // Keep MySQL's clock in step with PHP, so "today" and expiry times agree.
        $conn->query("SET time_zone = '+05:30'");
    }
    return $conn;
};

// Checked on every visit, so a blocked or deleted account loses access immediately.
if (BaseController::currentRole() !== 'guest') {
    BaseController::requireActiveAccount($connect());
}

$role = BaseController::currentRole();
$isAuthenticated = $role !== 'guest';
$dashboardUrl = BaseController::dashboardUrl();
$isLogoutAction = $isPost && in_array($_POST['action'] ?? '', ['logout', 'hospital_logout', 'admin_logout'], true);

if (!isset($routes[$page])) {
    (new HomeController($connect()))->notFound();
    exit;
}

if (
    $isAuthenticated
    && !$isLogoutAction
    && (
        in_array($page, ['register', 'hospital-register', 'portal', 'hospital-login', 'setup-pin'], true)
        // Each dashboard belongs to one role only.
        || ($page === 'admin' && $role !== 'admin')
        || ($page === 'dashboard' && $role !== 'donor')
        || ($page === 'hospital-dashboard' && $role !== 'hospital')
    )
) {
    header('Location: ' . $dashboardUrl);
    exit;
}

if (!$isAuthenticated && !in_array($page, $publicPages, true)) {
    if ($page === 'hospital-dashboard') {
        $_SESSION['auth_role'] = 'hospital';
    }
    $_SESSION['auth_notice'] = 'Please log in or sign up first to open that page.';
    header('Location: index.php');
    exit;
}

if (
    !$isAuthenticated
    && ($page === 'home' || (!$isPost && in_array($page, ['portal', 'hospital-login', 'admin'], true)))
) {
    $authNotice = (string)($_SESSION['auth_notice'] ?? '');
    $authRole = (string)($_SESSION['auth_role'] ?? '');
    unset($_SESSION['auth_notice'], $_SESSION['auth_role']);
    if ($authRole === '') {
        $authRole = ['hospital-login' => 'hospital', 'admin' => 'admin'][$page] ?? 'donor';
    }
    require __DIR__ . '/app/Views/auth.php';
    exit;
}

[$controller, $method] = $routes[$page];
(new $controller($connect()))->$method();
