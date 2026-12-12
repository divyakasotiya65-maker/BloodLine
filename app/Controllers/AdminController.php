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

    public function __construct(mysqli $conn)
    {
        $this->adminModel = new Admin($conn);
        $this->donorModel = new Donor($conn);
        $this->requestModel = new BloodRequest($conn);
        $this->contactModel = new ContactMessage($conn);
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
            } elseif ($action === 'admin_login') {
                $admin = $this->adminModel->authenticate($_POST['username'] ?? '', $_POST['password'] ?? '');
                if ($admin) {
                    session_regenerate_id(true);
                    unset($_SESSION['donor_id']);
                    $_SESSION['admin_id'] = (int)$admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['user_role'] = 'admin';
                    $message = 'Signed in to BloodLine Admin Dashboard.';
                    $messageType = 'success';
                } else {
                    $message = 'Invalid admin username or password.';
                    $messageType = 'error';
                }
            } elseif ($action === 'admin_logout') {
                unset($_SESSION['admin_id'], $_SESSION['admin_username']);
                if (($_SESSION['user_role'] ?? '') === 'admin') {
                    unset($_SESSION['user_role']);
                }
                $message = 'Logged out of Admin Dashboard.';
                $messageType = 'success';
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
        if (!in_array($section, ['overview', 'donors', 'requests', 'activity'], true)) {
            $section = 'overview';
        }

        $searchQ = trim($_GET['q'] ?? '');
        $filterGroup = trim($_GET['filter_group'] ?? '');
        $filterState = trim($_GET['filter_state'] ?? '');
        $reqStatus = trim($_GET['req_status'] ?? '');
        $reqGroup = trim($_GET['req_group'] ?? '');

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
            'recentDonors'      => $this->donorModel->getRecentActivity(6),
            'contactMessages'   => $this->contactModel->getRecent(12),
        ]);
    }
}
