<?php
/**
 * AdminController: handles administrator authentication and management of donors & requests.
 */
class AdminController extends BaseController
{
    private Admin $adminModel;
    private Donor $donorModel;
    private BloodRequest $requestModel;

    public function __construct(mysqli $conn)
    {
        $this->adminModel = new Admin($conn);
        $this->donorModel = new Donor($conn);
        $this->requestModel = new BloodRequest($conn);
    }

    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $message = '';
        $messageType = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'admin_login') {
                $admin = $this->adminModel->authenticate($_POST['username'] ?? '', $_POST['password'] ?? '');
                if ($admin) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $message = 'Signed in to BloodLine Admin Dashboard.';
                    $messageType = 'success';
                } else {
                    $message = 'Invalid admin username or password.';
                    $messageType = 'error';
                }
            } elseif ($action === 'admin_logout') {
                unset($_SESSION['admin_id'], $_SESSION['admin_username']);
                $message = 'Logged out of Admin Dashboard.';
                $messageType = 'success';
            } elseif (!empty($_SESSION['admin_id'])) {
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
                }
            }
        }

        $isLoggedIn = !empty($_SESSION['admin_id']);
        if (!$isLoggedIn) {
            $this->render('admin/login', [
                'pageTitle'   => 'Admin Login | BloodLine',
                'activePage'  => 'admin',
                'message'     => $message,
                'messageType' => $messageType,
            ]);
            return;
        }

        $searchQ = trim($_GET['q'] ?? '');
        $editDonor = isset($_GET['edit_donor']) ? $this->donorModel->findById((int)$_GET['edit_donor']) : null;
        $homeStats = $this->donorModel->getHomeStats();

        $this->render('admin/dashboard', [
            'pageTitle'     => 'Admin Dashboard | BloodLine',
            'activePage'    => 'admin',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'message'       => $message,
            'messageType'   => $messageType,
            'adminUsername' => $_SESSION['admin_username'] ?? 'admin',
            'stats'         => [
                'donors'        => $homeStats['total_donors'],
                'cities'        => $homeStats['total_cities'],
                'open_requests' => $this->requestModel->getOpenCount(),
            ],
            'searchQ'       => $searchQ,
            'editDonor'     => $editDonor,
            'donors'        => $this->donorModel->adminSearch($searchQ),
            'requests'      => $this->requestModel->getAll(),
        ]);
    }
}
