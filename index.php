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

require_once __DIR__ . '/app/Controllers/BaseController.php';
require_once __DIR__ . '/app/Controllers/HomeController.php';
require_once __DIR__ . '/app/Controllers/DonorController.php';
require_once __DIR__ . '/app/Controllers/RequestController.php';
require_once __DIR__ . '/app/Controllers/AdminController.php';

BaseController::ensureSession();

$conn = Database::getConnection();
$page = $_GET['page'] ?? 'home';

switch ($page) {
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
