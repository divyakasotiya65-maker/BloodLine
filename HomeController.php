<?php
/**
 * HomeController: loads homepage statistics and renders the landing view.
 */
class HomeController extends BaseController
{
    private Donor $donorModel;

    public function __construct(mysqli $conn)
    {
        $this->donorModel = new Donor($conn);
    }

    public function index(): void
    {
        $stats = $this->donorModel->getHomeStats();

        $this->render('home/index', [
            'pageTitle'   => 'BloodLine - Every Drop Connects a Life',
            'activePage'  => 'home',
            'donorCount'  => $stats['total_donors'],
            'cityCount'   => $stats['total_cities'],
        ]);
    }
}
