<?php
/**
 * RazorpayClient: server-side calls to the Razorpay REST API using PHP cURL.
 */
class RazorpayClient
{
    private const API_URL = 'https://api.razorpay.com/v1';
    private const MAX_ATTEMPTS = 6;

    public static function isConfigured(): bool
    {
        if (!defined('RAZORPAY_KEY_ID') || !defined('RAZORPAY_KEY_SECRET') || !function_exists('curl_init')) {
            return false;
        }
        $secret = (string)RAZORPAY_KEY_SECRET;
        return strpos((string)RAZORPAY_KEY_ID, 'rzp_' . self::mode() . '_') === 0
            && $secret !== ''
            && strpos($secret, 'YOUR_') !== 0;
    }

    /** Test mode unless the configuration explicitly says live. */
    public static function mode(): string
    {
        return defined('RAZORPAY_MODE') && RAZORPAY_MODE === 'live' ? 'live' : 'test';
    }

    /** The Key ID is public and may be sent to the browser. The Key Secret may not. */
    public static function keyId(): string
    {
        return (string)RAZORPAY_KEY_ID;
    }

    /** @return array{ok: bool, data: array, error?: string} */
    public static function createOrder(int $amountPaise, string $receipt): array
    {
        return self::request('POST', '/orders', [
            'amount'   => $amountPaise,
            'currency' => 'INR',
            'receipt'  => $receipt,
            'notes'    => ['purpose' => 'Voluntary contribution to BloodLine'],
        ]);
    }

    /** @return array{ok: bool, data: array} */
    public static function fetchOrderPayments(string $orderId): array
    {
        return self::request('GET', '/orders/' . rawurlencode($orderId) . '/payments');
    }

    /** @return array{ok: bool, data: array} */
    public static function capturePayment(string $paymentId, int $amountPaise): array
    {
        return self::request('POST', '/payments/' . rawurlencode($paymentId) . '/capture', [
            'amount'   => $amountPaise,
            'currency' => 'INR',
        ]);
    }

    /** $orderId must come from our own database, not from the browser. */
    public static function isValidSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, (string)RAZORPAY_KEY_SECRET);
        return hash_equals($expected, $signature);
    }

    /** @return array{ok: bool, data: array, error?: string} "error" is for administrators, not for visitors. */
    private static function request(string $method, string $path, ?array $body = null): array
    {
        if (!self::isConfigured()) {
            error_log('RazorpayClient: keys are missing or do not match RAZORPAY_MODE.');
            return ['ok' => false, 'data' => []];
        }

        $retryAfter = 0;
        $ch = curl_init(self::API_URL . $path);
        $options = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 20,
            // A repeated request needs a new connection: the server that refused it tends to keep refusing.
            CURLOPT_FORBID_REUSE   => true,
            CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$retryAfter): int {
                if (stripos($line, 'Retry-After:') === 0) {
                    $retryAfter = (int)trim(substr($line, 12));
                }
                return strlen($line);
            },
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body);
        }
        curl_setopt_array($ch, $options);

        // Razorpay sometimes refuses a request as "Too many requests" (429) and says when to ask again.
        // A refused request was not carried out, so repeating it cannot create a second order.
        for ($attempt = 1; ; $attempt++) {
            $retryAfter = 0;
            $response = curl_exec($ch);
            $error = curl_error($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($status !== 429 || $attempt >= self::MAX_ATTEMPTS) {
                break;
            }
            sleep(min(3, max(1, $retryAfter)));
        }
        curl_close($ch);

        $data = is_string($response) ? json_decode($response, true) : null;
        if ($status >= 200 && $status < 300 && is_array($data)) {
            return ['ok' => true, 'data' => $data];
        }

        $reason = $error !== '' ? $error : (string)($data['error']['description'] ?? 'unexpected response');
        if ($status === 401) {
            $reason .= '. Razorpay does not accept the Key ID and Key Secret in config/razorpay.php';
        }
        error_log("RazorpayClient: {$method} {$path} failed (HTTP {$status}): {$reason}");
        return ['ok' => false, 'data' => [], 'error' => "HTTP {$status}: {$reason}"];
    }
}
