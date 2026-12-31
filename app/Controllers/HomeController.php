<?php
/**
 * HomeController: the homepage and the information pages (About, Contact, Privacy, Compatibility).
 */
class HomeController extends BaseController
{
    private mysqli $conn;
    private Donor $donorModel;
    private BloodRequest $requestModel;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->donorModel = new Donor($conn);
        $this->requestModel = new BloodRequest($conn);
    }

    public function index(): void
    {
        $stats = $this->donorModel->getHomeStats();

        $this->render('home/index', [
            'pageTitle'        => 'BloodLine - Every Drop Connects a Life',
            'activePage'       => 'home',
            'donorCount'       => $stats['total_donors'],
            'cityCount'        => $stats['total_cities'],
            'openRequestCount' => $this->requestModel->getActiveCount(),
            'latestRequests'   => $this->requestModel->getActive([], 1, 3)['rows'],
        ]);
    }

    public function about(): void
    {
        $stats = $this->donorModel->getHomeStats();

        $this->render('pages/about', [
            'pageTitle'        => 'About BloodLine | Voluntary Donor Portal',
            'activePage'       => 'about',
            'donorCount'       => $stats['total_donors'],
            'cityCount'        => $stats['total_cities'],
            'openRequestCount' => $this->requestModel->getActiveCount(),
        ]);
    }

    public function privacy(): void
    {
        $this->render('pages/privacy', ['pageTitle' => 'Privacy | BloodLine', 'activePage' => 'privacy']);
    }

    /** Blood group compatibility help. Works for guests too, because the answer may be urgent. */
    public function compatibility(): void
    {
        $group = (string)($_GET['group'] ?? '');
        if (!in_array($group, Donor::ALLOWED_GROUPS, true)) {
            $group = '';
        }
        if ($group === '' && self::isDonorLoggedIn()) {
            $group = (string)($this->donorModel->findById((int)$_SESSION['donor_id'])['blood_group'] ?? '');
        }
        $this->render('pages/compatibility', [
            'pageTitle'  => 'Blood Group Compatibility | BloodLine',
            'activePage' => 'compatibility',
            'group'      => $group,
        ]);
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->render('pages/not_found', ['pageTitle' => 'Page Not Found | BloodLine', 'activePage' => '']);
    }

    public function contact(): void
    {
        ['message' => $message, 'type' => $messageType] = self::takeFlash();
        $form = [
            'name'    => '',
            'email'   => '',
            'phone'   => '',
            'subject' => '',
            'message' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($form as $key => $unused) {
                $form[$key] = trim($_POST[$key] ?? '');
            }
            $form['phone'] = preg_replace('/\D+/', '', $form['phone']);

            if (!self::verifyCsrf()) {
                $message = 'This page has expired. Your text is still here: please submit it again.';
            } elseif (($wait = (new RateLimiter($this->conn))->hit('contact', self::clientIp(), 10, 3600)) !== null) {
                $message = RateLimiter::waitMessage($wait);
            } else {
                $res = (new ContactMessage($this->conn))->create($_POST);
                if ($res['ok']) {
                    self::flash('success', $res['message']);
                    self::redirect('index.php?page=contact');
                }
                $message = $res['message'];
            }
            $messageType = 'error';
        }

        $this->render('pages/contact', [
            'pageTitle'   => 'Contact Us & Helpline | BloodLine',
            'activePage'  => 'contact',
            'message'     => $message,
            'messageType' => $messageType,
            'form'        => $form,
        ]);
    }
}
