<?php
/**
 * PaymentController: the "Support BloodLine" page, payment verification, results, and receipts.
 *
 * Contributions are voluntary. Blood requests, donor contacts, and every other service stay free.
 */
class PaymentController extends BaseController
{
    private Payment $paymentModel;
    private Donor $donorModel;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->paymentModel = new Payment($conn);
        $this->donorModel = new Donor($conn);
        $this->limiter = new RateLimiter($conn);
    }

    public function support(): void
    {
        $donor = self::isDonorLoggedIn() ? $this->donorModel->findById((int)$_SESSION['donor_id']) : null;
        $flash = self::takeFlash();
        $this->render('payments/support', [
            'pageTitle'   => 'Support BloodLine | Voluntary Contribution',
            'activePage'  => 'support',
            'message'     => $flash['message'],
            'messageType' => $flash['type'],
            'isAvailable' => RazorpayClient::isConfigured(),
            'isTestMode'  => RazorpayClient::mode() === 'test',
            'payer'       => [
                'name'  => (string)($donor['name'] ?? ''),
                'email' => (string)($donor['email'] ?? ''),
                'phone' => (string)($donor['phone'] ?? ''),
            ],
        ]);
    }

    /** Called by assets/js/support-payment.js. Creates the order and answers with JSON. */
    public function createOrder(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::redirect('index.php?page=support');
        }
        if (!self::verifyCsrf()) {
            $this->json(403, ['message' => 'This page has expired. Please reload it and try again.']);
        }
        if (!RazorpayClient::isConfigured()) {
            $this->json(503, ['message' => 'Contributions are not available right now.']);
        }
        $wait = $this->limiter->hit('payment-order', self::clientIp(), 10, 600);
        if ($wait !== null) {
            $this->json(429, ['message' => RateLimiter::waitMessage($wait)]);
        }

        $donorId = self::isDonorLoggedIn() ? (int)$_SESSION['donor_id'] : null;
        $result = $this->paymentModel->start($_POST, $donorId);
        if (!$result['ok']) {
            $this->json(422, ['message' => $result['message']]);
        }

        $payment = $result['payment'];
        $this->json(200, [
            'reference' => $payment['public_token'],
            'checkout'  => [
                'key'      => RazorpayClient::keyId(),
                'order_id' => $payment['razorpay_order_id'],
                'amount'   => (int)$payment['amount_paise'],
                'currency' => $payment['currency'],
                'prefill'  => [
                    'name'    => $payment['payer_name'],
                    'email'   => $payment['payer_email'],
                    'contact' => (string)$payment['payer_phone'],
                ],
            ],
        ]);
    }

    /** Receives the Razorpay Checkout response and checks it on the server. */
    public function verify(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::redirect('index.php?page=support');
        }
        $payment = $this->paymentModel->findByToken((string)($_POST['reference'] ?? ''));
        if (!$payment) {
            $this->paymentNotFound();
        }
        $resultUrl = 'index.php?page=payment-result&ref=' . $payment['public_token'];

        if (!self::verifyCsrf()) {
            // The result page asks Razorpay directly, so a payment is not lost if the session expired.
            self::redirect($resultUrl);
        }

        $signatureOk = !empty($payment['razorpay_order_id'])
            && $payment['mode'] === RazorpayClient::mode()
            && RazorpayClient::isConfigured()
            && RazorpayClient::isValidSignature(
                (string)$payment['razorpay_order_id'],
                (string)($_POST['razorpay_payment_id'] ?? ''),
                (string)($_POST['razorpay_signature'] ?? '')
            );
        if ($signatureOk) {
            $this->paymentModel->markSignatureVerified((int)$payment['id']);
        } else {
            error_log('Payment ' . (int)$payment['id'] . ': the checkout signature did not match.');
        }
        self::redirect($resultUrl);
    }

    /** Shows the success or failure page, based only on what Razorpay's API confirms. */
    public function result(): void
    {
        $payment = $this->paymentModel->findByToken((string)($_GET['ref'] ?? ''));
        if (!$payment) {
            $this->paymentNotFound();
        }

        $checkNote = '';
        if ($payment['status'] !== 'Paid') {
            $wait = $this->limiter->hit('payment-check', $payment['public_token'], 10, 300);
            if ($wait === null) {
                $payment = $this->paymentModel->refreshFromRazorpay($payment);
            }
            // Without this, "Check Again" would show the same page and look as if nothing happened.
            if (isset($_GET['checked'])) {
                $checkNote = $wait === null
                    ? 'Checked at ' . date('h:i:s A') . '. Nothing has changed: this payment is not confirmed.'
                    : RateLimiter::waitMessage($wait);
            }
        }

        $isPaid = $payment['status'] === 'Paid';
        $this->render($isPaid ? 'payments/success' : 'payments/failure', [
            'pageTitle'  => ($isPaid ? 'Thank You' : 'Payment Not Confirmed') . ' | BloodLine',
            'activePage' => 'support',
            'payment'    => $payment,
            'checkNote'  => $checkNote,
        ]);
    }

    public function receipt(): void
    {
        $payment = $this->paymentModel->findByToken((string)($_GET['ref'] ?? ''));
        if (!$payment || $payment['status'] !== 'Paid') {
            $this->paymentNotFound();
        }
        $this->render('payments/receipt', [
            'pageTitle'  => 'Receipt ' . Payment::receiptNumber($payment) . ' | BloodLine',
            'activePage' => 'support',
            'payment'    => $payment,
        ]);
    }

    private function paymentNotFound(): never
    {
        self::flash('error', 'That payment could not be found. Please check the link.');
        self::redirect('index.php?page=support');
    }

    private function json(int $status, array $data): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
