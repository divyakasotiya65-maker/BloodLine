<?php
/**
 * AdminController: handles administrator authentication and management of donors, requests, and portal activity.
 */
class AdminController extends BaseController
{
    private Admin $adminModel;
    private Donor $donorModel;
    private BloodRequest $requestModel;
    private ContactMessage $contactModel;
    private Hospital $hospitalModel;
    private PinSetupRequest $pinSetupModel;
    private Payment $paymentModel;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->adminModel = new Admin($conn);
        $this->donorModel = new Donor($conn);
        $this->requestModel = new BloodRequest($conn);
        $this->contactModel = new ContactMessage($conn);
        $this->hospitalModel = new Hospital($conn);
        $this->pinSetupModel = new PinSetupRequest($conn);
        $this->paymentModel = new Payment($conn);
        $this->limiter = new RateLimiter($conn);
    }

    public function index(): void
    {
        self::ensureSession();

        $message = '';
        $messageType = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please reload and try again.';
                $messageType = 'error';
                if (($_POST['auth_entry'] ?? '') === '1') {
                    self::redirectToLogin($message, 'admin');
                }
            } elseif ($action === 'admin_login') {
                $username = (string)($_POST['username'] ?? '');
                $message = (string)$this->limiter->guardLogin('admin', $username, self::clientIp());
                if ($message === '') {
                    $admin = $this->adminModel->authenticate($username, (string)($_POST['password'] ?? ''));
                    if ($admin) {
                        $this->limiter->loginSucceeded('admin', $username);
                        self::signIn('admin', (int)$admin['id'], $admin['username']);
                        self::redirect('index.php?page=admin');
                    }
                    $message = 'Invalid admin username or password.';
                }
                $messageType = 'error';
                if (($_POST['auth_entry'] ?? '') === '1') {
                    self::redirectToLogin($message, 'admin');
                }
            } elseif ($action === 'admin_logout') {
                self::signOut();
                self::redirect('index.php');
            } elseif (self::isAdminLoggedIn()) {
                if ($action === 'update_donor') {
                    $id = (int)($_POST['donor_id'] ?? 0);
                    $res = $this->donorModel->adminUpdate($id, $_POST);
                    $message = $res['message'];
                    $messageType = $res['ok'] ? 'success' : 'error';
                } elseif ($action === 'delete_donor') {
                    $id = (int)($_POST['donor_id'] ?? 0);
                    if ($this->donorModel->delete($id)) {
                        $message = 'Donor record removed.';
                        $messageType = 'success';
                    }
                } elseif ($action === 'toggle_request') {
                    $reqId = (int)($_POST['request_id'] ?? 0);
                    $newStatus = ($_POST['new_status'] ?? '') === 'Fulfilled' ? 'Fulfilled' : 'Open';
                    if ($this->requestModel->updateStatus($reqId, $newStatus)) {
                        $message = "Request #{$reqId} marked as {$newStatus}.";
                        $messageType = 'success';
                    }
                } elseif ($action === 'delete_request') {
                    $reqId = (int)($_POST['request_id'] ?? 0);
                    if ($this->requestModel->delete($reqId)) {
                        $message = 'Blood request removed.';
                        $messageType = 'success';
                    }
                } elseif ($action === 'mark_contact_reviewed') {
                    $msgId = (int)($_POST['contact_id'] ?? 0);
                    if ($this->contactModel->markReviewed($msgId)) {
                        $message = "Inquiry #{$msgId} marked as reviewed.";
                        $messageType = 'success';
                    }
                } elseif ($action === 'set_hospital_status') {
                    $hospitalId = (int)($_POST['hospital_id'] ?? 0);
                    $status = (string)($_POST['verification_status'] ?? '');
                    if ($this->hospitalModel->setVerificationStatus($hospitalId, $status)) {
                        $message = "Hospital #{$hospitalId} status set to {$status}.";
                        $messageType = 'success';
                    } else {
                        $message = 'Could not update the hospital verification status.';
                        $messageType = 'error';
                    }
                } elseif ($action === 'approve_pin') {
                    $res = $this->pinSetupModel->approve(
                        (int)($_POST['pin_request_id'] ?? 0),
                        (int)$_SESSION['admin_id'],
                        self::appUrl() . '?page=reset-password'
                    );
                    $message = $res['message'];
                    $messageType = $res['ok'] ? 'success' : 'error';
                } elseif ($action === 'reject_pin') {
                    $rejected = $this->pinSetupModel->reject((int)($_POST['pin_request_id'] ?? 0), (int)$_SESSION['admin_id']);
                    $message = $rejected ? 'PIN request rejected.' : 'This PIN request was already handled.';
                    $messageType = $rejected ? 'success' : 'error';
                } elseif ($action === 'check_payment') {
                    $payment = $this->paymentModel->findById((int)($_POST['payment_id'] ?? 0));
                    if ($payment) {
                        $payment = $this->paymentModel->refreshFromRazorpay($payment);
                        $message = 'Payment ' . Payment::receiptNumber($payment) . " is currently \"{$payment['status']}\".";
                        $messageType = $payment['status'] === 'Paid' ? 'success' : 'error';
                    } else {
                        $message = 'That payment could not be found.';
                        $messageType = 'error';
                    }
                }
            } else {
                $message = 'Administrator authentication is required for this action.';
                $messageType = 'error';
            }
        }

        if (!self::isAdminLoggedIn()) {
            $this->render('admin/login', [
                'pageTitle'   => 'Admin Login | BloodLine',
                'activePage'  => 'admin',
                'message'     => $message,
                'messageType' => $messageType,
            ]);
            return;
        }

        $section = trim($_GET['section'] ?? 'overview');
        if (!in_array($section, ['overview', 'donors', 'requests', 'activity', 'hospitals', 'pin-requests', 'payments'], true)) {
            $section = 'overview';
        }

        $searchQ = trim($_GET['q'] ?? '');
        $filterGroup = trim($_GET['filter_group'] ?? '');
        $filterState = trim($_GET['filter_state'] ?? '');
        $reqStatus = trim($_GET['req_status'] ?? '');
        $reqGroup = trim($_GET['req_group'] ?? '');
        $payStatus = in_array($_GET['pay_status'] ?? '', Payment::STATUSES, true) ? $_GET['pay_status'] : '';

        $editDonor = isset($_GET['edit_donor']) ? $this->donorModel->findById((int)$_GET['edit_donor']) : null;
        if ($editDonor) {
            $section = 'donors';
        }

        $homeStats = $this->donorModel->getHomeStats();
        $groupDist = $this->donorModel->getBloodGroupDistribution();
        $activeBloodGroups = count(array_filter($groupDist, static fn(int $cnt): bool => $cnt > 0));
        $totalRequests = $this->requestModel->getTotalCount();
        $openRequests = $this->requestModel->getOpenCount();

        $this->render('admin/dashboard', [
            'pageTitle'         => 'Admin Dashboard | BloodLine',
            'activePage'        => 'admin',
            'activeSection'     => $section,
            'allowedGroups'     => Donor::ALLOWED_GROUPS,
            'states'            => Donor::STATES,
            'message'           => $message,
            'messageType'       => $messageType,
            'adminUsername'     => $_SESSION['admin_username'] ?? 'admin',
            'stats'             => [
                'donors'              => $homeStats['total_donors'],
                'cities'              => $homeStats['total_cities'],
                'blood_groups_active' => $activeBloodGroups,
                'total_requests'      => $totalRequests,
                'open_requests'       => $openRequests,
                'fulfilled_requests'  => max(0, $totalRequests - $openRequests),
            ],
            'groupDistribution' => $groupDist,
            'searchQ'           => $searchQ,
            'filterGroup'       => $filterGroup,
            'filterState'       => $filterState,
            'reqStatus'         => $reqStatus,
            'reqGroup'          => $reqGroup,
            'editDonor'         => $editDonor,
            'donors'            => $this->donorModel->adminSearch($searchQ, $filterGroup, $filterState),
            'requests'          => $this->requestModel->getAll($reqStatus, $reqGroup),
            'hospitals'         => $section === 'hospitals' ? $this->hospitalModel->getAllForAdmin() : [],
            'pinRequests'       => $this->pinSetupModel->getPending(),
            'payStatus'         => $payStatus,
            'payments'          => $section === 'payments' ? $this->paymentModel->getAll($payStatus) : [],
            'paidTotals'        => $section === 'payments' ? $this->paymentModel->getPaidTotals() : ['test' => 0, 'live' => 0],
            'recentDonors'      => $this->donorModel->getRecentActivity(6),
            'contactMessages'   => $this->contactModel->getRecent(12),
        ]);
    }
}
