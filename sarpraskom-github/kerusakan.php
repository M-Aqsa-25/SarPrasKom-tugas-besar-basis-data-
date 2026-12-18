<?php
require 'config/koneksi.php';
require 'config/auth.php';
require_login();

$user = current_user();
$isAdmin = is_admin();
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.";
    } elseif (isset($_POST['lapor_rusak'])) {
        // 1. Tambah Laporan Kerusakan Baru (User UPI & Admin)
        try {
            if ($isAdmin) {
                $peranPelapor = $_POST['peran_pelapor'] ?? 'mahasiswa';
                if (!in_array($peranPelapor, ['mahasiswa', 'dosen'], true)) {
                    throw new RuntimeException('Peran pelapor tidak valid.');
                }
                $nim  = $peranPelapor === 'mahasiswa' ? trim($_POST['nim'] ?? '') : null;
                $nidn = $peranPelapor === 'dosen' ? trim($_POST['nidn'] ?? '') : null;
                if (($peranPelapor === 'mahasiswa' && $nim === '') || ($peranPelapor === 'dosen' && $nidn === '')) {
                    throw new RuntimeException('Identitas pelapor wajib dipilih.');
                }
            } else {
                if (!is_valid_upi_email($user['email'] ?? '')) {
                    throw new RuntimeException('Pelapor harus masuk dengan email kampus UPI yang valid.');
                }
                $nim  = $user['user_type'] === 'mahasiswa' ? $user['nim'] : null;
                $nidn = $user['user_type'] === 'dosen' ? $user['nidn'] : null;
            }

            $kodeBarang   = trim($_POST['kode_barang'] ?? '');
            $idJenis      = (int)($_POST['id_jenis_kerusakan'] ?? 0);
            $lokasiBagian = trim($_POST['lokasi_bagian'] ?? '');
            $deskripsi    = trim($_POST['deskripsi_kerusakan'] ?? '');

            if ($kodeBarang === '' || $idJenis <= 0 || $lokasiBagian === '' || $deskripsi === '') {
                throw new RuntimeException('Semua kolom laporan kerusakan wajib diisi.');
            }

            $stmtPrev = $pdo->prepare("SELECT status_ketersediaan FROM sarana_prasarana WHERE kode_barang = ?");
            $stmtPrev->execute([$kodeBarang]);
            $statusSebelum = $stmtPrev->fetchColumn();
            if ($statusSebelum === false) {
                throw new RuntimeException('Barang yang dipilih tidak ditemukan di inventaris.');
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO laporan_kerusakan (kode_barang, nim, nidn, deskripsi_kerusakan, status_laporan) 
                                   VALUES (?, ?, ?, ?, 'Dilaporkan')");
            $stmt->execute([$kodeBarang, $nim, $nidn, $deskripsi]);
            $id_lap = $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO detail_kerusakan_laporan (id_laporan, id_jenis_kerusakan, lokasi_bagian) VALUES (?, ?, ?)")
                ->execute([$id_lap, $idJenis, $lokasiBagian]);

            // Fallback jika trigger trg_laporan_rusak_status tidak tersedia (mis. di InfinityFree)
            if (!db_has_trigger($pdo, 'trg_laporan_rusak_status')) {
                $pdo->prepare("UPDATE sarana_prasarana SET status_ketersediaan = 'Rusak', id_kondisi = 3 WHERE kode_barang = ?")
                    ->execute([$kodeBarang]);
                db_catat_riwayat_jika_tanpa_trigger($pdo, $kodeBarang, $statusSebelum, 'Rusak');
            }

            $pdo->commit();
            $pesan = "Laporan kerusakan #$id_lap berhasil disimpan. Status barang otomatis diperbarui menjadi Rusak.";
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Kerusakan insert error: ' . $e->getMessage());
            $error = "Gagal menyimpan laporan kerusakan. Pastikan data yang dipilih valid.";
        }
    } elseif (isset($_POST['selesai_perbaikan'])) {
        // 2. Selesaikan Perbaikan & Pulihkan Status Barang (Khusus Admin)
        if (!$isAdmin) {
            $error = "Akses ditolak: hanya Admin Prodi yang dapat menandai perbaikan selesai.";
        } else {
            try {
                $id_lap = (int)($_POST['id_laporan'] ?? 0);
                $stmtPrev = $pdo->prepare("
                    SELECT sp.kode_barang, sp.status_ketersediaan
                    FROM laporan_kerusakan lk
                    JOIN sarana_prasarana sp ON lk.kode_barang = sp.kode_barang
                    WHERE lk.id_laporan = ?
                ");
                $stmtPrev->execute([$id_lap]);
                $prevInfo = $stmtPrev->fetch();

                if (!$prevInfo) {
                    $error = "Laporan kerusakan #$id_lap tidak ditemukan.";
                } else {
                    $pdo->beginTransaction();
                    $pdo->prepare("UPDATE laporan_kerusakan SET status_laporan = 'Selesai' WHERE id_laporan = ?")->execute([$id_lap]);
                    $pdo->prepare("UPDATE sarana_prasarana sp 
                                   JOIN laporan_kerusakan lk ON sp.kode_barang = lk.kode_barang 
                                   SET sp.status_ketersediaan = 'Tersedia', sp.id_kondisi = 2 
                                   WHERE lk.id_laporan = ?")->execute([$id_lap]);
                    db_catat_riwayat_jika_tanpa_trigger($pdo, $prevInfo['kode_barang'], $prevInfo['status_ketersediaan'], 'Tersedia');
                    $pdo->commit();
                    $pesan = "Perbaikan laporan #$id_lap selesai dan barang siap digunakan kembali.";
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Kerusakan update error: ' . $e->getMessage());
                $error = "Gagal memperbarui status perbaikan.";
            }
        }
    }
}

$laporan = $pdo->query("
    SELECT lk.*, sp.nama_barang, jk.nama_jenis, jk.tingkat_keparahan,
           COALESCE(m.nama, d.nama_dosen, pt.nama_petugas) AS pelapor,
           pk.hasil_diagnosa, pk.rekomendasi, tp.biaya, tp.status_perbaikan
    FROM laporan_kerusakan lk
    JOIN sarana_prasarana sp ON lk.kode_barang = sp.kode_barang
    LEFT JOIN detail_kerusakan_laporan dkl ON lk.id_laporan = dkl.id_laporan
    LEFT JOIN jenis_kerusakan jk ON dkl.id_jenis_kerusakan = jk.id_jenis_kerusakan
    LEFT JOIN mahasiswa m ON lk.nim = m.nim
    LEFT JOIN dosen d ON lk.nidn = d.nidn
    LEFT JOIN petugas_sarpras pt ON lk.id_petugas = pt.id_petugas
    LEFT JOIN pemeriksaan_kerusakan pk ON lk.id_laporan = pk.id_laporan
    LEFT JOIN tindakan_perbaikan tp ON pk.id_pemeriksaan = tp.id_pemeriksaan
    ORDER BY lk.id_laporan DESC
")->fetchAll();

$barang_list = $pdo->query("SELECT kode_barang, nama_barang FROM sarana_prasarana ORDER BY kode_barang ASC")->fetchAll();
$jenis_list  = $pdo->query("SELECT * FROM jenis_kerusakan ORDER BY nama_jenis ASC")->fetchAll();
$mhs_list    = $isAdmin ? $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll() : [];
$dosen_list  = $isAdmin ? $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen ASC")->fetchAll() : [];

$autoOpenLapor = (isset($_GET['action']) && $_GET['action'] === 'lapor');

include 'includes/header.php';
?>

<section class="page-hero">
    <div class="page-hero-text">
        <span class="page-eyebrow">Pemeliharaan Aset</span>
        <h1 class="page-title">Kerusakan &amp; Perbaikan Alat</h1>
        <p class="page-desc">
            <?= $isAdmin
                ? 'Pantau laporan kerusakan masuk, hasil diagnosa teknisi, dan pulihkan status barang setelah perbaikan selesai.'
                : 'Laporkan sarana prasarana yang bermasalah menggunakan akun UPI Anda dan pantau progres perbaikannya.' ?>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-hero-danger" data-open-modal="modalLaporRusak">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Laporkan Kerusakan
        </button>
    </div>
</section>

<div class="flow-steps">
    <div class="flow-step">
        <div class="flow-num">1</div>
        <div>
            <strong>Laporkan Kendala</strong>
            <span>Pilih barang dan jelaskan bagian yang rusak. Status alat otomatis menjadi Rusak.</span>
        </div>
    </div>
    <div class="flow-step">
        <div class="flow-num">2</div>
        <div>
            <strong>Pemeriksaan &amp; Perbaikan</strong>
            <span>Petugas mendiagnosa kerusakan dan mencatat tindakan serta biaya servis.</span>
        </div>
    </div>
    <div class="flow-step">
        <div class="flow-num">3</div>
        <div>
            <strong>Alat Siap Kembali</strong>
            <span><?= $isAdmin ? 'Klik Tandai Selesai jika perbaikan tuntas agar alat dapat dipinjam kembali.' : 'Admin menandai perbaikan selesai agar alat dapat dipinjam kembali.' ?></span>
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
            <h2 class="card-title">Daftar Laporan Kerusakan &amp; Perbaikan (<span id="laporanCount"><?= count($laporan) ?></span>)</h2>
            <p class="card-subtitle">Riwayat laporan masuk, diagnosa teknis, estimasi biaya, dan status perbaikan.</p>
        </div>
    </div>

    <div class="toolbar">
        <div class="search-box">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchLaporan" placeholder="Cari alat, pelapor, atau deskripsi kerusakan...">
        </div>
        <div class="filter-group">
            <button type="button" class="filter-pill active" data-laporan-filter="all">Semua</button>
            <button type="button" class="filter-pill" data-laporan-filter="aktif">Perlu Ditangani</button>
            <button type="button" class="filter-pill" data-laporan-filter="Selesai">Selesai</button>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Alat</th>
                    <th>Pelapor</th>
                    <th>Jenis &amp; Gejala</th>
                    <th>Hasil Diagnosa</th>
                    <?php if ($isAdmin): ?>
                    <th>Biaya</th>
                    <?php endif; ?>
                    <th>Status</th>
                    <?php if ($isAdmin): ?>
                    <th>Aksi Admin</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laporan as $row):
                    $st = $row['status_laporan'];
                    $cls = $st === 'Selesai' ? 'bg-green' : ($st === 'Dilaporkan' ? 'bg-red' : 'bg-yellow');
                    $bucket = $st === 'Selesai' ? 'Selesai' : 'aktif';
                    $sev = $row['tingkat_keparahan'] ?? '-';
                    $sevCls = $sev === 'Berat' ? 'bg-red' : ($sev === 'Sedang' ? 'bg-yellow' : 'bg-blue');
                    $searchBlob = strtolower('#' . $row['id_laporan'] . ' ' . $row['kode_barang'] . ' ' . $row['nama_barang'] . ' ' . ($row['pelapor'] ?? '') . ' ' . ($row['nama_jenis'] ?? '') . ' ' . $row['deskripsi_kerusakan']);
                    $pelaporNama = trim((string)($row['pelapor'] ?? ''));
                    if ($pelaporNama === '') {
                        $pelaporNama = '-';
                        $inisial = 'U';
                    } else {
                        $parts = preg_split('/\s+/', $pelaporNama) ?: [];
                        $first = function_exists('mb_substr') ? mb_substr($parts[0] ?? 'U', 0, 1) : substr($parts[0] ?? 'U', 0, 1);
                        $second = isset($parts[1]) ? (function_exists('mb_substr') ? mb_substr($parts[1], 0, 1) : substr($parts[1], 0, 1)) : '';
                        $inisial = strtoupper($first . $second);
                    }
                ?>
                <tr class="laporan-row" data-bucket="<?= htmlspecialchars($bucket) ?>" data-search="<?= htmlspecialchars($searchBlob) ?>">
                    <td><span class="code-chip">#<?= (int)$row['id_laporan'] ?></span></td>
                    <td>
                        <strong><?= htmlspecialchars($row['nama_barang']) ?></strong>
                        <span class="cell-sub"><?= htmlspecialchars($row['kode_barang']) ?></span>
                    </td>
                    <td>
                        <div class="person-cell">
                            <span class="avatar-circle"><?= htmlspecialchars($inisial) ?></span>
                            <span><?= htmlspecialchars($pelaporNama) ?></span>
                        </div>
                    </td>
                    <td style="max-width:260px;">
                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:3px;">
                            <strong><?= htmlspecialchars($row['nama_jenis'] ?? '-') ?></strong>
                            <?php if ($sev !== '-'): ?>
                                <span class="badge <?= $sevCls ?>" style="padding:2px 8px; font-size:0.72rem;"><?= htmlspecialchars($sev) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="cell-sub"><?= htmlspecialchars($row['deskripsi_kerusakan']) ?></span>
                    </td>
                    <td style="max-width:220px;">
                        <?= htmlspecialchars($row['hasil_diagnosa'] ?? 'Menunggu pemeriksaan petugas') ?>
                    </td>
                    <?php if ($isAdmin): ?>
                    <td><strong>Rp <?= number_format((float)($row['biaya'] ?? 0), 0, ',', '.') ?></strong></td>
                    <?php endif; ?>
                    <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($st) ?></span></td>
                    <?php if ($isAdmin): ?>
                    <td>
                        <?php if ($st !== 'Selesai'): ?>
                            <form method="POST" action="kerusakan.php" style="display:inline;"
                                  onsubmit="return confirm('Tandai perbaikan #<?= (int)$row['id_laporan'] ?> selesai dan ubah status alat menjadi Tersedia?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_laporan" value="<?= (int)$row['id_laporan'] ?>">
                                <button type="submit" name="selesai_perbaikan" class="btn btn-sm btn-success">
                                    Tandai Selesai
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color:var(--text-muted); font-size:0.82rem;">Tuntas</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div id="emptyLaporan" class="empty-state <?= empty($laporan) ? '' : 'hidden' ?>">
            <strong>Belum ada laporan kerusakan</strong>
            <span>Semua alat saat ini dalam kondisi baik atau belum ada laporan yang cocok dengan filter.</span>
        </div>
    </div>
</div>

<!-- Modal Laporkan Kerusakan -->
<div class="modal-backdrop" id="modalLaporRusak" role="dialog" aria-modal="true" aria-labelledby="modalLaporTitle">
    <div class="modal">
        <div class="modal-header">
            <div>
                <h3 id="modalLaporTitle">Laporkan Kerusakan Alat</h3>
                <p>Isi detail kerusakan agar teknisi prodi dapat segera menindaklanjuti.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="kerusakan.php">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-grid">
                    <?php if ($isAdmin): ?>
                    <div class="form-group full-width">
                        <label>Peran Pelapor</label>
                        <input type="hidden" name="peran_pelapor" id="peranPelaporInput" value="mahasiswa">
                        <div class="segmented" role="group" aria-label="Pilih peran pelapor">
                            <button type="button" class="segmented-btn active" data-role-lapor="mahasiswa">Mahasiswa</button>
                            <button type="button" class="segmented-btn" data-role-lapor="dosen">Dosen</button>
                        </div>
                    </div>

                    <div class="form-group full-width" id="groupMhsLapor">
                        <label>Nama Mahasiswa Pelapor</label>
                        <select name="nim" id="selectNimLapor" required>
                            <?php foreach ($mhs_list as $m): ?>
                                <option value="<?= htmlspecialchars($m['nim']) ?>"><?= htmlspecialchars($m['nim'] . ' — ' . $m['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full-width hidden" id="groupDsnLapor">
                        <label>Nama Dosen Pelapor</label>
                        <select name="nidn" id="selectNidnLapor" disabled>
                            <?php foreach ($dosen_list as $d): ?>
                                <option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <div class="form-group full-width">
                        <label>Identitas Pelapor (Email Kampus UPI)</label>
                        <div class="identity-box">
                            <div>
                                <strong style="color:var(--blue-950); display:block; font-size:0.92rem;"><?= htmlspecialchars($user['nama']) ?></strong>
                                <span style="font-size:0.8rem; color:var(--text-secondary);"><?= htmlspecialchars($user['email']) ?></span>
                            </div>
                            <span class="badge bg-blue"><?= htmlspecialchars($user['label_role']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="form-group full-width">
                        <label>Alat / Sarpras yang Rusak</label>
                        <select name="kode_barang" required>
                            <?php foreach ($barang_list as $b): ?>
                                <option value="<?= htmlspecialchars($b['kode_barang']) ?>"><?= htmlspecialchars($b['kode_barang'] . ' — ' . $b['nama_barang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jenis Kerusakan</label>
                        <select name="id_jenis_kerusakan" required>
                            <?php foreach ($jenis_list as $j): ?>
                                <option value="<?= $j['id_jenis_kerusakan'] ?>"><?= htmlspecialchars($j['nama_jenis']) ?> (<?= htmlspecialchars($j['tingkat_keparahan']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Bagian yang Rusak</label>
                        <input type="text" name="lokasi_bagian" placeholder="Contoh: Port HDMI / Lensa" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Kronologi / Gejala Kerusakan</label>
                        <textarea name="deskripsi_kerusakan" rows="3" placeholder="Jelaskan gejala atau kendala yang dialami saat alat digunakan..." required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" name="lapor_rusak" class="btn btn-danger">Kirim Laporan Kerusakan</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // Segmented role toggle in Modal Lapor Kerusakan (Admin only)
    const roleBtns = document.querySelectorAll('[data-role-lapor]');
    const roleInput = document.getElementById('peranPelaporInput');
    const grpMhs = document.getElementById('groupMhsLapor');
    const grpDsn = document.getElementById('groupDsnLapor');
    const selNim = document.getElementById('selectNimLapor');
    const selNidn = document.getElementById('selectNidnLapor');

    if (roleBtns.length && roleInput) {
        roleBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const role = btn.getAttribute('data-role-lapor');
                roleBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                roleInput.value = role;

                const isMhs = role === 'mahasiswa';
                grpMhs.classList.toggle('hidden', !isMhs);
                grpDsn.classList.toggle('hidden', isMhs);
                selNim.disabled = !isMhs;
                selNim.required = isMhs;
                selNidn.disabled = isMhs;
                selNidn.required = !isMhs;
            });
        });
    }

    // Search & filter laporan
    const searchInput = document.getElementById('searchLaporan');
    const filterButtons = document.querySelectorAll('[data-laporan-filter]');
    const rows = document.querySelectorAll('.laporan-row');
    const emptyEl = document.getElementById('emptyLaporan');
    const countEl = document.getElementById('laporanCount');
    let activeBucket = 'all';

    function applyFilter() {
        const q = (searchInput.value || '').trim().toLowerCase();
        let visible = 0;

        rows.forEach(function (row) {
            const matchesSearch = !q || row.dataset.search.includes(q);
            const matchesBucket = activeBucket === 'all' || row.dataset.bucket === activeBucket;
            const show = matchesSearch && matchesBucket;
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
            activeBucket = btn.getAttribute('data-laporan-filter');
            applyFilter();
        });
    });

    searchInput.addEventListener('input', applyFilter);

    <?php if ($autoOpenLapor): ?>
    window.openModal('modalLaporRusak');
    <?php endif; ?>
})();
</script>

<?php include 'includes/footer.php'; ?>