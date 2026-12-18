<?php
require 'config/koneksi.php';
require 'config/auth.php';
require 'config/google_oauth.php';

if (!is_google_oauth_configured()) {
    header('Location: login.php?oauth_error=not_configured');
    exit;
}

if (isset($_GET['error'])) {
    header('Location: login.php?oauth_error=cancelled');
    exit;
}

$state = $_GET['state'] ?? '';
$expectedState = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
    header('Location: login.php?oauth_error=invalid_state');
    exit;
}

$code = $_GET['code'] ?? '';
if ($code === '') {
    header('Location: login.php?oauth_error=missing_code');
    exit;
}

try {
    $tokenData = google_http_json('https://oauth2.googleapis.com/token', 'POST', [
        'code'          => $code,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => get_google_redirect_uri(),
        'grant_type'    => 'authorization_code',
    ]);

    $accessToken = $tokenData['access_token'] ?? '';
    if ($accessToken === '') {
        throw new RuntimeException('Access token Google tidak diterima.');
    }

    $profile = google_http_json(
        'https://openidconnect.googleapis.com/v1/userinfo',
        'GET',
        [],
        ['Authorization: Bearer ' . $accessToken]
    );

    $email = strtolower(trim($profile['email'] ?? ''));
    $emailVerified = (bool)($profile['email_verified'] ?? false);

    if (!$emailVerified || $email === '') {
        header('Location: login.php?oauth_error=unverified_email');
        exit;
    }

    if (!is_valid_upi_email($email)) {
        header('Location: login.php?oauth_error=non_upi&attempted=' . urlencode($email));
        exit;
    }

    $campusUser = find_campus_user($pdo, $email);
    if ($campusUser) {
        login_session_set($campusUser);
        header('Location: index.php');
        exit;
    }

    // Email UPI terverifikasi oleh Google, tapi belum ada di tabel mahasiswa/dosen
    $_SESSION['pending_google_upi'] = [
        'email' => $email,
        'nama'  => trim($profile['name'] ?? ''),
    ];
    header('Location: login.php?complete_profile=1');
    exit;
} catch (Throwable $e) {
    error_log('Google OAuth callback error: ' . $e->getMessage());
    $_SESSION['oauth_flash_error'] = 'Proses autentikasi Google gagal. Silakan coba beberapa saat lagi.';
    header('Location: login.php?oauth_error=exchange_failed');
    exit;
}
