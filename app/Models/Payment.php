<?php
/**
 * Payment Model: voluntary money contributions made through Razorpay.
 *
 * InfinityFree blocks incoming webhooks, so the status is confirmed by asking the
 * Razorpay API about the order. A payment becomes "Paid" only after that confirmation.
 */
class Payment
{
    public const MIN_RUPEES = 10;
    public const MAX_RUPEES = 50000;
    public const STATUSES = ['Created', 'Paid', 'Failed'];

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Validate the form, store the payment, and create the matching Razorpay order.
     *
     * @return array{ok: bool, message: string, payment?: array}
     */
    public function start(array $data, ?int $donorId): array
    {
        $amount = trim((string)($data['amount'] ?? ''));
        $name = trim((string)($data['payer_name'] ?? ''));
        $email = trim((string)($data['payer_email'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($data['payer_phone'] ?? ''));

        if (!preg_match('/^[0-9]{1,6}$/', $amount) || (int)$amount < self::MIN_RUPEES || (int)$amount > self::MAX_RUPEES) {
            return ['ok' => false, 'message' => 'Enter a whole amount between ₹' . self::MIN_RUPEES . ' and ₹' . number_format(self::MAX_RUPEES) . '.'];
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            return ['ok' => false, 'message' => 'Enter your name (2 to 100 characters).'];
        }
        if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Enter a valid email address.'];
        }
        if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
            return ['ok' => false, 'message' => 'Enter a 10-digit mobile number or leave it blank.'];
        }

        $token = bin2hex(random_bytes(16));
        $amountPaise = (int)$amount * 100;
        $phoneValue = $phone !== '' ? $phone : null;
        $mode = RazorpayClient::mode();
        $stmt = $this->conn->prepare(
            'INSERT INTO payments (public_token, donor_id, payer_name, payer_email, payer_phone, amount_paise, mode)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sisssis', $token, $donorId, $name, $email, $phoneValue, $amountPaise, $mode);
        $stmt->execute();
        $id = (int)$stmt->insert_id;
        $stmt->close();

        $order = RazorpayClient::createOrder($amountPaise, 'BL-' . $id);
        $orderId = (string)($order['data']['id'] ?? '');
        if (!$order['ok'] || $orderId === '' || (int)($order['data']['amount'] ?? 0) !== $amountPaise) {
            // Shown only in Admin > Contributions; the visitor gets the general message below.
            $this->markFailed($id, 'The payment order could not be created. ' . ($order['error'] ?? ''));
            return ['ok' => false, 'message' => 'The payment could not be started. No money was taken. Please try again in a few minutes.'];
        }

        $upd = $this->conn->prepare('UPDATE payments SET razorpay_order_id = ? WHERE id = ?');
        $upd->bind_param('si', $orderId, $id);
        $upd->execute();
        $upd->close();

        return ['ok' => true, 'message' => '', 'payment' => $this->findById($id)];
    }

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
            return null;
        }
        return $this->findOne('public_token = ?', 's', $token);
    }

    public function findById(int $id): ?array
    {
        return $this->findOne('id = ?', 'i', $id);
    }

    public function markSignatureVerified(int $id): void
    {
        $stmt = $this->conn->prepare('UPDATE payments SET signature_verified_at = COALESCE(signature_verified_at, NOW()) WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }

    /** Ask Razorpay what happened to this order, save the answer, and return the current row. */
    public function refreshFromRazorpay(array $payment): array
    {
        $orderId = (string)$payment['razorpay_order_id'];
        if ($payment['status'] === 'Paid' || $orderId === '' || $payment['mode'] !== RazorpayClient::mode()) {
            return $payment;
        }

        $result = RazorpayClient::fetchOrderPayments($orderId);
        if (!$result['ok']) {
            return $payment;
        }

        $id = (int)$payment['id'];
        $failure = null;
        $isProcessing = false;
        foreach ((array)($result['data']['items'] ?? []) as $item) {
            if (
                ($item['order_id'] ?? '') !== $orderId
                || (int)($item['amount'] ?? 0) !== (int)$payment['amount_paise']
                || ($item['currency'] ?? '') !== $payment['currency']
            ) {
                continue;
            }
            if (($item['status'] ?? '') === 'authorized') {
                $captured = RazorpayClient::capturePayment((string)$item['id'], (int)$payment['amount_paise']);
                $item = $captured['ok'] ? $captured['data'] : $item;
            }
            if (($item['status'] ?? '') === 'captured') {
                $this->markPaid($id, (string)$item['id'], (string)($item['method'] ?? ''));
                return $this->findById($id) ?? $payment;
            }
            if (($item['status'] ?? '') === 'failed') {
                $failure ??= (string)($item['error_description'] ?? '') ?: 'The payment was declined.';
            } else {
                // Still being processed by the bank, or abandoned: another attempt may have succeeded.
                $isProcessing = true;
            }
        }

        // Do not report a failure while another attempt may still go through.
        if ($failure !== null && !$isProcessing) {
            $this->markFailed($id, $failure);
        }
        return $this->findById($id) ?? $payment;
    }

    public function getAll(string $status = ''): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM payments WHERE (? = '' OR status = ?) ORDER BY id DESC LIMIT 500"
        );
        $stmt->bind_param('ss', $status, $status);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $res->free();
        $stmt->close();
        return $rows;
    }

    /** @return array{test: int, live: int} Paid totals in paise. */
    public function getPaidTotals(): array
    {
        $totals = ['test' => 0, 'live' => 0];
        $res = $this->conn->query("SELECT mode, SUM(amount_paise) AS total FROM payments WHERE status = 'Paid' GROUP BY mode");
        while ($row = $res->fetch_assoc()) {
            $totals[$row['mode']] = (int)$row['total'];
        }
        $res->free();
        return $totals;
    }

    public static function formatAmount(int $paise): string
    {
        return '₹' . number_format($paise / 100, 2);
    }

    public static function receiptNumber(array $payment): string
    {
        return 'BL-' . date('Y', strtotime((string)$payment['created_at'])) . '-' . str_pad((string)$payment['id'], 6, '0', STR_PAD_LEFT);
    }

    private function markPaid(int $id, string $razorpayPaymentId, string $method): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE payments
             SET status = 'Paid', razorpay_payment_id = ?, method = ?, failure_reason = NULL, paid_at = NOW()
             WHERE id = ? AND status <> 'Paid'"
        );
        $stmt->bind_param('ssi', $razorpayPaymentId, $method, $id);
        $stmt->execute();
        $stmt->close();
    }

    private function markFailed(int $id, string $reason): void
    {
        $reason = mb_substr($reason, 0, 255);
        $stmt = $this->conn->prepare("UPDATE payments SET status = 'Failed', failure_reason = ? WHERE id = ? AND status <> 'Paid'");
        $stmt->bind_param('si', $reason, $id);
        $stmt->execute();
        $stmt->close();
    }

    /** $condition is always a literal from this class, never user input. */
    private function findOne(string $condition, string $type, $value): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM payments WHERE {$condition} LIMIT 1");
        $stmt->bind_param($type, $value);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $row ?: null;
    }
}
