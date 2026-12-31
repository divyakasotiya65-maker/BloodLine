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
        if (mb_strlen($name) > 100 || mb_strlen($email) > 120 || mb_strlen($subject) > 150 || mb_strlen($message) > 5000) {
            return ['ok' => false, 'message' => 'Please shorten your text: name up to 100, subject up to 150, and message up to 5000 characters.'];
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

    public function getNewCount(): int
    {
        $res = $this->conn->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'New'");
        $count = (int)$res->fetch_row()[0];
        $res->free();
        return $count;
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
}
