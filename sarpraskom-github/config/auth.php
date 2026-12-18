<?php
require_once __DIR__ . '/env.php';

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? 80) == 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil peta hash password admin dari environment variable ADMIN_PASSWORD_HASHES (JSON)
 * atau dari `config/secrets.php` (kunci `admin_passwords`).
 */
function get_admin_password_hashes(): array
{
    $envJson = getenv('ADMIN_PASSWORD_HASHES');
    if ($envJson !== false && $envJson !== '') {
        $decoded = json_decode($envJson, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    $secrets = app_secrets();
    return is_array($secrets['admin_passwords'] ?? null) ? $secrets['admin_passwords'] : [];
}

function verify_admin_password(string $username, string $password): bool
{
    $hashes = get_admin_password_hashes();
    $hash = $hashes[$username] ?? '';
    if (!is_string($hash) || $hash === '') {
        return false;
    }
    return password_verify($password, $hash);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token(?string $token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || $token === '' || !is_string($expected) || $expected === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

function login_rate_limited(): int
{
    $blockedUntil = (int)($_SESSION['admin_login_blocked_until'] ?? 0);
    if ($blockedUntil === 0) {
        return 0;
    }
    $remaining = $blockedUntil - time();
    if ($remaining > 0) {
        return $remaining;
    }
    clear_login_failures();
    return 0;
}

function record_login_failure(): void
{
    $windowStart = (int)($_SESSION['admin_login_window_start'] ?? 0);
    $now = time();
    if ($now - $windowStart > 300) {
        $_SESSION['admin_login_window_start'] = $now;
        $_SESSION['admin_login_attempts'] = 1;
    } else {
        $_SESSION['admin_login_attempts'] = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
    }
    if ((int)$_SESSION['admin_login_attempts'] >= 5) {
        $_SESSION['admin_login_blocked_until'] = $now + 300;
    }
}

function clear_login_failures(): void
{
    unset($_SESSION['admin_login_window_start'], $_SESSION['admin_login_attempts'], $_SESSION['admin_login_blocked_until']);
}

function is_valid_upi_email(string $email): bool
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    return (bool) preg_match('/@(student\.)?upi\.edu$/i', $email);
}

function find_campus_user(PDO $pdo, string $email): ?array
{
    $email = strtolower(trim($email));

    $stmt = $pdo->prepare("SELECT nim, nama, angkatan, email, no_hp FROM mahasiswa WHERE LOWER(email) = ? LIMIT 1");
    $stmt->execute([$email]);
    $mhs = $stmt->fetch();
    if ($mhs) {
        return [
            'role'       => 'user',
            'user_type'  => 'mahasiswa',
            'nim'        => $mhs['nim'],
            'nidn'       => null,
            'nama'       => $mhs['nama'],
            'email'      => $mhs['email'],
            'label_role' => 'Mahasiswa',
        ];
    }

    $stmt = $pdo->prepare("SELECT nidn, nama_dosen, email, no_hp FROM dosen WHERE LOWER(email) = ? LIMIT 1");
    $stmt->execute([$email]);
    $dsn = $stmt->fetch();
    if ($dsn) {
        return [
            'role'       => 'user',
            'user_type'  => 'dosen',
            'nim'        => null,
            'nidn'       => $dsn['nidn'],
            'nama'       => $dsn['nama_dosen'],
            'email'      => $dsn['email'],
            'label_role' => 'Dosen',
        ];
    }

    return null;
}

function login_session_set(array $userData): void
{
    session_regenerate_id(true);
    $_SESSION['auth_user'] = $userData;
}

function current_user(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['auth_user']);
}

function is_admin(): bool
{
    return (($_SESSION['auth_user']['role'] ?? '') === 'admin');
}

function is_user(): bool
{
    return (($_SESSION['auth_user']['role'] ?? '') === 'user');
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}