<?php
/**
 * PinSetupRequest Model: PIN activation for donors who registered before PINs existed.
 *
 * Knowing a mobile number and blood group is never enough to take over an account:
 * - with an email on file, a one-time code is sent to that email;
 * - without one, an administrator must confirm the donor's identity first.
 */
class PinSetupRequest
{
    private const MAX_PENDING_PER_DONOR = 3;

    private mysqli $conn;
    private PasswordReset $passwordReset;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->passwordReset = new PasswordReset($conn);
    }

    /**
     * The answer is the same whether or not the details match a donor, so the form
     * cannot be used to find out who is registered.
     *
     * @return array{ok: bool, message: string}
     */
    public function submit(string $phone, string $bloodGroup, string $contactEmail, string $resetBaseUrl): array
    {
        $phone = preg_replace('/\D+/', '', $phone);
        $contactEmail = trim($contactEmail);

        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            return ['ok' => false, 'message' => 'Please enter your registered 10-digit mobile number.'];
        }
        if (!in_array($bloodGroup, Donor::ALLOWED_GROUPS, true)) {
            return ['ok' => false, 'message' => 'Please select your registered blood group.'];
        }
        if (strlen($contactEmail) > 120 || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Please enter a valid email address.'];
        }
        if (!BrevoMailer::isConfigured()) {
            return ['ok' => false, 'message' => 'Email verification is not available right now. Please contact BloodLine support.'];
        }

        $donor = $this->findLegacyDonor($phone, $bloodGroup);
        if ($donor) {
            $savedEmail = trim((string)$donor['email']);
            if (filter_var($savedEmail, FILTER_VALIDATE_EMAIL)) {
                $this->passwordReset->sendCode($donor, $savedEmail, $resetBaseUrl);
            } else {
                $this->queueForAdmin((int)$donor['id'], $contactEmail);
            }
        }

        return [
            'ok' => true,
            'message' => 'If these details match an account without a PIN, we have emailed a 6-digit code to the address saved on it. '
                . 'If no email was saved, your request has gone to an administrator, who will call your registered number before approving it.',
        ];
    }

    public function getPending(): array
    {
        $rows = [];
        $res = $this->conn->query(
            "SELECT p.id, p.contact_email, p.created_at, d.id AS donor_id, d.name, d.phone, d.blood_group, d.city, d.state
             FROM pin_setup_requests p
             INNER JOIN donors d ON d.id = p.donor_id
             WHERE p.status = 'Pending'
             ORDER BY p.id ASC"
        );
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $res->free();
        return $rows;
    }

    /** @return array{ok: bool, message: string} */
    public function approve(int $id, int $adminId, string $resetBaseUrl): array
    {
        $stmt = $this->conn->prepare(
            "SELECT p.contact_email, d.id, d.name, d.phone, d.password_hash
             FROM pin_setup_requests p
             INNER JOIN donors d ON d.id = p.donor_id
             WHERE p.id = ? AND p.status = 'Pending'
             LIMIT 1"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'message' => 'This PIN request was already handled.'];
        }
        if (!empty($row['password_hash'])) {
            $this->setStatus($id, 'Rejected', $adminId);
            return ['ok' => false, 'message' => 'This donor already has a PIN, so the request was closed.'];
        }

        $email = (string)$row['contact_email'];
        $sent = $this->passwordReset->sendCode($row, $email, $resetBaseUrl);
        if (!$sent['ok']) {
            return ['ok' => false, 'message' => 'The code could not be emailed, so the request is still pending. ' . $sent['message']];
        }

        $donorId = (int)$row['id'];
        $upd = $this->conn->prepare('UPDATE donors SET email = ? WHERE id = ?');
        $upd->bind_param('si', $email, $donorId);
        $upd->execute();
        $upd->close();

        $this->setStatus($id, 'Approved', $adminId);
        return ['ok' => true, 'message' => "Approved. A one-time code was emailed to {$email}."];
    }

    public function reject(int $id, int $adminId): bool
    {
        return $this->setStatus($id, 'Rejected', $adminId);
    }

    private function setStatus(int $id, string $status, int $adminId): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE pin_setup_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND status = 'Pending'"
        );
        $stmt->bind_param('sii', $status, $adminId, $id);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    private function findLegacyDonor(string $phone, string $bloodGroup): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, name, phone, email FROM donors
             WHERE phone = ? AND blood_group = ? AND (password_hash IS NULL OR password_hash = '')
             LIMIT 1"
        );
        $stmt->bind_param('ss', $phone, $bloodGroup);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $row ?: null;
    }

    private function queueForAdmin(int $donorId, string $contactEmail): void
    {
        $chk = $this->conn->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(contact_email = ?), 0) AS same_email
             FROM pin_setup_requests WHERE donor_id = ? AND status = 'Pending'"
        );
        $chk->bind_param('si', $contactEmail, $donorId);
        $chk->execute();
        $res = $chk->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $chk->close();
        if ((int)$row['same_email'] > 0 || (int)$row['total'] >= self::MAX_PENDING_PER_DONOR) {
            return;
        }

        $ins = $this->conn->prepare('INSERT INTO pin_setup_requests (donor_id, contact_email) VALUES (?, ?)');
        $ins->bind_param('is', $donorId, $contactEmail);
        $ins->execute();
        $ins->close();
    }
}
