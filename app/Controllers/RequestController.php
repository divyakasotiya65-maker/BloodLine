<?php
/**
 * RequestController: handles urgent hospital blood requests.
 */
class RequestController extends BaseController
{
    private BloodRequest $requestModel;

    public function __construct(mysqli $conn)
    {
        $this->requestModel = new BloodRequest($conn);
    }

    public function index(): void
    {
        if (self::isHospitalLoggedIn()) {
            header('Location: index.php?page=hospital-dashboard');
            exit;
        }

        $message = '';
        $messageType = '';

        $old = [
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

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? 'create_request';

            if (!self::verifyCsrf()) {
                $message = 'Security verification failed. Please refresh the page and submit again.';
                $messageType = 'error';
            } elseif ($action === 'mark_fulfilled') {
                $reqId = (int)($_POST['request_id'] ?? 0);
                if ($this->requestModel->updateStatus($reqId, 'Fulfilled')) {
                    $message = 'Request marked as fulfilled and removed from active requests.';
                    $messageType = 'success';
                }
            } else {
                foreach ($old as $key => $unused) {
                    $old[$key] = trim($_POST[$key] ?? '');
                }
                $old['contact_phone'] = preg_replace('/\D+/', '', $old['contact_phone']);
                if ($old['units_needed'] === '') {
                    $old['units_needed'] = '1';
                }
                if ($old['urgency'] === '') {
                    $old['urgency'] = 'Urgent';
                }

                $res = $this->requestModel->create($_POST);
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';

                if ($res['ok']) {
                    $old = [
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
                }
            }
        }

        $filterGroup = trim($_GET['blood_group'] ?? '');
        if ($filterGroup !== '' && !in_array($filterGroup, Donor::ALLOWED_GROUPS, true)) {
            $filterGroup = '';
        }

        $requests = $this->requestModel->getOpenRequests($filterGroup);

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
}
