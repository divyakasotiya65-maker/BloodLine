<?php
/**
 * Hospital model: registration, verification, profiles, and hospital-owned requests.
 */
class Hospital
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function register(array $data): array
    {
        $validated = $this->validateProfile($data, true);
        if (!$validated['ok']) {
            return $validated;
        }

        $profile = $validated['profile'];
        $passwordHash = password_hash($profile['password'], PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare(
            "INSERT INTO hospitals
             (hospital_name, email, phone, address, city, state, password_hash, verification_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')"
        );
        $stmt->bind_param(
            'sssssss',
            $profile['hospital_name'],
            $profile['email'],
            $profile['phone'],
            $profile['address'],
            $profile['city'],
            $profile['state'],
            $passwordHash
        );

        try {
            $ok = $stmt->execute();
        } catch (mysqli_sql_exception $exception) {
            $stmt->close();
            if ($exception->getCode() === 1062) {
                return ['ok' => false, 'message' => 'An account already uses this email address.'];
            }
            throw $exception;
        }
        $stmt->close();

        return $ok
            ? ['ok' => true, 'message' => 'Your hospital account is waiting for verification. You can log in with your email and password after an administrator verifies it.']
            : ['ok' => false, 'message' => 'Could not save the hospital registration. Please try again.'];
    }

    public function authenticate(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['ok' => false, 'message' => 'Enter a valid email address and your password.'];
        }

        $stmt = $this->conn->prepare(
            'SELECT id, hospital_name, email, phone, address, city, state, password_hash, verification_status
             FROM hospitals
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $hospital = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        if (!$hospital || !password_verify($password, $hospital['password_hash'])) {
            return ['ok' => false, 'message' => 'Email or password is incorrect.'];
        }
        if ($hospital['verification_status'] !== 'Verified') {
            $message = $hospital['verification_status'] === 'Rejected'
                ? 'This hospital registration was not approved. Please contact BloodLine support.'
                : 'Your hospital account is still waiting for verification. You can log in after an administrator verifies it.';
            return ['ok' => false, 'message' => $message];
        }

        unset($hospital['password_hash']);
        $hospital['id'] = (int)$hospital['id'];
        return ['ok' => true, 'message' => 'Signed in successfully.', 'hospital' => $hospital];
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->conn->prepare(
            'SELECT id, hospital_name, email, phone, address, city, state, verification_status
             FROM hospitals WHERE id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $hospital = $res->fetch_assoc();
        $res->free();
        $stmt->close();
        if ($hospital) {
            $hospital['id'] = (int)$hospital['id'];
        }
        return $hospital ?: null;
    }

    public function getVerified(): array
    {
        $hospitals = [];
        $res = $this->conn->query(
            "SELECT id, hospital_name, phone, address, city, state
             FROM hospitals
             WHERE verification_status = 'Verified'
             ORDER BY hospital_name ASC"
        );
        while ($row = $res->fetch_assoc()) {
            $hospitals[] = $row;
        }
        $res->free();
        return $hospitals;
    }

    public function getAllForAdmin(): array
    {
        $hospitals = [];
        $res = $this->conn->query(
            'SELECT id, hospital_name, email, phone, address, city, state, verification_status, created_at
             FROM hospitals
             ORDER BY id DESC'
        );
        while ($row = $res->fetch_assoc()) {
            $hospitals[] = $row;
        }
        $res->free();
        return $hospitals;
    }

    public function updateProfile(int $id, array $data): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'message' => 'The hospital account could not be found.'];
        }

        $validated = $this->validateProfile($data, false);
        if (!$validated['ok']) {
            return $validated;
        }

        $profile = $validated['profile'];
        $password = $profile['password'];
        if ($password !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare(
                'UPDATE hospitals
                 SET hospital_name = ?, email = ?, phone = ?, address = ?, city = ?, state = ?, password_hash = ?
                 WHERE id = ?'
            );
            $stmt->bind_param(
                'sssssssi',
                $profile['hospital_name'],
                $profile['email'],
                $profile['phone'],
                $profile['address'],
                $profile['city'],
                $profile['state'],
                $passwordHash,
                $id
            );
        } else {
            $stmt = $this->conn->prepare(
                'UPDATE hospitals
                 SET hospital_name = ?, email = ?, phone = ?, address = ?, city = ?, state = ?
                 WHERE id = ?'
            );
            $stmt->bind_param(
                'ssssssi',
                $profile['hospital_name'],
                $profile['email'],
                $profile['phone'],
                $profile['address'],
                $profile['city'],
                $profile['state'],
                $id
            );
        }

        try {
            $ok = $stmt->execute();
        } catch (mysqli_sql_exception $exception) {
            $stmt->close();
            if ($exception->getCode() === 1062) {
                return ['ok' => false, 'message' => 'Another hospital account already uses this email address.'];
            }
            throw $exception;
        }
        $stmt->close();

        return $ok
            ? ['ok' => true, 'message' => 'Hospital profile updated.']
            : ['ok' => false, 'message' => 'Could not update the hospital profile. Please try again.'];
    }

    public function setVerificationStatus(int $id, string $status): bool
    {
        if ($id <= 0 || !in_array($status, ['Pending', 'Verified', 'Rejected'], true)) {
            return false;
        }

        $stmt = $this->conn->prepare(
            'UPDATE hospitals
             SET verification_status = ?,
                 verified_at = CASE
                     WHEN ? = \'Verified\' THEN COALESCE(verified_at, CURRENT_TIMESTAMP)
                     ELSE NULL
                 END
             WHERE id = ?'
        );
        $stmt->bind_param('ssi', $status, $status, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    private function validateProfile(array $data, bool $passwordRequired): array
    {
        $name = trim((string)($data['hospital_name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $phone = preg_replace('/\D+/', '', (string)($data['phone'] ?? ''));
        $address = trim((string)($data['address'] ?? ''));
        $city = trim((string)($data['city'] ?? ''));
        $state = trim((string)($data['state'] ?? ''));
        $password = (string)($data['password'] ?? '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            return ['ok' => false, 'message' => 'Hospital name must be between 2 and 150 characters.'];
        }
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Enter a valid email address.'];
        }
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            return ['ok' => false, 'message' => 'Enter a valid 10-digit Indian mobile number.'];
        }
        if ($address === '' || mb_strlen($address) > 255) {
            return ['ok' => false, 'message' => 'Enter an address no longer than 255 characters.'];
        }
        // blood_requests.city and .state hold 80 characters, and requests copy these values.
        if ($city === '' || mb_strlen($city) > 80 || $state === '' || mb_strlen($state) > 80) {
            return ['ok' => false, 'message' => 'Enter a city and state no longer than 80 characters each.'];
        }
        if (($passwordRequired || $password !== '') && (strlen($password) < 10 || strlen($password) > 72)) {
            return ['ok' => false, 'message' => 'Password must be between 10 and 72 characters long.'];
        }

        return [
            'ok' => true,
            'profile' => [
                'hospital_name' => $name,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'city' => $city,
                'state' => $state,
                'password' => $password,
            ],
        ];
    }
}
