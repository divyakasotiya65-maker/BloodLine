<?php
/**
 * Admin Model: handles administrator authentication against the admins table.
 */
class Admin
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function authenticate(string $username, string $password): ?array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return null;
        }

        $stmt = $this->conn->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $res->free();
        $stmt->close();

        if ($row && password_verify($password, $row['password_hash'])) {
            return [
                'id' => (int)$row['id'],
                'username' => $row['username'],
            ];
        }
        return null;
    }
}
