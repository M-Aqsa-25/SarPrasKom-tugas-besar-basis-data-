<?php
/**
 * Konfigurasi Google OAuth 2.0 untuk Login Akun Kampus UPI
 * (@student.upi.edu & @upi.edu)
 *
 * Kredensial diambil dari environment variable (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET)
 * atau dari file `config/secrets.php` (lihat `config/secrets.php.example`).
 */

require_once __DIR__ . '/env.php';

define('GOOGLE_CLIENT_ID', app_config('google_client_id', 'GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', app_config('google_client_secret', 'GOOGLE_CLIENT_SECRET', ''));

function get_google_redirect_uri(): string
{
    $explicitUri = app_config('google_redirect_uri', 'GOOGLE_REDIRECT_URI', '');
    if ($explicitUri !== '') {
        return $explicitUri;
    }

    $forwardedProto = strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
    if ($forwardedProto === 'https' || $forwardedProto === 'http') {
        $scheme = $forwardedProto;
    } else {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? 80) == 443);
        $scheme = $isHttps ? 'https' : 'http';
    }

    $rawHost = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    // Ambil host pertama jika proxy mengirim daftar dipisah koma, lalu validasi format host:port
    $rawHost = trim(explode(',', (string)$rawHost)[0]);
    $host = preg_match('/^[a-zA-Z0-9.\-]+(:\d{1,5})?$/', $rawHost) ? $rawHost : 'localhost';

    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $scheme . '://' . $host . ($dir === '' ? '' : $dir) . '/google_callback.php';
}

function is_google_oauth_configured(): bool
{
    return trim(GOOGLE_CLIENT_ID) !== '' && trim(GOOGLE_CLIENT_SECRET) !== '';
}

function google_build_auth_url(string $state): string
{
    $params = [
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => get_google_redirect_uri(),
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
        'access_type'   => 'online',
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

function google_http_json(string $url, string $method = 'GET', array $postData = [], array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }

    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $body = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException('Koneksi ke server Google gagal: ' . $err);
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        throw new RuntimeException('Respons Google tidak valid (HTTP ' . $status . ').');
    }

    if ($status >= 400) {
        $msg = $json['error_description'] ?? ($json['error']['message'] ?? ($json['error'] ?? 'HTTP ' . $status));
        throw new RuntimeException('Google OAuth error: ' . $msg);
    }

    return $json;
}
