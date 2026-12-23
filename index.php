<?php
/**
 * BloodLine Front Controller: routes all MVC pages through a single entry point.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/brevo.php';

require_once __DIR__ . '/app/Services/BrevoMailer.php';

require_once __DIR__ . '/app/Models/Donor.php';
require_once __DIR__ . '/app/Models/DonorDonation.php';
require_once __DIR__ . '/app/Models/BloodRequest.php';
require_once __DIR__ . '/app/Models/Admin.php';
require_once __DIR__ . '/app/Models/PasswordReset.php';
require_once __DIR__ . '/app/Models/ContactMessage.php';
require_once __DIR__ . '/app/Models/Hospital.php';

require_once __DIR__ . '/app/Controllers/BaseController.php';
require_once __DIR__ . '/app/Controllers/HomeController.php';
require_once __DIR__ . '/app/Controllers/DonorController.php';
require_once __DIR__ . '/app/Controllers/RequestController.php';
require_once __DIR__ . '/app/Controllers/AdminController.php';
require_once __DIR__ . '/app/Controllers/HospitalController.php';

BaseController::ensureSession();

$page = $_GET['page'] ?? 'home';

$isHospital = BaseController::isHospitalLoggedIn();
$isAuthenticated = BaseController::isDonorLoggedIn() || BaseController::isAdminLoggedIn() || $isHospital;
$isDonor = BaseController::isDonorLoggedIn();
$isAdmin = BaseController::isAdminLoggedIn();
$dashboardUrl = $isHospital
    ? 'index.php?page=hospital-dashboard'
    : ($isAdmin ? 'index.php?page=admin' : 'index.php?page=dashboard');
$isLogoutAction = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && in_array($_POST['action'] ?? '', ['logout', 'hospital_logout', 'admin_logout'], true);
$publicAuthPages = [
    'home',
    'portal',
    'register',
    'forgot-password',
    'reset-password',
    'admin',
    'hospital-register',
    'hospital-login',
];

if (
    $isAuthenticated
    && !$isLogoutAction
    && in_array($page, ['register', 'hospital-register', 'portal', 'hospital-login'], true)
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

if ($isHospital && $page === 'dashboard') {
    header('Location: index.php?page=hospital-dashboard');
    exit;
}

if (!$isAuthenticated && !in_array($page, $publicAuthPages, true)) {
    if ($page !== 'home') {
        $_SESSION['auth_notice'] = 'Please log in or sign up first to access BloodLine.';
    }
    if (!headers_sent()) {
        header('Location: index.php');
        exit;
    }
    $page = 'home';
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
    unset($_SESSION['auth_notice']);
    require __DIR__ . '/app/Views/auth.php';
    exit;
}

$conn = Database::getConnection();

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
    case 'forgot-password':
        (new DonorController($conn))->forgotPassword();
        break;
    case 'reset-password':
        (new DonorController($conn))->resetPassword();
        break;
    case 'requests':
        (new RequestController($conn))->index();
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
