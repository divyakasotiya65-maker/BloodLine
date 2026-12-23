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

    public function getRecent(int $limit = 10): array
    {
        $donors = [];
        $stmt = $this->conn->prepare(
            'SELECT id, name, phone, blood_group, city, state, age, last_donation FROM donors ORDER BY created_at DESC LIMIT ?'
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

    public function search(string $bloodGroup, string $city, string $state = ''): array
    {
        $donors = [];
        $stmt = $this->conn->prepare(
            "SELECT id, name, phone, blood_group, city, state, age, last_donation
             FROM donors
             WHERE (? = '' OR blood_group = ?)
               AND (? = '' OR LOWER(TRIM(state)) = LOWER(TRIM(?)))
               AND (? = '' OR city LIKE ?)
             ORDER BY name ASC"
        );
        if ($stmt) {
            $cityLike = '%' . $city . '%';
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
        if ($lastDonation !== '' && $lastDonation > date('Y-m-d')) {
            return ['ok' => false, 'message' => 'Last donation date cannot be in the future.', 'duplicate' => false];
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

        $email = $isEmail ? $identifier : '';
        $stmt = $this->conn->prepare(
            'SELECT id, password_hash FROM donors WHERE phone = ? OR LOWER(email) = LOWER(?) LIMIT 1'
        );
        $stmt->bind_param('ss', $phone, $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'message' => 'No registered donor was found with that email address or mobile number.'];
        }
        if (empty($row['password_hash'])) {
            return ['ok' => false, 'message' => "This account was created before Donor PINs were enabled. Use 'Registered Earlier Without a PIN?' on the right to set a PIN."];
        }
        if (!password_verify($password, $row['password_hash'])) {
            return ['ok' => false, 'message' => 'Incorrect PIN / Password. Please try again.'];
        }

        return ['ok' => true, 'donor_id' => (int)$row['id'], 'message' => 'Signed in successfully.'];
    }

    public function setupLegacyPin(string $phone, string $bloodGroup, string $newPin): array
    {
        $phone = preg_replace('/\D+/', '', $phone);
        if (!preg_match('/^[0-9]{10}$/', $phone) || !in_array($bloodGroup, self::ALLOWED_GROUPS, true)) {
            return ['ok' => false, 'message' => 'Please enter your 10-digit mobile number and select your registered blood group.'];
        }
        if (strlen($newPin) < 4) {
            return ['ok' => false, 'message' => 'Please choose a PIN / Password of at least 4 characters.'];
        }

        $stmt = $this->conn->prepare('SELECT id, blood_group, password_hash FROM donors WHERE phone = ? LIMIT 1');
        $stmt->bind_param('s', $phone);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'message' => 'No donor record found for that mobile number.'];
        }
        if (!empty($row['password_hash'])) {
            return ['ok' => false, 'message' => 'This account already has a PIN set. Please sign in using the login form.'];
        }
        if ($row['blood_group'] !== $bloodGroup) {
            return ['ok' => false, 'message' => 'The blood group does not match our record for this mobile number.'];
        }

        $donorId = (int)$row['id'];
        $hash = password_hash($newPin, PASSWORD_DEFAULT);
        $upd = $this->conn->prepare('UPDATE donors SET password_hash = ? WHERE id = ?');
        $upd->bind_param('si', $hash, $donorId);
        $ok = $upd->execute();
        $upd->close();

        if ($ok) {
            return ['ok' => true, 'donor_id' => $donorId, 'message' => 'PIN activated! You are now signed in and can update your details below.'];
        }
        return ['ok' => false, 'message' => 'Could not activate PIN. Please try again.'];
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
        if ($lastDonation !== '' && $lastDonation > date('Y-m-d')) {
            return ['ok' => false, 'message' => 'Last donation date cannot be in the future.'];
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
        if ($lastDonation !== '' && $lastDonation > date('Y-m-d')) {
            return ['ok' => false, 'message' => 'Last donation date cannot be in the future.'];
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
