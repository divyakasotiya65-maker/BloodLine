<?php
/**
 * HospitalController: independent hospital registration, authentication, and dashboard.
 */
class HospitalController extends BaseController
{
    private Hospital $hospitalModel;
    private BloodRequest $requestModel;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->hospitalModel = new Hospital($conn);
        $this->requestModel = new BloodRequest($conn);
        $this->limiter = new RateLimiter($conn);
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
        $flash = self::takeFlash();
        $message = $flash['message'];
        $messageType = $flash['type'];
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
                if ($result['ok']) {
                    self::flash('success', $result['message']);
                    self::redirect('index.php?page=hospital-register');
                }
                $message = $result['message'];
                $messageType = 'error';
            }
        }

        $this->render('hospitals/register', [
            'pageTitle' => 'Register Hospital | BloodLine',
            'activePage' => 'hospital-register',
            'states' => Donor::STATES,
            'message' => $message,
            'messageType' => $messageType,
            'old' => $old,
        ]);
    }

    /** GET requests never reach this method: index.php shows the shared login page instead. */
    public function login(): void
    {
        self::ensureSession();
        $action = $_POST['action'] ?? '';
        $fromSharedLogin = ($_POST['auth_entry'] ?? '') === '1';
        $email = '';

        if (!self::verifyCsrf()) {
            $message = 'Security verification failed. Please reload and try again.';
        } elseif ($action === 'hospital_logout') {
            self::signOut();
            self::redirect('index.php');
        } elseif ($action === 'hospital_login') {
            $email = trim((string)($_POST['email'] ?? ''));
            $message = $this->limiter->guardLogin('hospital', $email, self::clientIp());
            if ($message === null) {
                $result = $this->hospitalModel->authenticate($email, (string)($_POST['password'] ?? ''));
                if ($result['ok']) {
                    $this->limiter->loginSucceeded('hospital', $email);
                    self::signIn('hospital', $result['hospital']['id'], $result['hospital']['hospital_name']);
                    self::redirect('index.php?page=hospital-dashboard');
                }
                $message = $result['message'];
            }
        } else {
            $message = 'Invalid sign-in request.';
        }

        if ($fromSharedLogin) {
            self::redirectToLogin($message, 'hospital');
        }

        $this->render('hospitals/login', [
            'pageTitle' => 'Hospital Login | BloodLine',
            'activePage' => 'hospital-login',
            'message' => $message,
            'messageType' => 'error',
            'email' => $email,
        ]);
    }

    public function dashboard(): void
    {
        self::ensureSession();
        if (!self::isHospitalLoggedIn()) {
            self::redirect('index.php?page=hospital-login');
        }

        // Checked on every visit, so revoking a hospital ends its access immediately.
        $hospitalId = (int)$_SESSION['hospital_id'];
        $hospital = $this->hospitalModel->findById($hospitalId);
        if (!$hospital || $hospital['verification_status'] !== 'Verified') {
            self::signOut();
            self::redirectToLogin('This hospital account is not verified at the moment. Please contact BloodLine support.', 'hospital');
        }

        $flash = self::takeFlash();
        $message = $flash['message'];
        $messageType = $flash['type'];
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
            $action = $_POST['action'] ?? '';
            $result = ['ok' => false, 'message' => 'Invalid dashboard request.'];

            if (!self::verifyCsrf()) {
                $result['message'] = 'Security verification failed. Please reload and try again.';
            } elseif ($action === 'hospital_update_profile') {
                $activeSection = 'profile';
                $result = $this->hospitalModel->updateProfile($hospitalId, $_POST);
                if ($result['ok']) {
                    $_SESSION['hospital_name'] = trim((string)$_POST['hospital_name']);
                } else {
                    // Keep what was typed so it can be corrected.
                    foreach (['hospital_name', 'email', 'phone', 'address', 'city', 'state'] as $key) {
                        $hospital[$key] = trim((string)($_POST[$key] ?? ''));
                    }
                }
            } elseif ($action === 'hospital_close_request') {
                $activeSection = 'requests';
                $requestId = (int)($_POST['request_id'] ?? 0);
                $result = $this->requestModel->closeForHospital($requestId, $hospitalId)
                    ? ['ok' => true, 'message' => "Request #{$requestId} closed as fulfilled."]
                    : ['ok' => false, 'message' => 'That request is already closed or does not belong to your hospital.'];
            } elseif ($action === 'hospital_create_request') {
                $activeSection = 'requests';
                foreach ($oldRequest as $key => $unused) {
                    $oldRequest[$key] = trim((string)($_POST[$key] ?? $oldRequest[$key]));
                }
                // Identity and location always come from the verified profile, not from the form.
                $requestData = $_POST;
                $requestData['hospital_name'] = $hospital['hospital_name'];
                $requestData['city'] = $hospital['city'];
                $requestData['state'] = $hospital['state'];
                $requestData['contact_phone'] = $hospital['phone'];
                $result = $this->requestModel->create($requestData, $hospitalId);
            }

            if ($result['ok']) {
                // Redirect so refreshing the page does not repeat the action.
                self::flash('success', $result['message']);
                self::redirect('index.php?page=hospital-dashboard&section=' . $activeSection);
            }
            $message = $result['message'];
            $messageType = 'error';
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
            'states' => Donor::STATES,
        ]);
    }
}
