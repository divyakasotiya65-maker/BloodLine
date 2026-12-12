<?php
/**
 * HomeController: handles the homepage, About BloodLine, and Contact Us pages.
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
            'openRequestCount' => $this->requestModel->getOpenCount(),
        ]);
    }

    public function about(): void
    {
        $stats = $this->donorModel->getHomeStats();

        $this->render('pages/about', [
            'pageTitle'        => 'About BloodLine | National Voluntary Donor Portal',
            'activePage'       => 'about',
            'donorCount'       => $stats['total_donors'],
            'cityCount'        => $stats['total_cities'],
            'openRequestCount' => $this->requestModel->getOpenCount(),
        ]);
    }

    public function contact(): void
    {
        $message = '';
        $messageType = '';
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
                $message = 'Security token expired. Please refresh the page and try again.';
                $messageType = 'error';
            } else {
                $contactModel = new ContactMessage($this->conn);
                $res = $contactModel->create($_POST);
                $message = $res['message'];
                $messageType = $res['ok'] ? 'success' : 'error';
                if ($res['ok']) {
                    $form = array_map(static fn() => '', $form);
                }
            }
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
