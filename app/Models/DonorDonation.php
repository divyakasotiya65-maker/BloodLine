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

        // Cut to the column sizes: these are optional notes, and the form sets the same limits.
        $bankVal = mb_substr(trim((string)$bloodBank), 0, 150) ?: null;
        $cityVal = mb_substr(trim((string)$city), 0, 80) ?: null;
        $notesVal = mb_substr(trim((string)$notes), 0, 255) ?: null;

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
}
