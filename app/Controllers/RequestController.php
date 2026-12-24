<?php
/**
 * RequestController: handles urgent hospital blood requests.
 */
class RequestController extends BaseController
{
    private const EMPTY_FORM = [
        'patient_name' => '',
        'blood_group' => '',
        'units_needed' => '1',
        'hospital_name' => '',
        'city' => '',
        'state' => '',
        'contact_name' => '',
        'contact_phone' => '',
        'urgency' => 'Urgent',
        'required_date' => '',
        'notes' => '',
    ];

    private BloodRequest $requestModel;

    public function __construct(mysqli $conn)
    {
        $this->requestModel = new BloodRequest($conn);
    }

    public function index(): void
    {
        if (self::isHospitalLoggedIn()) {
            self::redirect('index.php?page=hospital-dashboard');
        }

        $flash = self::takeFlash();
        $message = $flash['message'];
        $messageType = $flash['type'];
        $old = self::EMPTY_FORM;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? 'create_request';

            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please refresh the page and submit again.';
                $messageType = 'error';
            } elseif ($action === 'mark_fulfilled') {
                if ($this->closeRequest((int)($_POST['request_id'] ?? 0))) {
                    self::flash('success', 'Request marked as fulfilled and removed from active requests.');
                } else {
                    self::flash('error', 'Only the person who posted an open request, or an administrator, can mark it fulfilled.');
                }
                self::redirect('index.php?page=requests');
            } else {
                foreach ($old as $key => $default) {
                    $value = trim((string)($_POST[$key] ?? ''));
                    $old[$key] = $value !== '' ? $value : $default;
                }
                $old['contact_phone'] = preg_replace('/\D+/', '', $old['contact_phone']);

                $donorId = self::isDonorLoggedIn() ? (int)$_SESSION['donor_id'] : null;
                $res = $this->requestModel->create($_POST, null, $donorId);
                if ($res['ok']) {
                    // Redirect so refreshing the page does not post the request twice.
                    self::flash('success', $res['message']);
                    self::redirect('index.php?page=requests');
                }
                $message = $res['message'];
                $messageType = 'error';
            }
        }

        $filterGroup = trim((string)($_GET['blood_group'] ?? ''));
        if ($filterGroup !== '' && !in_array($filterGroup, Donor::ALLOWED_GROUPS, true)) {
            $filterGroup = '';
        }

        $requests = $this->requestModel->getOpenRequests($filterGroup);
        foreach ($requests as &$request) {
            $request['is_own'] = self::isDonorLoggedIn() && (int)$request['donor_id'] === (int)$_SESSION['donor_id'];
            $request['can_close'] = $request['is_own'] || self::isAdminLoggedIn();
        }
        unset($request);

        $this->render('requests/index', [
            'pageTitle'     => 'Urgent Blood Requests | BloodLine',
            'activePage'    => 'requests',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'message'       => $message,
            'messageType'   => $messageType,
            'old'           => $old,
            'filterGroup'   => $filterGroup,
            'requests'      => $requests,
        ]);
    }

    private function closeRequest(int $requestId): bool
    {
        if (self::isAdminLoggedIn()) {
            return $this->requestModel->updateStatus($requestId, 'Fulfilled');
        }
        return self::isDonorLoggedIn()
            && $this->requestModel->closeForDonor($requestId, (int)$_SESSION['donor_id']);
    }
}
