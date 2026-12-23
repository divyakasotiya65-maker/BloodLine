<?php
/**
 * BaseController: shared view rendering, HTML escaping, session role checks, and CSRF protection.
 */
class BaseController
{
    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::ensureSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(): bool
    {
        self::ensureSession();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postToken = $_POST['csrf_token'] ?? '';
        if (!is_string($sessionToken) || !is_string($postToken) || $sessionToken === '' || $postToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $postToken);
    }

    public static function isDonorLoggedIn(): bool
    {
        self::ensureSession();
        return !empty($_SESSION['donor_id']) && ($_SESSION['user_role'] ?? 'donor') === 'donor';
    }

    public static function isAdminLoggedIn(): bool
    {
        self::ensureSession();
        return !empty($_SESSION['admin_id']) && ($_SESSION['user_role'] ?? 'admin') === 'admin';
    }

    public static function isHospitalLoggedIn(): bool
    {
        self::ensureSession();
        return !empty($_SESSION['hospital_id']) && ($_SESSION['user_role'] ?? '') === 'hospital';
    }

    public static function currentRole(): string
    {
        if (self::isAdminLoggedIn()) {
            return 'admin';
        }
        if (self::isDonorLoggedIn()) {
            return 'donor';
        }
        if (self::isHospitalLoggedIn()) {
            return 'hospital';
        }
        return 'guest';
    }

    protected function render(string $viewPath, array $data = []): void
    {
        self::ensureSession();
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/' . $viewPath . '.php';
    }

    public static function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
