<?php
/**
 * PasswordReset Model: creates and verifies donor password reset tokens and OTP codes.
 */
class PasswordReset
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Request a password reset email via Brevo for a donor identified by phone or email.
     *
     * @return array{ok: bool, message: string, identifier?: string, masked_email?: string}
     */
    public function requestReset(string $identifier, string $resetBaseUrl): array
    {
        $this->ensureTable();
        $lookup = $this->findDonorByIdentifier($identifier);
        if (!$lookup['ok']) {
            return ['ok' => false, 'message' => $lookup['message']];
        }

        $donor = $lookup['donor'];
        $email = trim((string)($donor['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok' => false,
                'message' => 'No valid email address is saved on this donor profile. Please contact BloodLine Admin to add your email or reset your PIN.',
            ];
        }

        $donorId = (int)$donor['id'];

        if ($this->hasRecentActiveRequest($donorId)) {
            return [
                'ok' => false,
                'message' => 'A reset email was just sent recently. Please wait 60 seconds before requesting another code.',
            ];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $otpCode = (string)random_int(100000, 999999);
        $otpHash = password_hash($otpCode, PASSWORD_DEFAULT);

        // Invalidate previous unused requests so only the latest code/link works.
        $inv = $this->conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE donor_id = ? AND used_at IS NULL');
        if ($inv) {
            $inv->bind_param('i', $donorId);
            $inv->execute();
            $inv->close();
        }

        $ins = $this->conn->prepare(
            'INSERT INTO password_resets (donor_id, token_hash, otp_hash, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))'
        );
        if (!$ins) {
            return ['ok' => false, 'message' => 'Could not create password reset request.'];
        }
        $ins->bind_param('iss', $donorId, $tokenHash, $otpHash);
        $saved = $ins->execute();
        $resetRowId = (int)$ins->insert_id;
        $ins->close();

        if (!$saved) {
            return ['ok' => false, 'message' => 'Could not save password reset request. Please try again.'];
        }

        $separator = strpos($resetBaseUrl, '?') !== false ? '&' : '?';
        $resetUrl = $resetBaseUrl . $separator . 'token=' . urlencode($rawToken);

        $mailResult = BrevoMailer::sendPasswordResetEmail(
            $email,
            (string)$donor['name'],
            $otpCode,
            $resetUrl
        );

        if (!$mailResult['ok']) {
            // Remove the unsent reset record so the 60s cooldown does not block retry.
            $del = $this->conn->prepare('DELETE FROM password_resets WHERE id = ?');
            if ($del) {
                $del->bind_param('i', $resetRowId);
                $del->execute();
                $del->close();
            }
            return ['ok' => false, 'message' => $mailResult['message']];
        }

        $maskedEmail = self::maskEmail($email);
        return [
            'ok'           => true,
            'message'      => "A 6-digit verification code and reset link have been sent to {$maskedEmail}. Please check your inbox (and spam folder).",
            'identifier'   => (string)$donor['phone'],
            'masked_email' => $maskedEmail,
        ];
    }

    /**
     * Validate a raw hex token from the reset link.
     */
    public function validateToken(string $rawToken): ?array
    {
        $this->ensureTable();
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
        if (!$stmt) {
            return null;
        }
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
        $this->ensureTable();
        $otpCode = preg_replace('/\s+/', '', $otpCode);
        if (!preg_match('/^[0-9]{6}$/', $otpCode)) {
            return ['ok' => false, 'message' => 'Please enter the 6-digit verification code sent to your email.'];
        }

        $pwCheck = $this->validateNewPassword($newPassword, $confirmPassword);
        if (!$pwCheck['ok']) {
            return $pwCheck;
        }

        $lookup = $this->findDonorByIdentifier($identifier);
        if (!$lookup['ok']) {
            return ['ok' => false, 'message' => $lookup['message']];
        }

        $donorId = (int)$lookup['donor']['id'];

        $stmt = $this->conn->prepare(
            'SELECT id, otp_hash
             FROM password_resets
             WHERE donor_id = ?
               AND used_at IS NULL
               AND expires_at > NOW()
             ORDER BY id DESC
             LIMIT 1'
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error while verifying reset code.'];
        }
        $stmt->bind_param('i', $donorId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'message' => 'No active reset code found, or the code has expired. Please request a new reset email.'];
        }

        if (!password_verify($otpCode, $row['otp_hash'])) {
            return ['ok' => false, 'message' => 'Incorrect 6-digit verification code. Please check your email and try again.'];
        }

        return $this->applyNewPassword($donorId, $newPassword);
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
                'message' => 'Your Donor PIN / Password has been reset successfully. You can now log in with your mobile number and new PIN.',
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            return ['ok' => false, 'message' => 'Could not update your PIN / Password. Please try again.'];
        }
    }

    /**
     * @return array{ok: bool, donor?: array, message?: string}
     */
    private function findDonorByIdentifier(string $identifier): array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return ['ok' => false, 'message' => 'Please enter your registered 10-digit mobile number or email address.'];
        }

        $digits = preg_replace('/\D+/', '', $identifier);
        if (strpos($identifier, '@') === false && preg_match('/^[0-9]{10}$/', $digits)) {
            $stmt = $this->conn->prepare('SELECT id, name, phone, email FROM donors WHERE phone = ? LIMIT 1');
            $stmt->bind_param('s', $digits);
            $stmt->execute();
            $res = $stmt->get_result();
            $donor = $res->fetch_assoc();
            $res->free();
            $stmt->close();

            if (!$donor) {
                return ['ok' => false, 'message' => 'No registered donor was found with that mobile number.'];
            }
            return ['ok' => true, 'donor' => $donor];
        }

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $stmt = $this->conn->prepare('SELECT id, name, phone, email FROM donors WHERE LOWER(email) = LOWER(?) ORDER BY id DESC LIMIT 2');
            $stmt->bind_param('s', $identifier);
            $stmt->execute();
            $res = $stmt->get_result();
            $matches = [];
            while ($row = $res->fetch_assoc()) {
                $matches[] = $row;
            }
            $res->free();
            $stmt->close();

            if (count($matches) === 0) {
                return ['ok' => false, 'message' => 'No registered donor was found with that email address.'];
            }
            if (count($matches) > 1) {
                return ['ok' => false, 'message' => 'Multiple donor accounts share this email address. Please enter your 10-digit registered mobile number instead.'];
            }
            return ['ok' => true, 'donor' => $matches[0]];
        }

        return ['ok' => false, 'message' => 'Please enter a valid 10-digit mobile number or registered email address.'];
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
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('i', $donorId);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = (bool)$res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $exists;
    }

    private function ensureTable(): void
    {
        try {
            $this->conn->query(
                'CREATE TABLE IF NOT EXISTS password_resets (
                    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    donor_id INT NOT NULL,
                    token_hash CHAR(64) NOT NULL,
                    otp_hash VARCHAR(255) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_token_hash (token_hash),
                    INDEX idx_donor_id (donor_id)
                ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (Throwable $e) {
            error_log('PasswordReset ensureTable warning: ' . $e->getMessage());
        }
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }
        $local = $parts[0];
        $domain = $parts[1];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));
        return $visible . '***@' . $domain;
    }
}
