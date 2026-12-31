<?php
/**
 * DonorController: handles donor registration, search, authentication, donor dashboard, and password resets.
 */
class DonorController extends BaseController
{
    private const DONORS_PER_PAGE = 12;

    private Donor $donorModel;
    private BloodRequest $requestModel;
    private DonorDonation $donationModel;
    private PasswordReset $passwordResetModel;
    private PinSetupRequest $pinSetupModel;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->donorModel = new Donor($conn);
        $this->requestModel = new BloodRequest($conn);
        $this->donationModel = new DonorDonation($conn);
        $this->passwordResetModel = new PasswordReset($conn);
        $this->pinSetupModel = new PinSetupRequest($conn);
        $this->limiter = new RateLimiter($conn);
    }

    public function register(): void
    {
        $message = '';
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
                $message = 'This page has expired. Please enter your PIN again and submit the form.';
            } else {
                $message = (string)$this->limiter->guardSignup(self::clientIp());
                if ($message === '') {
                    $result = $this->donorModel->register($_POST);
                    if ($result['ok']) {
                        if ($form['last_donation'] !== '') {
                            $this->donationModel->recordIfNew(
                                $result['donor_id'],
                                $form['last_donation'],
                                null,
                                $form['city'],
                                'Initial registration donation date'
                            );
                        }
                        // signIn() also replaces the session ID.
                        self::signIn('donor', $result['donor_id']);
                        self::flash('success', "Welcome to BloodLine, {$form['name']}! Your donor account is ready and you are logged in.");
                        self::redirect('index.php?page=dashboard');
                    }
                    $this->limiter->signupFailed();
                    $message = $result['message'];
                    $alreadyExistsPhone = $result['duplicate'];
                }
            }
        }

        $this->render('donors/register', [
            'pageTitle'          => 'Register Blood Donor | BloodLine',
            'activePage'         => 'register',
            'allowedGroups'      => Donor::ALLOWED_GROUPS,
            'states'             => Donor::STATES,
            'message'            => $message,
            'alreadyExistsPhone' => $alreadyExistsPhone,
            'form'               => $form,
        ]);
    }

    public function search(): void
    {
        $filters = [
            'blood_group' => trim($_GET['blood_group'] ?? ''),
            'state' => trim($_GET['state'] ?? ''),
            'city' => trim($_GET['city'] ?? ''),
            'compatible' => ($_GET['compatible'] ?? '') === '1' ? '1' : '',
            'eligible' => ($_GET['eligible'] ?? '') === '1' ? '1' : '',
        ];
        $error = '';
        if ($filters['blood_group'] !== '' && !in_array($filters['blood_group'], Donor::ALLOWED_GROUPS, true)) {
            $error = 'Please select a valid blood group.';
            $filters['blood_group'] = '';
        } elseif ($filters['compatible'] !== '' && $filters['blood_group'] === '') {
            $error = 'Choose the patient\'s blood group to include compatible donors.';
            $filters['compatible'] = '';
        }

        // Checked here as well as in index.php: phone numbers are for signed-in users only.
        $showPhones = self::currentRole() !== 'guest';
        $page = self::pageNumber();
        $result = $this->donorModel->search($filters, $page, self::DONORS_PER_PAGE, $showPhones);

        $this->render('donors/search', [
            'pageTitle'     => 'Find Blood Donors | BloodLine',
            'activePage'    => 'search',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'filters'       => $filters,
            'error'         => $error,
            'donors'        => $result['rows'],
            'total'         => $result['total'],
            'page'          => $page,
            'perPage'       => self::DONORS_PER_PAGE,
            'showPhones'    => $showPhones,
        ]);
    }

    /** Only login and logout forms arrive here: index.php shows the shared login page for everything else. */
    public function portal(): void
    {
        $message = '';
        $action = $_POST['action'] ?? '';
        if (!self::verifyCsrf()) {
            $message = 'This page has expired. Please try again.';
            if (self::isDonorLoggedIn()) {
                self::flash('error', $message);
                self::redirect('index.php?page=dashboard');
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
        } else {
            $message = 'Invalid sign-in request.';
        }

        if (($_POST['auth_entry'] ?? '') === '1') {
            self::redirectToLogin($message, 'donor');
        }
        $this->render('donors/portal', [
            'pageTitle'   => 'Donor Login & Portal | BloodLine',
            'activePage'  => 'portal',
            'message'     => $message,
        ]);
    }

    /** index.php lets only signed-in donors reach this page. */
    public function dashboard(): void
    {
        $donorId = (int)$_SESSION['donor_id'];
        $donor = $this->donorModel->findById($donorId);
        ['message' => $message, 'type' => $messageType] = self::takeFlash();
        $section = $_GET['section'] ?? 'overview';
        if (!in_array($section, ['overview', 'profile', 'history', 'settings'], true)) {
            $section = 'overview';
        }
        $form = $donor;
        $donationForm = ['donation_date' => '', 'blood_bank' => '', 'donation_city' => $donor['city'], 'donation_notes' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if (!self::verifyCsrf()) {
                $result = ['ok' => false, 'message' => 'This page has expired. Please submit the form again.'];
            } elseif ($action === 'update_profile') {
                $result = $this->saveProfile($donor);
            } elseif ($action === 'add_donation') {
                $result = $this->addDonation($donorId);
            } else {
                $result = ['ok' => false, 'message' => 'That action is not available.'];
            }

            $section = ['update_profile' => 'profile', 'add_donation' => 'history'][$action] ?? $section;
            if ($result['ok']) {
                // Redirect so refreshing the page does not repeat the action.
                self::flash('success', $result['message']);
                self::redirect('index.php?page=dashboard&section=' . $section);
            }
            $message = $result['message'];
            $messageType = 'error';
            // Keep what was typed so it can be corrected.
            $typed = array_map('trim', $_POST);
            $form = array_merge($form, $action === 'update_profile' ? array_intersect_key($typed, $form) : []);
            $donationForm = array_merge($donationForm, array_intersect_key($typed, $donationForm));
        }

        $donations = $this->donationModel->getByDonor($donorId);
        // Older accounts have a last donation date that was never copied to the history.
        if (!$donations && !empty($donor['last_donation'])) {
            $this->donationModel->recordIfNew($donorId, $donor['last_donation'], null, $donor['city'], 'Recorded on donor profile');
            $donations = $this->donationModel->getByDonor($donorId);
        }

        $matches = ['rows' => [], 'total' => 0];
        if ($section === 'overview') {
            $matches = $this->requestModel->getActive([
                'blood_groups' => BloodCompatibility::patientsFor($donor['blood_group']),
                'state' => $donor['state'],
                'not_donor' => $donorId,
            ], 1, 3);
        }

        $this->render('donors/dashboard', [
            'pageTitle'     => 'Donor Dashboard & Profile | BloodLine',
            'activePage'    => 'dashboard',
            'activeSection' => $section,
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'message'       => $message,
            'messageType'   => $messageType,
            'donor'         => $donor,
            'form'          => $form,
            'donationForm'  => $donationForm,
            'eligibility'   => Donor::eligibility($donor['last_donation']),
            'donations'     => $donations,
            'myRequests'    => $this->requestModel->getForDonor($donorId),
            'matches'       => $matches,
        ]);
    }

    private function saveProfile(array $donor): array
    {
        $donorId = (int)$donor['id'];
        if (Donor::needsCurrentPin($donor, $_POST)) {
            $wait = $this->limiter->hit('pin-check', 'donor:' . $donorId, 5, 900);
            if ($wait !== null) {
                return ['ok' => false, 'message' => RateLimiter::waitMessage($wait)];
            }
        }
        $result = $this->donorModel->updateProfile($donorId, $_POST);
        if ($result['ok']) {
            $this->limiter->clear('pin-check', 'donor:' . $donorId);
            $this->donationModel->recordIfNew(
                $donorId,
                trim($_POST['last_donation'] ?? ''),
                null,
                trim($_POST['city'] ?? ''),
                'Recorded via donor profile update'
            );
        }
        return $result;
    }

    private function addDonation(int $donorId): array
    {
        $date = trim($_POST['donation_date'] ?? '');
        $saved = $this->donationModel->recordIfNew(
            $donorId,
            $date,
            $_POST['blood_bank'] ?? '',
            $_POST['donation_city'] ?? '',
            $_POST['donation_notes'] ?? ''
        );
        if (!$saved) {
            return ['ok' => false, 'message' => 'Enter a valid donation date that is not in the future and not already in your history.'];
        }
        $this->donorModel->noteDonation($donorId, $date);
        return ['ok' => true, 'message' => 'Donation added to your history. Thank you for giving blood!'];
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
                $message = 'This page has expired. Please try again.';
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
                $message = 'This page has expired. Please try again.';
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
                $message = 'This page has expired. Please try again.';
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
