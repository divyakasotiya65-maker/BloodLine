<?php
/**
 * BloodRequest Model: handles hospital/patient blood requests.
 */
class BloodRequest
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function getOpenRequests(string $bloodGroup = ''): array
    {
        $requests = [];
        if ($bloodGroup !== '' && in_array($bloodGroup, Donor::ALLOWED_GROUPS, true)) {
            $stmt = $this->conn->prepare(
                "SELECT id, donor_id, hospital_id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, required_date, notes, created_at
                 FROM blood_requests
                 WHERE status = 'Open' AND blood_group = ?
                 ORDER BY FIELD(urgency, 'Critical', 'Urgent', 'Normal'), created_at DESC"
            );
            $stmt->bind_param('s', $bloodGroup);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $requests[] = $row;
            }
            $res->free();
            $stmt->close();
        } else {
            $res = $this->conn->query(
                "SELECT id, donor_id, hospital_id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, required_date, notes, created_at
                 FROM blood_requests
                 WHERE status = 'Open'
                 ORDER BY FIELD(urgency, 'Critical', 'Urgent', 'Normal'), created_at DESC"
            );
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $requests[] = $row;
                }
                $res->free();
            }
        }
        return $requests;
    }

    public function getAll(string $status = '', string $bloodGroup = ''): array
    {
        $requests = [];
        $status = trim($status);
        $bloodGroup = trim($bloodGroup);
        $stmt = $this->conn->prepare(
            "SELECT id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, required_date, status, created_at
             FROM blood_requests
             WHERE (? = '' OR status = ?)
               AND (? = '' OR blood_group = ?)
             ORDER BY id DESC"
        );
        if ($stmt) {
            $stmt->bind_param('ssss', $status, $status, $bloodGroup, $bloodGroup);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $requests[] = $row;
            }
            $res->free();
            $stmt->close();
        }
        return $requests;
    }

    public function getForHospital(int $hospitalId): array
    {
        if ($hospitalId <= 0) {
            return [];
        }

        $requests = [];
        $stmt = $this->conn->prepare(
            'SELECT id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name,
                    contact_phone, urgency, required_date, notes, status, created_at
             FROM blood_requests
             WHERE hospital_id = ?
             ORDER BY id DESC'
        );
        $stmt->bind_param('i', $hospitalId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $requests[] = $row;
        }
        $res->free();
        $stmt->close();
        return $requests;
    }

    public function getTotalCount(): int
    {
        $res = $this->conn->query('SELECT COUNT(*) AS cnt FROM blood_requests');
        if ($res) {
            $cnt = (int)($res->fetch_assoc()['cnt'] ?? 0);
            $res->free();
            return $cnt;
        }
        return 0;
    }

    public function getOpenCount(): int
    {
        $res = $this->conn->query("SELECT COUNT(*) AS cnt FROM blood_requests WHERE status = 'Open'");
        if ($res) {
            $cnt = (int)($res->fetch_assoc()['cnt'] ?? 0);
            $res->free();
            return $cnt;
        }
        return 0;
    }

    /** The hospital or donor passed here becomes the owner, who may later close the request. */
    public function create(array $data, ?int $hospitalId = null, ?int $donorId = null): array
    {
        $patientName = trim($data['patient_name'] ?? '');
        $bloodGroup = trim($data['blood_group'] ?? '');
        $units = (int)($data['units_needed'] ?? 1);
        $hospitalName = trim($data['hospital_name'] ?? '');
        $city = trim($data['city'] ?? '');
        $state = trim($data['state'] ?? '');
        $contactName = trim($data['contact_name'] ?? '');
        $contactPhone = preg_replace('/\D+/', '', $data['contact_phone'] ?? '');
        $urgency = trim($data['urgency'] ?? 'Urgent');
        $requiredDate = trim($data['required_date'] ?? '');
        $notes = trim($data['notes'] ?? '');

        if (mb_strlen($patientName) < 2) {
            return ['ok' => false, 'message' => 'Please enter the patient name or case reference.'];
        }
        if (!in_array($bloodGroup, Donor::ALLOWED_GROUPS, true)) {
            return ['ok' => false, 'message' => 'Please select a valid blood group.'];
        }
        if ($units < 1 || $units > 10) {
            return ['ok' => false, 'message' => 'Units needed must be between 1 and 10.'];
        }
        if ($hospitalName === '' || $city === '' || $state === '') {
            return ['ok' => false, 'message' => 'Please enter hospital name, city, and state.'];
        }
        if ($contactName === '' || !preg_match('/^[0-9]{10}$/', $contactPhone)) {
            return ['ok' => false, 'message' => 'Please enter the attendant name and a 10-digit mobile number.'];
        }
        if (mb_strlen($patientName) > 100 || mb_strlen($contactName) > 100) {
            return ['ok' => false, 'message' => 'Patient and attendant names can have at most 100 characters.'];
        }
        if (mb_strlen($hospitalName) > 150 || mb_strlen($city) > 80 || mb_strlen($state) > 80) {
            return ['ok' => false, 'message' => 'Hospital name can have at most 150 characters; city and state at most 80 each.'];
        }
        if (mb_strlen($notes) > 2000) {
            return ['ok' => false, 'message' => 'Notes can have at most 2000 characters.'];
        }
        if (!in_array($urgency, ['Critical', 'Urgent', 'Normal'], true)) {
            $urgency = 'Urgent';
        }
        if ($requiredDate !== '') {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $requiredDate);
            if (!$dt || $dt->format('Y-m-d') !== $requiredDate) {
                return ['ok' => false, 'message' => 'Please enter a valid required date.'];
            }
            if ($requiredDate < date('Y-m-d')) {
                return ['ok' => false, 'message' => 'Required date cannot be in the past.'];
            }
        }

        $reqDateVal = $requiredDate !== '' ? $requiredDate : null;
        $notesVal = $notes !== '' ? $notes : null;

        $stmt = $this->conn->prepare(
            'INSERT INTO blood_requests
             (hospital_id, donor_id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, required_date, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'iississssssss',
            $hospitalId,
            $donorId,
            $patientName,
            $bloodGroup,
            $units,
            $hospitalName,
            $city,
            $state,
            $contactName,
            $contactPhone,
            $urgency,
            $reqDateVal,
            $notesVal
        );
        $ok = $stmt->execute();
        $stmt->close();

        return $ok
            ? ['ok' => true, 'message' => 'Blood requirement posted successfully. Matching donors can now view hospital contact details.']
            : ['ok' => false, 'message' => 'Could not save the blood request. Please try again.'];
    }

    public function updateStatus(int $id, string $status): bool
    {
        if ($id <= 0 || !in_array($status, ['Open', 'Fulfilled'], true)) {
            return false;
        }
        $stmt = $this->conn->prepare('UPDATE blood_requests SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $affected = $stmt->affected_rows > 0;
        $stmt->close();
        return $affected;
    }

    /** Close an open request only if this hospital created it. */
    public function closeForHospital(int $id, int $hospitalId): bool
    {
        return $this->closeOwned('hospital_id', $id, $hospitalId);
    }

    /** Close an open request only if this donor posted it. */
    public function closeForDonor(int $id, int $donorId): bool
    {
        return $this->closeOwned('donor_id', $id, $donorId);
    }

    /** $ownerColumn is always one of the two literals above, never user input. */
    private function closeOwned(string $ownerColumn, int $id, int $ownerId): bool
    {
        if ($id <= 0 || $ownerId <= 0) {
            return false;
        }
        $stmt = $this->conn->prepare(
            "UPDATE blood_requests SET status = 'Fulfilled' WHERE id = ? AND status = 'Open' AND {$ownerColumn} = ?"
        );
        $stmt->bind_param('ii', $id, $ownerId);
        $stmt->execute();
        $closed = $stmt->affected_rows > 0;
        $stmt->close();
        return $closed;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->conn->prepare('DELETE FROM blood_requests WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $affected = $stmt->affected_rows > 0;
        $stmt->close();
        return $affected;
    }

    public static function maskPatientName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        if (!$parts) {
            return 'Patient';
        }
        $masked = [];
        foreach ($parts as $idx => $part) {
            $len = mb_strlen($part);
            if ($idx === 0 && $len > 2) {
                $masked[] = mb_substr($part, 0, 2) . str_repeat('*', max(2, $len - 2));
            } elseif ($len > 1) {
                $masked[] = mb_substr($part, 0, 1) . str_repeat('*', max(2, $len - 1));
            } else {
                $masked[] = $part;
            }
        }
        return implode(' ', $masked);
    }

    public static function timeAgo(?string $datetime): string
    {
        if (!$datetime) {
            return 'Recently';
        }
        try {
            $created = new DateTimeImmutable($datetime);
            $diff = max(0, (new DateTimeImmutable('now'))->getTimestamp() - $created->getTimestamp());
            if ($diff < 60) {
                return 'Just now';
            }
            if ($diff < 3600) {
                $m = intdiv($diff, 60);
                return "{$m} min" . ($m > 1 ? 's' : '') . ' ago';
            }
            if ($diff < 86400) {
                $h = intdiv($diff, 3600);
                return "{$h} hr" . ($h > 1 ? 's' : '') . ' ago';
            }
            return $created->format('d M Y');
        } catch (Exception $ex) {
            return 'Recently';
        }
    }
}
