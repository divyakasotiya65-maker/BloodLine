<?php
/**
 * HospitalController: independent hospital registration, authentication, and dashboard.
 */
class HospitalController extends BaseController
{
    private Hospital $hospitalModel;
    private BloodRequest $requestModel;

    public function __construct(mysqli $conn)
    {
        $this->hospitalModel = new Hospital($conn);
        $this->requestModel = new BloodRequest($conn);
    }

    public function directory(): void
    {
        $this->render('hospitals/index', [
            'pageTitle' => 'Verified Hospitals | BloodLine',
            'activePage' => 'hospitals',
            'hospitals' => $this->hospitalModel->getVerified(),
        ]);
    }

    public function register(): void
    {
        self::ensureSession();
        $message = '';
        $messageType = '';
        $old = [
            'hospital_name' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
            'city' => '',
            'state' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($old as $key => $unused) {
                $old[$key] = trim((string)($_POST[$key] ?? ''));
            }

            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload and try again.';
                $messageType = 'error';
            } elseif (($_POST['action'] ?? '') !== 'hospital_register') {
                $message = 'Invalid registration request.';
                $messageType = 'error';
            } else {
                $result = $this->hospitalModel->register($_POST);
                $message = $result['message'];
                $messageType = $result['ok'] ? 'success' : 'error';
                if ($result['ok']) {
                    $old = array_fill_keys(array_keys($old), '');
                }
            }
        }

        $this->render('hospitals/register', [
            'pageTitle' => 'Register Hospital | BloodLine',
            'activePage' => 'hospital-register',
            'message' => $message,
            'messageType' => $messageType,
            'old' => $old,
        ]);
    }

    public function login(): void
    {
        self::ensureSession();

        if (self::isHospitalLoggedIn() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=hospital-dashboard');
            exit;
        }

        $message = '';
        $messageType = '';
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload and try again.';
                $messageType = 'error';
                if (($_POST['auth_entry'] ?? '') === '1') {
                    $_SESSION['auth_notice'] = $message;
                    header('Location: index.php');
                    exit;
                }
            } elseif (($_POST['action'] ?? '') === 'hospital_logout' && self::isHospitalLoggedIn()) {
                unset($_SESSION['hospital_id'], $_SESSION['hospital_name'], $_SESSION['user_role']);
                session_regenerate_id(true);
                header('Location: index.php');
                exit;
            } elseif (($_POST['action'] ?? '') === 'hospital_login') {
                $email = trim((string)($_POST['email'] ?? ''));
                $result = $this->hospitalModel->authenticate($email, (string)($_POST['password'] ?? ''));
                $message = $result['message'];
                $messageType = $result['ok'] ? 'success' : 'error';
                if (!$result['ok'] && ($_POST['auth_entry'] ?? '') === '1') {
                    $_SESSION['auth_notice'] = $message;
                    header('Location: index.php');
                    exit;
                }
                if ($result['ok']) {
                    $hospital = $result['hospital'];
                    session_regenerate_id(true);
                    unset(
                        $_SESSION['donor_id'],
                        $_SESSION['admin_id'],
                        $_SESSION['admin_username'],
                        $_SESSION['hospital_id'],
                        $_SESSION['hospital_name']
                    );
                    $_SESSION['hospital_id'] = (int)$hospital['id'];
                    $_SESSION['hospital_name'] = $hospital['hospital_name'];
                    $_SESSION['user_role'] = 'hospital';
                    header('Location: index.php?page=hospital-dashboard');
                    exit;
                }
            } else {
                $message = 'Invalid sign-in request.';
                $messageType = 'error';
            }
        }

        $this->render('hospitals/login', [
            'pageTitle' => 'Hospital Login | BloodLine',
            'activePage' => 'hospital-login',
            'message' => $message,
            'messageType' => $messageType,
            'email' => $email,
        ]);
    }

    public function dashboard(): void
    {
        self::ensureSession();
        if (!self::isHospitalLoggedIn()) {
            header('Location: index.php?page=hospital-login');
            exit;
        }

        $hospitalId = (int)$_SESSION['hospital_id'];
        $hospital = $this->hospitalModel->findById($hospitalId);
        if (!$hospital || $hospital['verification_status'] !== 'Verified') {
            unset($_SESSION['hospital_id'], $_SESSION['hospital_name'], $_SESSION['user_role']);
            session_regenerate_id(true);
            header('Location: index.php?page=hospital-login');
            exit;
        }

        $message = '';
        $messageType = '';
        $activeSection = trim((string)($_GET['section'] ?? 'requests'));
        if (!in_array($activeSection, ['requests', 'profile'], true)) {
            $activeSection = 'requests';
        }
        $oldRequest = [
            'patient_name' => '',
            'blood_group' => '',
            'units_needed' => '1',
            'contact_name' => '',
            'urgency' => 'Urgent',
            'required_date' => date('Y-m-d'),
            'notes' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload and try again.';
                $messageType = 'error';
            } elseif (($_POST['action'] ?? '') === 'hospital_update_profile') {
                $result = $this->hospitalModel->updateProfile($hospitalId, $_POST);
                $message = $result['message'];
                $messageType = $result['ok'] ? 'success' : 'error';
                $activeSection = 'profile';
                $hospital = $this->hospitalModel->findById($hospitalId) ?? $hospital;
                $_SESSION['hospital_name'] = $hospital['hospital_name'];
            } elseif (($_POST['action'] ?? '') === 'hospital_create_request') {
                foreach ($oldRequest as $key => $unused) {
                    $oldRequest[$key] = trim((string)($_POST[$key] ?? $oldRequest[$key]));
                }
                $requestData = $_POST;
                $requestData['hospital_name'] = $hospital['hospital_name'];
                $requestData['city'] = $hospital['city'];
                $requestData['state'] = $hospital['state'];
                $requestData['contact_phone'] = $hospital['phone'];
                $result = $this->requestModel->create($requestData, $hospitalId);
                $message = $result['message'];
                $messageType = $result['ok'] ? 'success' : 'error';
                if ($result['ok']) {
                    $oldRequest = [
                        'patient_name' => '',
                        'blood_group' => '',
                        'units_needed' => '1',
                        'contact_name' => '',
                        'urgency' => 'Urgent',
                        'required_date' => date('Y-m-d'),
                        'notes' => '',
                    ];
                }
            } else {
                $message = 'Invalid dashboard request.';
                $messageType = 'error';
            }
        }

        $this->render('hospitals/dashboard', [
            'pageTitle' => 'Hospital Dashboard | BloodLine',
            'activePage' => 'hospital-dashboard',
            'activeSection' => $activeSection,
            'message' => $message,
            'messageType' => $messageType,
            'hospital' => $hospital,
            'oldRequest' => $oldRequest,
            'requests' => $this->requestModel->getForHospital($hospitalId),
            'allowedGroups' => Donor::ALLOWED_GROUPS,
        ]);
    }
}
