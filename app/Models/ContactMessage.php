<?php
/**
 * ContactMessage Model: stores and retrieves contact inquiries from the Contact Us page.
 */
class ContactMessage
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function create(array $data): array
    {
        $this->ensureTable();
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = preg_replace('/\D+/', '', $data['phone'] ?? '');
        $subject = trim($data['subject'] ?? '');
        $message = trim($data['message'] ?? '');

        if (mb_strlen($name) < 2) {
            return ['ok' => false, 'message' => 'Please enter your full name.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Please enter a valid email address.'];
        }
        if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
            return ['ok' => false, 'message' => 'Please enter a valid 10-digit mobile number or leave it blank.'];
        }
        if (mb_strlen($subject) < 3) {
            return ['ok' => false, 'message' => 'Please enter a subject for your inquiry.'];
        }
        if (mb_strlen($message) < 10) {
            return ['ok' => false, 'message' => 'Please write a message of at least 10 characters.'];
        }

        $phoneVal = $phone !== '' ? $phone : null;
        $stmt = $this->conn->prepare(
            'INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Unable to submit your message right now.'];
        }
        $stmt->bind_param('sssss', $name, $email, $phoneVal, $subject, $message);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok
            ? ['ok' => true, 'message' => 'Thank you for contacting BloodLine. Your inquiry has been recorded and our team will respond shortly.']
            : ['ok' => false, 'message' => 'Could not save your inquiry. Please try again.'];
    }

    public function getRecent(int $limit = 15): array
    {
        $this->ensureTable();
        $rows = [];
        $stmt = $this->conn->prepare(
            'SELECT id, name, email, phone, subject, message, status, created_at FROM contact_messages ORDER BY id DESC LIMIT ?'
        );
        if ($stmt) {
            $stmt->bind_param('i', $limit);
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

    public function markReviewed(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->conn->prepare("UPDATE contact_messages SET status = 'Reviewed' WHERE id = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $affected = $stmt->affected_rows > 0;
        $stmt->close();
        return $affected;
    }

    private function ensureTable(): void
    {
        try {
            $this->conn->query(
                'CREATE TABLE IF NOT EXISTS contact_messages (
                    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    email VARCHAR(120) NOT NULL,
                    phone VARCHAR(15) DEFAULT NULL,
                    subject VARCHAR(150) NOT NULL,
                    message TEXT NOT NULL,
                    status ENUM(\'New\', \'Reviewed\') NOT NULL DEFAULT \'New\',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (Throwable $e) {
            error_log('ContactMessage ensureTable warning: ' . $e->getMessage());
        }
    }
}
