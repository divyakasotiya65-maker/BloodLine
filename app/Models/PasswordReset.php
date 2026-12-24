<?php
/**
 * PasswordReset Model: creates and verifies donor password reset tokens and OTP codes.
 */
class PasswordReset
{
    private const OTP_MAX_ATTEMPTS = 5;
    private const OTP_WINDOW = 900;
    private const MAX_EMAILS_PER_HOUR = 5;

    private mysqli $conn;
    private RateLimiter $limiter;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->limiter = new RateLimiter($conn);
    }

    /**
     * Request a password reset email for a donor identified by phone or email.
     *
     * Once the input is well formed the answer is always the same, so the form does not
     * reveal who is registered.
     *
     * @return array{ok: bool, message: string}
     */
    public function requestReset(string $identifier, string $resetBaseUrl): array
    {
        if (!self::isValidIdentifier($identifier)) {
            return ['ok' => false, 'message' => 'Please enter a valid 10-digit mobile number or registered email address.'];
        }
        if (!BrevoMailer::isConfigured()) {
            return ['ok' => false, 'message' => 'Password reset email is not available right now. Please contact BloodLine support.'];
        }

        $donor = $this->findDonorByIdentifier($identifier);
        $email = trim((string)($donor['email'] ?? ''));
        if ($donor && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendCode($donor, $email, $resetBaseUrl);
        }

        return [
            'ok' => true,
            'message' => 'If that account exists and has an email address, a 6-digit code and reset link are on their way. '
                . 'Check your spam folder too, and wait a minute before asking for another code. '
                . 'If you share an email with another donor, enter your mobile number instead.',
        ];
    }

    /**
     * Create a one-time code and link for a donor and email it. Failures are logged here.
     *
     * @param array{id: int|string, name: string} $donor
     * @return array{ok: bool, message: string}
     */
    public function sendCode(array $donor, string $email, string $resetBaseUrl): array
    {
        $donorId = (int)$donor['id'];

        if ($this->hasRecentActiveRequest($donorId)) {
            return ['ok' => false, 'message' => 'A code was sent less than 60 seconds ago.'];
        }
        $wait = $this->limiter->hit('reset-email', (string)$donorId, self::MAX_EMAILS_PER_HOUR, 3600);
        if ($wait !== null) {
            return ['ok' => false, 'message' => RateLimiter::waitMessage($wait)];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $otpCode = (string)random_int(100000, 999999);
        $otpHash = password_hash($otpCode, PASSWORD_DEFAULT);

        // Invalidate previous unused requests so only the latest code/link works.
        $inv = $this->conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE donor_id = ? AND used_at IS NULL');
        $inv->bind_param('i', $donorId);
        $inv->execute();
        $inv->close();

        $ins = $this->conn->prepare(
            'INSERT INTO password_resets (donor_id, token_hash, otp_hash, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))'
        );
        $ins->bind_param('iss', $donorId, $tokenHash, $otpHash);
        $ins->execute();
        $resetRowId = (int)$ins->insert_id;
        $ins->close();

        $separator = strpos($resetBaseUrl, '?') !== false ? '&' : '?';
        $mailResult = BrevoMailer::sendPasswordResetEmail(
            $email,
            (string)$donor['name'],
            $otpCode,
            $resetBaseUrl . $separator . 'token=' . urlencode($rawToken)
        );

        if (!$mailResult['ok']) {
            // Remove the unsent reset record so the 60s cooldown does not block retry.
            $del = $this->conn->prepare('DELETE FROM password_resets WHERE id = ?');
            $del->bind_param('i', $resetRowId);
            $del->execute();
            $del->close();
            return ['ok' => false, 'message' => $mailResult['message']];
        }

        return ['ok' => true, 'message' => 'Verification code sent.'];
    }

    /**
     * Validate a raw hex token from the reset link.
     */
    public function validateToken(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if (strlen($rawToken) !== 64 || !ctype_xdigit($rawToken)) {
            return null;
        }

        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->conn->prepare(
            'SELECT pr.id AS reset_id, pr.donor_id, d.name, d.phone, d.email
             FROM password_resets pr
             INNER JOIN donors d ON d.id = pr.donor_id
             WHERE pr.token_hash = ?
               AND pr.used_at IS NULL
               AND pr.expires_at > NOW()
             LIMIT 1'
        );
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        return $row ?: null;
    }

    /**
     * Reset a donor's PIN/password using a valid link token.
     *
     * @return array{ok: bool, message: string}
     */
    public function resetByToken(string $rawToken, string $newPassword, string $confirmPassword): array
    {
        $pwCheck = $this->validateNewPassword($newPassword, $confirmPassword);
        if (!$pwCheck['ok']) {
            return $pwCheck;
        }

        $record = $this->validateToken($rawToken);
        if (!$record) {
            return ['ok' => false, 'message' => 'This reset link is invalid or has expired. Please request a new password reset.'];
        }

        return $this->applyNewPassword((int)$record['donor_id'], $newPassword);
    }

    /**
     * Reset a donor's PIN/password using their registered mobile/email and 6-digit OTP.
     *
     * @return array{ok: bool, message: string}
     */
    public function resetByOtp(
        string $identifier,
        string $otpCode,
        string $newPassword,
        string $confirmPassword
    ): array {
        $otpCode = preg_replace('/\s+/', '', $otpCode);
        if (!self::isValidIdentifier($identifier)) {
            return ['ok' => false, 'message' => 'Please enter a valid 10-digit mobile number or registered email address.'];
        }
        if (!preg_match('/^[0-9]{6}$/', $otpCode)) {
            return ['ok' => false, 'message' => 'Please enter the 6-digit verification code sent to your email.'];
        }

        $pwCheck = $this->validateNewPassword($newPassword, $confirmPassword);
        if (!$pwCheck['ok']) {
            return $pwCheck;
        }

        $donor = $this->findDonorByIdentifier($identifier);
        // Count per donor, so switching between mobile number and email gives no extra guesses.
        $subject = $donor ? 'donor:' . (int)$donor['id'] : 'unknown:' . RateLimiter::normalize($identifier);
        $wait = $this->limiter->hit('otp', $subject, self::OTP_MAX_ATTEMPTS, self::OTP_WINDOW);
        if ($wait !== null) {
            return ['ok' => false, 'message' => RateLimiter::waitMessage($wait)];
        }

        $otpHash = $donor ? $this->findActiveOtpHash((int)$donor['id']) : null;
        if ($otpHash === null || !password_verify($otpCode, $otpHash)) {
            return ['ok' => false, 'message' => 'That code is incorrect or has expired. Check the latest email or request a new code.'];
        }

        $this->limiter->clear('otp', $subject);
        return $this->applyNewPassword((int)$donor['id'], $newPassword);
    }

    private function findActiveOtpHash(int $donorId): ?string
    {
        $stmt = $this->conn->prepare(
            'SELECT otp_hash
             FROM password_resets
             WHERE donor_id = ?
               AND used_at IS NULL
               AND expires_at > NOW()
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->bind_param('i', $donorId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $row ? (string)$row['otp_hash'] : null;
    }

    private function applyNewPassword(int $donorId, string $newPassword): array
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        $this->conn->begin_transaction();
        try {
            $upd = $this->conn->prepare('UPDATE donors SET password_hash = ? WHERE id = ?');
            $upd->bind_param('si', $hash, $donorId);
            $upd->execute();
            $upd->close();

            $mark = $this->conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE donor_id = ? AND used_at IS NULL');
            $mark->bind_param('i', $donorId);
            $mark->execute();
            $mark->close();

            $this->conn->commit();
            return [
                'ok' => true,
                'message' => 'Your Donor PIN / Password has been saved. You can now log in with your mobile number and new PIN.',
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('PasswordReset applyNewPassword failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Could not update your PIN / Password. Please try again.'];
        }
    }

    private static function isValidIdentifier(string $identifier): bool
    {
        $identifier = trim($identifier);
        if (strpos($identifier, '@') !== false) {
            return filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        }
        return preg_match('/^[0-9]{10}$/', preg_replace('/\D+/', '', $identifier)) === 1;
    }

    /** Returns null when nothing matches, or when several donors share the email address. */
    private function findDonorByIdentifier(string $identifier): ?array
    {
        $identifier = trim($identifier);
        if (strpos($identifier, '@') === false) {
            $value = preg_replace('/\D+/', '', $identifier);
            $stmt = $this->conn->prepare('SELECT id, name, phone, email FROM donors WHERE phone = ? ORDER BY id ASC LIMIT 1');
        } else {
            $value = $identifier;
            $stmt = $this->conn->prepare('SELECT id, name, phone, email FROM donors WHERE LOWER(email) = LOWER(?) LIMIT 2');
        }
        $stmt->bind_param('s', $value);
        $stmt->execute();
        $res = $stmt->get_result();
        $matches = [];
        while ($row = $res->fetch_assoc()) {
            $matches[] = $row;
        }
        $res->free();
        $stmt->close();

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function validateNewPassword(string $newPassword, string $confirmPassword): array
    {
        if (strlen($newPassword) < 4) {
            return ['ok' => false, 'message' => 'New PIN / Password must be at least 4 characters long.'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'message' => 'New PIN / Password and Confirm PIN / Password do not match.'];
        }
        return ['ok' => true, 'message' => ''];
    }

    private function hasRecentActiveRequest(int $donorId): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT id FROM password_resets
             WHERE donor_id = ?
               AND used_at IS NULL
               AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
             LIMIT 1'
        );
        $stmt->bind_param('i', $donorId);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = (bool)$res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $exists;
    }
}
