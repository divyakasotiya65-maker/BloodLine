<?php
/**
 * Hospital model: registration, login, profiles, and administrator checks.
 *
 * A hospital can log in as soon as it registers. "Verified" is only ever set by an
 * administrator, and is removed again when the details that were checked are changed.
 * A blocked hospital cannot log in and is hidden everywhere outside the admin area.
 */
class Hospital
{
    public const ADMIN_FILTERS = ['verified' => 'Verified', 'unverified' => 'Not verified', 'blocked' => 'Blocked'];

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** @return array{ok: bool, message: string, hospital_id?: int, hospital_name?: string} */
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
            $stmt->execute();
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                return ['ok' => false, 'message' => 'An account already uses this email address. Log in instead, or use another email.'];
            }
            throw $exception;
        }
        $hospitalId = (int)$stmt->insert_id;
        $stmt->close();

        return [
            'ok' => true,
            'message' => 'Hospital registered.',
            'hospital_id' => $hospitalId,
            'hospital_name' => $profile['hospital_name'],
        ];
    }

    public function authenticate(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['ok' => false, 'message' => 'Enter a valid email address and your password.'];
        }

        $stmt = $this->conn->prepare(
            'SELECT id, hospital_name, password_hash, is_blocked FROM hospitals WHERE email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $hospital = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$hospital || !password_verify($password, $hospital['password_hash'])) {
            return ['ok' => false, 'message' => 'Email or password is incorrect.'];
        }
        // Said only after the password was correct, so that strangers cannot find out who is blocked.
        if ((int)$hospital['is_blocked'] === 1) {
            return ['ok' => false, 'message' => 'This hospital account has been blocked by an administrator. Use the Contact page if you think this is a mistake.'];
        }

        return [
            'ok' => true,
            'message' => 'Signed in successfully.',
            'hospital' => ['id' => (int)$hospital['id'], 'hospital_name' => $hospital['hospital_name']],
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id, hospital_name, email, phone, address, city, state, verification_status, is_blocked
             FROM hospitals WHERE id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $hospital = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $hospital ? self::withFlags($hospital) : null;
    }

    /**
     * The public directory: every hospital that is not blocked, one page at a time.
     *
     * @param array{q?: string, state?: string, verified?: bool} $filters
     * @return array{rows: array, total: int}
     */
    public function getDirectory(array $filters, int $page, int $perPage): array
    {
        $query = (string)($filters['q'] ?? '');
        $state = (string)($filters['state'] ?? '');
        $verifiedOnly = empty($filters['verified']) ? 0 : 1;
        $like = '%' . addcslashes($query, '%_\\') . '%';
        $where = "WHERE is_blocked = 0
                    AND (? = '' OR hospital_name LIKE ? OR city LIKE ?)
                    AND (? = '' OR LOWER(TRIM(state)) = LOWER(TRIM(?)))
                    AND (? = 0 OR verification_status = 'Verified')";
        $values = [$query, $like, $like, $state, $state, $verifiedOnly];

        $count = $this->conn->prepare("SELECT COUNT(*) FROM hospitals {$where}");
        $count->bind_param('sssssi', ...$values);
        $count->execute();
        $total = (int)$count->get_result()->fetch_row()[0];
        $count->close();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->conn->prepare(
            "SELECT id, hospital_name, phone, address, city, state, verification_status, is_blocked
             FROM hospitals {$where}
             ORDER BY (verification_status = 'Verified') DESC, hospital_name ASC
             LIMIT ? OFFSET ?"
        );
        $stmt->bind_param('sssssiii', ...[...$values, $perPage, $offset]);
        $stmt->execute();
        $rows = array_map([self::class, 'withFlags'], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        $stmt->close();
        return ['rows' => $rows, 'total' => $total];
    }

    /** @param string $filter A key of ADMIN_FILTERS, or '' for every hospital. */
    public function getAllForAdmin(string $query = '', string $filter = ''): array
    {
        $condition = [
            'verified' => "AND verification_status = 'Verified'",
            'unverified' => "AND verification_status <> 'Verified'",
            'blocked' => 'AND is_blocked = 1',
        ][$filter] ?? '';
        $query = trim($query);
        $like = '%' . addcslashes($query, '%_\\') . '%';
        $stmt = $this->conn->prepare(
            "SELECT id, hospital_name, email, phone, address, city, state, verification_status, is_blocked, created_at
             FROM hospitals
             WHERE (? = '' OR hospital_name LIKE ? OR city LIKE ? OR email LIKE ? OR phone LIKE ?) {$condition}
             ORDER BY id DESC"
        );
        $stmt->bind_param('sssss', $query, $like, $like, $like, $like);
        $stmt->execute();
        $rows = array_map([self::class, 'withFlags'], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        $stmt->close();
        return $rows;
    }

    public function updateProfile(int $id, array $data): array
    {
        $current = $this->findById($id);
        if (!$current) {
            return ['ok' => false, 'message' => 'The hospital account could not be found.'];
        }

        $validated = $this->validateProfile($data, false);
        if (!$validated['ok']) {
            return $validated;
        }
        $profile = $validated['profile'];

        if (
            self::needsCurrentPassword($current, $data)
            && !$this->passwordMatches($id, (string)($data['current_password'] ?? ''))
        ) {
            return ['ok' => false, 'message' => 'Enter your current password correctly to change the login email or password.'];
        }

        // An administrator checked the old details, so changed ones must not keep the "Verified" label.
        $losesVerification = false;
        if ($current['is_verified']) {
            foreach (['hospital_name', 'email', 'phone', 'address', 'city', 'state'] as $field) {
                $losesVerification = $losesVerification || $profile[$field] !== (string)$current[$field];
            }
        }

        $stmt = $this->conn->prepare(
            "UPDATE hospitals
             SET hospital_name = ?, email = ?, phone = ?, address = ?, city = ?, state = ?,
                 verified_at = IF(? = 1, NULL, verified_at),
                 verification_status = IF(? = 1, 'Pending', verification_status)
             WHERE id = ?"
        );
        $resetFlag = $losesVerification ? 1 : 0;
        $stmt->bind_param(
            'ssssssiii',
            $profile['hospital_name'],
            $profile['email'],
            $profile['phone'],
            $profile['address'],
            $profile['city'],
            $profile['state'],
            $resetFlag,
            $resetFlag,
            $id
        );
        try {
            $stmt->execute();
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                return ['ok' => false, 'message' => 'Another hospital account already uses this email address.'];
            }
            throw $exception;
        }
        $stmt->close();

        if ($profile['password'] !== '') {
            $hash = password_hash($profile['password'], PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare('UPDATE hospitals SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            $stmt->close();
        }

        return [
            'ok' => true,
            'message' => 'Hospital profile saved.' . ($losesVerification
                ? ' Your details changed, so the Verified badge is removed until an administrator checks them again.'
                : ''),
        ];
    }

    /** True when saving this form would change how the hospital logs in. */
    public static function needsCurrentPassword(array $current, array $data): bool
    {
        return (string)($data['password'] ?? '') !== ''
            || strtolower(trim((string)($data['email'] ?? ''))) !== strtolower((string)$current['email']);
    }

    /** Called only after an administrator checked the hospital, or to withdraw that check. */
    public function setVerified(int $id, bool $verified): bool
    {
        if (!$this->findById($id)) {
            return false;
        }
        $status = $verified ? 'Verified' : 'Pending';
        $stmt = $this->conn->prepare(
            "UPDATE hospitals
             SET verified_at = IF(? = 'Verified', COALESCE(verified_at, NOW()), NULL), verification_status = ?
             WHERE id = ?"
        );
        $stmt->bind_param('ssi', $status, $status, $id);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    public function setBlocked(int $id, bool $blocked): bool
    {
        if (!$this->findById($id)) {
            return false;
        }
        // Hospitals rejected under the old rules become ordinary, unverified hospitals when unblocked.
        $stmt = $this->conn->prepare(
            $blocked
                ? 'UPDATE hospitals SET is_blocked = 1, blocked_at = COALESCE(blocked_at, NOW()) WHERE id = ?'
                : "UPDATE hospitals SET is_blocked = 0, blocked_at = NULL,
                       verification_status = IF(verification_status = 'Rejected', 'Pending', verification_status)
                   WHERE id = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    private static function withFlags(array $hospital): array
    {
        $hospital['id'] = (int)$hospital['id'];
        $hospital['is_verified'] = $hospital['verification_status'] === 'Verified';
        $hospital['is_blocked'] = (int)$hospital['is_blocked'] === 1;
        return $hospital;
    }

    private function passwordMatches(int $id, string $password): bool
    {
        $stmt = $this->conn->prepare('SELECT password_hash FROM hospitals WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row && password_verify($password, (string)$row['password_hash']);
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
            return ['ok' => false, 'message' => 'Enter a valid 10-digit phone number.'];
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
