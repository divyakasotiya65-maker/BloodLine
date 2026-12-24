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

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/brevo.php';

require_once __DIR__ . '/app/Services/BrevoMailer.php';
require_once __DIR__ . '/app/Services/RazorpayClient.php';

require_once __DIR__ . '/app/Models/RateLimiter.php';
require_once __DIR__ . '/app/Models/Donor.php';
require_once __DIR__ . '/app/Models/DonorDonation.php';
require_once __DIR__ . '/app/Models/BloodRequest.php';
require_once __DIR__ . '/app/Models/Admin.php';
require_once __DIR__ . '/app/Models/PasswordReset.php';
require_once __DIR__ . '/app/Models/PinSetupRequest.php';
require_once __DIR__ . '/app/Models/ContactMessage.php';
require_once __DIR__ . '/app/Models/Hospital.php';
require_once __DIR__ . '/app/Models/Payment.php';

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

BaseController::ensureSession();

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';

$isHospital = BaseController::isHospitalLoggedIn();
$isAuthenticated = BaseController::isDonorLoggedIn() || BaseController::isAdminLoggedIn() || $isHospital;
$isDonor = BaseController::isDonorLoggedIn();
$isAdmin = BaseController::isAdminLoggedIn();
$dashboardUrl = $isHospital
    ? 'index.php?page=hospital-dashboard'
    : ($isAdmin ? 'index.php?page=admin' : 'index.php?page=dashboard');
$isLogoutAction = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && in_array($_POST['action'] ?? '', ['logout', 'hospital_logout', 'admin_logout'], true);
$publicPages = [
    'home',
    'portal',
    'register',
    'setup-pin',
    'forgot-password',
    'reset-password',
    'admin',
    'hospital-register',
    'hospital-login',
    'hospitals',
    'support',
    'payment-order',
    'payment-verify',
    'payment-result',
    'payment-receipt',
];

if (
    $isAuthenticated
    && !$isLogoutAction
    && in_array($page, ['register', 'hospital-register', 'portal', 'hospital-login', 'setup-pin'], true)
) {
    header('Location: ' . $dashboardUrl);
    exit;
}

if ($isAuthenticated && !$isAdmin && $page === 'admin' && !$isLogoutAction) {
    header('Location: ' . $dashboardUrl);
    exit;
}

if ($page === 'hospital-dashboard' && !$isHospital) {
    header('Location: ' . ($isAuthenticated ? $dashboardUrl : 'index.php?page=hospital-login'));
    exit;
}

// The donor dashboard belongs to donors only.
if ($page === 'dashboard' && ($isHospital || $isAdmin)) {
    header('Location: ' . $dashboardUrl);
    exit;
}

if (!$isAuthenticated && !in_array($page, $publicPages, true)) {
    $_SESSION['auth_notice'] = 'Please log in or sign up first to access BloodLine.';
    header('Location: index.php');
    exit;
}

if (
    !$isAuthenticated
    && (
        $page === 'home'
        || (
            in_array($page, ['portal', 'hospital-login', 'admin'], true)
            && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
        )
    )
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

$conn = Database::getConnection();
// Keep MySQL's clock in step with PHP, so "today" and expiry times agree.
$conn->query("SET time_zone = '+05:30'");

switch ($page) {
    case 'hospitals':
        (new HospitalController($conn))->directory();
        break;
    case 'hospital-register':
        (new HospitalController($conn))->register();
        break;
    case 'hospital-login':
        (new HospitalController($conn))->login();
        break;
    case 'hospital-dashboard':
        (new HospitalController($conn))->dashboard();
        break;
    case 'register':
        (new DonorController($conn))->register();
        break;
    case 'search':
        (new DonorController($conn))->search();
        break;
    case 'portal':
        (new DonorController($conn))->portal();
        break;
    case 'dashboard':
        (new DonorController($conn))->dashboard();
        break;
    case 'setup-pin':
        (new DonorController($conn))->setupPin();
        break;
    case 'forgot-password':
        (new DonorController($conn))->forgotPassword();
        break;
    case 'reset-password':
        (new DonorController($conn))->resetPassword();
        break;
    case 'requests':
        (new RequestController($conn))->index();
        break;
    case 'support':
        (new PaymentController($conn))->support();
        break;
    case 'payment-order':
        (new PaymentController($conn))->createOrder();
        break;
    case 'payment-verify':
        (new PaymentController($conn))->verify();
        break;
    case 'payment-result':
        (new PaymentController($conn))->result();
        break;
    case 'payment-receipt':
        (new PaymentController($conn))->receipt();
        break;
    case 'about':
        (new HomeController($conn))->about();
        break;
    case 'contact':
        (new HomeController($conn))->contact();
        break;
    case 'admin':
        (new AdminController($conn))->index();
        break;
    case 'home':
    default:
        (new HomeController($conn))->index();
        break;
}
