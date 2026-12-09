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
                "SELECT id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, notes, created_at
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
                "SELECT id, patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, notes, created_at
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

    public function getAll(): array
    {
        $requests = [];
        $res = $this->conn->query(
            'SELECT id, patient_name, blood_group, units_needed, hospital_name, city, contact_phone, urgency, status, created_at
             FROM blood_requests
             ORDER BY id DESC'
        );
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $requests[] = $row;
            }
            $res->free();
        }
        return $requests;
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

    public function create(array $data): array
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
        if (!in_array($urgency, ['Critical', 'Urgent', 'Normal'], true)) {
            $urgency = 'Urgent';
        }

        $notesVal = $notes !== '' ? $notes : null;
        $stmt = $this->conn->prepare(
            'INSERT INTO blood_requests
             (patient_name, blood_group, units_needed, hospital_name, city, state, contact_name, contact_phone, urgency, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('ssisssssss', $patientName, $bloodGroup, $units, $hospitalName, $city, $state, $contactName, $contactPhone, $urgency, $notesVal);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok
            ? ['ok' => true, 'message' => 'Blood requirement posted successfully. Donors can now see the hospital contact details.']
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
