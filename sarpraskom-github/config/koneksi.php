<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/env.php';

$host    = app_config('db_host', 'DB_HOST', 'localhost');
$db      = app_config('db_name', 'DB_NAME', 'db_sarpraskom');
$user    = app_config('db_user', 'DB_USER', 'user_sarpraskom');
$pass    = app_config('db_pass', 'DB_PASS', '');
$charset = app_config('db_charset', 'DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('SarPraskom DB Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('Koneksi Basis Data SarPraskom gagal. Periksa konfigurasi di config/secrets.php.');
}

/**
 * Mengecek apakah Stored Procedure tersedia di database aktif.
 * Berguna agar aplikasi tetap berjalan di hosting gratis (mis. InfinityFree)
 * yang membatasi hak akses CREATE PROCEDURE.
 */
function db_has_routine(PDO $pdo, string $routineName): bool
{
    static $cache = [];
    if (array_key_exists($routineName, $cache)) {
        return $cache[$routineName];
    }
    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_NAME = ?"
        );
        $stmt->execute([$routineName]);
        $cache[$routineName] = ((int)$stmt->fetchColumn()) > 0;
    } catch (Throwable $e) {
        $cache[$routineName] = false;
    }
    return $cache[$routineName];
}

/**
 * Mengecek apakah Trigger tersedia di database aktif.
 */
function db_has_trigger(PDO $pdo, string $triggerName): bool
{
    static $cache = [];
    if (array_key_exists($triggerName, $cache)) {
        return $cache[$triggerName];
    }
    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?"
        );
        $stmt->execute([$triggerName]);
        $cache[$triggerName] = ((int)$stmt->fetchColumn()) > 0;
    } catch (Throwable $e) {
        $cache[$triggerName] = false;
    }
    return $cache[$triggerName];
}

/**
 * Mencatat riwayat perubahan status barang dari PHP apabila trigger
 * trg_catat_riwayat_status tidak tersedia (mis. di hosting InfinityFree).
 */
function db_catat_riwayat_jika_tanpa_trigger(
    PDO $pdo,
    string $kodeBarang,
    string $statusLama,
    string $statusBaru,
    string $keterangan = 'Perubahan status otomatis oleh sistem'
): void {
    if ($statusLama === $statusBaru || db_has_trigger($pdo, 'trg_catat_riwayat_status')) {
        return;
    }
    $stmt = $pdo->prepare(
        "INSERT INTO riwayat_status_barang (kode_barang, status_lama, status_baru, keterangan) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$kodeBarang, $statusLama, $statusBaru, $keterangan]);
}
