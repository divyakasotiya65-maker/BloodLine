<?php
/**
 * AdminController: handles administrator authentication and management of donors, requests, and portal activity.
 */
class AdminController extends BaseController
{
    private const SECTIONS = ['overview', 'donors', 'requests', 'activity', 'hospitals', 'pin-requests', 'payments'];
    private const PER_PAGE = 25;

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
        $action = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string)($_POST['action'] ?? '') : '';

        if (!self::isAdminLoggedIn()) {
            $this->login($action);
            return;
        }

        $section = trim($_GET['section'] ?? 'overview');
        if (!in_array($section, self::SECTIONS, true)) {
            $section = 'overview';
        }
        ['message' => $message, 'type' => $messageType] = self::takeFlash();
        $editDonor = isset($_GET['edit_donor']) ? $this->donorModel->findById((int)$_GET['edit_donor']) : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::verifyCsrf()) {
                $result = ['ok' => false, 'message' => 'This page has expired. Please try again.'];
            } elseif ($action === 'admin_logout') {
                self::signOut();
                self::redirect('index.php');
            } else {
                $result = $this->handleAction($action);
            }

            if ($action !== 'update_donor' || $result['ok']) {
                // Redirect so refreshing the page does not repeat the action.
                self::flash($result['ok'] ? 'success' : 'error', $result['message']);
                self::redirect('index.php?page=admin&section=' . $section);
            }
            // Show the donor form again with what was typed, so it can be corrected.
            $message = $result['message'];
            $messageType = 'error';
            $editDonor = $this->donorModel->findById((int)($_POST['donor_id'] ?? 0));
            if ($editDonor) {
                $editDonor = array_merge($editDonor, array_intersect_key(array_map('trim', $_POST), $editDonor));
            }
        }
        if ($editDonor) {
            $section = 'donors';
        }

        $homeStats = $this->donorModel->getHomeStats();
        $groupDistribution = $this->donorModel->getBloodGroupDistribution();
        $page = self::pageNumber();
        $data = [
            'pageTitle'         => 'Admin Dashboard | BloodLine',
            'activePage'        => 'admin',
            'activeSection'     => $section,
            'allowedGroups'     => Donor::ALLOWED_GROUPS,
            'states'            => Donor::STATES,
            'message'           => $message,
            'messageType'       => $messageType,
            'adminUsername'     => $_SESSION['admin_username'] ?? 'admin',
            'donorTotal'        => $homeStats['total_donors'],
            'cityTotal'         => $homeStats['total_cities'],
            'groupDistribution' => $groupDistribution,
            'statusCounts'      => $this->requestModel->getStatusCounts(),
            'pinRequests'       => $this->pinSetupModel->getPending(),
            'newInquiries'      => $this->contactModel->getNewCount(),
            'editDonor'         => $editDonor,
            'page'              => $page,
            'perPage'           => self::PER_PAGE,
        ];

        // Each list is read only for the section that shows it. The overview shows the newest few.
        $isOverview = $section === 'overview';
        if ($isOverview || $section === 'donors') {
            $donorFilters = [
                'q' => trim($_GET['q'] ?? ''),
                'filter_group' => trim($_GET['filter_group'] ?? ''),
                'filter_state' => trim($_GET['filter_state'] ?? ''),
            ];
            $data['donorFilters'] = $donorFilters;
            $data['donors'] = $isOverview
                ? $this->donorModel->adminSearch('', '', '', 1, 5)
                : $this->donorModel->adminSearch($donorFilters['q'], $donorFilters['filter_group'], $donorFilters['filter_state'], $page, self::PER_PAGE);
        }
        if ($isOverview || $section === 'requests') {
            $requestFilters = [
                'req_status' => isset(BloodRequest::STATUSES[$_GET['req_status'] ?? '']) ? $_GET['req_status'] : '',
                'req_group' => trim($_GET['req_group'] ?? ''),
            ];
            $data['requestFilters'] = $requestFilters;
            $data['requests'] = $isOverview
                ? $this->requestModel->getAll('', '', 1, 5)
                : $this->requestModel->getAll($requestFilters['req_status'], $requestFilters['req_group'], $page, self::PER_PAGE);
        }
        if ($section === 'hospitals') {
            $data['hospitalFilters'] = [
                'hq' => trim($_GET['hq'] ?? ''),
                'hstatus' => isset(Hospital::ADMIN_FILTERS[$_GET['hstatus'] ?? '']) ? $_GET['hstatus'] : '',
            ];
            $data['hospitals'] = $this->hospitalModel->getAllForAdmin($data['hospitalFilters']['hq'], $data['hospitalFilters']['hstatus']);
        }
        if ($section === 'payments') {
            $data['payStatus'] = in_array($_GET['pay_status'] ?? '', Payment::STATUSES, true) ? $_GET['pay_status'] : '';
            $data['payments'] = $this->paymentModel->getAll($data['payStatus']);
            $data['paidTotals'] = $this->paymentModel->getPaidTotals();
        }
        if ($isOverview || $section === 'activity') {
            $data['contactMessages'] = $this->contactModel->getRecent($isOverview ? 3 : 100);
        }

        $this->render('admin/dashboard', $data);
    }

    private function login(string $action): void
    {
        $message = 'Please sign in as an administrator first.';
        if (!self::verifyCsrf()) {
            $message = 'This page has expired. Please try again.';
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
        }
        if (($_POST['auth_entry'] ?? '') === '1') {
            self::redirectToLogin($message, 'admin');
        }
        $this->render('admin/login', [
            'pageTitle'  => 'Admin Login | BloodLine',
            'activePage' => 'admin',
            'message'    => $message,
        ]);
    }

    /** @return array{ok: bool, message: string} */
    private function handleAction(string $action): array
    {
        $done = static fn(bool $ok, string $success, string $failure): array =>
            ['ok' => $ok, 'message' => $ok ? $success : $failure];
        $adminId = (int)$_SESSION['admin_id'];

        switch ($action) {
            case 'update_donor':
                return $this->donorModel->adminUpdate((int)($_POST['donor_id'] ?? 0), $_POST);

            case 'delete_donor':
                $id = (int)($_POST['donor_id'] ?? 0);
                return $done($this->donorModel->delete($id), "Donor #{$id} deleted.", 'That donor could not be found.');

            case 'set_request_status':
                $id = (int)($_POST['request_id'] ?? 0);
                $status = (string)($_POST['new_status'] ?? '');
                return $done(
                    $this->requestModel->updateStatus($id, $status),
                    "Request #{$id} is now marked \"{$status}\".",
                    'Nothing changed: the request already has this status or could not be found.'
                );

            case 'delete_request':
                $id = (int)($_POST['request_id'] ?? 0);
                return $done($this->requestModel->delete($id), "Blood request #{$id} deleted.", 'That request could not be found.');

            case 'mark_contact_reviewed':
                $id = (int)($_POST['contact_id'] ?? 0);
                return $done($this->contactModel->markReviewed($id), "Inquiry #{$id} marked as reviewed.", 'That inquiry was already reviewed or could not be found.');

            case 'set_hospital_verified':
            case 'set_hospital_blocked':
                $id = (int)($_POST['hospital_id'] ?? 0);
                $on = ($_POST['value'] ?? '') === '1';
                if ($action === 'set_hospital_verified') {
                    return $done(
                        $this->hospitalModel->setVerified($id, $on),
                        $on ? "Hospital #{$id} now shows the Verified badge." : "The Verified badge of hospital #{$id} was removed. It can still log in.",
                        'That hospital could not be found.'
                    );
                }
                return $done(
                    $this->hospitalModel->setBlocked($id, $on),
                    $on ? "Hospital #{$id} is blocked. It cannot log in, and its listing and requests are hidden." : "Hospital #{$id} is unblocked. It can log in and appears in the directory again.",
                    'That hospital could not be found.'
                );

            case 'approve_pin':
                return $this->pinSetupModel->approve((int)($_POST['pin_request_id'] ?? 0), $adminId, self::appUrl() . '?page=reset-password');

            case 'reject_pin':
                return $done(
                    $this->pinSetupModel->reject((int)($_POST['pin_request_id'] ?? 0), $adminId),
                    'PIN request rejected.',
                    'This PIN request was already handled.'
                );

            case 'check_payment':
                $payment = $this->paymentModel->findById((int)($_POST['payment_id'] ?? 0));
                if (!$payment) {
                    return ['ok' => false, 'message' => 'That payment could not be found.'];
                }
                $payment = $this->paymentModel->refreshFromRazorpay($payment);
                return [
                    'ok' => $payment['status'] === 'Paid',
                    'message' => 'Payment ' . Payment::receiptNumber($payment) . " is currently \"{$payment['status']}\".",
                ];
        }
        return ['ok' => false, 'message' => 'That action is not available.'];
    }
}
