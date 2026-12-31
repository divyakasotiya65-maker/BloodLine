<?php
/**
 * BloodRequest Model: handles hospital/patient blood requests.
 */
class BloodRequest
{
    /** Status => badge colour from Ui::badge(). */
    public const STATUSES = ['Open' => 'blue', 'In Progress' => 'amber', 'Fulfilled' => 'green', 'Cancelled' => 'grey'];
    /** What each status means, in words a donor or attendant understands. */
    public const STATUS_HELP = [
        'Open' => 'Looking for donors',
        'In Progress' => 'A donor was found, donation still to come',
        'Fulfilled' => 'The patient received the blood',
        'Cancelled' => 'The blood is no longer needed',
    ];
    /** Requests with these statuses are shown on the board. */
    public const ACTIVE = ['Open', 'In Progress'];
    public const URGENCIES = ['Critical' => 'red', 'Urgent' => 'amber', 'Normal' => 'grey'];

    /** Requests of a blocked hospital are hidden everywhere outside the admin area. */
    private const VISIBLE = "r.status IN ('Open', 'In Progress') AND COALESCE(h.is_blocked, 0) = 0";

    private const COLUMNS = 'r.id, r.donor_id, r.hospital_id, r.patient_name, r.blood_group, r.units_needed, r.hospital_name,
        r.city, r.state, r.contact_name, r.contact_phone, r.urgency, r.required_date, r.notes, r.status,
        r.status_updated_at, r.created_at, h.verification_status AS hospital_verification';

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Requests on the public board: the most urgent first, those whose date has passed last.
     *
     * @param array{blood_groups?: string[], state?: string, city?: string, urgency?: string, not_donor?: int} $filters
     * @return array{rows: array, total: int}
     */
    public function getActive(array $filters, int $page, int $perPage): array
    {
        $where = [self::VISIBLE];
        $types = '';
        $values = [];
        if (!empty($filters['blood_groups'])) {
            $where[] = 'r.blood_group IN (' . implode(', ', array_fill(0, count($filters['blood_groups']), '?')) . ')';
            $types .= str_repeat('s', count($filters['blood_groups']));
            array_push($values, ...$filters['blood_groups']);
        }
        if (($filters['state'] ?? '') !== '') {
            $where[] = 'LOWER(TRIM(r.state)) = LOWER(TRIM(?))';
            $types .= 's';
            $values[] = $filters['state'];
        }
        if (($filters['city'] ?? '') !== '') {
            $where[] = 'r.city LIKE ?';
            $types .= 's';
            $values[] = '%' . addcslashes($filters['city'], '%_\\') . '%';
        }
        if (($filters['urgency'] ?? '') !== '') {
            $where[] = 'r.urgency = ?';
            $types .= 's';
            $values[] = $filters['urgency'];
        }
        if (!empty($filters['not_donor'])) {
            $where[] = '(r.donor_id IS NULL OR r.donor_id <> ?)';
            $types .= 'i';
            $values[] = $filters['not_donor'];
        }
        $from = 'FROM blood_requests r LEFT JOIN hospitals h ON h.id = r.hospital_id WHERE ' . implode(' AND ', $where);

        $count = $this->conn->prepare("SELECT COUNT(*) {$from}");
        if ($values) {
            $count->bind_param($types, ...$values);
        }
        $count->execute();
        $total = (int)$count->get_result()->fetch_row()[0];
        $count->close();

        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->fetchAll(
            'SELECT ' . self::COLUMNS . " {$from}
             ORDER BY COALESCE(r.required_date < CURDATE(), 0),
                      FIELD(r.urgency, 'Critical', 'Urgent', 'Normal'), r.created_at DESC, r.id DESC
             LIMIT ? OFFSET ?",
            $types . 'ii',
            [...$values, $perPage, $offset]
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /** @return array{rows: array, total: int} Every request, for administrators. */
    public function getAll(string $status, string $bloodGroup, int $page, int $perPage): array
    {
        $from = "FROM blood_requests r LEFT JOIN hospitals h ON h.id = r.hospital_id
                 WHERE (? = '' OR r.status = ?) AND (? = '' OR r.blood_group = ?)";
        $values = [$status, $status, $bloodGroup, $bloodGroup];
        $count = $this->conn->prepare("SELECT COUNT(*) {$from}");
        $count->bind_param('ssss', ...$values);
        $count->execute();
        $total = (int)$count->get_result()->fetch_row()[0];
        $count->close();

        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->fetchAll(
            'SELECT ' . self::COLUMNS . " {$from} ORDER BY r.id DESC LIMIT ? OFFSET ?",
            'ssssii',
            [...$values, $perPage, $offset]
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public function getForHospital(int $hospitalId, string $status = ''): array
    {
        return $this->getOwned('hospital_id', $hospitalId, $status);
    }

    public function getForDonor(int $donorId, string $status = ''): array
    {
        return $this->getOwned('donor_id', $donorId, $status);
    }

    /** @return array<string, int> Number of requests per status, for administrators. */
    public function getStatusCounts(): array
    {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        $res = $this->conn->query('SELECT status, COUNT(*) AS cnt FROM blood_requests GROUP BY status');
        while ($row = $res->fetch_assoc()) {
            $counts[$row['status']] = (int)$row['cnt'];
        }
        $res->free();
        return $counts;
    }

    /** Number of requests visible on the board. */
    public function getActiveCount(): int
    {
        $res = $this->conn->query(
            'SELECT COUNT(*) FROM blood_requests r LEFT JOIN hospitals h ON h.id = r.hospital_id WHERE ' . self::VISIBLE
        );
        $count = (int)$res->fetch_row()[0];
        $res->free();
        return $count;
    }

    /** The hospital or donor passed here becomes the owner, who may later change the status. */
    public function create(array $data, ?int $hospitalId = null, ?int $donorId = null): array
    {
        $text = static fn(string $key): string => trim((string)($data[$key] ?? ''));
        $patientName = $text('patient_name');
        $bloodGroup = $text('blood_group');
        $units = (int)$text('units_needed');
        $hospitalName = $text('hospital_name');
        $city = $text('city');
        $state = $text('state');
        $contactName = $text('contact_name');
        $contactPhone = preg_replace('/\D+/', '', $text('contact_phone'));
        $urgency = $text('urgency');
        $requiredDate = $text('required_date');
        $notes = $text('notes');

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
        if (!isset(self::URGENCIES[$urgency])) {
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
        $stmt->execute();
        $id = (int)$stmt->insert_id;
        $stmt->close();

        return ['ok' => true, 'message' => "Blood request #{$id} is now live. Matching donors can see it and call the contact number."];
    }

    /** For administrators: any request, any status. */
    public function updateStatus(int $id, string $status): bool
    {
        if (!isset(self::STATUSES[$status])) {
            return false;
        }
        $stmt = $this->conn->prepare(
            'UPDATE blood_requests SET status_updated_at = NOW(), status = ? WHERE id = ? AND status <> ?'
        );
        $stmt->bind_param('sis', $status, $id, $status);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    /** Change an active request only if this hospital created it. */
    public function updateStatusForHospital(int $id, int $hospitalId, string $status): bool
    {
        return $this->updateOwnedStatus('hospital_id', $id, $hospitalId, $status);
    }

    /** Change an active request only if this donor posted it. */
    public function updateStatusForDonor(int $id, int $donorId, string $status): bool
    {
        return $this->updateOwnedStatus('donor_id', $id, $donorId, $status);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM blood_requests WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }

    public static function isActive(array $request): bool
    {
        return in_array($request['status'], self::ACTIVE, true);
    }

    /** An active request whose required date is over. */
    public static function isOverdue(array $request): bool
    {
        return self::isActive($request) && !empty($request['required_date']) && $request['required_date'] < date('Y-m-d');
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
            return 'recently';
        }
        $created = new DateTimeImmutable($datetime);
        $diff = max(0, time() - $created->getTimestamp());
        if ($diff < 60) {
            return 'just now';
        }
        if ($diff < 3600) {
            $m = intdiv($diff, 60);
            return "{$m} min" . ($m > 1 ? 's' : '') . ' ago';
        }
        if ($diff < 86400) {
            $h = intdiv($diff, 3600);
            return "{$h} hr" . ($h > 1 ? 's' : '') . ' ago';
        }
        return 'on ' . $created->format('d M Y');
    }

    /** $ownerColumn is always 'hospital_id' or 'donor_id' from this class, never user input. */
    private function getOwned(string $ownerColumn, int $ownerId, string $status): array
    {
        return $this->fetchAll(
            'SELECT ' . self::COLUMNS . " FROM blood_requests r LEFT JOIN hospitals h ON h.id = r.hospital_id
             WHERE r.{$ownerColumn} = ? AND (? = '' OR r.status = ?)
             ORDER BY FIELD(r.status, 'In Progress', 'Open') DESC, r.id DESC",
            'iss',
            [$ownerId, $status, $status]
        );
    }

    /** $ownerColumn is always 'hospital_id' or 'donor_id' from this class, never user input. */
    private function updateOwnedStatus(string $ownerColumn, int $id, int $ownerId, string $status): bool
    {
        if (!isset(self::STATUSES[$status]) || $ownerId <= 0) {
            return false;
        }
        $stmt = $this->conn->prepare(
            "UPDATE blood_requests SET status_updated_at = NOW(), status = ?
             WHERE id = ? AND {$ownerColumn} = ? AND status IN ('Open', 'In Progress') AND status <> ?"
        );
        $stmt->bind_param('siis', $status, $id, $ownerId, $status);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    private function fetchAll(string $sql, string $types, array $values): array
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
