<?php
/**
 * DonorDonation Model: stores and retrieves genuine blood donation history entries for donors.
 */
class DonorDonation
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function getByDonor(int $donorId): array
    {
        $this->ensureTable();
        $rows = [];
        if ($donorId <= 0) {
            return $rows;
        }
        $stmt = $this->conn->prepare(
            'SELECT id, donation_date, blood_bank, city, notes, created_at
             FROM donor_donations
             WHERE donor_id = ?
             ORDER BY donation_date DESC, id DESC'
        );
        if ($stmt) {
            $stmt->bind_param('i', $donorId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
            $stmt->close();
        }
        return $rows;
    }

    public function recordIfNew(int $donorId, string $donationDate, ?string $bloodBank = null, ?string $city = null, ?string $notes = null): bool
    {
        $this->ensureTable();
        if ($donorId <= 0 || $donationDate === '' || $donationDate > date('Y-m-d')) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $donationDate);
        if (!$dt || $dt->format('Y-m-d') !== $donationDate) {
            return false;
        }

        $chk = $this->conn->prepare('SELECT id FROM donor_donations WHERE donor_id = ? AND donation_date = ? LIMIT 1');
        if ($chk) {
            $chk->bind_param('is', $donorId, $donationDate);
            $chk->execute();
            $res = $chk->get_result();
            $exists = (bool)$res->fetch_assoc();
            $res->free();
            $chk->close();
            if ($exists) {
                return false;
            }
        }

        $bankVal = $bloodBank !== null && trim($bloodBank) !== '' ? trim($bloodBank) : null;
        $cityVal = $city !== null && trim($city) !== '' ? trim($city) : null;
        $notesVal = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        $ins = $this->conn->prepare(
            'INSERT INTO donor_donations (donor_id, donation_date, blood_bank, city, notes) VALUES (?, ?, ?, ?, ?)'
        );
        if (!$ins) {
            return false;
        }
        $ins->bind_param('issss', $donorId, $donationDate, $bankVal, $cityVal, $notesVal);
        $ok = $ins->execute();
        $ins->close();
        return $ok;
    }

    private function ensureTable(): void
    {
        try {
            $this->conn->query(
                'CREATE TABLE IF NOT EXISTS donor_donations (
                    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    donor_id INT NOT NULL,
                    donation_date DATE NOT NULL,
                    blood_bank VARCHAR(150) DEFAULT NULL,
                    city VARCHAR(80) DEFAULT NULL,
                    notes VARCHAR(255) DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_donor_donations_donor (donor_id)
                ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (Throwable $e) {
            error_log('DonorDonation ensureTable warning: ' . $e->getMessage());
        }
    }
}
