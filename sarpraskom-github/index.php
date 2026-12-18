<?php
require 'config/koneksi.php';
require 'config/auth.php';
require_login();

$user = current_user();
$isAdmin = is_admin();

// Statistik Ringkas
$total_barang = (int)$pdo->query("SELECT COUNT(*) FROM sarana_prasarana")->fetchColumn();
$barang_siap  = (int)$pdo->query("SELECT COUNT(*) FROM sarana_prasarana WHERE status_ketersediaan = 'Tersedia'")->fetchColumn();
$total_rusak  = (int)$pdo->query("SELECT COUNT(*) FROM laporan_kerusakan WHERE status_laporan <> 'Selesai'")->fetchColumn();

if ($isAdmin) {
    $total_pinjam = (int)$pdo->query("SELECT COUNT(*) FROM peminjaman")->fetchColumn();
    $pinjam_aktif = (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status_peminjaman IN ('Menunggu', 'Disetujui')")->fetchColumn();

    // LAPORAN 1: Rekap Ketersediaan Sarpras per Kategori (JOIN + COUNT + SUM CASE)
    $lap1 = $pdo->query("
        SELECT 
            k.nama_kategori,
            COUNT(sp.kode_barang) AS total_unit,
            SUM(CASE WHEN sp.status_ketersediaan = 'Tersedia' THEN 1 ELSE 0 END) AS unit_tersedia,
            SUM(CASE WHEN sp.status_ketersediaan = 'Dipinjam' THEN 1 ELSE 0 END) AS unit_dipinjam,
            SUM(CASE WHEN sp.status_ketersediaan IN ('Rusak', 'Dalam Perbaikan') THEN 1 ELSE 0 END) AS unit_bermasalah
        FROM kategori_sarpras k
        LEFT JOIN sarana_prasarana sp ON k.id_kategori = sp.id_kategori
        GROUP BY k.id_kategori, k.nama_kategori
        ORDER BY total_unit DESC
    ")->fetchAll();

    // LAPORAN 2: Frekuensi Peminjaman Alat Terbanyak (MULTI-JOIN + COUNT)
    $lap2 = $pdo->query("
        SELECT 
            sp.kode_barang,
            sp.nama_barang,
            m.nama_merk,
            r.nama_ruangan,
            COUNT(dpb.id_peminjaman) AS total_dipinjam
        FROM sarana_prasarana sp
        JOIN merk m ON sp.id_merk = m.id_merk
        JOIN ruangan r ON sp.id_ruangan = r.id_ruangan
        LEFT JOIN detail_peminjaman_barang dpb ON sp.kode_barang = dpb.kode_barang
        GROUP BY sp.kode_barang, sp.nama_barang, m.nama_merk, r.nama_ruangan
        ORDER BY total_dipinjam DESC
    ")->fetchAll();

    // LAPORAN 3: Rekap Kerusakan & Biaya Perbaikan per Kategori (MULTI-JOIN + COUNT + SUM + AVG)
    $lap3 = $pdo->query("
        SELECT 
            k.nama_kategori,
            COUNT(DISTINCT lk.id_laporan) AS jumlah_kasus_rusak,
            COALESCE(SUM(tp.biaya), 0) AS total_biaya_perbaikan,
            COALESCE(AVG(tp.biaya), 0) AS rata_rata_biaya
        FROM kategori_sarpras k
        LEFT JOIN sarana_prasarana sp ON k.id_kategori = sp.id_kategori
        LEFT JOIN laporan_kerusakan lk ON sp.kode_barang = lk.kode_barang
        LEFT JOIN pemeriksaan_kerusakan pk ON lk.id_laporan = pk.id_laporan
        LEFT JOIN tindakan_perbaikan tp ON pk.id_pemeriksaan = tp.id_pemeriksaan
        GROUP BY k.id_kategori, k.nama_kategori
        ORDER BY total_biaya_perbaikan DESC
    ")->fetchAll();
} else {
    $col = $user['user_type'] === 'dosen' ? 'nidn' : 'nim';
    $val = $user['user_type'] === 'dosen' ? $user['nidn'] : $user['nim'];

    $stmtPinjam = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE $col = ?");
    $stmtPinjam->execute([$val]);
    $total_pinjam = (int)$stmtPinjam->fetchColumn();

    $stmtAktif = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE $col = ? AND status_peminjaman IN ('Menunggu', 'Disetujui')");
    $stmtAktif->execute([$val]);
    $pinjam_aktif = (int)$stmtAktif->fetchColumn();
}

include 'includes/header.php';
?>

<?php if ($isAdmin): ?>
<!-- ==================== TAMPILAN DASHBOARD ADMIN ==================== -->
<section class="page-hero">
    <div class="page-hero-text">
        <span class="page-eyebrow">Panel Admin Prodi</span>
        <h1 class="page-title">Dashboard Admin — <?= htmlspecialchars($user['nama']) ?></h1>
        <p class="page-desc">Kelola inventaris laboratorium, verifikasi pengajuan peminjaman mahasiswa/dosen, dan pantau laporan kerusakan aset prodi.</p>
    </div>
    <div class="page-actions">
        <a href="peminjaman.php" class="btn btn-hero-light">Kelola Peminjaman</a>
        <a href="sarpras.php" class="btn btn-hero-glass">Kelola Katalog Alat</a>
    </div>
</section>

<div class="stat-grid">
    <a href="sarpras.php" class="stat-card">
        <div>
            <div class="stat-label">Total Aset Sarpras</div>
            <div class="stat-value"><?= $total_barang ?></div>
            <div class="stat-hint">Unit terdaftar di prodi</div>
        </div>
        <div class="stat-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
    </a>

    <a href="sarpras.php?status=Tersedia" class="stat-card tone-green">
        <div>
            <div class="stat-label">Siap Dipinjam</div>
            <div class="stat-value"><?= $barang_siap ?></div>
            <div class="stat-hint"><?= $total_barang > 0 ? round(($barang_siap / $total_barang) * 100) : 0 ?>% dari total aset</div>
        </div>
        <div class="stat-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
    </a>

    <a href="peminjaman.php" class="stat-card tone-sky">
        <div>
            <div class="stat-label">Total Peminjaman</div>
            <div class="stat-value"><?= $total_pinjam ?></div>
            <div class="stat-hint"><?= $pinjam_aktif ?> transaksi masih aktif</div>
        </div>
        <div class="stat-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
    </a>

    <a href="kerusakan.php" class="stat-card tone-red">
        <div>
            <div class="stat-label">Perlu Perbaikan</div>
            <div class="stat-value"><?= $total_rusak ?></div>
            <div class="stat-hint">Laporan kerusakan aktif</div>
        </div>
        <div class="stat-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
    </a>
</div>

<div class="quick-actions-grid">
    <a href="sarpras.php" class="quick-action-card">
        <div class="qa-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
        <div>
            <strong>1. Kelola Katalog Alat</strong>
            <span>Tambah barang baru atau pantau ketersediaan aset lab.</span>
        </div>
    </a>
    <a href="peminjaman.php" class="quick-action-card">
        <div class="qa-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </div>
        <div>
            <strong>2. Verifikasi &amp; Pengembalian</strong>
            <span>Setujui atau tolak pengajuan masuk, atau catat pengembalian alat.</span>
        </div>
    </a>
    <a href="kerusakan.php" class="quick-action-card">
        <div class="qa-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        </div>
        <div>
            <strong>3. Tindak Lanjut Kerusakan</strong>
            <span>Pantau laporan kerusakan dan pulihkan alat setelah servis.</span>
        </div>
    </a>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Ketersediaan Sarana Prasarana per Kategori</h2>
            <p class="card-subtitle">Distribusi status unit yang tersedia, sedang dipinjam, dan dalam perbaikan.</p>
        </div>
        <a href="sarpras.php" class="btn btn-sm btn-outline">Kelola Inventaris</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kategori Sarpras</th>
                    <th>Total Unit</th>
                    <th>Tersedia</th>
                    <th>Sedang Dipinjam</th>
                    <th>Rusak / Perbaikan</th>
                    <th>Rasio Kesiapan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lap1 as $row):
                    $total = (int)$row['total_unit'];
                    $siap  = (int)$row['unit_tersedia'];
                    $pct   = $total > 0 ? round(($siap / $total) * 100) : 0;
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['nama_kategori']) ?></strong></td>
                    <td><?= $total ?> unit</td>
                    <td><span class="badge bg-green"><?= $siap ?> siap</span></td>
                    <td><span class="badge bg-blue"><?= (int)$row['unit_dipinjam'] ?> dipinjam</span></td>
                    <td><span class="badge bg-red"><?= (int)$row['unit_bermasalah'] ?> bermasalah</span></td>
                    <td style="min-width: 140px;">
                        <span class="cell-sub" style="margin-top:0; font-weight:600; color:var(--blue-900);"><?= $pct ?>% tersedia</span>
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Alat Paling Sering Dipinjam</h2>
                <p class="card-subtitle">Peringkat intensitas pemakaian inventaris prodi.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Alat</th>
                        <th>Lokasi</th>
                        <th>Frekuensi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lap2 as $row): ?>
                    <tr>
                        <td>
                            <span class="code-chip"><?= htmlspecialchars($row['kode_barang']) ?></span>
                            <div style="margin-top:4px;"><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></div>
                            <span class="cell-sub"><?= htmlspecialchars($row['nama_merk']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($row['nama_ruangan']) ?></td>
                        <td><span class="badge bg-blue"><?= (int)$row['total_dipinjam'] ?>x dipinjam</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rekap Kerusakan &amp; Biaya Perbaikan</h2>
                <p class="card-subtitle">Total kasus dan estimasi biaya perawatan tiap kategori.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Kasus</th>
                        <th>Total Biaya</th>
                        <th>Rata-rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lap3 as $row): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row['nama_kategori']) ?></strong></td>
                        <td><?= (int)$row['jumlah_kasus_rusak'] ?> kasus</td>
                        <td><strong>Rp <?= number_format((float)$row['total_biaya_perbaikan'], 0, ',', '.') ?></strong></td>
                        <td>Rp <?= number_format((float)$row['rata_rata_biaya'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ==================== HALAMAN SELAMAT DATANG USER ==================== -->
<section class="welcome-hero">
    <div class="welcome-hero-main">
        <span class="page-eyebrow">Selamat Datang &bull; <?= htmlspecialchars($user['label_role']) ?> UPI</span>
        <h1>Halo, <?= htmlspecialchars($user['nama']) ?>!</h1>
        <p>
            Selamat datang di <strong>SarPraskom UPI</strong> — sistem layanan peminjaman sarana prasarana dan pelaporan kerusakan alat untuk lingkungan
            <strong>Program Studi Ilmu Komputer/Pendidikan Ilmu Komputer, FPMIPA UPI</strong>.
            Melalui web ini, Anda dapat mengecek alat laboratorium yang tersedia, mengajukan peminjaman secara online, serta melaporkan alat yang bermasalah.
        </p>
        <div class="page-actions">
            <a href="sarpras.php" class="btn btn-hero-light">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Lihat Alat Tersedia
            </a>
            <a href="peminjaman.php?action=pinjam" class="btn btn-hero-glass">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Ajukan Peminjaman
            </a>
        </div>
    </div>

    <div class="welcome-summary-box">
        <div class="ws-item">
            <span class="ws-label">Akun Terverifikasi</span>
            <strong style="font-size:0.86rem; color:#ffffff; text-align:right; word-break:break-all;"><?= htmlspecialchars($user['email']) ?></strong>
        </div>
        <div class="ws-item">
            <span class="ws-label">Alat Siap Dipinjam</span>
            <span class="ws-value"><?= $barang_siap ?> / <?= $total_barang ?> Unit</span>
        </div>
        <div class="ws-item">
            <span class="ws-label">Peminjaman Aktif Anda</span>
            <span class="ws-value"><?= $pinjam_aktif ?> Transaksi</span>
        </div>
    </div>
</section>

<div class="card" style="margin-bottom:24px;">
    <div class="card-header" style="margin-bottom:14px;">
        <div>
            <h2 class="card-title">Apa Saja yang Bisa Dilakukan di SarPraskom?</h2>
            <p class="card-subtitle">Kenali 3 menu utama berikut agar Anda mudah menggunakan layanan sarana prasarana prodi.</p>
        </div>
    </div>

    <div class="feature-grid-3" style="margin-bottom:0;">
        <div class="feature-card" style="background:var(--bg-subtle);">
            <div>
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" y1="22" x2="12" y2="12"/></svg>
                </div>
                <h3>1. Katalog Alat</h3>
                <p>Lihat daftar proyektor, laptop, kamera, dan perangkat jaringan prodi beserta lokasi ruangannya. Alat berstatus <strong>Tersedia</strong> bisa langsung dipinjam.</p>
            </div>
            <a href="sarpras.php" class="btn btn-sm btn-outline" style="align-self:flex-start;">Buka Katalog Alat</a>
        </div>

        <div class="feature-card" style="background:var(--bg-subtle);">
            <div>
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3h5v5"/><path d="M8 3H3v5"/><path d="M12 22v-8.3a4 4 0 0 0-1.172-2.872L3 3"/><path d="m15 9 6-6"/></svg>
                </div>
                <h3>2. Peminjaman Saya</h3>
                <p>Ajukan peminjaman alat secara online memakai akun email UPI Anda, lalu pantau status persetujuan admin dan jadwal pengembaliannya.</p>
            </div>
            <a href="peminjaman.php" class="btn btn-sm btn-outline" style="align-self:flex-start;">Lihat Peminjaman Saya</a>
        </div>

        <div class="feature-card" style="background:var(--bg-subtle);">
            <div>
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </div>
                <h3>3. Lapor Kerusakan</h3>
                <p>Menemukan alat yang rusak atau terkendala saat digunakan? Kirim laporan kerusakan agar segera diperiksa dan ditangani oleh petugas sarpras.</p>
            </div>
            <a href="kerusakan.php?action=lapor" class="btn btn-sm btn-outline" style="align-self:flex-start;">Laporkan Kerusakan</a>
        </div>
    </div>
</div>

<div class="flow-steps">
    <div class="flow-step">
        <div class="flow-num">1</div>
        <div>
            <strong>Pilih Alat &amp; Ajukan</strong>
            <span>Cari alat berstatus <em>Tersedia</em> di Katalog Alat lalu klik Pinjam dan tentukan tanggal pakai.</span>
        </div>
    </div>
    <div class="flow-step">
        <div class="flow-num">2</div>
        <div>
            <strong>Tunggu Persetujuan Admin</strong>
            <span>Admin Prodi memverifikasi pengajuan Anda dan menyerahkan alat saat status sudah <em>Disetujui</em>.</span>
        </div>
    </div>
    <div class="flow-step">
        <div class="flow-num">3</div>
        <div>
            <strong>Kembalikan Tepat Waktu</strong>
            <span>Setelah selesai digunakan, kembalikan alat ke petugas sarpras agar status peminjaman tuntas.</span>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
