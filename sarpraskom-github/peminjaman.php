<?php
require 'config/koneksi.php';
require 'config/auth.php';
require_login();

$user = current_user();
$isAdmin = is_admin();
$pesan = '';
$error = '';

$petugas = $pdo->query("SELECT id_petugas, nama_petugas, jabatan, shift FROM petugas_sarpras ORDER BY nama_petugas ASC")->fetchAll();
$validPetugasIds = array_map('intval', array_column($petugas, 'id_petugas'));
$defaultPetugasId = $validPetugasIds[0] ?? 1;

function is_valid_date_ymd(string $dateStr): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    return $dt !== false && $dt->format('Y-m-d') === $dateStr;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.";
    } elseif (isset($_POST['ajukan_pinjam'])) {
        // 1. Pengajuan Peminjaman Baru (Khusus User Peminjam: Mahasiswa/Dosen)
        if ($isAdmin) {
            $error = "Fitur pengajuan peminjaman hanya diperuntukkan bagi user peminjam (Mahasiswa/Dosen).";
        } else {
            try {
                if (!is_valid_upi_email($user['email'] ?? '')) {
                    throw new RuntimeException('Akun peminjam harus menggunakan email kampus UPI yang valid.');
                }
                $nim  = $user['user_type'] === 'mahasiswa' ? $user['nim'] : null;
                $nidn = $user['user_type'] === 'dosen' ? $user['nidn'] : null;
                $idPetugas = isset($_POST['id_petugas']) ? (int)$_POST['id_petugas'] : $defaultPetugasId;
                if (!in_array($idPetugas, $validPetugasIds, true)) {
                    throw new RuntimeException('Petugas sarpras yang dipilih tidak valid.');
                }
                $kodeBarang = trim($_POST['kode_barang'] ?? '');
                $tglPinjam  = trim($_POST['tanggal_pinjam'] ?? '');
                $tglKembali = trim($_POST['tanggal_rencana_kembali'] ?? '');
                if ($kodeBarang === '' || !is_valid_date_ymd($tglPinjam) || !is_valid_date_ymd($tglKembali)) {
                    throw new RuntimeException('Data barang dan tanggal peminjaman harus valid.');
                }
                if ($tglKembali < $tglPinjam) {
                    throw new RuntimeException('Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.');
                }

                $stmtBarangCheck = $pdo->prepare("SELECT status_ketersediaan FROM sarana_prasarana WHERE kode_barang = ?");
                $stmtBarangCheck->execute([$kodeBarang]);
                $statusBrg = $stmtBarangCheck->fetchColumn();
                if ($statusBrg === false) {
                    throw new RuntimeException('Barang yang dipilih tidak ditemukan.');
                }
                if ($statusBrg !== 'Tersedia') {
                    throw new RuntimeException('Barang yang dipilih sedang tidak tersedia untuk dipinjam.');
                }

                $keg = !empty($_POST['id_kegiatan']) ? (int)$_POST['id_kegiatan'] : null;

                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO peminjaman (id_kegiatan, nim, nidn, id_petugas, tanggal_pinjam, tanggal_rencana_kembali, status_peminjaman) 
                                       VALUES (?, ?, ?, ?, ?, ?, 'Menunggu')");
                $stmt->execute([$keg, $nim, $nidn, $idPetugas, $tglPinjam, $tglKembali]);
                $id_pinjam = $pdo->lastInsertId();

                $stmt_det = $pdo->prepare("INSERT INTO detail_peminjaman_barang (id_peminjaman, kode_barang, kondisi_awal) VALUES (?, ?, 'Baik')");
                $stmt_det->execute([$id_pinjam, $kodeBarang]);

                $pdo->commit();
                $pesan = "Pengajuan peminjaman #$id_pinjam berhasil dicatat dengan status Menunggu Persetujuan Admin.";
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $e->getMessage();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Peminjaman insert error: ' . $e->getMessage());
                $error = "Gagal mencatat pengajuan peminjaman.";
            }
        }
    } elseif (isset($_POST['setujui_pinjam'])) {
        // 2. Verifikasi Persetujuan Petugas/Admin (Khusus Admin)
        $setujuiId = (int)($_POST['id_peminjaman'] ?? 0);
        $setujuiPetugasId = (int)($_POST['id_petugas'] ?? 0);

        if (!$isAdmin) {
            $error = "Akses ditolak: hanya Admin Prodi yang dapat menyetujui peminjaman.";
        } elseif (!in_array($setujuiPetugasId, $validPetugasIds, true)) {
            $error = "Petugas sarpras yang dipilih tidak valid.";
        } else {
            try {
                $id = $setujuiId;
                $stmtCheck = $pdo->prepare("
                    SELECT p.status_peminjaman, dpb.kode_barang, sp.status_ketersediaan, sp.nama_barang
                    FROM peminjaman p
                    LEFT JOIN detail_peminjaman_barang dpb ON p.id_peminjaman = dpb.id_peminjaman
                    LEFT JOIN sarana_prasarana sp ON dpb.kode_barang = sp.kode_barang
                    WHERE p.id_peminjaman = ?
                ");
                $stmtCheck->execute([$id]);
                $target = $stmtCheck->fetch();

                if (!$target) {
                    $error = "Data peminjaman #$id tidak ditemukan.";
                } elseif ($target['status_peminjaman'] !== 'Menunggu') {
                    $error = "Peminjaman #$id sudah berstatus " . $target['status_peminjaman'] . " dan tidak dapat disetujui lagi.";
                } elseif (!empty($target['status_ketersediaan']) && $target['status_ketersediaan'] !== 'Tersedia') {
                    $error = "Barang (" . $target['nama_barang'] . ") saat ini berstatus " . $target['status_ketersediaan'] . ". Silakan tolak pengajuan #$id atau tunggu barang dikembalikan.";
                } else {
                    $pdo->beginTransaction();
                    $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Disetujui', id_petugas = ? WHERE id_peminjaman = ? AND status_peminjaman = 'Menunggu'")
                        ->execute([$setujuiPetugasId, $id]);
                    $pdo->prepare("UPDATE sarana_prasarana sp 
                                   JOIN detail_peminjaman_barang dpb ON sp.kode_barang = dpb.kode_barang 
                                   SET sp.status_ketersediaan = 'Dipinjam' 
                                   WHERE dpb.id_peminjaman = ?")->execute([$id]);
                    if (!empty($target['kode_barang'])) {
                        db_catat_riwayat_jika_tanpa_trigger($pdo, $target['kode_barang'], $target['status_ketersediaan'], 'Dipinjam');
                    }
                    $pdo->commit();
                    $pesan = "Peminjaman #$id disetujui. Status barang otomatis berubah menjadi Dipinjam.";
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Peminjaman approve error: ' . $e->getMessage());
                $error = "Gagal menyetujui peminjaman.";
            }
        }
    } elseif (isset($_POST['tolak_pinjam'])) {
        // 2b. Penolakan Pengajuan Peminjaman (Khusus Admin)
        if (!$isAdmin) {
            $error = "Akses ditolak: hanya Admin Prodi yang dapat menolak peminjaman.";
        } else {
            try {
                $id = (int)($_POST['id_peminjaman'] ?? 0);
                $stmtCheck = $pdo->prepare("SELECT status_peminjaman FROM peminjaman WHERE id_peminjaman = ?");
                $stmtCheck->execute([$id]);
                $target = $stmtCheck->fetch();

                if (!$target) {
                    $error = "Data peminjaman #$id tidak ditemukan.";
                } elseif ($target['status_peminjaman'] !== 'Menunggu') {
                    $error = "Peminjaman #$id sudah berstatus " . $target['status_peminjaman'] . " dan tidak dapat ditolak.";
                } else {
                    $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Ditolak' WHERE id_peminjaman = ? AND status_peminjaman = 'Menunggu'")->execute([$id]);
                    $pesan = "Pengajuan peminjaman #$id telah ditolak.";
                }
            } catch (PDOException $e) {
                error_log('Peminjaman reject error: ' . $e->getMessage());
                $error = "Gagal menolak peminjaman.";
            }
        }
    } elseif (isset($_POST['proses_kembali'])) {
        // 3. Proses Pengembalian (Khusus Admin - Stored Procedure sp_proses_pengembalian + Fallback PHP)
        if (!$isAdmin) {
            $error = "Akses ditolak: pencatatan pengembalian alat hanya dilakukan oleh Admin/Petugas.";
        } else {
            try {
                $idPinjam         = (int)($_POST['id_peminjaman'] ?? 0);
                $idPetugasKembali = (int)($_POST['id_petugas'] ?? 0);
                $tglKembali       = trim($_POST['tanggal_kembali'] ?? '');
                $kondisiKembali   = trim($_POST['kondisi_kembali'] ?? '');
                $catatanKembali   = trim($_POST['catatan'] ?? '');

                if (!in_array($idPetugasKembali, $validPetugasIds, true)) {
                    throw new RuntimeException('Petugas penerima yang dipilih tidak valid.');
                }
                if (!in_array($kondisiKembali, ['Baik', 'Rusak Ringan', 'Rusak Berat'], true)) {
                    throw new RuntimeException('Kondisi pengembalian tidak valid.');
                }
                if (!is_valid_date_ymd($tglKembali) || $catatanKembali === '') {
                    throw new RuntimeException('Tanggal kembali dan catatan kelengkapan wajib valid.');
                }

                $stmtStatusCheck = $pdo->prepare("SELECT status_peminjaman FROM peminjaman WHERE id_peminjaman = ?");
                $stmtStatusCheck->execute([$idPinjam]);
                $statusPinjam = $stmtStatusCheck->fetchColumn();
                if ($statusPinjam !== 'Disetujui') {
                    throw new RuntimeException("Transaksi #$idPinjam tidak berstatus Disetujui sehingga tidak dapat diproses pengembaliannya.");
                }

                if (db_has_routine($pdo, 'sp_proses_pengembalian')) {
                    $stmt = $pdo->prepare("CALL sp_proses_pengembalian(?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $idPinjam,
                        $idPetugasKembali,
                        $tglKembali,
                        $kondisiKembali,
                        $catatanKembali
                    ]);
                    $stmt->closeCursor();
                } else {
                    // Fallback jika Stored Procedure tidak tersedia (mis. di InfinityFree)
                    $statusBaru = $kondisiKembali === 'Baik' ? 'Tersedia' : 'Rusak';
                    $stmtBarang = $pdo->prepare("
                        SELECT sp.kode_barang, sp.status_ketersediaan
                        FROM detail_peminjaman_barang dpb
                        JOIN sarana_prasarana sp ON dpb.kode_barang = sp.kode_barang
                        WHERE dpb.id_peminjaman = ?
                    ");
                    $stmtBarang->execute([$idPinjam]);
                    $barangPinjam = $stmtBarang->fetchAll();

                    $pdo->beginTransaction();
                    $pdo->prepare("INSERT INTO pengembalian (id_peminjaman, id_petugas, tanggal_kembali, kondisi_kembali, catatan) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$idPinjam, $idPetugasKembali, $tglKembali, $kondisiKembali, $catatanKembali]);
                    $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Selesai' WHERE id_peminjaman = ?")
                        ->execute([$idPinjam]);
                    $pdo->prepare("UPDATE sarana_prasarana sp
                                   JOIN detail_peminjaman_barang dpb ON sp.kode_barang = dpb.kode_barang
                                   SET sp.status_ketersediaan = ?
                                   WHERE dpb.id_peminjaman = ?")
                        ->execute([$statusBaru, $idPinjam]);
                    foreach ($barangPinjam as $bp) {
                        db_catat_riwayat_jika_tanpa_trigger($pdo, $bp['kode_barang'], $bp['status_ketersediaan'], $statusBaru);
                    }
                    $pdo->commit();
                }
                $pesan = "Pengembalian transaksi #" . $idPinjam . " berhasil dicatat dan status barang diperbarui.";
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $e->getMessage();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Pengembalian error: ' . $e->getMessage());
                $error = "Gagal memproses pengembalian.";
            }
        }
    }
}

$sqlPinjam = "
    SELECT p.*, COALESCE(m.nama, d.nama_dosen) AS nama_peminjam,
           IF(p.nim IS NOT NULL, 'Mahasiswa', 'Dosen') AS peran_peminjam,
           COALESCE(m.email, d.email) AS email_peminjam,
           sp.nama_barang, sp.kode_barang, pt.nama_petugas
    FROM peminjaman p
    LEFT JOIN mahasiswa m ON p.nim = m.nim
    LEFT JOIN dosen d ON p.nidn = d.nidn
    JOIN petugas_sarpras pt ON p.id_petugas = pt.id_petugas
    LEFT JOIN detail_peminjaman_barang dpb ON p.id_peminjaman = dpb.id_peminjaman
    LEFT JOIN sarana_prasarana sp ON dpb.kode_barang = sp.kode_barang
";

if ($isAdmin) {
    $daftar_pinjam = $pdo->query($sqlPinjam . " ORDER BY p.id_peminjaman DESC")->fetchAll();
} else {
    $col = $user['user_type'] === 'dosen' ? 'p.nidn' : 'p.nim';
    $val = $user['user_type'] === 'dosen' ? $user['nidn'] : $user['nim'];
    $stmtList = $pdo->prepare($sqlPinjam . " WHERE $col = ? ORDER BY p.id_peminjaman DESC");
    $stmtList->execute([$val]);
    $daftar_pinjam = $stmtList->fetchAll();
}

$kegiatan    = !$isAdmin ? $pdo->query("SELECT id_kegiatan, nama_kegiatan FROM kegiatan ORDER BY tanggal_mulai DESC")->fetchAll() : [];
$barang_siap = !$isAdmin ? $pdo->query("SELECT kode_barang, nama_barang FROM sarana_prasarana WHERE status_ketersediaan = 'Tersedia' ORDER BY kode_barang ASC")->fetchAll() : [];

$pinjaman_aktif = array_values(array_filter($daftar_pinjam, function ($dp) {
    return $dp['status_peminjaman'] === 'Disetujui';
}));

$preselectedKode = $_GET['kode'] ?? '';
$autoOpenPinjam  = (!$isAdmin && isset($_GET['action']) && $_GET['action'] === 'pinjam');

include 'includes/header.php';
?>

<section class="page-hero">
    <div class="page-hero-text">
        <span class="page-eyebrow">Sirkulasi Alat</span>
        <h1 class="page-title"><?= $isAdmin ? 'Kelola Peminjaman &amp; Pengembalian' : 'Peminjaman Saya' ?></h1>
        <p class="page-desc">
            <?= $isAdmin
                ? 'Verifikasi pengajuan peminjaman yang masuk dari mahasiswa/dosen dan catat pengembalian alat.'
                : 'Ajukan peminjaman alat menggunakan akun email UPI Anda (' . htmlspecialchars($user['email']) . ') dan pantau status persetujuannya.' ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if (!$isAdmin): ?>
        <button type="button" class="btn btn-hero-light" data-open-modal="modalPinjam">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Ajukan Peminjaman
        </button>
        <?php else: ?>
        <button type="button" class="btn btn-hero-light" id="btnOpenKembali" data-open-modal="modalKembali">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
            Catat Pengembalian (<?= count($pinjaman_aktif) ?>)
        </button>
        <?php endif; ?>
    </div>
</section>

<div class="flow-steps">
    <div class="flow-step">
        <div class="flow-num">1</div>
        <div>
            <strong><?= $isAdmin ? 'Pengajuan Masuk' : 'Ajukan Peminjaman' ?></strong>
            <span><?= $isAdmin ? 'Mahasiswa/dosen mengajukan peminjaman alat melalui akun UPI mereka.' : 'Klik Ajukan Peminjaman, pilih alat yang tersedia dan jadwal pakai.' ?></span>
        </div>
    </div>
    <div class="flow-step">
        <div class="flow-num">2</div>
        <div>
            <strong>Verifikasi Admin</strong>
            <span><?= $isAdmin ? 'Klik Setujui &amp; Serahkan agar alat berstatus Dipinjam, atau klik Tolak jika pengajuan tidak dapat dipenuhi.' : 'Admin Prodi memverifikasi pengajuan sebelum alat diserahkan kepada Anda.' ?></span>
        </div>
    </div>
    <div class="flow-step">
        <div class="flow-num">3</div>
        <div>
            <strong>Pengembalian Alat</strong>
            <span><?= $isAdmin ? 'Klik Kembalikan pada transaksi aktif untuk memulihkan status alat.' : 'Kembalikan alat ke petugas sarpras agar status transaksi menjadi Selesai.' ?></span>
        </div>
    </div>
</div>

<?php if ($pesan): ?>
<div class="alert alert-success">
    <div class="alert-body">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span><?= htmlspecialchars($pesan) ?></span>
    </div>
    <button type="button" class="alert-close" data-dismiss-alert aria-label="Tutup">&times;</button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-error">
    <div class="alert-body">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
    <button type="button" class="alert-close" data-dismiss-alert aria-label="Tutup">&times;</button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $isAdmin ? 'Daftar Pengajuan &amp; Riwayat Peminjaman' : 'Riwayat Peminjaman Saya' ?> (<span id="pinjamCount"><?= count($daftar_pinjam) ?></span>)</h2>
            <p class="card-subtitle"><?= $isAdmin ? 'Setujui atau tolak pengajuan masuk, pantau barang yang sedang dipinjam, dan proses pengembalian.' : 'Daftar pengajuan peminjaman yang terdaftar atas akun email UPI Anda.' ?></p>
        </div>
    </div>

    <div class="toolbar">
        <div class="search-box">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchPinjam" placeholder="Cari nama barang, peminjam, atau ID transaksi...">
        </div>
        <div class="filter-group">
            <button type="button" class="filter-pill active" data-pinjam-status="all">Semua</button>
            <button type="button" class="filter-pill" data-pinjam-status="Menunggu">Menunggu</button>
            <button type="button" class="filter-pill" data-pinjam-status="Disetujui">Sedang Dipinjam</button>
            <button type="button" class="filter-pill" data-pinjam-status="Selesai">Selesai</button>
            <button type="button" class="filter-pill" data-pinjam-status="Ditolak">Ditolak</button>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Barang Dipinjam</th>
                    <th>Jadwal Pinjam</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th><?= $isAdmin ? 'Aksi Admin' : 'Keterangan' ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftar_pinjam as $row):
                    $st = $row['status_peminjaman'];
                    $cls = $st === 'Selesai' ? 'bg-green' : ($st === 'Disetujui' ? 'bg-blue' : ($st === 'Ditolak' ? 'bg-red' : 'bg-yellow'));
                    $searchBlob = strtolower('#' . $row['id_peminjaman'] . ' ' . $row['nama_peminjam'] . ' ' . $row['peran_peminjam'] . ' ' . ($row['email_peminjam'] ?? '') . ' ' . $row['kode_barang'] . ' ' . $row['nama_barang'] . ' ' . $row['nama_petugas']);
                    $parts = preg_split('/\s+/', trim($row['nama_peminjam'] ?? 'U'));
                    $inisial = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                ?>
                <tr class="pinjam-row" data-status="<?= htmlspecialchars($st) ?>" data-search="<?= htmlspecialchars($searchBlob) ?>">
                    <td><span class="code-chip">#<?= (int)$row['id_peminjaman'] ?></span></td>
                    <td>
                        <div class="person-cell">
                            <span class="avatar-circle"><?= htmlspecialchars($inisial) ?></span>
                            <div>
                                <strong><?= htmlspecialchars($row['nama_peminjam']) ?></strong>
                                <span class="cell-sub"><?= htmlspecialchars($row['peran_peminjam']) ?> &bull; <?= htmlspecialchars($row['email_peminjam'] ?? '-') ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($row['nama_barang'] ?? '-') ?></strong>
                        <span class="cell-sub"><?= htmlspecialchars($row['kode_barang'] ?? '-') ?></span>
                    </td>
                    <td>
                        <?= htmlspecialchars($row['tanggal_pinjam']) ?>
                        <span class="cell-sub">Rencana kembali: <?= htmlspecialchars($row['tanggal_rencana_kembali']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['nama_petugas']) ?></td>
                    <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($st) ?></span></td>
                    <td>
                        <?php if ($isAdmin): ?>
                            <?php if ($st === 'Menunggu'): ?>
                                <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                    <button type="button"
                                            class="btn btn-sm btn-success btn-setujui-row"
                                            data-id-pinjam="<?= (int)$row['id_peminjaman'] ?>"
                                            data-id-petugas="<?= (int)$row['id_petugas'] ?>"
                                            data-ringkasan="<?= htmlspecialchars('#' . (int)$row['id_peminjaman'] . ' — ' . $row['nama_peminjam'] . ' (' . ($row['nama_barang'] ?? '-') . ')') ?>">
                                        Setujui &amp; Serahkan
                                    </button>
                                    <form method="POST" action="peminjaman.php" style="display:inline;"
                                          onsubmit="return confirm('Tolak pengajuan peminjaman #<?= (int)$row['id_peminjaman'] ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                                        <button type="submit" name="tolak_pinjam" class="btn btn-sm btn-danger-soft">Tolak</button>
                                    </form>
                                </div>
                            <?php elseif ($st === 'Disetujui'): ?>
                                <button type="button"
                                        class="btn btn-sm btn-outline btn-kembalikan-row"
                                        data-id-pinjam="<?= (int)$row['id_peminjaman'] ?>">
                                    Kembalikan
                                </button>
                            <?php elseif ($st === 'Ditolak'): ?>
                                <span style="color:var(--red-text); font-size:0.82rem; font-weight:600;">Ditolak</span>
                            <?php else: ?>
                                <span style="color:var(--text-muted); font-size:0.82rem;">Tuntas</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($st === 'Menunggu'): ?>
                                <span style="color:var(--amber-text); font-size:0.8rem; font-weight:600;">Menunggu persetujuan admin</span>
                            <?php elseif ($st === 'Disetujui'): ?>
                                <span style="color:var(--blue-700); font-size:0.8rem; font-weight:600;">Kembalikan ke petugas sarpras</span>
                            <?php elseif ($st === 'Ditolak'): ?>
                                <span style="color:var(--red-text); font-size:0.8rem; font-weight:600;">Pengajuan ditolak admin</span>
                            <?php else: ?>
                                <span style="color:var(--text-muted); font-size:0.8rem;">Sudah dikembalikan</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div id="emptyPinjam" class="empty-state <?= empty($daftar_pinjam) ? '' : 'hidden' ?>">
            <strong>Belum ada transaksi peminjaman</strong>
            <span><?= $isAdmin ? 'Belum ada pengajuan peminjaman dari mahasiswa atau dosen.' : 'Anda belum pernah mengajukan peminjaman. Klik tombol Ajukan Peminjaman di atas.' ?></span>
        </div>
    </div>
</div>

<?php if (!$isAdmin): ?>
<!-- Modal Ajukan Peminjaman (Khusus User Peminjam) -->
<div class="modal-backdrop" id="modalPinjam" role="dialog" aria-modal="true" aria-labelledby="modalPinjamTitle">
    <div class="modal">
        <div class="modal-header">
            <div>
                <h3 id="modalPinjamTitle">Ajukan Peminjaman Sarpras</h3>
                <p>Pilih alat yang tersedia serta rentang tanggal pemakaian.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="peminjaman.php">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (empty($barang_siap)): ?>
                <div class="alert alert-error" style="margin-bottom:16px;">
                    <div class="alert-body">
                        <span>Saat ini tidak ada barang dengan status <strong>Tersedia</strong>.</span>
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Identitas Peminjam (Email Kampus UPI)</label>
                        <div class="identity-box">
                            <div>
                                <strong style="color:var(--blue-950); display:block; font-size:0.92rem;"><?= htmlspecialchars($user['nama']) ?></strong>
                                <span style="font-size:0.8rem; color:var(--text-secondary);"><?= htmlspecialchars($user['email']) ?></span>
                            </div>
                            <span class="badge bg-blue"><?= htmlspecialchars($user['label_role']) ?></span>
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label>Barang Tersedia</label>
                        <select name="kode_barang" required <?= empty($barang_siap) ? 'disabled' : '' ?>>
                            <?php if (empty($barang_siap)): ?>
                                <option value="">Tidak ada barang yang tersedia</option>
                            <?php else: ?>
                                <?php foreach ($barang_siap as $b): ?>
                                    <option value="<?= htmlspecialchars($b['kode_barang']) ?>" <?= $preselectedKode === $b['kode_barang'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['kode_barang'] . ' — ' . $b['nama_barang']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Kegiatan Terkait (Opsional)</label>
                        <select name="id_kegiatan">
                            <option value="">Perkuliahan / Keperluan Umum</option>
                            <?php foreach ($kegiatan as $k): ?>
                                <option value="<?= $k['id_kegiatan'] ?>"><?= htmlspecialchars($k['nama_kegiatan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Petugas Sarpras</label>
                        <select name="id_petugas" required>
                            <?php foreach ($petugas as $pt): ?>
                                <option value="<?= (int)$pt['id_petugas'] ?>">
                                    <?= htmlspecialchars($pt['nama_petugas'] . ' — ' . $pt['jabatan'] . ' (' . $pt['shift'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Pinjam</label>
                        <input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Rencana Kembali</label>
                        <input type="date" name="tanggal_rencana_kembali" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" name="ajukan_pinjam" class="btn" <?= empty($barang_siap) ? 'disabled' : '' ?>>Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<!-- Modal Setujui & Serahkan (Khusus Admin) -->
<div class="modal-backdrop" id="modalSetujui" role="dialog" aria-modal="true" aria-labelledby="modalSetujuiTitle">
    <div class="modal">
        <div class="modal-header">
            <div>
                <h3 id="modalSetujuiTitle">Setujui &amp; Serahkan Alat</h3>
                <p>Pilih petugas sarpras yang menyerahkan barang sebelum menyetujui pengajuan.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="peminjaman.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id_peminjaman" id="inputIdSetujui" value="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Pengajuan Peminjaman</label>
                        <div class="identity-box">
                            <strong id="ringkasanSetujui" style="color:var(--blue-950); font-size:0.92rem;">-</strong>
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label>Petugas Penyerah Alat</label>
                        <select name="id_petugas" id="selectPetugasSetujui" required>
                            <?php foreach ($petugas as $pt): ?>
                                <option value="<?= (int)$pt['id_petugas'] ?>">
                                    <?= htmlspecialchars($pt['nama_petugas'] . ' — ' . $pt['jabatan'] . ' (' . $pt['shift'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-hint">Anda dapat mempertahankan pilihan peminjam atau menugaskan petugas lain.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" name="setujui_pinjam" class="btn btn-success">Setujui &amp; Serahkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Catat Pengembalian (Khusus Admin) -->
<div class="modal-backdrop" id="modalKembali" role="dialog" aria-modal="true" aria-labelledby="modalKembaliTitle">
    <div class="modal">
        <div class="modal-header">
            <div>
                <h3 id="modalKembaliTitle">Catat Pengembalian Alat</h3>
                <p>Periksa kondisi barang saat dikembalikan agar status inventaris langsung terbarui.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="peminjaman.php">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (empty($pinjaman_aktif)): ?>
                <div class="alert alert-info" style="margin-bottom:0;">
                    <div class="alert-body">
                        <span>Tidak ada peminjaman aktif dengan status <strong>Disetujui</strong> yang perlu dikembalikan saat ini.</span>
                    </div>
                </div>
                <?php else: ?>
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Transaksi Peminjaman Aktif</label>
                        <select name="id_peminjaman" id="selectIdPengembalian" required>
                            <?php foreach ($pinjaman_aktif as $dp): ?>
                                <option value="<?= (int)$dp['id_peminjaman'] ?>">
                                    #<?= (int)$dp['id_peminjaman'] ?> — <?= htmlspecialchars($dp['nama_peminjam']) ?> (<?= htmlspecialchars($dp['nama_barang']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Petugas Penerima</label>
                        <select name="id_petugas" required>
                            <?php foreach ($petugas as $pt): ?>
                                <option value="<?= (int)$pt['id_petugas'] ?>">
                                    <?= htmlspecialchars($pt['nama_petugas'] . ' — ' . $pt['jabatan'] . ' (' . $pt['shift'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Kembali Aktual</label>
                        <input type="date" name="tanggal_kembali" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Kondisi Alat Saat Kembali</label>
                        <select name="kondisi_kembali" required>
                            <option value="Baik">Baik — Status barang otomatis kembali Tersedia</option>
                            <option value="Rusak Ringan">Rusak Ringan — Status barang ditandai Rusak</option>
                            <option value="Rusak Berat">Rusak Berat — Status barang ditandai Rusak</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label>Catatan Kelengkapan</label>
                        <input type="text" name="catatan" placeholder="Contoh: Kabel HDMI, remote, dan tas lengkap" required>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Tutup</button>
                <?php if (!empty($pinjaman_aktif)): ?>
                <button type="submit" name="proses_kembali" class="btn btn-success">Selesaikan Pengembalian</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    // Open Approve modal with row & petugas preselected
    const inputIdSetujui = document.getElementById('inputIdSetujui');
    const ringkasanSetujui = document.getElementById('ringkasanSetujui');
    const selectPetugasSetujui = document.getElementById('selectPetugasSetujui');
    document.querySelectorAll('.btn-setujui-row').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputIdSetujui) {
                inputIdSetujui.value = btn.getAttribute('data-id-pinjam');
            }
            if (ringkasanSetujui) {
                ringkasanSetujui.textContent = btn.getAttribute('data-ringkasan');
            }
            if (selectPetugasSetujui) {
                selectPetugasSetujui.value = btn.getAttribute('data-id-petugas');
            }
            window.openModal('modalSetujui');
        });
    });

    // Open Return modal with row preselected
    const selectKembali = document.getElementById('selectIdPengembalian');
    document.querySelectorAll('.btn-kembalikan-row').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (selectKembali) {
                selectKembali.value = btn.getAttribute('data-id-pinjam');
            }
            window.openModal('modalKembali');
        });
    });

    // Search & Status filter
    const searchInput = document.getElementById('searchPinjam');
    const filterButtons = document.querySelectorAll('[data-pinjam-status]');
    const rows = document.querySelectorAll('.pinjam-row');
    const emptyEl = document.getElementById('emptyPinjam');
    const countEl = document.getElementById('pinjamCount');
    let activeStatus = 'all';

    function applyFilter() {
        if (!rows.length) return;
        const q = (searchInput.value || '').trim().toLowerCase();
        let visible = 0;

        rows.forEach(function (row) {
            const matchesSearch = !q || row.dataset.search.includes(q);
            const matchesStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
            const show = matchesSearch && matchesStatus;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        countEl.textContent = visible;
        emptyEl.classList.toggle('hidden', visible > 0);
    }

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterButtons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            activeStatus = btn.getAttribute('data-pinjam-status');
            applyFilter();
        });
    });

    searchInput.addEventListener('input', applyFilter);

    <?php if ($autoOpenPinjam): ?>
    window.openModal('modalPinjam');
    <?php endif; ?>
})();
</script>

<?php include 'includes/footer.php'; ?>
