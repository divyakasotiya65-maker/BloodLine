<?php
/**
 * RequestController: the board of urgent blood requests, posting a request, and its status.
 */
class RequestController extends BaseController
{
    private const PER_PAGE = 12;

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
    private Donor $donorModel;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->requestModel = new BloodRequest($conn);
        $this->donorModel = new Donor($conn);
        $this->limiter = new RateLimiter($conn);
    }

    public function index(): void
    {
        if (self::isHospitalLoggedIn()) {
            self::redirect('index.php?page=hospital-dashboard');
        }

        $donor = self::isDonorLoggedIn() ? $this->donorModel->findById((int)$_SESSION['donor_id']) : null;
        ['message' => $message, 'type' => $messageType] = self::takeFlash();
        $old = self::EMPTY_FORM;
        if ($donor) {
            // Saves typing for the most common case; every field can be changed.
            $old = array_merge($old, [
                'city' => $donor['city'],
                'state' => $donor['state'],
                'contact_name' => $donor['name'],
                'contact_phone' => $donor['phone'],
            ]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $messageType = 'error';

            if (!self::verifyCsrf()) {
                $message = 'This page has expired. Please submit the form again.';
            } elseif ($action === 'set_request_status') {
                $status = (string)($_POST['new_status'] ?? '');
                $id = (int)($_POST['request_id'] ?? 0);
                $changed = self::isAdminLoggedIn()
                    ? $this->requestModel->updateStatus($id, $status)
                    : ($donor && $this->requestModel->updateStatusForDonor($id, (int)$donor['id'], $status));
                self::flash(
                    $changed ? 'success' : 'error',
                    $changed
                        ? "Request #{$id} is now marked \"{$status}\"."
                        : 'This request could not be changed. Only the person who posted an active request, or an administrator, can change its status.'
                );
                self::redirect('index.php?page=requests' . (($_POST['return'] ?? '') === 'mine' ? '&view=mine' : ''));
            } elseif ($action === 'create_request') {
                $owner = $donor ? 'donor:' . $donor['id'] : 'admin:' . (int)$_SESSION['admin_id'];
                $wait = $this->limiter->hit('blood-request', $owner, 20, 3600);
                $res = $wait !== null
                    ? ['ok' => false, 'message' => RateLimiter::waitMessage($wait)]
                    : $this->requestModel->create($_POST, null, $donor ? (int)$donor['id'] : null);
                if ($res['ok']) {
                    // Redirect so refreshing the page does not post the request twice.
                    self::flash('success', $res['message']);
                    self::redirect('index.php?page=requests' . ($donor ? '&view=mine' : ''));
                }
                $message = $res['message'];
            } else {
                $message = 'That action is not available.';
            }

            foreach ($old as $key => $default) {
                $old[$key] = trim((string)($_POST[$key] ?? ''));
            }
        }

        // "My requests" belongs to donors: administrators see everything in the admin area.
        $showMine = $donor !== null && ($_GET['view'] ?? '') === 'mine';
        $filters = [
            'blood_group' => in_array($_GET['blood_group'] ?? '', Donor::ALLOWED_GROUPS, true) ? $_GET['blood_group'] : '',
            'state' => trim($_GET['state'] ?? ''),
            'city' => trim($_GET['city'] ?? ''),
            'urgency' => isset(BloodRequest::URGENCIES[$_GET['urgency'] ?? '']) ? $_GET['urgency'] : '',
            'can_help' => $donor !== null && ($_GET['can_help'] ?? '') === '1' ? '1' : '',
        ];
        $page = self::pageNumber();
        if ($showMine) {
            $rows = $this->requestModel->getForDonor((int)$donor['id']);
            $result = ['rows' => $rows, 'total' => count($rows)];
        } else {
            $groups = $filters['blood_group'] !== '' ? [$filters['blood_group']] : [];
            if ($filters['can_help'] !== '') {
                $patients = BloodCompatibility::patientsFor($donor['blood_group']);
                // Both filters at once: keep the chosen group only if this donor can help it.
                $groups = $groups ? (array_values(array_intersect($groups, $patients)) ?: ['none']) : $patients;
            }
            $result = $this->requestModel->getActive(['blood_groups' => $groups] + $filters, $page, self::PER_PAGE);
        }

        foreach ($result['rows'] as &$request) {
            $request['is_own'] = $donor !== null && (int)$request['donor_id'] === (int)$donor['id'];
            $request['can_manage'] = BloodRequest::isActive($request) && ($request['is_own'] || self::isAdminLoggedIn());
        }
        unset($request);

        $this->render('requests/index', [
            'pageTitle'     => ($showMine ? 'My Blood Requests' : 'Urgent Blood Requests') . ' | BloodLine',
            'activePage'    => 'requests',
            'allowedGroups' => Donor::ALLOWED_GROUPS,
            'states'        => Donor::STATES,
            'message'       => $message,
            'messageType'   => $messageType,
            'old'           => $old,
            'filters'       => $filters,
            'showMine'      => $showMine,
            'donor'         => $donor,
            'requests'      => $result['rows'],
            'total'         => $result['total'],
            'page'          => $page,
            'perPage'       => self::PER_PAGE,
        ]);
    }
}
