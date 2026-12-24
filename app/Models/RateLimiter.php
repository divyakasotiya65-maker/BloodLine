<?php
/**
 * RateLimiter Model: limits repeated attempts for logins, verification codes, and payment orders.
 *
 * Subjects (mobile numbers, emails, IP addresses) are stored only as SHA-256 hashes.
 */
class RateLimiter
{
    private const LOGIN_WINDOW = 900;
    private const LOGIN_MAX_PER_ACCOUNT = 5;
    private const LOGIN_MAX_PER_IP = 50;

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Record one attempt. Returns null when it is allowed, or the seconds to wait when it is not.
     *
     * The attempt is stored before it is counted, so parallel requests cannot slip past the limit.
     */
    public function hit(string $action, string $subject, int $max, int $windowSeconds): ?int
    {
        $bucket = self::bucket($action, $subject);

        $wait = $this->secondsUntilAllowed($bucket, $max, $windowSeconds, PHP_INT_MAX);
        if ($wait !== null) {
            return $wait;
        }

        $stmt = $this->conn->prepare('INSERT INTO rate_limits (bucket, created_at) VALUES (?, NOW())');
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
        $attemptId = (int)$stmt->insert_id;
        $stmt->close();

        if (random_int(1, 100) === 1) {
            $this->conn->query('DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        }

        return $this->secondsUntilAllowed($bucket, $max, $windowSeconds, $attemptId);
    }

    public function clear(string $action, string $subject): void
    {
        $bucket = self::bucket($action, $subject);
        $stmt = $this->conn->prepare('DELETE FROM rate_limits WHERE bucket = ?');
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
        $stmt->close();
    }

    /** Returns an error message when this login must be refused, or null when it may continue. */
    public function guardLogin(string $role, string $identifier, string $ip): ?string
    {
        $wait = $this->hit('login-ip', $ip, self::LOGIN_MAX_PER_IP, self::LOGIN_WINDOW)
            ?? $this->hit('login-' . $role, self::normalize($identifier), self::LOGIN_MAX_PER_ACCOUNT, self::LOGIN_WINDOW);
        return $wait === null ? null : self::waitMessage($wait);
    }

    public function loginSucceeded(string $role, string $identifier): void
    {
        $this->clear('login-' . $role, self::normalize($identifier));
    }

    public static function waitMessage(int $seconds): string
    {
        $minutes = max(1, (int)ceil($seconds / 60));
        return "Too many attempts. Please try again in {$minutes} minute" . ($minutes === 1 ? '' : 's') . '.';
    }

    /** Make "98765 43210" and "9876543210" count as the same account. */
    public static function normalize(string $identifier): string
    {
        $identifier = mb_strtolower(trim($identifier));
        $digits = preg_replace('/\D+/', '', $identifier);
        return strpos($identifier, '@') === false && strlen($digits) === 10 ? $digits : $identifier;
    }

    private static function bucket(string $action, string $subject): string
    {
        return hash('sha256', $action . '|' . $subject);
    }

    private function secondsUntilAllowed(string $bucket, int $max, int $windowSeconds, int $upToId): ?int
    {
        // For the attempt just stored, compare with ">": the attempt itself is part of the count.
        $limit = $upToId === PHP_INT_MAX ? $max : $max + 1;
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) AS cnt,
                    TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MIN(created_at), INTERVAL ? SECOND)) AS wait_seconds
             FROM rate_limits
             WHERE bucket = ? AND id <= ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)'
        );
        $stmt->bind_param('isii', $windowSeconds, $bucket, $upToId, $windowSeconds);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        return (int)$row['cnt'] >= $limit ? max(1, (int)$row['wait_seconds']) : null;
    }
}
