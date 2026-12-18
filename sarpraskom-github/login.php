<?php
require 'config/koneksi.php';
require 'config/auth.php';
require 'config/google_oauth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$activeTab = 'user';
$error = '';
$info = '';
$oauthConfigured = is_google_oauth_configured();
$redirectUri = get_google_redirect_uri();

if (isset($_GET['cancel_google'])) {
    unset($_SESSION['pending_google_upi']);
    header('Location: login.php');
    exit;
}

if (isset($_GET['logged_out'])) {
    $info = 'Anda telah keluar dari sistem SarPraskom.';
}

if (isset($_GET['oauth_error'])) {
    $errCode = $_GET['oauth_error'];
    if ($errCode === 'not_configured') {
        if ($oauthConfigured) {
            header('Location: login.php');
            exit;
        }
        $error = 'Google OAuth belum dikonfigurasi. Salin config/secrets.php.example menjadi config/secrets.php lalu isi google_client_id dan google_client_secret.';
    } elseif ($errCode === 'cancelled') {
        $info = 'Login Google dibatalkan. Silakan coba lagi dengan akun Google UPI Anda.';
    } elseif ($errCode === 'non_upi') {
        $attempted = $_GET['attempted'] ?? '';
        $error = 'Akun Google' . ($attempted ? " ($attempted)" : '') . ' bukan email kampus UPI. Wajib memakai @student.upi.edu atau @upi.edu.';
    } elseif ($errCode === 'unverified_email') {
        $error = 'Email Google Anda belum terverifikasi.';
    } elseif ($errCode === 'invalid_state' || $errCode === 'missing_code') {
        $error = 'Sesi login Google tidak valid atau kedaluwarsa. Silakan ulangi.';
    } elseif ($errCode === 'exchange_failed') {
        $flashMsg = $_SESSION['oauth_flash_error'] ?? 'Terjadi kesalahan saat menghubungi Google OAuth.';
        unset($_SESSION['oauth_flash_error']);
        $error = $flashMsg;
    }
}

$pendingGoogle = $_SESSION['pending_google_upi'] ?? null;
$needsProfileCompletion = is_array($pendingGoogle) && !empty($pendingGoogle['email']);
$pendingEmail = strtolower(trim($pendingGoogle['email'] ?? ''));
$isStudentEmail = str_ends_with($pendingEmail, '@student.upi.edu');

if ($needsProfileCompletion && isset($_GET['complete_profile'])) {
    $info = 'Email UPI Anda (' . $pendingEmail . ') sudah terverifikasi oleh Google. Lengkapi data berikut sekali saja untuk aktivasi peminjam.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginMode = $_POST['login_mode'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $activeTab = $loginMode === 'admin' ? 'admin' : 'user';
        $error = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($loginMode === 'register_google_upi') {
        $activeTab = 'user';
        if (!$needsProfileCompletion) {
            $error = 'Sesi verifikasi Google sudah berakhir. Silakan klik Masuk dengan Google lagi.';
        } else {
            $email = $pendingEmail;
            $peran = $_POST['peran_baru'] ?? 'mahasiswa';
            $nomorInduk = trim($_POST['nomor_induk'] ?? '');
            $nama = trim($_POST['nama_lengkap'] ?? '');
            $noHp = trim($_POST['no_hp'] ?? '');
            $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
            $maxYear = (int)date('Y') + 1;

            if (!is_valid_upi_email($email)) {
                unset($_SESSION['pending_google_upi']);
                $needsProfileCompletion = false;
                $error = 'Email harus berakhiran @student.upi.edu atau @upi.edu.';
            } elseif (!in_array($peran, ['mahasiswa', 'dosen'], true)) {
                $error = 'Status civitas tidak valid.';
            } elseif ($nomorInduk === '' || $nama === '' || $noHp === '') {
                $error = 'Semua kolom profil wajib diisi.';
            } elseif (!preg_match('/^[0-9]{5,20}$/', $nomorInduk)) {
                $error = 'NIM/NIDN harus berupa 5-20 digit angka.';
            } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
                $error = 'Format nomor HP tidak valid.';
            } elseif ($peran === 'mahasiswa' && ($angkatan < 2000 || $angkatan > $maxYear)) {
                $error = 'Tahun angkatan tidak valid.';
            } else {
                try {
                    if ($peran === 'dosen') {
                        $stmt = $pdo->prepare("INSERT INTO dosen (nidn, nama_dosen, email, no_hp) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$nomorInduk, $nama, $email, $noHp]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO mahasiswa (nim, nama, angkatan, email, no_hp) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$nomorInduk, $nama, $angkatan, $email, $noHp]);
                    }

                    $user = find_campus_user($pdo, $email);
                    if ($user) {
                        unset($_SESSION['pending_google_upi']);
                        login_session_set($user);
                        header('Location: index.php');
                        exit;
                    }
                } catch (PDOException $e) {
                    error_log('Profile completion error: ' . $e->getMessage());
                    $error = 'NIM/NIDN tersebut sudah terdaftar di sistem dengan email berbeda. Periksa kembali NIM/NIDN Anda.';
                }
            }
        }
    } elseif ($loginMode === 'admin') {
        $activeTab = 'admin';
        $waitSeconds = login_rate_limited();
        if ($waitSeconds > 0) {
            $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . ceil($waitSeconds / 60) . ' menit.';
        } else {
            $identifier = trim($_POST['admin_identifier'] ?? '');
            $password = $_POST['admin_password'] ?? '';

            if ($identifier === '' || $password === '') {
                $error = 'Masukkan username/email admin dan password.';
            } else {
                $stmt = $pdo->prepare("SELECT id_admin, nama_admin, username, email FROM admin_prodi WHERE username = ? OR LOWER(email) = LOWER(?) LIMIT 1");
                $stmt->execute([$identifier, $identifier]);
                $admin = $stmt->fetch();

                if ($admin && verify_admin_password($admin['username'], $password)) {
                    clear_login_failures();
                    login_session_set([
                        'role'       => 'admin',
                        'user_type'  => 'admin',
                        'id_admin'   => $admin['id_admin'],
                        'username'   => $admin['username'],
                        'nama'       => $admin['nama_admin'],
                        'email'      => $admin['email'],
                        'label_role' => 'Admin Prodi',
                    ]);
                    header('Location: index.php');
                    exit;
                } else {
                    record_login_failure();
                    $error = 'Username/email admin atau password salah.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SarPraskom UPI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body.login-page {
            background:
                linear-gradient(rgba(15, 23, 42, 0.55), rgba(15, 23, 42, 0.65)),
                url('assets/img/fpmipa-jica.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }
        .login-card {
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
        }
    </style>
</head>
<body class="login-page">
<div class="bg-orb bg-orb-1" aria-hidden="true"></div>
<div class="bg-orb bg-orb-2" aria-hidden="true"></div>

<div class="login-shell">
    <div class="login-showcase">
        <div class="login-brand-bar">
            <div class="brand-logos">
                <img src="assets/img/logo-upi.jpg" alt="Logo UPI" class="brand-logo-img">
                <span class="logo-divider" aria-hidden="true"></span>
                <img src="assets/img/logo-kemakom.jpg" alt="Logo KEMAKOM UPI" class="brand-logo-img">
            </div>
            <div>
                <div class="login-brand-name">SarPraskom UPI</div>
            </div>
        </div>

        <div class="login-showcase-body">
            <span class="page-eyebrow">Portal Terpadu Sarpras</span>
            <h1>Pinjam Alat &amp; Laporkan Kerusakan Lebih Mudah</h1>
            <p>Sistem pengelolaan sarana prasarana program studi Ilmu Komputer &amp; Pendidikan Ilmu Komputer</p>

            <div class="login-features">
                <div class="login-feature-item">
                    <span class="lf-dot"></span>
                    <div>
                        <strong>User: Sign in with Google (Akun UPI)</strong>
                        <span>Mahasiswa &amp; dosen masuk langsung memakai akun Google resmi <code>@student.upi.edu</code> atau <code>@upi.edu</code></span>
                    </div>
                </div>
                <div class="login-feature-item">
                    <span class="lf-dot"></span>
                    <div>
                        <strong>Admin Prodi</strong>
                        <span>Pengelola prodi login menggunakan akun admin untuk verifikasi peminjaman, pengembalian, dan kelola inventaris.</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="login-showcase-foot">
            Universitas Pendidikan Indonesia
        </div>
    </div>

    <div class="login-card">
        <div class="login-card-header">
            <h2>Masuk ke Sistem</h2>
            <p>Pilih jenis akun sesuai peran Anda sebelum melanjutkan.</p>
        </div>

        <div class="segmented login-tabs" role="tablist">
            <button type="button" class="segmented-btn <?= $activeTab === 'user' ? 'active' : '' ?>" data-login-tab="user" role="tab">
                User (Google UPI)
            </button>
            <button type="button" class="segmented-btn <?= $activeTab === 'admin' ? 'active' : '' ?>" data-login-tab="admin" role="tab">
                Admin Prodi
            </button>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom:16px;">
            <div class="alert-body">
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($info): ?>
        <div class="alert alert-info" style="margin-bottom:16px;">
            <div class="alert-body">
                <span><?= htmlspecialchars($info) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- TAB USER (GOOGLE OAUTH UPI) -->
        <div id="tabPanelUser" class="<?= $activeTab === 'user' ? '' : 'hidden' ?>">
            <?php if (!$needsProfileCompletion): ?>
                <a href="google_login.php" class="btn-google">
                    <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                    <span>Masuk dengan Google (Akun UPI)</span>
                </a>
                <p class="oauth-note">
                    Hanya akun Google dengan email <strong>@student.upi.edu</strong> atau <strong>@upi.edu</strong> yang diizinkan masuk.
                </p>

                <?php if (!$oauthConfigured): ?>
                <div class="setup-guide">
                    <strong>Pengaturan Google OAuth Diperlukan (Sekali Saja):</strong>
                    <ol>
                        <li>Buka <b>Google Cloud Console &rarr; APIs &amp; Services &rarr; Credentials</b>, buat <b>OAuth 2.0 Client ID</b> (Web application).</li>
                        <li>Tambahkan Authorized Redirect URI:<br><code><?= htmlspecialchars($redirectUri) ?></code></li>
                        <li>Salin <code>config/secrets.php.example</code> menjadi <code>config/secrets.php</code> lalu isi <code>google_client_id</code> dan <code>google_client_secret</code>.</li>
                    </ol>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <form method="POST" action="login.php" class="login-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="login_mode" value="register_google_upi">
                    <div class="form-group">
                        <label>Email UPI Terverifikasi Google</label>
                        <input type="email" value="<?= htmlspecialchars($pendingEmail) ?>" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-grid" style="gap:12px;">
                        <div class="form-group">
                            <label>Status Civitas</label>
                            <select name="peran_baru" id="peranBaruSelect">
                                <option value="mahasiswa" <?= $isStudentEmail ? 'selected' : '' ?>>Mahasiswa</option>
                                <option value="dosen" <?= !$isStudentEmail ? 'selected' : '' ?>>Dosen</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label id="labelNomorInduk">NIM</label>
                            <input type="text" name="nomor_induk" placeholder="Contoh: 2507583" value="<?= htmlspecialchars($_POST['nomor_induk'] ?? '') ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? ($pendingGoogle['nama'] ?? '')) ?>" required>
                        </div>
                        <div class="form-group" id="groupAngkatanBaru">
                            <label>Angkatan</label>
                            <input type="number" name="angkatan" value="<?= htmlspecialchars($_POST['angkatan'] ?? '2025') ?>" min="2018" max="2030">
                        </div>
                        <div class="form-group">
                            <label>No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" placeholder="0812xxxxxxxx" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div style="display:flex; gap:10px; margin-top:8px;">
                        <a href="login.php?cancel_google=1" class="btn btn-secondary" style="flex:1;">Batal</a>
                        <button type="submit" class="btn" style="flex:2;">Simpan &amp; Masuk</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- TAB ADMIN -->
        <div id="tabPanelAdmin" class="<?= $activeTab === 'admin' ? '' : 'hidden' ?>">
            <form method="POST" action="login.php" class="login-form">
                <?= csrf_field() ?>
                <input type="hidden" name="login_mode" value="admin">
                <div class="form-group">
                    <label for="adminIdentifierInput">Username / Email Admin</label>
                    <input type="text" id="adminIdentifierInput" name="admin_identifier"
                           placeholder="contoh: admin_pilkom1"
                           value="<?= htmlspecialchars($_POST['admin_identifier'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="adminPasswordInput">Password Admin</label>
                    <input type="password" id="adminPasswordInput" name="admin_password"
                           placeholder="Masukkan password admin" required>
                </div>
                <button type="submit" class="btn" style="width:100%; margin-top:6px;">
                    Masuk sebagai Admin
                </button>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const tabBtns = document.querySelectorAll('[data-login-tab]');
    const panelUser = document.getElementById('tabPanelUser');
    const panelAdmin = document.getElementById('tabPanelAdmin');

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tab = btn.getAttribute('data-login-tab');
            tabBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            panelUser.classList.toggle('hidden', tab !== 'user');
            panelAdmin.classList.toggle('hidden', tab !== 'admin');
        });
    });

    const peranSel = document.getElementById('peranBaruSelect');
    const labelInduk = document.getElementById('labelNomorInduk');
    const grpAngkatan = document.getElementById('groupAngkatanBaru');
    if (peranSel) {
        function syncPeran() {
            const isDsn = peranSel.value === 'dosen';
            labelInduk.textContent = isDsn ? 'NIDN' : 'NIM';
            grpAngkatan.classList.toggle('hidden', isDsn);
        }
        peranSel.addEventListener('change', syncPeran);
        syncPeran();
    }
})();
</script>
</body>
</html>