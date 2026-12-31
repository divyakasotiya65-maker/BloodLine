<?php
/**
 * PasswordReset Model: creates and verifies password reset links and 6-digit codes
 * for donors and for hospitals. Each account type has its own table of codes.
 */
class PasswordReset
{
    private const OTP_MAX_ATTEMPTS = 5;
    private const OTP_WINDOW = 900;
    private const MAX_EMAILS_PER_HOUR = 5;

    // Table and column names come only from here, never from user input.
    private const ACCOUNT_TYPES = [
        'donor' => [
            'resets' => 'password_resets',
            'owner' => 'donor_id',
            'accounts' => 'donors',
            'name' => 'name',
            'allowed' => '1 = 1',
            'min_length' => 4,
            'password' => 'PIN / Password',
            'identifier_help' => 'Please enter a valid 10-digit mobile number or registered email address.',
            'sent' => 'If that account exists and has an email address, a 6-digit code and reset link are on their way. '
                . 'Check your spam folder too, and wait a minute before asking for another code. '
                . 'If you share an email with another donor, enter your mobile number instead.',
            'saved' => 'Your Donor PIN / Password has been saved. You can now log in with your mobile number and new PIN.',
        ],
        'hospital' => [
            'resets' => 'hospital_password_resets',
            'owner' => 'hospital_id',
            'accounts' => 'hospitals',
            'name' => 'hospital_name',
            // A blocked hospital cannot log in, so it gets no codes either.
            'allowed' => 'a.is_blocked = 0',
            'min_length' => 10,
            'password' => 'Password',
            'identifier_help' => 'Please enter the email address your hospital logs in with.',
            'sent' => 'If a hospital account uses that email address, a 6-digit code and reset link are on their way. '
                . 'Check your spam folder too, and wait a minute before asking for another code.',
            'saved' => 'Your hospital password has been saved. You can now log in with your hospital email and new password.',
        ],
    ];

    private mysqli $conn;
    private RateLimiter $limiter;
    private string $role;
    private array $type;

    /** @param string $role 'donor' or 'hospital' */
    public function __construct(mysqli $conn, string $role = 'donor')
    {
        $this->conn = $conn;
        $this->limiter = new RateLimiter($conn);
        $this->role = $role;
        $this->type = self::ACCOUNT_TYPES[$role];
    }

    /**
     * Request a password reset email. Donors are found by phone or email, hospitals by email.
     *
     * Once the input is well formed the answer is always the same, so the form does not
     * reveal who is registered.
     *
     * @return array{ok: bool, message: string}
     */
    public function requestReset(string $identifier, string $resetBaseUrl): array
    {
        if (!$this->isValidIdentifier($identifier)) {
            return ['ok' => false, 'message' => $this->type['identifier_help']];
        }
        if (!BrevoMailer::isConfigured()) {
            return ['ok' => false, 'message' => 'Password reset email is not available right now. Please contact BloodLine support.'];
        }

        $account = $this->findAccount($identifier);
        $email = trim((string)($account['email'] ?? ''));
        if ($account && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendCode($account, $email, $resetBaseUrl);
        }

        return ['ok' => true, 'message' => $this->type['sent']];
    }

    /**
     * Create a one-time code and link for an account and email it. Failures are logged here.
     *
     * @param array{id: int|string, name: string} $account
     * @return array{ok: bool, message: string}
     */
    public function sendCode(array $account, string $email, string $resetBaseUrl): array
    {
        $accountId = (int)$account['id'];

        if ($this->hasRecentActiveRequest($accountId)) {
            return ['ok' => false, 'message' => 'A code was sent less than 60 seconds ago.'];
        }
        $wait = $this->limiter->hit('reset-email', "{$this->role}:{$accountId}", self::MAX_EMAILS_PER_HOUR, 3600);
        if ($wait !== null) {
            return ['ok' => false, 'message' => RateLimiter::waitMessage($wait)];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $otpCode = (string)random_int(100000, 999999);
        $otpHash = password_hash($otpCode, PASSWORD_DEFAULT);

        // Invalidate previous unused requests so only the latest code/link works.
        $this->markUsed($accountId);

        $ins = $this->conn->prepare(
            "INSERT INTO {$this->type['resets']} ({$this->type['owner']}, token_hash, otp_hash, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))"
        );
        $ins->bind_param('iss', $accountId, $tokenHash, $otpHash);
        $ins->execute();
        $resetRowId = (int)$ins->insert_id;
        $ins->close();

        $separator = strpos($resetBaseUrl, '?') !== false ? '&' : '?';
        $mailResult = BrevoMailer::sendPasswordResetEmail(
            $email,
            (string)$account['name'],
            $otpCode,
            $resetBaseUrl . $separator . 'token=' . urlencode($rawToken),
            $this->role
        );

        if (!$mailResult['ok']) {
            // Remove the unsent reset record so the 60s cooldown does not block retry.
            $del = $this->conn->prepare("DELETE FROM {$this->type['resets']} WHERE id = ?");
            $del->bind_param('i', $resetRowId);
            $del->execute();
            $del->close();
            return ['ok' => false, 'message' => $mailResult['message']];
        }

        return ['ok' => true, 'message' => 'Verification code sent.'];
    }

    /**
     * Validate a raw hex token from the reset link.
     *
     * @return array{id: int, name: string, phone: string, email: ?string}|null
     */
    public function validateToken(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if (strlen($rawToken) !== 64 || !ctype_xdigit($rawToken)) {
            return null;
        }

        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->conn->prepare(
            "SELECT a.id, a.{$this->type['name']} AS name, a.phone, a.email
             FROM {$this->type['resets']} pr
             INNER JOIN {$this->type['accounts']} a ON a.id = pr.{$this->type['owner']}
             WHERE pr.token_hash = ?
               AND pr.used_at IS NULL
               AND pr.expires_at > NOW()
               AND {$this->type['allowed']}
             LIMIT 1"
        );
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ?: null;
    }

    /**
     * Save a new PIN/password using a valid link token.
     *
     * @return array{ok: bool, message: string}
     */
    public function resetByToken(string $rawToken, string $newPassword, string $confirmPassword): array
    {
        $pwCheck = $this->validateNewPassword($newPassword, $confirmPassword);
        if (!$pwCheck['ok']) {
            return $pwCheck;
        }

        $account = $this->validateToken($rawToken);
        if (!$account) {
            return ['ok' => false, 'message' => 'This reset link is invalid or has expired. Please request a new password reset.'];
        }

        return $this->applyNewPassword($account, $newPassword);
    }

    /**
     * Save a new PIN/password using the registered mobile/email and the 6-digit code.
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
        if (!$this->isValidIdentifier($identifier)) {
            return ['ok' => false, 'message' => $this->type['identifier_help']];
        }
        if (!preg_match('/^[0-9]{6}$/', $otpCode)) {
            return ['ok' => false, 'message' => 'Please enter the 6-digit verification code sent to your email.'];
        }

        $pwCheck = $this->validateNewPassword($newPassword, $confirmPassword);
        if (!$pwCheck['ok']) {
            return $pwCheck;
        }

        $account = $this->findAccount($identifier);
        // Count per account, so switching between mobile number and email gives no extra guesses.
        $subject = $account
            ? "{$this->role}:" . (int)$account['id']
            : "{$this->role}-unknown:" . RateLimiter::normalize($identifier);
        $wait = $this->limiter->hit('otp', $subject, self::OTP_MAX_ATTEMPTS, self::OTP_WINDOW);
        if ($wait !== null) {
            return ['ok' => false, 'message' => RateLimiter::waitMessage($wait)];
        }

        $otpHash = $account ? $this->findActiveOtpHash((int)$account['id']) : null;
        if ($otpHash === null || !password_verify($otpCode, $otpHash)) {
            return ['ok' => false, 'message' => 'That code is incorrect or has expired. Check the latest email or request a new code.'];
        }

        $this->limiter->clear('otp', $subject);
        return $this->applyNewPassword($account, $newPassword);
    }

    private function findActiveOtpHash(int $accountId): ?string
    {
        $stmt = $this->conn->prepare(
            "SELECT otp_hash
             FROM {$this->type['resets']}
             WHERE {$this->type['owner']} = ?
               AND used_at IS NULL
               AND expires_at > NOW()
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? (string)$row['otp_hash'] : null;
    }

    private function applyNewPassword(array $account, string $newPassword): array
    {
        $accountId = (int)$account['id'];
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        $this->conn->begin_transaction();
        try {
            $upd = $this->conn->prepare("UPDATE {$this->type['accounts']} SET password_hash = ? WHERE id = ?");
            $upd->bind_param('si', $hash, $accountId);
            $upd->execute();
            $upd->close();
            $this->markUsed($accountId);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('PasswordReset applyNewPassword failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => "Could not update your {$this->type['password']}. Please try again."];
        }

        // Wrong guesses made before the reset must not keep the owner out now.
        foreach (array_filter([(string)$account['phone'], (string)$account['email']]) as $login) {
            $this->limiter->loginSucceeded($this->role, $login);
        }
        return ['ok' => true, 'message' => $this->type['saved']];
    }

    /** After this, none of the codes and links sent so far work any more. */
    private function markUsed(int $accountId): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->type['resets']} SET used_at = NOW() WHERE {$this->type['owner']} = ? AND used_at IS NULL"
        );
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $stmt->close();
    }

    private function isValidIdentifier(string $identifier): bool
    {
        $identifier = trim($identifier);
        if ($this->role === 'hospital' || strpos($identifier, '@') !== false) {
            return filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        }
        return preg_match('/^[0-9]{10}$/', preg_replace('/\D+/', '', $identifier)) === 1;
    }

    /** Returns null when nothing matches, or when several donors share the email address. */
    private function findAccount(string $identifier): ?array
    {
        $identifier = trim($identifier);
        $byPhone = strpos($identifier, '@') === false;
        $value = $byPhone ? preg_replace('/\D+/', '', $identifier) : $identifier;
        $where = $byPhone ? 'a.phone = ? ORDER BY a.id ASC LIMIT 1' : 'LOWER(a.email) = LOWER(?) LIMIT 2';
        $stmt = $this->conn->prepare(
            "SELECT a.id, a.{$this->type['name']} AS name, a.phone, a.email
             FROM {$this->type['accounts']} a
             WHERE {$this->type['allowed']} AND {$where}"
        );
        $stmt->bind_param('s', $value);
        $stmt->execute();
        $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function validateNewPassword(string $newPassword, string $confirmPassword): array
    {
        $label = $this->type['password'];
        if (strlen($newPassword) < $this->type['min_length']) {
            return ['ok' => false, 'message' => "New {$label} must be at least {$this->type['min_length']} characters long."];
        }
        if (strlen($newPassword) > 72) {
            return ['ok' => false, 'message' => "New {$label} must be no longer than 72 characters."];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'message' => "New {$label} and Confirm {$label} do not match."];
        }
        return ['ok' => true, 'message' => ''];
    }

    private function hasRecentActiveRequest(int $accountId): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT id FROM {$this->type['resets']}
             WHERE {$this->type['owner']} = ?
               AND used_at IS NULL
               AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
             LIMIT 1"
        );
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $exists = (bool)$stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $exists;
    }
}
