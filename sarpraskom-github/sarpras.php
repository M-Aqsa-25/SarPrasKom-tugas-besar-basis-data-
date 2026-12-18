<?php
require 'config/koneksi.php';
require 'config/auth.php';
require_login();

$isAdmin = is_admin();
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.";
    } elseif (isset($_POST['tambah_barang'])) {
        // Tambah Barang Baru (Khusus Admin)
        if (!$isAdmin) {
            $error = "Akses ditolak: hanya Admin Prodi yang dapat menambah barang inventaris.";
        } else {
            $kodeBarang = trim($_POST['kode_barang'] ?? '');
            $namaBarang = trim($_POST['nama_barang'] ?? '');
            $nomorSeri  = trim($_POST['nomor_seri'] ?? '');
            $tahun      = (int)($_POST['tahun_pengadaan'] ?? 0);
            $maxYear    = (int)date('Y') + 5;

            if ($kodeBarang === '' || $namaBarang === '' || $nomorSeri === '') {
                $error = "Kode barang, nama barang, dan nomor seri wajib diisi.";
            } elseif ($tahun < 2000 || $tahun > $maxYear) {
                $error = "Tahun pengadaan tidak valid.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO sarana_prasarana 
                        (kode_barang, id_kategori, id_merk, id_kondisi, id_ruangan, id_supplier, nama_barang, nomor_seri, tahun_pengadaan) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $kodeBarang,
                        (int)($_POST['id_kategori'] ?? 0),
                        (int)($_POST['id_merk'] ?? 0),
                        (int)($_POST['id_kondisi'] ?? 0),
                        (int)($_POST['id_ruangan'] ?? 0),
                        (int)($_POST['id_supplier'] ?? 0),
                        $namaBarang,
                        $nomorSeri,
                        $tahun
                    ]);
                    $pesan = "Data sarana prasarana berhasil ditambahkan ke katalog.";
                } catch (PDOException $e) {
                    error_log('Sarpras insert error: ' . $e->getMessage());
                    $error = "Gagal menambahkan barang. Pastikan Kode Barang dan Nomor Seri belum terdaftar serta pilihan master valid.";
                }
            }
        }
    } elseif (isset($_POST['hapus_barang'])) {
        // Hapus Barang (Khusus Admin)
        if (!$isAdmin) {
            $error = "Akses ditolak: hanya Admin Prodi yang dapat menghapus barang inventaris.";
        } else {
            $kodeHapus = trim($_POST['kode_barang'] ?? '');
            if ($kodeHapus === '') {
                $error = "Kode barang tidak valid.";
            } else {
                try {
                    $stmt = $pdo->prepare("DELETE FROM sarana_prasarana WHERE kode_barang = ?");
                    $stmt->execute([$kodeHapus]);
                    $pesan = "Data barang " . $kodeHapus . " berhasil dihapus.";
                } catch (PDOException $e) {
                    error_log('Sarpras delete error: ' . $e->getMessage());
                    $error = "Barang tidak dapat dihapus karena masih memiliki riwayat peminjaman atau laporan kerusakan.";
                }
            }
        }
    }
}

try {
    $katalog = $pdo->query("SELECT * FROM v_katalog_sarpras ORDER BY kode_barang ASC")->fetchAll();
} catch (PDOException $e) {
    // Fallback jika VIEW v_katalog_sarpras tidak dibuat di hosting gratis (mis. InfinityFree)
    $katalog = $pdo->query("
        SELECT sp.kode_barang, sp.nama_barang, sp.nomor_seri, sp.tahun_pengadaan,
               sp.status_ketersediaan, k.nama_kategori, m.nama_merk,
               sk.nama_kondisi, r.nama_ruangan, g.nama_gedung
        FROM sarana_prasarana sp
        JOIN kategori_sarpras k ON sp.id_kategori = k.id_kategori
        JOIN merk m ON sp.id_merk = m.id_merk
        JOIN status_kondisi sk ON sp.id_kondisi = sk.id_kondisi
        JOIN ruangan r ON sp.id_ruangan = r.id_ruangan
        JOIN gedung g ON r.id_gedung = g.id_gedung
        ORDER BY sp.kode_barang ASC
    ")->fetchAll();
}
$kategori = $pdo->query("SELECT * FROM kategori_sarpras ORDER BY nama_kategori ASC")->fetchAll();
$merk     = $pdo->query("SELECT * FROM merk ORDER BY nama_merk ASC")->fetchAll();
$kondisi  = $pdo->query("SELECT * FROM status_kondisi")->fetchAll();
$ruangan  = $pdo->query("SELECT * FROM ruangan ORDER BY kode_ruangan ASC")->fetchAll();
$supplier = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();

$initialStatus = $_GET['status'] ?? 'all';

include 'includes/header.php';
?>

<section class="page-hero">
    <div class="page-hero-text">
        <span class="page-eyebrow">Inventaris Prodi</span>
        <h1 class="page-title">Katalog Sarana &amp; Prasarana</h1>
        <p class="page-desc">
            <?= $isAdmin
                ? 'Kelola daftar alat laboratorium, tambah unit baru, dan pantau ketersediaan inventaris.'
                : 'Cari alat laboratorium, cek lokasi penyimpanan serta status ketersediaan, lalu klik Pinjam pada barang yang siap dipakai.' ?>
        </p>
    </div>
    <?php if ($isAdmin): ?>
    <div class="page-actions">
        <button type="button" class="btn btn-hero-light" data-open-modal="modalTambahBarang">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Barang Baru
        </button>
    </div>
    <?php endif; ?>
</section>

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
            <h2 class="card-title">Daftar Inventaris Alat (<span id="jumlahTampil"><?= count($katalog) ?></span>)</h2>
            <p class="card-subtitle">Gunakan kolom pencarian atau filter status untuk menemukan barang dengan cepat.</p>
        </div>
    </div>

    <div class="toolbar">
        <div class="search-box">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchKatalog" placeholder="Cari nama barang, kode, merk, atau ruangan...">
        </div>

        <div class="filter-group">
            <select id="filterKategori" style="width:auto; min-width: 170px; padding: 8px 12px;">
                <option value="all">Semua Kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= htmlspecialchars($k['nama_kategori']) ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="button" class="filter-pill <?= $initialStatus === 'all' ? 'active' : '' ?>" data-status-filter="all">Semua</button>
            <button type="button" class="filter-pill <?= $initialStatus === 'Tersedia' ? 'active' : '' ?>" data-status-filter="Tersedia">Tersedia</button>
            <button type="button" class="filter-pill <?= $initialStatus === 'Dipinjam' ? 'active' : '' ?>" data-status-filter="Dipinjam">Dipinjam</button>
            <button type="button" class="filter-pill <?= $initialStatus === 'Rusak' ? 'active' : '' ?>" data-status-filter="Rusak">Bermasalah</button>
        </div>
    </div>

    <div class="table-wrap">
        <table id="tabelKatalog">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori &amp; Merk</th>
                    <th>No. Seri</th>
                    <th>Lokasi Penyimpanan</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($katalog as $row):
                    $status = $row['status_ketersediaan'];
                    $cls = $status === 'Tersedia' ? 'bg-green' : ($status === 'Dipinjam' ? 'bg-blue' : 'bg-red');
                    $filterBucket = ($status === 'Rusak' || $status === 'Dalam Perbaikan') ? 'Rusak' : $status;
                    $searchBlob = strtolower($row['kode_barang'] . ' ' . $row['nama_barang'] . ' ' . $row['nama_kategori'] . ' ' . $row['nama_merk'] . ' ' . $row['nomor_seri'] . ' ' . $row['nama_ruangan'] . ' ' . $row['nama_gedung']);
                ?>
                <tr class="katalog-row"
                    data-status="<?= htmlspecialchars($filterBucket) ?>"
                    data-kategori="<?= htmlspecialchars($row['nama_kategori']) ?>"
                    data-search="<?= htmlspecialchars($searchBlob) ?>">
                    <td><span class="code-chip"><?= htmlspecialchars($row['kode_barang']) ?></span></td>
                    <td>
                        <strong><?= htmlspecialchars($row['nama_barang']) ?></strong>
                        <span class="cell-sub">Pengadaan <?= htmlspecialchars($row['tahun_pengadaan']) ?></span>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($row['nama_kategori']) ?></strong>
                        <span class="cell-sub"><?= htmlspecialchars($row['nama_merk']) ?></span>
                    </td>
                    <td><span style="font-family: ui-monospace, monospace; font-size:0.83rem; color:var(--text-secondary);"><?= htmlspecialchars($row['nomor_seri']) ?></span></td>
                    <td>
                        <?= htmlspecialchars($row['nama_ruangan']) ?>
                        <span class="cell-sub"><?= htmlspecialchars($row['nama_gedung']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['nama_kondisi']) ?></td>
                    <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($status) ?></span></td>
                    <td>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <?php if (!$isAdmin && $status === 'Tersedia'): ?>
                                <a class="btn btn-sm" href="peminjaman.php?action=pinjam&kode=<?= urlencode($row['kode_barang']) ?>">Pinjam</a>
                            <?php elseif (!$isAdmin): ?>
                                <span style="color:var(--text-muted); font-size:0.8rem;">Tidak tersedia</span>
                            <?php endif; ?>

                            <?php if ($isAdmin): ?>
                                <form method="POST" action="sarpras.php" style="display:inline;"
                                      onsubmit="return confirm(<?= htmlspecialchars(json_encode('Yakin ingin menghapus barang ' . $row['nama_barang'] . ' (' . $row['kode_barang'] . ')?'), ENT_QUOTES, 'UTF-8') ?>);">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="kode_barang" value="<?= htmlspecialchars($row['kode_barang']) ?>">
                                    <button type="submit" name="hapus_barang" class="btn btn-sm btn-danger-soft">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div id="emptyKatalog" class="empty-state hidden">
            <strong>Tidak ada barang yang cocok</strong>
            <span>Coba ubah kata kunci pencarian atau pilih filter status lainnya.</span>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Modal Tambah Barang (Khusus Admin) -->
<div class="modal-backdrop" id="modalTambahBarang" role="dialog" aria-modal="true" aria-labelledby="modalTambahTitle">
    <div class="modal">
        <div class="modal-header">
            <div>
                <h3 id="modalTambahTitle">Tambah Sarana Prasarana Baru</h3>
                <p>Lengkapi informasi inventaris sebelum disimpan ke katalog.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="sarpras.php">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Kode Barang</label>
                        <input type="text" name="kode_barang" placeholder="Contoh: BRG-008" required>
                        <span class="form-hint">Kode unik inventaris (Primary Key)</span>
                    </div>
                    <div class="form-group">
                        <label>Nama Barang</label>
                        <input type="text" name="nama_barang" placeholder="Contoh: Proyektor BenQ" required>
                    </div>
                    <div class="form-group">
                        <label>Nomor Seri</label>
                        <input type="text" name="nomor_seri" placeholder="Contoh: SN-BNQ-008" required>
                    </div>
                    <div class="form-group">
                        <label>Tahun Pengadaan</label>
                        <input type="number" name="tahun_pengadaan" value="<?= date('Y') ?>" min="2015" max="2035" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="id_kategori" required>
                            <?php foreach ($kategori as $k): ?>
                                <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Merk</label>
                        <select name="id_merk" required>
                            <?php foreach ($merk as $m): ?>
                                <option value="<?= $m['id_merk'] ?>"><?= htmlspecialchars($m['nama_merk']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kondisi Awal</label>
                        <select name="id_kondisi" required>
                            <?php foreach ($kondisi as $kd): ?>
                                <option value="<?= $kd['id_kondisi'] ?>"><?= htmlspecialchars($kd['nama_kondisi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ruangan Penyimpanan</label>
                        <select name="id_ruangan" required>
                            <?php foreach ($ruangan as $r): ?>
                                <option value="<?= $r['id_ruangan'] ?>"><?= htmlspecialchars($r['kode_ruangan'] . ' - ' . $r['nama_ruangan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label>Supplier / Vendor</label>
                        <select name="id_supplier" required>
                            <?php foreach ($supplier as $s): ?>
                                <option value="<?= $s['id_supplier'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" name="tambah_barang" class="btn">Simpan ke Katalog</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    const searchInput = document.getElementById('searchKatalog');
    const kategoriSelect = document.getElementById('filterKategori');
    const filterButtons = document.querySelectorAll('[data-status-filter]');
    const rows = document.querySelectorAll('.katalog-row');
    const emptyEl = document.getElementById('emptyKatalog');
    const countEl = document.getElementById('jumlahTampil');

    let activeStatus = <?= json_encode($initialStatus) ?>;

    function applyFilter() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const kat = kategoriSelect.value;
        let visible = 0;

        rows.forEach(function (row) {
            const matchesSearch = !q || row.dataset.search.includes(q);
            const matchesKat = kat === 'all' || row.dataset.kategori === kat;
            const matchesStatus = activeStatus === 'all' || row.dataset.status === activeStatus;

            const show = matchesSearch && matchesKat && matchesStatus;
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
            activeStatus = btn.getAttribute('data-status-filter');
            applyFilter();
        });
    });

    searchInput.addEventListener('input', applyFilter);
    kategoriSelect.addEventListener('change', applyFilter);
    applyFilter();
})();
</script>

<?php include 'includes/footer.php'; ?>
