<?php
/**
 * BaseController: shared view rendering, HTML escaping, session role checks, and CSRF protection.
 */
class BaseController
{
    private const IDENTITY_KEYS = [
        'donor_id', 'admin_id', 'admin_username', 'hospital_id', 'hospital_name', 'user_role',
    ];

    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => self::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    /** Forwarded-for headers are ignored on purpose: a client can set them to any value. */
    public static function clientIp(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    /**
     * Absolute URL of index.php. Uses APP_URL when configured so links in emails
     * cannot be redirected to another site through a forged Host header.
     */
    public static function appUrl(): string
    {
        if (defined('APP_URL') && filter_var(APP_URL, FILTER_VALIDATE_URL)) {
            return rtrim((string)APP_URL, '/') . '/index.php';
        }
        $scheme = self::isHttps() ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        return "{$scheme}://{$host}{$dir}/index.php";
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

    public static function dashboardUrl(): string
    {
        return ['admin' => 'index.php?page=admin', 'hospital' => 'index.php?page=hospital-dashboard'][self::currentRole()]
            ?? 'index.php?page=dashboard';
    }

    /** End the session when its account was deleted, or is a hospital that an administrator blocked. */
    public static function requireActiveAccount(mysqli $conn): void
    {
        $role = self::currentRole();
        $id = (int)$_SESSION[$role . '_id'];
        $sql = [
            'donor' => 'SELECT 0 AS is_blocked FROM donors WHERE id = ?',
            'admin' => 'SELECT 0 AS is_blocked FROM admins WHERE id = ?',
            'hospital' => 'SELECT is_blocked FROM hospitals WHERE id = ?',
        ][$role];
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($account && (int)$account['is_blocked'] === 0) {
            return;
        }
        self::signOut();
        self::redirectToLogin(
            $account
                ? 'This hospital account has been blocked by an administrator. Use the Contact page if you think this is a mistake.'
                : 'This account no longer exists. Please contact BloodLine support if you think this is a mistake.',
            $role
        );
    }

    /** The page number from the address, for lists that are split into pages. */
    protected static function pageNumber(): int
    {
        return max(1, min(100000, (int)($_GET['p'] ?? 1)));
    }

    /** Start a session for exactly one role, dropping any identity left from an earlier login. */
    protected static function signIn(string $role, int $id, string $name = ''): void
    {
        self::signOut();
        // An unread "please log in" notice no longer applies.
        unset($_SESSION['auth_notice'], $_SESSION['auth_role']);
        $_SESSION['user_role'] = $role;
        $_SESSION[$role . '_id'] = $id;
        if ($role === 'admin') {
            $_SESSION['admin_username'] = $name;
        } elseif ($role === 'hospital') {
            $_SESSION['hospital_name'] = $name;
        }
    }

    protected static function signOut(): void
    {
        self::ensureSession();
        foreach (self::IDENTITY_KEYS as $key) {
            unset($_SESSION[$key]);
        }
        unset($_SESSION['csrf_token']);
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /** Store a one-time message to show after a redirect. */
    protected static function flash(string $type, string $message): void
    {
        self::ensureSession();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type: string, message: string} */
    protected static function takeFlash(): array
    {
        self::ensureSession();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return is_array($flash)
            ? ['type' => (string)$flash['type'], 'message' => (string)$flash['message']]
            : ['type' => '', 'message' => ''];
    }

    protected static function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    /** Return to the shared login page with a message, keeping the chosen account type selected. */
    protected static function redirectToLogin(string $message, string $role): never
    {
        self::ensureSession();
        $_SESSION['auth_notice'] = $message;
        $_SESSION['auth_role'] = $role;
        self::redirect('index.php');
    }

    /** The "forgot password" form of donors and hospitals. Returns the data for the view. */
    protected static function handleForgotPassword(PasswordReset $resets, RateLimiter $limiter, string $resetUrl): array
    {
        $data = ['message' => '', 'messageType' => '', 'identifier' => '', 'sentIdentifier' => ''];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $data;
        }

        $data['identifier'] = trim($_POST['identifier'] ?? '');
        $result = ['ok' => false, 'message' => 'This page has expired. Please try again.'];
        if (self::verifyCsrf()) {
            $wait = $limiter->hit('reset-request', self::clientIp(), 20, 3600);
            $result = $wait !== null
                ? ['ok' => false, 'message' => RateLimiter::waitMessage($wait)]
                : $resets->requestReset($data['identifier'], $resetUrl);
        }
        $data['message'] = $result['message'];
        $data['messageType'] = $result['ok'] ? 'success' : 'error';
        $data['sentIdentifier'] = $result['ok'] ? $data['identifier'] : '';
        return $data;
    }

    /** The "set a new password" form, opened from the emailed link or with the emailed code. */
    protected static function handleResetPassword(PasswordReset $resets): array
    {
        $token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
        $data = [
            'message' => '',
            'messageType' => '',
            'token' => $token,
            'tokenAccount' => $token !== '' ? $resets->validateToken($token) : null,
            'identifier' => trim((string)($_GET['identifier'] ?? $_POST['identifier'] ?? '')),
            'resetComplete' => false,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = ['ok' => false, 'message' => 'This page has expired. Please try again.'];
            if (self::verifyCsrf()) {
                $new = $_POST['new_password'] ?? '';
                $confirm = $_POST['confirm_password'] ?? '';
                $result = $token !== ''
                    ? $resets->resetByToken($token, $new, $confirm)
                    : $resets->resetByOtp($data['identifier'], $_POST['otp'] ?? '', $new, $confirm);
            }
            $data['message'] = $result['message'];
            $data['messageType'] = $result['ok'] ? 'success' : 'error';
            $data['resetComplete'] = $result['ok'];
        } elseif ($token !== '' && !$data['tokenAccount']) {
            $data['message'] = 'This password reset link is invalid or has expired. Please request a new reset email.';
            $data['messageType'] = 'error';
        }
        return $data;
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
