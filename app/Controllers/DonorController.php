<?php
/**
 * DonorController: handles donor registration, search, authentication, donor dashboard, and password resets.
 */
require_once __DIR__ . '/../Models/Donor.php';
require_once __DIR__ . '/../Models/DonorDonation.php';
require_once __DIR__ . '/../Models/RateLimiter.php';
require_once __DIR__ . '/../Models/PasswordReset.php';
require_once __DIR__ . '/../Models/PinSetupRequest.php';

class DonorController extends BaseController
{
    private Donor $donorModel;
    private DonorDonation $donationModel;
    private PasswordReset $passwordResetModel;
    private PinSetupRequest $pinSetupModel;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->donorModel = new Donor($conn);
        $this->donationModel = new DonorDonation($conn);
        $this->passwordResetModel = new PasswordReset($conn);
        $this->pinSetupModel = new PinSetupRequest($conn);
        $this->limiter = new RateLimiter($conn);
    }

    public function register(): void
    {
        $message = '';
        $messageType = '';
        $alreadyExistsPhone = false;

        $form = [
            'name' => '',
            'phone' => '',
            'email' => '',
            'blood_group' => '',
            'city' => '',
            'state' => '',
            'age' => '',
            'last_donation' => '',
            'address' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($form as $key => $unused) {
                $form[$key] = trim($_POST[$key] ?? '');
            }
            $form['phone'] = preg_replace('/\D+/', '', $form['phone']);

            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload the page and submit again.';
                $messageType = 'error';
            } else {
                $result = $this->donorModel->register($_POST);
                $message = $result['message'];
                $messageType = $result['ok'] ? 'success' : 'error';
                $alreadyExistsPhone = (bool)$result['duplicate'];

                if ($result['ok']) {
                    $authCheck = $this->donorModel->authenticate($form['phone'], $_POST['password'] ?? '');
                    if (!empty($authCheck['donor_id'])) {
                        $newDonorId = (int)$authCheck['donor_id'];
                        if ($form['last_donation'] !== '') {
                            $this->donationModel->recordIfNew(
                                $newDonorId,
                                $form['last_donation'],
                                null,
                                $form['city'],
                                'Initial registration donation date'
                            );
                        }
                        // signIn() also replaces the session ID.
                        self::signIn('donor', $newDonorId);
                        self::flash('success', "Welcome to BloodLine, {$form['name']}! Your donor account is ready and you are logged in.");
                        self::redirect('index.php?page=dashboard');
                    }
                    $form = array_map(static fn() => '', $form);
                }
            }
        }

        $this->render('donors/register', [
            'pageTitle'          => 'Register Blood Donor | BloodLine',
            'activePage'         => 'register',
            'allowedGroups'      => Donor::ALLOWED_GROUPS,
            'states'             => Donor::STATES,
            'message'            => $message,
            'messageType'        => $messageType,
            'alreadyExistsPhone' => $alreadyExistsPhone,
            'form'               => $form,
        ]);
    }

    public function search(): void
    {
        $bloodGroup = trim($_GET['blood_group'] ?? '');
        $state = trim($_GET['state'] ?? '');
        $city = trim($_GET['city'] ?? '');
        $searched = isset($_GET['search']) || $bloodGroup !== '' || $state !== '' || $city !== '';

        $error = '';
        $donors = [];
        // Checked here as well as in index.php: phone numbers are for signed-in users only.
        $showPhones = self::currentRole() !== 'guest';

        if ($searched) {
            if ($bloodGroup !== '' && !in_array($bloodGroup, Donor::ALLOWED_GROUPS, true)) {
                $error = 'Please select a valid blood group.';
            } else {
                $donors = $this->donorModel->search($bloodGroup, $city, $state, $showPhones);
            }
        } else {
            $donors = $this->donorModel->getRecent(10, $showPhones);
        }

        $this->render('donors/search', [
            'pageTitle'     => 'Find Blood Donors | BloodLine',
            'activePage'    => 'search',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'bloodGroup'    => $bloodGroup,
            'state'         => $state,
            'city'          => $city,
            'searched'      => $searched,
            'error'         => $error,
            'donors'        => $donors,
            'showPhones'    => $showPhones,
        ]);
    }

    public function portal(): void
    {
        $this->handlePortalOrDashboard('portal');
    }

    public function dashboard(): void
    {
        $this->handlePortalOrDashboard('dashboard');
    }

    private function handlePortalOrDashboard(string $activeTab): void
    {
        self::ensureSession();

        $message = '';
        $messageType = '';
        if (!empty($_SESSION['auth_notice'])) {
            $message = (string)$_SESSION['auth_notice'];
            $messageType = 'error';
            unset($_SESSION['auth_notice']);
        } elseif (self::isDonorLoggedIn()) {
            ['message' => $message, 'type' => $messageType] = self::takeFlash();
        }
        $activeSection = trim($_GET['section'] ?? 'overview');
        if (!in_array($activeSection, ['overview', 'profile', 'history', 'settings'], true)) {
            $activeSection = 'overview';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if (!self::verifyCsrf()) {
                $message = 'Security token expired or invalid. Please try again.';
                $messageType = 'error';
                if (($_POST['auth_entry'] ?? '') === '1') {
                    self::redirectToLogin($message, 'donor');
                }
            } elseif ($action === 'logout') {
                self::signOut();
                self::redirect('index.php');
            } elseif ($action === 'login') {
                $identifier = (string)($_POST['phone'] ?? '');
                $message = (string)$this->limiter->guardLogin('donor', $identifier, self::clientIp());
                if ($message === '') {
                    $res = $this->donorModel->authenticate($identifier, (string)($_POST['password'] ?? ''));
                    if ($res['ok']) {
                        $this->limiter->loginSucceeded('donor', $identifier);
                        self::signIn('donor', (int)$res['donor_id']);
                        self::redirect('index.php?page=home');
                    }
                    $message = $res['message'];
                }
                $messageType = 'error';
                if (($_POST['auth_entry'] ?? '') === '1') {
                    self::redirectToLogin($message, 'donor');
                }
            } elseif ($action === 'update_profile' && self::isDonorLoggedIn()) {
                $donorId = (int)$_SESSION['donor_id'];
                $res = $this->donorModel->updateProfile($donorId, $_POST);
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
                $activeSection = 'profile';

                $postedDonation = trim($_POST['last_donation'] ?? '');
                if ($res['ok'] && $postedDonation !== '') {
                    $this->donationModel->recordIfNew(
                        $donorId,
                        $postedDonation,
                        null,
                        trim($_POST['city'] ?? ''),
                        'Recorded via donor profile update'
                    );
                }
            } elseif ($action === 'add_donation' && self::isDonorLoggedIn()) {
                $donorId = (int)$_SESSION['donor_id'];
                $donDate = trim($_POST['donation_date'] ?? '');
                $bank = trim($_POST['blood_bank'] ?? '');
                $donCity = trim($_POST['donation_city'] ?? '');
                $notes = trim($_POST['donation_notes'] ?? '');
                $activeSection = 'history';

                if ($donDate === '' || $donDate > date('Y-m-d')) {
                    $message = 'Please enter a valid donation date that is not in the future.';
                    $messageType = 'error';
                } else {
                    $saved = $this->donationModel->recordIfNew($donorId, $donDate, $bank, $donCity, $notes);
                    if ($saved) {
                        $current = $this->donorModel->findById($donorId);
                        if ($current && (empty($current['last_donation']) || $donDate > $current['last_donation'])) {
                            $this->donorModel->updateProfile($donorId, [
                                'name'          => $current['name'],
                                'email'         => $current['email'] ?? '',
                                'city'          => $current['city'],
                                'state'         => $current['state'],
                                'age'           => $current['age'],
                                'last_donation' => $donDate,
                                'address'       => $current['address'] ?? '',
                                'new_password'  => '',
                            ]);
                        }
                        $message = 'Donation record added to your history.';
                        $messageType = 'success';
                    } else {
                        $message = 'This donation date is already recorded or invalid.';
                        $messageType = 'error';
                    }
                }
            }
        }

        $donor = null;
        $eligibility = null;
        $donations = [];

        if (self::isDonorLoggedIn()) {
            $donor = $this->donorModel->findById((int)$_SESSION['donor_id']);
            if ($donor) {
                $eligibility = Donor::getPortalEligibility($donor['last_donation'] ?? null);
                $donations = $this->donationModel->getByDonor((int)$donor['id']);
                // If donor has a legacy last_donation date not yet in donor_donations, surface it without fabricating extra rows.
                if (empty($donations) && !empty($donor['last_donation'])) {
                    $this->donationModel->recordIfNew(
                        (int)$donor['id'],
                        (string)$donor['last_donation'],
                        null,
                        (string)$donor['city'],
                        'Recorded on donor profile'
                    );
                    $donations = $this->donationModel->getByDonor((int)$donor['id']);
                }
            } else {
                unset($_SESSION['donor_id'], $_SESSION['user_role']);
            }
        }

        if ($donor) {
            $this->render('donors/dashboard', [
                'pageTitle'     => 'Donor Dashboard & Profile | BloodLine',
                'activePage'    => $activeTab,
                'activeSection' => $activeSection,
                'allowedGroups' => Donor::ALLOWED_GROUPS,
                'states'        => Donor::STATES,
                'message'       => $message,
                'messageType'   => $messageType,
                'donor'         => $donor,
                'eligibility'   => $eligibility,
                'donations'     => $donations,
            ]);
            return;
        }

        if ($activeTab === 'dashboard' && $message === '') {
            $message = 'Please sign in with your registered mobile number and PIN to access your Donor Dashboard.';
            $messageType = 'error';
        }

        $this->render('donors/portal', [
            'pageTitle'     => 'Donor Login & Portal | BloodLine',
            'activePage'    => 'portal',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'message'       => $message,
            'messageType'   => $messageType,
        ]);
    }

    /** First-time PIN setup for donors who registered before PINs existed. */
    public function setupPin(): void
    {
        $message = '';
        $messageType = '';
        $form = ['phone' => '', 'blood_group' => '', 'email' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($form as $key => $unused) {
                $form[$key] = trim((string)($_POST[$key] ?? ''));
            }
            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload the page and try again.';
                $messageType = 'error';
            } else {
                $wait = $this->limiter->hit('pin-setup', self::clientIp(), 10, 3600);
                $res = $wait !== null
                    ? ['ok' => false, 'message' => RateLimiter::waitMessage($wait)]
                    : $this->pinSetupModel->submit($form['phone'], $form['blood_group'], $form['email'], self::resetBaseUrl());
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
            }
        }

        $this->render('donors/setup_pin', [
            'pageTitle'     => 'Set Up Your Donor PIN | BloodLine',
            'activePage'    => 'setup-pin',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'message'       => $message,
            'messageType'   => $messageType,
            'form'          => $form,
        ]);
    }

    public function forgotPassword(): void
    {
        $message = '';
        $messageType = '';
        $identifier = '';
        $sentIdentifier = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $identifier = trim($_POST['identifier'] ?? '');
            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload the page and try again.';
                $messageType = 'error';
            } else {
                $wait = $this->limiter->hit('reset-request', self::clientIp(), 20, 3600);
                $res = $wait !== null
                    ? ['ok' => false, 'message' => RateLimiter::waitMessage($wait)]
                    : $this->passwordResetModel->requestReset($identifier, self::resetBaseUrl());
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
                if ($res['ok']) {
                    $sentIdentifier = $identifier;
                }
            }
        }

        $this->render('donors/forgot_password', [
            'pageTitle'      => 'Forgot Donor PIN / Password | BloodLine',
            'activePage'     => 'forgot-password',
            'message'        => $message,
            'messageType'    => $messageType,
            'identifier'     => $identifier,
            'sentIdentifier' => $sentIdentifier,
        ]);
    }

    public function resetPassword(): void
    {
        $token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
        $identifier = trim((string)($_GET['identifier'] ?? $_POST['identifier'] ?? ''));
        $message = '';
        $messageType = '';
        $resetComplete = false;
        $tokenDonor = null;

        if ($token !== '') {
            $tokenDonor = $this->passwordResetModel->validateToken($token);
            if (!$tokenDonor && $_SERVER['REQUEST_METHOD'] !== 'POST') {
                $message = 'This password reset link is invalid or has expired. Please request a new reset email.';
                $messageType = 'error';
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload the page and try again.';
                $messageType = 'error';
            } else {
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if ($token !== '') {
                    $res = $this->passwordResetModel->resetByToken($token, $newPassword, $confirmPassword);
                } else {
                    $otp = $_POST['otp'] ?? '';
                    $res = $this->passwordResetModel->resetByOtp($identifier, $otp, $newPassword, $confirmPassword);
                }

                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
                $resetComplete = $res['ok'];
            }
        }

        $this->render('donors/reset_password', [
            'pageTitle'     => 'Reset Donor PIN / Password | BloodLine',
            'activePage'    => 'portal',
            'message'       => $message,
            'messageType'   => $messageType,
            'token'         => $token,
            'tokenDonor'    => $tokenDonor,
            'identifier'    => $identifier,
            'resetComplete' => $resetComplete,
        ]);
    }

    private static function resetBaseUrl(): string
    {
        return self::appUrl() . '?page=reset-password';
    }
}
