<?php
/**
 * Donor Model: manages database operations, validation, authentication, and eligibility logic.
 */
class Donor
{
    public const ALLOWED_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** Days to wait after a whole blood donation before donating again. */
    public const DONATION_GAP_DAYS = 90;

    /** Indian states and union territories. */
    public const STATES = [
        'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chandigarh',
        'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa', 'Gujarat', 'Haryana',
        'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep',
        'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry',
        'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand',
        'West Bengal',
    ];

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function getHomeStats(): array
    {
        $res = $this->conn->query(
            'SELECT COUNT(*) AS total_donors, COUNT(DISTINCT LOWER(TRIM(city))) AS total_cities FROM donors'
        );
        $row = $res->fetch_assoc();
        $res->free();
        return ['total_donors' => (int)$row['total_donors'], 'total_cities' => (int)$row['total_cities']];
    }

    /**
     * Search the donor directory, one page at a time.
     *
     * Phone numbers are read from the database only when the caller is allowed to see them.
     *
     * @param array{blood_group?: string, compatible?: bool, state?: string, city?: string, eligible?: bool} $filters
     *        With "compatible", blood_group is the patient's group and every matching donor group is included.
     * @return array{rows: array, total: int}
     */
    public function search(array $filters, int $page, int $perPage, bool $includePhone): array
    {
        $where = [];
        $types = '';
        $values = [];

        $group = (string)($filters['blood_group'] ?? '');
        if ($group !== '') {
            $groups = !empty($filters['compatible']) ? BloodCompatibility::donorsFor($group) : [$group];
            $where[] = 'blood_group IN (' . implode(', ', array_fill(0, count($groups), '?')) . ')';
            $types .= str_repeat('s', count($groups));
            array_push($values, ...$groups);
        }
        if (($filters['state'] ?? '') !== '') {
            $where[] = 'LOWER(TRIM(state)) = LOWER(TRIM(?))';
            $types .= 's';
            $values[] = $filters['state'];
        }
        if (($filters['city'] ?? '') !== '') {
            $where[] = 'city LIKE ?';
            $types .= 's';
            $values[] = '%' . addcslashes($filters['city'], '%_\\') . '%';
        }
        if (!empty($filters['eligible'])) {
            $where[] = '(last_donation IS NULL OR last_donation <= DATE_SUB(CURDATE(), INTERVAL ' . self::DONATION_GAP_DAYS . ' DAY))';
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->conn->prepare("SELECT COUNT(*) FROM donors {$whereSql}");
        if ($values) {
            $count->bind_param($types, ...$values);
        }
        $count->execute();
        $total = (int)$count->get_result()->fetch_row()[0];
        $count->close();

        // Exact group first, then newest members first.
        $phoneColumn = $includePhone ? 'phone' : 'NULL AS phone';
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->conn->prepare(
            "SELECT id, name, {$phoneColumn}, blood_group, city, state, age, last_donation
             FROM donors {$whereSql}
             ORDER BY (blood_group = ?) DESC, id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bind_param($types . 'sii', ...[...$values, $group, $perPage, $offset]);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($rows as &$row) {
            $row['eligibility'] = self::eligibility($row['last_donation']);
        }
        unset($row);
        return ['rows' => $rows, 'total' => $total];
    }

    public function getBloodGroupDistribution(): array
    {
        $counts = array_fill_keys(self::ALLOWED_GROUPS, 0);
        $res = $this->conn->query('SELECT blood_group, COUNT(*) AS cnt FROM donors GROUP BY blood_group');
        while ($row = $res->fetch_assoc()) {
            if (isset($counts[$row['blood_group']])) {
                $counts[$row['blood_group']] = (int)$row['cnt'];
            }
        }
        $res->free();
        return $counts;
    }

    /** @return array{ok: bool, message: string, duplicate: bool, donor_id?: int} */
    public function register(array $data): array
    {
        $profile = self::readProfile($data);
        $password = (string)($data['password'] ?? '');

        $error = self::profileError($profile) ?? self::newPhoneError($profile['phone']) ?? self::pinError($password);
        if ($error !== null) {
            return ['ok' => false, 'message' => $error, 'duplicate' => false];
        }
        if ($this->phoneExists($profile['phone'])) {
            return ['ok' => false, 'message' => 'This mobile number is already registered in BloodLine.', 'duplicate' => true];
        }

        $email = self::nullIfEmpty($profile['email']);
        $lastDonation = self::nullIfEmpty($profile['last_donation']);
        $address = self::nullIfEmpty($profile['address']);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare(
            'INSERT INTO donors (name, phone, email, blood_group, city, state, age, last_donation, address, password_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'ssssssisss',
            $profile['name'],
            $profile['phone'],
            $email,
            $profile['blood_group'],
            $profile['city'],
            $profile['state'],
            $profile['age'],
            $lastDonation,
            $address,
            $hash
        );
        $stmt->execute();
        $donorId = (int)$stmt->insert_id;
        $stmt->close();

        return ['ok' => true, 'message' => 'Registration successful.', 'duplicate' => false, 'donor_id' => $donorId];
    }

    public function authenticate(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $phone = $isEmail ? '' : preg_replace('/\D+/', '', $identifier);
        $isPhone = !$isEmail && preg_match('/^[0-9]{10}$/', $phone) === 1;
        if ((!$isPhone && !$isEmail) || $password === '') {
            return ['ok' => false, 'message' => 'Please enter a valid email address or 10-digit mobile number and password.'];
        }

        // Search one column only: an empty email must never match a phone login.
        $value = $isEmail ? $identifier : $phone;
        $stmt = $this->conn->prepare(
            $isEmail
                ? 'SELECT id, password_hash FROM donors WHERE LOWER(email) = LOWER(?) ORDER BY id ASC'
                : 'SELECT id, password_hash FROM donors WHERE phone = ? ORDER BY id ASC'
        );
        $stmt->bind_param('s', $value);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Family members may share an email address, so check each matching account.
        foreach ($rows as $row) {
            if (!empty($row['password_hash']) && password_verify($password, $row['password_hash'])) {
                return ['ok' => true, 'donor_id' => (int)$row['id'], 'message' => 'Signed in successfully.'];
            }
        }

        return [
            'ok' => false,
            'message' => 'Email, mobile number, or PIN is incorrect. If you registered before PINs were introduced, choose "Set up your PIN".',
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id, name, phone, email, blood_group, city, state, age, last_donation, address FROM donors WHERE id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** True when saving this form would change how the donor logs in or recovers the account. */
    public static function needsCurrentPin(array $current, array $data): bool
    {
        $profile = self::readProfile($data);
        return (string)($data['new_password'] ?? '') !== ''
            || $profile['phone'] !== (string)$current['phone']
            || strcasecmp($profile['email'], (string)$current['email']) !== 0;
    }

    public function updateProfile(int $id, array $data): array
    {
        $current = $this->findById($id);
        if (!$current) {
            return ['ok' => false, 'message' => 'Your donor account could not be found.'];
        }

        $profile = self::readProfile($data);
        $newPin = (string)($data['new_password'] ?? '');
        $phoneChanged = $profile['phone'] !== (string)$current['phone'];

        $error = self::profileError($profile)
            ?? ($phoneChanged ? self::newPhoneError($profile['phone']) : null)
            ?? ($newPin !== '' ? self::pinError($newPin) : null);
        if ($error !== null) {
            return ['ok' => false, 'message' => $error];
        }
        if (self::needsCurrentPin($current, $data) && !$this->pinMatches($id, (string)($data['current_password'] ?? ''))) {
            return ['ok' => false, 'message' => 'Enter your current PIN / Password correctly to change your mobile number, email address, or PIN.'];
        }
        if ($phoneChanged && $this->phoneExists($profile['phone'], $id)) {
            return ['ok' => false, 'message' => 'Another donor account already uses this mobile number.'];
        }

        $this->saveProfile($id, $profile);
        if ($newPin !== '') {
            $hash = password_hash($newPin, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare('UPDATE donors SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            $stmt->close();
        }
        return ['ok' => true, 'message' => $newPin !== '' ? 'Your profile and new PIN / Password have been saved.' : 'Your profile has been saved.'];
    }

    /** Move the last donation date forward after a newer donation was recorded. */
    public function noteDonation(int $id, string $date): void
    {
        $stmt = $this->conn->prepare(
            'UPDATE donors SET last_donation = ? WHERE id = ? AND (last_donation IS NULL OR last_donation < ?)'
        );
        $stmt->bind_param('sis', $date, $id, $date);
        $stmt->execute();
        $stmt->close();
    }

    /** @return array{rows: array, total: int} */
    public function adminSearch(string $query, string $bloodGroup, string $state, int $page, int $perPage): array
    {
        $query = trim($query);
        $like = '%' . addcslashes($query, '%_\\') . '%';
        $where = "WHERE (? = '' OR name LIKE ? OR phone LIKE ? OR city LIKE ? OR email LIKE ?)
                    AND (? = '' OR blood_group = ?)
                    AND (? = '' OR LOWER(TRIM(state)) = LOWER(TRIM(?)))";
        $values = [$query, $like, $like, $like, $like, $bloodGroup, $bloodGroup, $state, $state];

        $count = $this->conn->prepare("SELECT COUNT(*) FROM donors {$where}");
        $count->bind_param('sssssssss', ...$values);
        $count->execute();
        $total = (int)$count->get_result()->fetch_row()[0];
        $count->close();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->conn->prepare(
            "SELECT id, name, phone, email, blood_group, city, state, age, last_donation, created_at
             FROM donors {$where} ORDER BY id DESC LIMIT ? OFFSET ?"
        );
        $stmt->bind_param('sssssssssii', ...[...$values, $perPage, $offset]);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return ['rows' => $rows, 'total' => $total];
    }

    public function adminUpdate(int $id, array $data): array
    {
        if (!$this->findById($id)) {
            return ['ok' => false, 'message' => 'That donor could not be found.'];
        }
        $profile = self::readProfile($data);
        $error = self::profileError($profile);
        if ($error !== null) {
            return ['ok' => false, 'message' => $error];
        }
        if ($this->phoneExists($profile['phone'], $id)) {
            return ['ok' => false, 'message' => 'Another donor account already uses this mobile number.'];
        }
        $this->saveProfile($id, $profile);
        return ['ok' => true, 'message' => "Donor #{$id} updated."];
    }

    public function delete(int $id): bool
    {
        $del = $this->conn->prepare('DELETE FROM donors WHERE id = ?');
        $del->bind_param('i', $id);
        $del->execute();
        $deleted = $del->affected_rows > 0;
        $del->close();
        return $deleted;
    }

    /** @return array{label: string, tone: string, eligible: bool} "tone" is a badge colour from Ui::badge(). */
    public static function eligibility(?string $lastDonation): array
    {
        $date = $lastDonation ? DateTimeImmutable::createFromFormat('!Y-m-d', $lastDonation) : false;
        if (!$date) {
            return ['label' => 'Can donate now', 'tone' => 'green', 'eligible' => true];
        }
        $next = $date->modify('+' . self::DONATION_GAP_DAYS . ' days');
        if ($next <= new DateTimeImmutable('today')) {
            return ['label' => 'Can donate now', 'tone' => 'green', 'eligible' => true];
        }
        return ['label' => 'Can donate from ' . $next->format('d M Y'), 'tone' => 'amber', 'eligible' => false];
    }

    /** Trimmed form values. "age" is a number; everything else is text. */
    private static function readProfile(array $data): array
    {
        $text = static fn(string $key): string => trim((string)($data[$key] ?? ''));
        return [
            'name' => $text('name'),
            'phone' => preg_replace('/\D+/', '', $text('phone')),
            'email' => $text('email'),
            'blood_group' => $text('blood_group'),
            'city' => $text('city'),
            'state' => $text('state'),
            'age' => (int)$text('age'),
            'last_donation' => $text('last_donation'),
            'address' => $text('address'),
        ];
    }

    /** Checks shared by registration, profile updates, and the admin form. Returns an error message or null. */
    private static function profileError(array $profile): ?string
    {
        if (mb_strlen($profile['name']) < 2 || mb_strlen($profile['name']) > 100) {
            return 'Please enter a full name of 2 to 100 characters.';
        }
        if (!preg_match('/^[0-9]{10}$/', $profile['phone'])) {
            return 'Please enter a valid 10-digit mobile number.';
        }
        if ($profile['email'] !== '' && !filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address.';
        }
        if (mb_strlen($profile['email']) > 120) {
            return 'Email address can have at most 120 characters.';
        }
        if (!in_array($profile['blood_group'], self::ALLOWED_GROUPS, true)) {
            return 'Please select a valid blood group.';
        }
        if ($profile['city'] === '' || $profile['state'] === '') {
            return 'Please enter both city and state.';
        }
        if (mb_strlen($profile['city']) > 80 || mb_strlen($profile['state']) > 80) {
            return 'City and state can have at most 80 characters each.';
        }
        if ($profile['age'] < 18 || $profile['age'] > 65) {
            return 'Donor age must be between 18 and 65 years.';
        }
        if ($profile['last_donation'] !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $profile['last_donation']);
            if (!$date || $date->format('Y-m-d') !== $profile['last_donation']) {
                return 'Please enter a valid last donation date.';
            }
            if ($profile['last_donation'] > date('Y-m-d')) {
                return 'Last donation date cannot be in the future.';
            }
        }
        if (mb_strlen($profile['address']) > 500) {
            return 'Address can have at most 500 characters.';
        }
        return null;
    }

    /** Applied only to new numbers, so that older records can still be edited. */
    private static function newPhoneError(string $phone): ?string
    {
        return preg_match('/^[6-9][0-9]{9}$/', $phone) === 1
            ? null
            : 'Please enter a valid Indian mobile number. It has 10 digits and starts with 6, 7, 8, or 9.';
    }

    private static function pinError(string $pin): ?string
    {
        // bcrypt ignores everything after 72 bytes.
        return strlen($pin) < 4 || strlen($pin) > 72 ? 'PIN / Password must be 4 to 72 characters long.' : null;
    }

    private static function nullIfEmpty(string $value): ?string
    {
        return $value !== '' ? $value : null;
    }

    private function saveProfile(int $id, array $profile): void
    {
        $email = self::nullIfEmpty($profile['email']);
        $lastDonation = self::nullIfEmpty($profile['last_donation']);
        $address = self::nullIfEmpty($profile['address']);
        $stmt = $this->conn->prepare(
            'UPDATE donors SET name = ?, phone = ?, email = ?, blood_group = ?, city = ?, state = ?, age = ?, last_donation = ?, address = ? WHERE id = ?'
        );
        $stmt->bind_param(
            'ssssssissi',
            $profile['name'],
            $profile['phone'],
            $email,
            $profile['blood_group'],
            $profile['city'],
            $profile['state'],
            $profile['age'],
            $lastDonation,
            $address,
            $id
        );
        $stmt->execute();
        $stmt->close();
    }

    private function pinMatches(int $id, string $pin): bool
    {
        $stmt = $this->conn->prepare('SELECT password_hash FROM donors WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row && password_verify($pin, (string)$row['password_hash']);
    }

    private function phoneExists(string $phone, int $exceptId = 0): bool
    {
        $stmt = $this->conn->prepare('SELECT id FROM donors WHERE phone = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('si', $phone, $exceptId);
        $stmt->execute();
        $exists = (bool)$stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $exists;
    }
}
