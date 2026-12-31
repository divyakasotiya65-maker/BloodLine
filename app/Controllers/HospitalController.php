<?php
/**
 * HospitalController: independent hospital registration, authentication, and dashboard.
 */
class HospitalController extends BaseController
{
    private const HOSPITALS_PER_PAGE = 18;

    private Hospital $hospitalModel;
    private BloodRequest $requestModel;
    private RateLimiter $limiter;
    private PasswordReset $passwordResetModel;

    public function __construct(mysqli $conn)
    {
        $this->hospitalModel = new Hospital($conn);
        $this->requestModel = new BloodRequest($conn);
        $this->limiter = new RateLimiter($conn);
        $this->passwordResetModel = new PasswordReset($conn, 'hospital');
    }

    /** The public list of registered hospitals. Blocked hospitals never appear. */
    public function directory(): void
    {
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'state' => trim($_GET['state'] ?? ''),
            'verified' => ($_GET['verified'] ?? '') === '1' ? '1' : '',
        ];
        $page = self::pageNumber();
        $result = $this->hospitalModel->getDirectory($filters, $page, self::HOSPITALS_PER_PAGE);
        $this->render('hospitals/index', [
            'pageTitle' => 'Registered Hospitals | BloodLine',
            'activePage' => 'hospitals',
            'states' => Donor::STATES,
            'filters' => $filters,
            'hospitals' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => self::HOSPITALS_PER_PAGE,
        ]);
    }

    /** A new hospital is logged in at once. It stays without the Verified badge until an administrator checks it. */
    public function register(): void
    {
        $message = '';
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
                $message = 'This page has expired. Please enter your password again and submit the form.';
            } else {
                $message = (string)$this->limiter->guardSignup(self::clientIp());
                if ($message === '') {
                    $result = $this->hospitalModel->register($_POST);
                    if ($result['ok']) {
                        // signIn() also replaces the session ID.
                        self::signIn('hospital', $result['hospital_id'], $result['hospital_name']);
                        self::flash('success', "Welcome to BloodLine! {$result['hospital_name']} is registered and you are logged in. You can post blood requests now.");
                        self::redirect('index.php?page=hospital-dashboard');
                    }
                    $this->limiter->signupFailed();
                    $message = $result['message'];
                }
            }
        }

        $this->render('hospitals/register', [
            'pageTitle' => 'Register Hospital | BloodLine',
            'activePage' => 'hospital-register',
            'states' => Donor::STATES,
            'message' => $message,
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
            $message = 'This page has expired. Please try again.';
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

    public function forgotPassword(): void
    {
        $resetUrl = self::appUrl() . '?page=hospital-reset-password';
        $this->render('hospitals/forgot_password', [
            'pageTitle' => 'Forgot Hospital Password | BloodLine',
            'activePage' => 'hospital-forgot-password',
        ] + self::handleForgotPassword($this->passwordResetModel, $this->limiter, $resetUrl));
    }

    public function resetPassword(): void
    {
        $this->render('hospitals/reset_password', [
            'pageTitle' => 'Set a New Hospital Password | BloodLine',
            'activePage' => 'hospital-reset-password',
        ] + self::handleResetPassword($this->passwordResetModel));
    }

    /** index.php lets only signed-in hospitals that are not blocked reach this page. */
    public function dashboard(): void
    {
        $hospitalId = (int)$_SESSION['hospital_id'];
        $hospital = $this->hospitalModel->findById($hospitalId);
        $form = $hospital;

        ['message' => $message, 'type' => $messageType] = self::takeFlash();
        $activeSection = $_GET['section'] ?? 'requests';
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
            $result = ['ok' => false, 'message' => 'That action is not available.'];

            if (!self::verifyCsrf()) {
                $result['message'] = 'This page has expired. Please submit the form again.';
            } elseif ($action === 'hospital_update_profile') {
                $result = $this->saveProfile($hospital);
            } elseif ($action === 'hospital_set_status') {
                $requestId = (int)($_POST['request_id'] ?? 0);
                $status = (string)($_POST['new_status'] ?? '');
                $result = $this->requestModel->updateStatusForHospital($requestId, $hospitalId, $status)
                    ? ['ok' => true, 'message' => "Request #{$requestId} is now marked \"{$status}\"."]
                    : ['ok' => false, 'message' => 'That request is already closed or does not belong to your hospital.'];
            } elseif ($action === 'hospital_create_request') {
                $wait = $this->limiter->hit('blood-request', 'hospital:' . $hospitalId, 40, 3600);
                // Identity and location always come from the saved profile, not from the form.
                $result = $wait !== null
                    ? ['ok' => false, 'message' => RateLimiter::waitMessage($wait)]
                    : $this->requestModel->create([
                        'hospital_name' => $hospital['hospital_name'],
                        'city' => $hospital['city'],
                        'state' => $hospital['state'],
                        'contact_phone' => $hospital['phone'],
                    ] + $_POST, $hospitalId);
            }

            $activeSection = $action === 'hospital_update_profile' ? 'profile' : 'requests';
            if ($result['ok']) {
                // Redirect so refreshing the page does not repeat the action.
                self::flash('success', $result['message']);
                self::redirect('index.php?page=hospital-dashboard&section=' . $activeSection);
            }
            $message = $result['message'];
            $messageType = 'error';
            // Keep what was typed so it can be corrected.
            $typed = array_map('trim', $_POST);
            if ($action === 'hospital_update_profile') {
                $form = array_merge($form, array_intersect_key($typed, $form));
            } elseif ($action === 'hospital_create_request') {
                $oldRequest = array_merge($oldRequest, array_intersect_key($typed, $oldRequest));
            }
        }

        $allRequests = $this->requestModel->getForHospital($hospitalId);
        $statusFilter = isset(BloodRequest::STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
        $this->render('hospitals/dashboard', [
            'pageTitle' => 'Hospital Dashboard | BloodLine',
            'activePage' => 'hospital-dashboard',
            'activeSection' => $activeSection,
            'message' => $message,
            'messageType' => $messageType,
            'hospital' => $hospital,
            'form' => $form,
            'oldRequest' => $oldRequest,
            'statusCounts' => array_count_values(array_column($allRequests, 'status')),
            'statusFilter' => $statusFilter,
            'requests' => $statusFilter === ''
                ? $allRequests
                : array_filter($allRequests, static fn(array $request): bool => $request['status'] === $statusFilter),
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states' => Donor::STATES,
        ]);
    }

    private function saveProfile(array $hospital): array
    {
        $subject = 'hospital:' . $hospital['id'];
        if (Hospital::needsCurrentPassword($hospital, $_POST)) {
            $wait = $this->limiter->hit('pin-check', $subject, 5, 900);
            if ($wait !== null) {
                return ['ok' => false, 'message' => RateLimiter::waitMessage($wait)];
            }
        }
        $result = $this->hospitalModel->updateProfile($hospital['id'], $_POST);
        if ($result['ok']) {
            $this->limiter->clear('pin-check', $subject);
            $_SESSION['hospital_name'] = trim((string)$_POST['hospital_name']);
        }
        return $result;
    }
}
