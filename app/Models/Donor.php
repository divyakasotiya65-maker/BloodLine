<?php
/**
 * Donor Model: manages database operations, validation, authentication, and eligibility logic.
 */
class Donor
{
    public const ALLOWED_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const STATES = [
        'Andhra Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Delhi', 'Goa', 'Gujarat',
        'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala',
        'Madhya Pradesh', 'Maharashtra', 'Odisha', 'Punjab', 'Rajasthan',
        'Tamil Nadu', 'Telangana', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal'
    ];

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function getHomeStats(): array
    {
        $stats = ['total_donors' => 0, 'total_cities' => 0];
        $res = $this->conn->query(
            'SELECT COUNT(*) AS total_donors, COUNT(DISTINCT LOWER(TRIM(city))) AS total_cities FROM donors'
        );
        if ($res) {
            $row = $res->fetch_assoc();
            $stats['total_donors'] = (int)($row['total_donors'] ?? 0);
            $stats['total_cities'] = (int)($row['total_cities'] ?? 0);
            $res->free();
        }
        return $stats;
    }

    /** Phone numbers are read from the database only when the caller is allowed to see them. */
    public function getRecent(int $limit = 10, bool $includePhone = false): array
    {
        $donors = [];
        $phoneColumn = $includePhone ? 'phone' : 'NULL AS phone';
        $stmt = $this->conn->prepare(
            "SELECT id, name, {$phoneColumn}, blood_group, city, state, age, last_donation FROM donors ORDER BY created_at DESC LIMIT ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $row['eligibility'] = self::getEligibilityBadge($row['last_donation'] ?? null);
                $donors[] = $row;
            }
            $res->free();
            $stmt->close();
        }
        return $donors;
    }

    public function search(string $bloodGroup, string $city, string $state = '', bool $includePhone = false): array
    {
        $donors = [];
        $phoneColumn = $includePhone ? 'phone' : 'NULL AS phone';
        $stmt = $this->conn->prepare(
            "SELECT id, name, {$phoneColumn}, blood_group, city, state, age, last_donation
             FROM donors
             WHERE (? = '' OR blood_group = ?)
               AND (? = '' OR LOWER(TRIM(state)) = LOWER(TRIM(?)))
               AND (? = '' OR city LIKE ?)
             ORDER BY name ASC"
        );
        if ($stmt) {
            $cityLike = '%' . addcslashes($city, '%_\\') . '%';
            $stmt->bind_param('ssssss', $bloodGroup, $bloodGroup, $state, $state, $city, $cityLike);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $row['eligibility'] = self::getEligibilityBadge($row['last_donation'] ?? null);
                $donors[] = $row;
            }
            $res->free();
            $stmt->close();
        }
        return $donors;
    }

    public function getBloodGroupDistribution(): array
    {
        $counts = array_fill_keys(self::ALLOWED_GROUPS, 0);
        $res = $this->conn->query('SELECT blood_group, COUNT(*) AS cnt FROM donors GROUP BY blood_group');
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $bg = (string)($row['blood_group'] ?? '');
                if (isset($counts[$bg])) {
                    $counts[$bg] = (int)$row['cnt'];
                }
            }
            $res->free();
        }
        return $counts;
    }

    public function getRecentActivity(int $limit = 6): array
    {
        $items = [];
        $stmt = $this->conn->prepare(
            'SELECT id, name, blood_group, city, state, created_at FROM donors ORDER BY id DESC LIMIT ?'
        );
        if ($stmt) {
            $stmt->bind_param('i', $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $items[] = $row;
            }
            $res->free();
            $stmt->close();
        }
        return $items;
    }

    public function register(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $phone = preg_replace('/\D+/', '', $data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $bloodGroup = trim($data['blood_group'] ?? '');
        $city = trim($data['city'] ?? '');
        $state = trim($data['state'] ?? '');
        $age = (int)($data['age'] ?? 0);
        $lastDonation = trim($data['last_donation'] ?? '');
        $address = trim($data['address'] ?? '');
        $password = $data['password'] ?? '';

        if (mb_strlen($name) < 2) {
            return ['ok' => false, 'message' => 'Please enter your full name.', 'duplicate' => false];
        }
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            return ['ok' => false, 'message' => 'Please enter a valid 10-digit mobile number.', 'duplicate' => false];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Please enter a valid email address.', 'duplicate' => false];
        }
        if (!in_array($bloodGroup, self::ALLOWED_GROUPS, true)) {
            return ['ok' => false, 'message' => 'Please select a valid blood group.', 'duplicate' => false];
        }
        if ($age < 18 || $age > 65) {
            return ['ok' => false, 'message' => 'Donor age must be between 18 and 65 years.', 'duplicate' => false];
        }
        if ($city === '' || $state === '') {
            return ['ok' => false, 'message' => 'Please enter both your city and state.', 'duplicate' => false];
        }
        if (strlen($password) < 4) {
            return ['ok' => false, 'message' => 'Please set a Donor PIN / Password of at least 4 characters so you can update your profile later.', 'duplicate' => false];
        }
        $detailError = self::validateDetails($name, $email, $city, $state, $lastDonation);
        if ($detailError !== null) {
            return ['ok' => false, 'message' => $detailError, 'duplicate' => false];
        }

        if ($this->phoneExists($phone)) {
            return ['ok' => false, 'message' => 'This mobile number is already registered in BloodLine.', 'duplicate' => true];
        }

        $emailVal = $email !== '' ? $email : null;
        $lastVal = $lastDonation !== '' ? $lastDonation : null;
        $addrVal = $address !== '' ? $address : null;
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->conn->prepare(
            'INSERT INTO donors (name, phone, email, blood_group, city, state, age, last_donation, address, password_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error while saving registration.', 'duplicate' => false];
        }

        $stmt->bind_param('ssssssisss', $name, $phone, $emailVal, $bloodGroup, $city, $state, $age, $lastVal, $addrVal, $hash);
        $executed = $stmt->execute();
        $stmt->close();

        if ($executed) {
            return ['ok' => true, 'message' => 'Registration successful. Your donor details are now listed in the BloodLine directory.', 'duplicate' => false];
        }
        return ['ok' => false, 'message' => 'Could not complete registration. Please try again.', 'duplicate' => false];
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
        $res = $stmt->get_result();
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $res->free();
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
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $row ?: null;
    }

    public function updateProfile(int $id, array $data): array
    {
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $city = trim($data['city'] ?? '');
        $state = trim($data['state'] ?? '');
        $age = (int)($data['age'] ?? 0);
        $lastDonation = trim($data['last_donation'] ?? '');
        $address = trim($data['address'] ?? '');
        $newPassword = $data['new_password'] ?? '';

        if (mb_strlen($name) < 2) {
            return ['ok' => false, 'message' => 'Please enter a valid full name.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Please enter a valid email address.'];
        }
        if ($city === '' || $state === '') {
            return ['ok' => false, 'message' => 'City and state cannot be empty.'];
        }
        if ($age < 18 || $age > 65) {
            return ['ok' => false, 'message' => 'Age must be between 18 and 65 years.'];
        }
        $detailError = self::validateDetails($name, $email, $city, $state, $lastDonation);
        if ($detailError !== null) {
            return ['ok' => false, 'message' => $detailError];
        }
        if ($newPassword !== '' && strlen($newPassword) < 4) {
            return ['ok' => false, 'message' => 'New PIN / Password must be at least 4 characters.'];
        }

        $emailVal = $email !== '' ? $email : null;
        $lastVal = $lastDonation !== '' ? $lastDonation : null;
        $addrVal = $address !== '' ? $address : null;

        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $this->conn->prepare(
                'UPDATE donors SET name = ?, email = ?, city = ?, state = ?, age = ?, last_donation = ?, address = ?, password_hash = ? WHERE id = ?'
            );
            $upd->bind_param('ssssisssi', $name, $emailVal, $city, $state, $age, $lastVal, $addrVal, $hash, $id);
        } else {
            $upd = $this->conn->prepare(
                'UPDATE donors SET name = ?, email = ?, city = ?, state = ?, age = ?, last_donation = ?, address = ? WHERE id = ?'
            );
            $upd->bind_param('ssssissi', $name, $emailVal, $city, $state, $age, $lastVal, $addrVal, $id);
        }

        $ok = $upd->execute();
        $upd->close();

        return $ok
            ? ['ok' => true, 'message' => 'Your donor profile and last donation details have been updated.']
            : ['ok' => false, 'message' => 'Could not update your profile. Please try again.'];
    }

    public function adminSearch(string $query = '', string $bloodGroup = '', string $state = ''): array
    {
        $donors = [];
        $query = trim($query);
        $bloodGroup = trim($bloodGroup);
        $state = trim($state);
        $like = '%' . $query . '%';

        $stmt = $this->conn->prepare(
            "SELECT id, name, phone, email, blood_group, city, state, age, last_donation, created_at
             FROM donors
             WHERE (? = '' OR name LIKE ? OR phone LIKE ? OR city LIKE ? OR blood_group LIKE ?)
               AND (? = '' OR blood_group = ?)
               AND (? = '' OR LOWER(TRIM(state)) = LOWER(TRIM(?)))
             ORDER BY id DESC"
        );
        if ($stmt) {
            $stmt->bind_param(
                'sssssssss',
                $query,
                $like,
                $like,
                $like,
                $like,
                $bloodGroup,
                $bloodGroup,
                $state,
                $state
            );
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $donors[] = $row;
            }
            $res->free();
            $stmt->close();
        }
        return $donors;
    }

    public function adminUpdate(int $id, array $data): array
    {
        $name = trim($data['name'] ?? '');
        $phone = preg_replace('/\D+/', '', $data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $bloodGroup = trim($data['blood_group'] ?? '');
        $city = trim($data['city'] ?? '');
        $state = trim($data['state'] ?? '');
        $age = (int)($data['age'] ?? 0);
        $lastDonation = trim($data['last_donation'] ?? '');
        $address = trim($data['address'] ?? '');

        if ($id <= 0 || mb_strlen($name) < 2 || !preg_match('/^[0-9]{10}$/', $phone) || !in_array($bloodGroup, self::ALLOWED_GROUPS, true) || $city === '' || $state === '' || $age < 18 || $age > 65) {
            return ['ok' => false, 'message' => 'Invalid donor fields. Check name, 10-digit phone, blood group, age (18-65), city, and state.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Please enter a valid email address.'];
        }
        $detailError = self::validateDetails($name, $email, $city, $state, $lastDonation);
        if ($detailError !== null) {
            return ['ok' => false, 'message' => $detailError];
        }

        $emailVal = $email !== '' ? $email : null;
        $lastVal = $lastDonation !== '' ? $lastDonation : null;
        $addrVal = $address !== '' ? $address : null;

        $upd = $this->conn->prepare(
            'UPDATE donors SET name = ?, phone = ?, email = ?, blood_group = ?, city = ?, state = ?, age = ?, last_donation = ?, address = ? WHERE id = ?'
        );
        $upd->bind_param('ssssssissi', $name, $phone, $emailVal, $bloodGroup, $city, $state, $age, $lastVal, $addrVal, $id);
        $ok = $upd->execute();
        $upd->close();

        return $ok
            ? ['ok' => true, 'message' => "Donor #{$id} updated successfully."]
            : ['ok' => false, 'message' => 'Failed to update donor.'];
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $del = $this->conn->prepare('DELETE FROM donors WHERE id = ?');
        $del->bind_param('i', $id);
        $del->execute();
        $affected = $del->affected_rows > 0;
        $del->close();
        return $affected;
    }

    public static function getEligibilityBadge(?string $lastDonation): array
    {
        if (!$lastDonation) {
            return ['label' => 'Eligible', 'bg' => '#ecfdf5', 'color' => '#047857'];
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $lastDonation);
        if (!$dt) {
            return ['label' => 'Eligible', 'bg' => '#ecfdf5', 'color' => '#047857'];
        }
        $today = new DateTimeImmutable('today');
        if ($dt > $today) {
            return ['label' => 'Date unverified', 'bg' => '#f3f4f6', 'color' => '#4b5563'];
        }
        $days = (int)$dt->diff($today)->days;
        if ($days >= 90) {
            return ['label' => 'Eligible', 'bg' => '#ecfdf5', 'color' => '#047857'];
        }
        $left = 90 - $days;
        return ['label' => "Eligible in {$left}d", 'bg' => '#fffbeb', 'color' => '#b45309'];
    }

    public static function getPortalEligibility(?string $lastDonation): array
    {
        if (!$lastDonation) {
            return ['label' => 'Eligible to donate', 'bg' => '#ecfdf5', 'color' => '#047857'];
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $lastDonation);
        if (!$dt) {
            return ['label' => 'Eligible to donate', 'bg' => '#ecfdf5', 'color' => '#047857'];
        }
        $today = new DateTimeImmutable('today');
        if ($dt > $today) {
            return ['label' => 'Date unverified', 'bg' => '#f3f4f6', 'color' => '#4b5563'];
        }
        $days = (int)$dt->diff($today)->days;
        if ($days >= 90) {
            return ['label' => "Eligible now ({$days} days since last donation)", 'bg' => '#ecfdf5', 'color' => '#047857'];
        }
        $left = 90 - $days;
        return ['label' => "Eligible in {$left} days (" . $dt->modify('+90 days')->format('d M Y') . ')', 'bg' => '#fffbeb', 'color' => '#b45309'];
    }

    /** Checks shared by registration and profile updates. Returns an error message or null. */
    private static function validateDetails(string $name, string $email, string $city, string $state, string $lastDonation): ?string
    {
        if (mb_strlen($name) > 100) {
            return 'Name can have at most 100 characters.';
        }
        if (mb_strlen($email) > 120) {
            return 'Email address can have at most 120 characters.';
        }
        if (mb_strlen($city) > 80 || mb_strlen($state) > 80) {
            return 'City and state can have at most 80 characters each.';
        }
        if ($lastDonation !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $lastDonation);
            if (!$date || $date->format('Y-m-d') !== $lastDonation) {
                return 'Please enter a valid last donation date.';
            }
            if ($lastDonation > date('Y-m-d')) {
                return 'Last donation date cannot be in the future.';
            }
        }
        return null;
    }

    private function phoneExists(string $phone): bool
    {
        $stmt = $this->conn->prepare('SELECT id FROM donors WHERE phone = ? LIMIT 1');
        $stmt->bind_param('s', $phone);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = (bool)$res->fetch_assoc();
        $res->free();
        $stmt->close();
        return $exists;
    }
}
