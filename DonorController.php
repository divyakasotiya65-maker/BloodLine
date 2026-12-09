<?php
/**
 * DonorController: handles donor registration, search, and donor portal updates.
 */
class DonorController extends BaseController
{
    private Donor $donorModel;
    private PasswordReset $passwordResetModel;

    public function __construct(mysqli $conn)
    {
        $this->donorModel = new Donor($conn);
        $this->passwordResetModel = new PasswordReset($conn);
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

            $result = $this->donorModel->register($_POST);
            $message = $result['message'];
            $messageType = $result['ok'] ? 'success' : 'error';
            $alreadyExistsPhone = (bool)$result['duplicate'];

            if ($result['ok']) {
                $form = array_map(static fn() => '', $form);
            }
        }

        $this->render('donors/register', [
            'pageTitle'          => 'Register Donor | BloodLine',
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
        $city = trim($_GET['city'] ?? '');
        $searched = isset($_GET['search']) || $bloodGroup !== '' || $city !== '';

        $error = '';
        $donors = [];

        if ($searched) {
            if ($bloodGroup !== '' && !in_array($bloodGroup, Donor::ALLOWED_GROUPS, true)) {
                $error = 'Please select a valid blood group.';
            } else {
                $donors = $this->donorModel->search($bloodGroup, $city);
            }
        } else {
            $donors = $this->donorModel->getRecent(10);
        }

        $this->render('donors/search', [
            'pageTitle'     => 'Find Blood Donors | BloodLine',
            'activePage'    => 'search',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'bloodGroup'    => $bloodGroup,
            'city'          => $city,
            'searched'      => $searched,
            'error'         => $error,
            'donors'        => $donors,
        ]);
    }

    public function portal(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $message = '';
        $messageType = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'logout') {
                unset($_SESSION['donor_id']);
                $message = 'You have logged out of your donor profile.';
                $messageType = 'success';
            } elseif ($action === 'login') {
                $res = $this->donorModel->authenticate($_POST['phone'] ?? '', $_POST['password'] ?? '');
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
                if ($res['ok']) {
                    session_regenerate_id(true);
                    $_SESSION['donor_id'] = $res['donor_id'];
                }
            } elseif ($action === 'setup_pin') {
                $res = $this->donorModel->setupLegacyPin(
                    $_POST['setup_phone'] ?? '',
                    trim($_POST['setup_blood_group'] ?? ''),
                    $_POST['setup_password'] ?? ''
                );
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
                if ($res['ok']) {
                    session_regenerate_id(true);
                    $_SESSION['donor_id'] = $res['donor_id'];
                }
            } elseif ($action === 'update_profile' && !empty($_SESSION['donor_id'])) {
                $res = $this->donorModel->updateProfile((int)$_SESSION['donor_id'], $_POST);
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
            }
        }

        $donor = null;
        $eligibility = null;
        if (!empty($_SESSION['donor_id'])) {
            $donor = $this->donorModel->findById((int)$_SESSION['donor_id']);
            if ($donor) {
                $eligibility = Donor::getPortalEligibility($donor['last_donation'] ?? null);
            } else {
                unset($_SESSION['donor_id']);
            }
        }
        $this->render('donors/portal', [
            'pageTitle'     => 'Donor Login & Profile Update | BloodLine',
            'activePage'    => 'portal',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'message'       => $message,
            'messageType'   => $messageType,
            'donor'         => $donor,
            'eligibility'   => $eligibility,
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
            $res = $this->passwordResetModel->requestReset($identifier, $this->buildResetBaseUrl());
            $message = $res['message'];
            $messageType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $sentIdentifier = $res['identifier'] ?? $identifier;
                $identifier = '';
            }
        }

        $this->render('donors/forgot_password', [
            'pageTitle'      => 'Forgot Donor PIN / Password | BloodLine',
            'activePage'     => 'portal',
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

    private function buildResetBaseUrl(): string
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        return "{$scheme}://{$host}{$dir}/index.php?page=reset-password";
    }
}
