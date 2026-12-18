-- ==========================================================
-- 1. PEMBUATAN DATABASE & USER KHUSUS (BUKAN ROOT)
-- ==========================================================
CREATE DATABASE IF NOT EXISTS db_sarpraskom CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_sarpraskom;

-- Ganti 'GANTI_PASSWORD_DB_KUAT' sebelum menjalankan script ini, lalu sesuaikan dengan config/secrets.php
CREATE USER IF NOT EXISTS 'user_sarpraskom'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_DB_KUAT';
GRANT ALL PRIVILEGES ON db_sarpraskom.* TO 'user_sarpraskom'@'localhost';
FLUSH PRIVILEGES;

-- ==========================================================
-- 2. KLASTER 1: DATA POKOK PENGGUNA & LOKASI (8 TABEL)
-- ==========================================================
CREATE TABLE mahasiswa (
    nim VARCHAR(15) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    angkatan YEAR NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE unit_organisasi (
    id_unit INT AUTO_INCREMENT PRIMARY KEY,
    nama_unit VARCHAR(100) NOT NULL UNIQUE,
    jenis_unit ENUM('Himpunan', 'UKM', 'Kepanitiaan', 'Laboratorium') NOT NULL,
    kontak VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- Relasi M:N (1) Mahasiswa <-> Unit / Organisasi
CREATE TABLE anggota_unit (
    nim VARCHAR(15) NOT NULL,
    id_unit INT NOT NULL,
    jabatan VARCHAR(50) NOT NULL DEFAULT 'Anggota',
    periode VARCHAR(20) NOT NULL,
    PRIMARY KEY (nim, id_unit),
    CONSTRAINT fk_au_mhs FOREIGN KEY (nim) REFERENCES mahasiswa(nim) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_au_unit FOREIGN KEY (id_unit) REFERENCES unit_organisasi(id_unit) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dosen (
    nidn VARCHAR(20) PRIMARY KEY,
    nama_dosen VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE petugas_sarpras (
    id_petugas INT AUTO_INCREMENT PRIMARY KEY,
    nama_petugas VARCHAR(100) NOT NULL,
    jabatan VARCHAR(50) NOT NULL,
    shift ENUM('Pagi', 'Siang', 'Full Day') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE admin_prodi (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nama_admin VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE gedung (
    id_gedung INT AUTO_INCREMENT PRIMARY KEY,
    kode_gedung VARCHAR(15) NOT NULL UNIQUE,
    nama_gedung VARCHAR(100) NOT NULL,
    lokasi VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE ruangan (
    id_ruangan INT AUTO_INCREMENT PRIMARY KEY,
    id_gedung INT NOT NULL,
    id_admin INT NOT NULL,
    kode_ruangan VARCHAR(20) NOT NULL UNIQUE,
    nama_ruangan VARCHAR(100) NOT NULL,
    kapasitas INT NOT NULL CHECK (kapasitas > 0),
    status_ruang ENUM('Tersedia', 'Dipakai', 'Perawatan') NOT NULL DEFAULT 'Tersedia',
    CONSTRAINT fk_ruang_gedung FOREIGN KEY (id_gedung) REFERENCES gedung(id_gedung) ON UPDATE CASCADE,
    CONSTRAINT fk_ruang_admin FOREIGN KEY (id_admin) REFERENCES admin_prodi(id_admin) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 3. KLASTER 2: DATA BARANG & PERAWATAN (9 TABEL)
-- ==========================================================
CREATE TABLE kategori_sarpras (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(80) NOT NULL UNIQUE,
    deskripsi TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE merk (
    id_merk INT AUTO_INCREMENT PRIMARY KEY,
    nama_merk VARCHAR(80) NOT NULL UNIQUE,
    negara_asal VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE status_kondisi (
    id_kondisi INT AUTO_INCREMENT PRIMARY KEY,
    nama_kondisi VARCHAR(50) NOT NULL UNIQUE,
    keterangan VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE supplier (
    id_supplier INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    no_telp VARCHAR(25) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE sarana_prasarana (
    kode_barang VARCHAR(25) PRIMARY KEY,
    id_kategori INT NOT NULL,
    id_merk INT NOT NULL,
    id_kondisi INT NOT NULL,
    id_ruangan INT NOT NULL,
    id_supplier INT NOT NULL,
    nama_barang VARCHAR(120) NOT NULL,
    nomor_seri VARCHAR(80) NOT NULL UNIQUE,
    tahun_pengadaan YEAR NOT NULL,
    status_ketersediaan ENUM('Tersedia', 'Dipinjam', 'Rusak', 'Dalam Perbaikan') NOT NULL DEFAULT 'Tersedia',
    CONSTRAINT fk_sp_kat FOREIGN KEY (id_kategori) REFERENCES kategori_sarpras(id_kategori),
    CONSTRAINT fk_sp_merk FOREIGN KEY (id_merk) REFERENCES merk(id_merk),
    CONSTRAINT fk_sp_kondisi FOREIGN KEY (id_kondisi) REFERENCES status_kondisi(id_kondisi),
    CONSTRAINT fk_sp_ruang FOREIGN KEY (id_ruangan) REFERENCES ruangan(id_ruangan),
    CONSTRAINT fk_sp_sup FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
) ENGINE=InnoDB;

CREATE TABLE suku_cadang (
    kode_sparepart VARCHAR(25) PRIMARY KEY,
    id_supplier INT NOT NULL,
    nama_sparepart VARCHAR(100) NOT NULL,
    stok INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
    satuan VARCHAR(20) NOT NULL,
    CONSTRAINT fk_sc_sup FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
) ENGINE=InnoDB;

CREATE TABLE jadwal_pemeliharaan (
    id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_jadwal DATE NOT NULL,
    jenis_pemeliharaan VARCHAR(100) NOT NULL,
    status_jadwal ENUM('Terjadwal', 'Selesai', 'Ditunda') NOT NULL DEFAULT 'Terjadwal'
) ENGINE=InnoDB;

-- Relasi M:N (2) Jadwal Pemeliharaan <-> Sarana Prasarana
CREATE TABLE detail_pemeliharaan (
    id_jadwal INT NOT NULL,
    kode_barang VARCHAR(25) NOT NULL,
    catatan_teknis VARCHAR(200) DEFAULT 'Pengecekan berkala',
    PRIMARY KEY (id_jadwal, kode_barang),
    CONSTRAINT fk_dp_jadwal FOREIGN KEY (id_jadwal) REFERENCES jadwal_pemeliharaan(id_jadwal) ON DELETE CASCADE,
    CONSTRAINT fk_dp_barang FOREIGN KEY (kode_barang) REFERENCES sarana_prasarana(kode_barang) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE riwayat_status_barang (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(25) NOT NULL,
    tanggal_ubah DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status_lama VARCHAR(30) NOT NULL,
    status_baru VARCHAR(30) NOT NULL,
    keterangan VARCHAR(200) NOT NULL,
    CONSTRAINT fk_rs_barang FOREIGN KEY (kode_barang) REFERENCES sarana_prasarana(kode_barang) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 4. KLASTER 3: PEMINJAMAN, KEGIATAN & PENGEMBALIAN (7 TABEL)
-- ==========================================================
CREATE TABLE kegiatan (
    id_kegiatan INT AUTO_INCREMENT PRIMARY KEY,
    id_unit INT NOT NULL,
    nama_kegiatan VARCHAR(150) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    penanggung_jawab VARCHAR(100) NOT NULL,
    CONSTRAINT fk_keg_unit FOREIGN KEY (id_unit) REFERENCES unit_organisasi(id_unit)
) ENGINE=InnoDB;

-- Relasi M:N (3) Kegiatan <-> Sarana Prasarana
CREATE TABLE kebutuhan_sarpras_kegiatan (
    id_kegiatan INT NOT NULL,
    kode_barang VARCHAR(25) NOT NULL,
    keperluan VARCHAR(150) NOT NULL,
    PRIMARY KEY (id_kegiatan, kode_barang),
    CONSTRAINT fk_ksk_keg FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan) ON DELETE CASCADE,
    CONSTRAINT fk_ksk_sp FOREIGN KEY (kode_barang) REFERENCES sarana_prasarana(kode_barang) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Relasi M:N (4) Kegiatan <-> Ruangan
CREATE TABLE penggunaan_ruang_kegiatan (
    id_kegiatan INT NOT NULL,
    id_ruangan INT NOT NULL,
    sesi_waktu VARCHAR(50) NOT NULL,
    PRIMARY KEY (id_kegiatan, id_ruangan),
    CONSTRAINT fk_prk_keg FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan) ON DELETE CASCADE,
    CONSTRAINT fk_prk_ruang FOREIGN KEY (id_ruangan) REFERENCES ruangan(id_ruangan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
    id_peminjaman INT AUTO_INCREMENT PRIMARY KEY,
    id_kegiatan INT NULL,
    nim VARCHAR(15) NULL,
    nidn VARCHAR(20) NULL,
    id_petugas INT NOT NULL,
    tanggal_ajukan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_pinjam DATE NOT NULL,
    tanggal_rencana_kembali DATE NOT NULL,
    status_peminjaman ENUM('Menunggu', 'Disetujui', 'Ditolak', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    CONSTRAINT fk_pinjam_keg FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan),
    CONSTRAINT fk_pinjam_mhs FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
    CONSTRAINT fk_pinjam_dsn FOREIGN KEY (nidn) REFERENCES dosen(nidn),
    CONSTRAINT fk_pinjam_ptg FOREIGN KEY (id_petugas) REFERENCES petugas_sarpras(id_petugas)
) ENGINE=InnoDB;

-- Relasi M:N (5) Peminjaman <-> Sarana Prasarana
CREATE TABLE detail_peminjaman_barang (
    id_peminjaman INT NOT NULL,
    kode_barang VARCHAR(25) NOT NULL,
    kondisi_awal VARCHAR(80) NOT NULL DEFAULT 'Baik',
    PRIMARY KEY (id_peminjaman, kode_barang),
    CONSTRAINT fk_dpb_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
    CONSTRAINT fk_dpb_barang FOREIGN KEY (kode_barang) REFERENCES sarana_prasarana(kode_barang)
) ENGINE=InnoDB;

-- Relasi M:N (6) Peminjaman <-> Ruangan
CREATE TABLE detail_peminjaman_ruangan (
    id_peminjaman INT NOT NULL,
    id_ruangan INT NOT NULL,
    jam_pakai VARCHAR(50) NOT NULL,
    PRIMARY KEY (id_peminjaman, id_ruangan),
    CONSTRAINT fk_dpr_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
    CONSTRAINT fk_dpr_ruang FOREIGN KEY (id_ruangan) REFERENCES ruangan(id_ruangan)
) ENGINE=InnoDB;

CREATE TABLE pengembalian (
    id_pengembalian INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL UNIQUE,
    id_petugas INT NOT NULL,
    tanggal_kembali DATE NOT NULL,
    kondisi_kembali ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik',
    catatan TEXT NULL,
    CONSTRAINT fk_kembali_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman),
    CONSTRAINT fk_kembali_ptg FOREIGN KEY (id_petugas) REFERENCES petugas_sarpras(id_petugas)
) ENGINE=InnoDB;

-- ==========================================================
-- 5. KLASTER 4: KERUSAKAN, PENGECEKAN & PERBAIKAN (6 TABEL)
-- ==========================================================
CREATE TABLE jenis_kerusakan (
    id_jenis_kerusakan INT AUTO_INCREMENT PRIMARY KEY,
    nama_jenis VARCHAR(100) NOT NULL UNIQUE,
    tingkat_keparahan ENUM('Ringan', 'Sedang', 'Berat') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE laporan_kerusakan (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(25) NOT NULL,
    nim VARCHAR(15) NULL,
    nidn VARCHAR(20) NULL,
    id_petugas INT NULL,
    tanggal_lapor DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deskripsi_kerusakan TEXT NOT NULL,
    status_laporan ENUM('Dilaporkan', 'Diperiksa', 'Dalam Perbaikan', 'Selesai', 'Tidak Layak Pakai') NOT NULL DEFAULT 'Dilaporkan',
    CONSTRAINT fk_lk_barang FOREIGN KEY (kode_barang) REFERENCES sarana_prasarana(kode_barang),
    CONSTRAINT fk_lk_mhs FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
    CONSTRAINT fk_lk_dsn FOREIGN KEY (nidn) REFERENCES dosen(nidn),
    CONSTRAINT fk_lk_ptg FOREIGN KEY (id_petugas) REFERENCES petugas_sarpras(id_petugas)
) ENGINE=InnoDB;

-- Relasi M:N (7) Laporan Kerusakan <-> Jenis Kerusakan
CREATE TABLE detail_kerusakan_laporan (
    id_laporan INT NOT NULL,
    id_jenis_kerusakan INT NOT NULL,
    lokasi_bagian VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_laporan, id_jenis_kerusakan),
    CONSTRAINT fk_dkl_lap FOREIGN KEY (id_laporan) REFERENCES laporan_kerusakan(id_laporan) ON DELETE CASCADE,
    CONSTRAINT fk_dkl_jk FOREIGN KEY (id_jenis_kerusakan) REFERENCES jenis_kerusakan(id_jenis_kerusakan)
) ENGINE=InnoDB;

CREATE TABLE pemeriksaan_kerusakan (
    id_pemeriksaan INT AUTO_INCREMENT PRIMARY KEY,
    id_laporan INT NOT NULL UNIQUE,
    id_petugas INT NOT NULL,
    tanggal_periksa DATE NOT NULL,
    hasil_diagnosa TEXT NOT NULL,
    rekomendasi ENUM('Perbaikan Mandiri', 'Ganti Suku Cadang', 'Servis Vendor', 'Penghapusan Aset') NOT NULL,
    CONSTRAINT fk_pk_lap FOREIGN KEY (id_laporan) REFERENCES laporan_kerusakan(id_laporan),
    CONSTRAINT fk_pk_ptg FOREIGN KEY (id_petugas) REFERENCES petugas_sarpras(id_petugas)
) ENGINE=InnoDB;

CREATE TABLE tindakan_perbaikan (
    id_perbaikan INT AUTO_INCREMENT PRIMARY KEY,
    id_pemeriksaan INT NOT NULL UNIQUE,
    id_petugas INT NOT NULL,
    id_supplier INT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NULL,
    tindakan TEXT NOT NULL,
    biaya DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status_perbaikan ENUM('Proses', 'Selesai', 'Gagal / Afkir') NOT NULL DEFAULT 'Proses',
    CONSTRAINT fk_tp_periksa FOREIGN KEY (id_pemeriksaan) REFERENCES pemeriksaan_kerusakan(id_pemeriksaan),
    CONSTRAINT fk_tp_ptg FOREIGN KEY (id_petugas) REFERENCES petugas_sarpras(id_petugas),
    CONSTRAINT fk_tp_sup FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
) ENGINE=InnoDB;

-- Relasi M:N (8) Tindakan Perbaikan <-> Suku Cadang
CREATE TABLE penggunaan_suku_cadang (
    id_perbaikan INT NOT NULL,
    kode_sparepart VARCHAR(25) NOT NULL,
    jumlah_pakai INT NOT NULL CHECK (jumlah_pakai > 0),
    PRIMARY KEY (id_perbaikan, kode_sparepart),
    CONSTRAINT fk_psc_perbaikan FOREIGN KEY (id_perbaikan) REFERENCES tindakan_perbaikan(id_perbaikan) ON DELETE CASCADE,
    CONSTRAINT fk_psc_sparepart FOREIGN KEY (kode_sparepart) REFERENCES suku_cadang(kode_sparepart)
) ENGINE=InnoDB;

-- ==========================================================
-- 6. FITUR NILAI TAMBAH: VIEW, TRIGGER, & STORED PROCEDURE
-- ==========================================================
CREATE OR REPLACE VIEW v_katalog_sarpras AS
SELECT 
    sp.kode_barang, sp.nama_barang, sp.nomor_seri, sp.tahun_pengadaan,
    sp.status_ketersediaan, k.nama_kategori, m.nama_merk,
    sk.nama_kondisi, r.nama_ruangan, g.nama_gedung
FROM sarana_prasarana sp
JOIN kategori_sarpras k ON sp.id_kategori = k.id_kategori
JOIN merk m ON sp.id_merk = m.id_merk
JOIN status_kondisi sk ON sp.id_kondisi = sk.id_kondisi
JOIN ruangan r ON sp.id_ruangan = r.id_ruangan
JOIN gedung g ON r.id_gedung = g.id_gedung;

DELIMITER //

-- Trigger 1: Catat otomatis ke riwayat_status_barang setiap status_ketersediaan berubah
CREATE TRIGGER trg_catat_riwayat_status
AFTER UPDATE ON sarana_prasarana
FOR EACH ROW
BEGIN
    IF OLD.status_ketersediaan <> NEW.status_ketersediaan THEN
        INSERT INTO riwayat_status_barang (kode_barang, status_lama, status_baru, keterangan)
        VALUES (NEW.kode_barang, OLD.status_ketersediaan, NEW.status_ketersediaan, 'Perubahan status otomatis oleh sistem');
    END IF;
END//

-- Trigger 2: Barang yang dilaporkan rusak otomatis berubah statusnya menjadi 'Rusak'
CREATE TRIGGER trg_laporan_rusak_status
AFTER INSERT ON laporan_kerusakan
FOR EACH ROW
BEGIN
    UPDATE sarana_prasarana
    SET status_ketersediaan = 'Rusak', id_kondisi = 3
    WHERE kode_barang = NEW.kode_barang;
END//

-- Trigger 3: Stok suku cadang otomatis berkurang saat dipakai perbaikan
CREATE TRIGGER trg_kurangi_stok_sparepart
AFTER INSERT ON penggunaan_suku_cadang
FOR EACH ROW
BEGIN
    UPDATE suku_cadang
    SET stok = stok - NEW.jumlah_pakai
    WHERE kode_sparepart = NEW.kode_sparepart;
END//

-- Stored Procedure: Proses Pengembalian & Pulihkan Status Barang
CREATE PROCEDURE sp_proses_pengembalian (
    IN p_id_peminjaman INT,
    IN p_id_petugas INT,
    IN p_tanggal_kembali DATE,
    IN p_kondisi ENUM('Baik', 'Rusak Ringan', 'Rusak Berat'),
    IN p_catatan TEXT
)
BEGIN
    INSERT INTO pengembalian (id_peminjaman, id_petugas, tanggal_kembali, kondisi_kembali, catatan)
    VALUES (p_id_peminjaman, p_id_petugas, p_tanggal_kembali, p_kondisi, p_catatan);

    UPDATE peminjaman SET status_peminjaman = 'Selesai' WHERE id_peminjaman = p_id_peminjaman;

    UPDATE sarana_prasarana sp
    JOIN detail_peminjaman_barang dpb ON sp.kode_barang = dpb.kode_barang
    SET sp.status_ketersediaan = IF(p_kondisi = 'Baik', 'Tersedia', 'Rusak')
    WHERE dpb.id_peminjaman = p_id_peminjaman;
END//

DELIMITER ;