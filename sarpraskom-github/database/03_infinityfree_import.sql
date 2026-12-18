-- ==========================================================
-- FILE IMPORT DATABASE KHUSUS INFINITYFREE (SCHEMA + SEED)
-- Catatan: Tanpa CREATE DATABASE, CREATE USER, VIEW, TRIGGER,
-- dan STORED PROCEDURE agar lolos batasan hak akses InfinityFree.
-- Seluruh logika view/trigger/procedure sudah ditangani oleh PHP.
-- ==========================================================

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



-- Data Master (Tanpa akun user Mahasiswa/Dosen agar mulai kosong)
INSERT INTO unit_organisasi (nama_unit, jenis_unit, kontak) VALUES
('Kemakom UPI', 'Himpunan', '081200001111'),
('Panitia P2M Pilkom', 'Kepanitiaan', '081200002222'),
('Komunitas Robotika Pilkom', 'UKM', '081200003333'),
('Asisten Lab Komputasi', 'Laboratorium', '081200004444'),
('Panitia Dinamik', 'Kepanitiaan', '081200005555');

INSERT INTO petugas_sarpras (nama_petugas, jabatan, shift) VALUES
('Kang Dedi', 'Laboran Utama', 'Pagi'),
('Teh Sari', 'Staf Inventaris', 'Siang'),
('Pak Ujang', 'Teknisi Jaringan', 'Full Day'),
('Mas Arif', 'Laboran Multimedia', 'Pagi'),
('Pak Herman', 'Koordinator Sarpras', 'Full Day');

INSERT INTO admin_prodi (nama_admin, username, email) VALUES
('Admin Pilkom 1', 'admin_pilkom1', 'admin1.pilkom@upi.edu'),
('Admin Pilkom 2', 'admin_pilkom2', 'admin2.pilkom@upi.edu'),
('Operator Akademik', 'op_akademik', 'akademik.pilkom@upi.edu'),
('Admin Lab Terpadu', 'admin_lab', 'lab.pilkom@upi.edu'),
('Sekretariat Prodi', 'sekre_pilkom', 'sekre.pilkom@upi.edu');

INSERT INTO gedung (kode_gedung, nama_gedung, lokasi) VALUES
('FPMIPA-A', 'Gedung JICA FPMIPA A', 'Jl. Dr. Setiabudhi No. 229'),
('FPMIPA-B', 'Gedung FPMIPA B', 'Jl. Dr. Setiabudhi No. 229'),
('FPMIPA-C', 'Gedung Ilmu Komputer (FPMIPA C)', 'Jl. Dr. Setiabudhi No. 229'),
('LAB-TERPADU', 'Gedung Lab Terpadu', 'Kampus UPI Bumi Siliwangi'),
('ISOLA-ANNEX', 'Gedung Penunjang Kegiatan', 'Kawasan Isola UPI');

INSERT INTO ruangan (id_gedung, id_admin, kode_ruangan, nama_ruangan, kapasitas, status_ruang) VALUES
(3, 1, 'C-201', 'Lab Pemrograman Dasar', 40, 'Tersedia'),
(3, 4, 'C-202', 'Lab Jaringan & Basis Data', 40, 'Tersedia'),
(3, 4, 'C-301', 'Lab Multimedia & AI', 35, 'Tersedia'),
(3, 5, 'C-105', 'Ruang Rapat Prodi', 25, 'Tersedia'),
(3, 1, 'C-305', 'Ruang Gudang Sarpras', 15, 'Tersedia');

INSERT INTO kategori_sarpras (nama_kategori, deskripsi) VALUES
('Proyektor & Display', 'Perangkat proyeksi visual dan layar presentasi'),
('Komputer & Laptop', 'Unit PC praktikum dan laptop operasional'),
('Audio & Multimedia', 'Mikrofon, speaker, kamera, dan mixer audio'),
('Jaringan & Server', 'Router, switch, access point, dan kabel tester'),
('Perangkat IoT & Robotika', 'Mikrokontroler, sensor, dan kit praktikum');

INSERT INTO merk (nama_merk, negara_asal) VALUES
('Epson', 'Jepang'),
('Asus', 'Taiwan'),
('Logitech', 'Swiss'),
('MikroTik', 'Latvia'),
('Sony', 'Jepang');

INSERT INTO status_kondisi (nama_kondisi, keterangan) VALUES
('Sangat Baik', 'Kondisi baru atau performa 100% normal'),
('Baik', 'Layak pakai dengan pemakaian wajar'),
('Rusak Ringan', 'Perlu kalibrasi atau penggantian komponen kecil'),
('Rusak Berat', 'Tidak dapat beroperasi, butuh servis mendalam'),
('Afkir', 'Tidak layak pakai / dihapuskan');

INSERT INTO supplier (nama_supplier, alamat, no_telp, email) VALUES
('CV Mitra Teknologi Bandung', 'Jl. Soekarno Hatta No. 112, Bandung', '022-7301122', 'sales@mitratek.co.id'),
('PT Nusantara Komputer', 'BEC Lt. 2 Blok A, Bandung', '022-4208899', 'order@nusakom.id'),
('Toko Elektronik Jaya', 'Jl. ABC No. 45, Bandung', '022-4231100', 'cs@elektronikjaya.com'),
('CV Jaringan Prima', 'Jl. Buah Batu No. 88, Bandung', '022-7319988', 'info@jaringanprima.id'),
('PT Audio Visual Indonesia', 'Jl. Pasteur No. 50, Bandung', '022-2034455', 'support@avindo.co.id');

INSERT INTO sarana_prasarana VALUES
('BRG-001', 1, 1, 1, 5, 1, 'Proyektor Epson EB-X500', 'SN-EPS-001', 2024, 'Tersedia'),
('BRG-002', 1, 1, 2, 5, 1, 'Proyektor Epson EB-E01', 'SN-EPS-002', 2023, 'Tersedia'),
('BRG-003', 2, 2, 1, 1, 2, 'Laptop Asus Vivobook Pro', 'SN-ASU-003', 2025, 'Tersedia'),
('BRG-004', 3, 5, 1, 3, 5, 'Kamera Mirrorless Sony A6400', 'SN-SNY-004', 2024, 'Tersedia'),
('BRG-005', 4, 4, 2, 2, 4, 'Router MikroTik RB4011', 'SN-MKT-005', 2023, 'Tersedia'),
('BRG-006', 3, 3, 2, 5, 3, 'Webcam Logitech C922 Pro', 'SN-LOG-006', 2024, 'Tersedia'),
('BRG-007', 2, 2, 1, 2, 2, 'PC Workstation Lab 2', 'SN-ASU-007', 2025, 'Tersedia');

INSERT INTO suku_cadang VALUES
('SP-001', 1, 'Lampu Proyektor Epson ELPLP97', 6, 'Unit'),
('SP-002', 2, 'Adaptor Charger Asus 90W', 10, 'Pcs'),
('SP-003', 3, 'Kabel HDMI 10 Meter Braided', 15, 'Pcs'),
('SP-004', 5, 'Baterai Kamera NP-FW50', 8, 'Pcs'),
('SP-005', 4, 'Konektor RJ45 Cat6 (Pack 50)', 12, 'Pack');

INSERT INTO jadwal_pemeliharaan (tanggal_jadwal, jenis_pemeliharaan, status_jadwal) VALUES
('2026-12-10', 'Pembersihan Filter Proyektor', 'Terjadwal'),
('2026-12-12', 'Update OS & Software Lab', 'Terjadwal'),
('2026-11-20', 'Kalibrasi Lensa Kamera', 'Selesai'),
('2026-11-25', 'Audit Router & Switch Lab', 'Selesai'),
('2026-12-15', 'Pengecekan Kelistrikan Gudang', 'Terjadwal');

INSERT INTO detail_pemeliharaan VALUES
(1, 'BRG-001', 'Cek jam lampu proyektor'),
(1, 'BRG-002', 'Bersihkan debu ventilasi'),
(2, 'BRG-003', 'Instalasi XAMPP & MySQL'),
(3, 'BRG-004', 'Pembersihan sensor kamera'),
(4, 'BRG-005', 'Backup konfigurasi firewall');

INSERT INTO kegiatan (id_unit, nama_kegiatan, tanggal_mulai, tanggal_selesai, penanggung_jawab) VALUES
(1, 'Workshop Basis Data Terapan', '2026-11-01', '2026-11-02', 'Muhammad Aqsah'),
(2, 'Pelatihan Literasi Digital Desa', '2026-11-05', '2026-11-06', 'Rina Nuraini'),
(3, 'Kontes Robot Line Follower', '2026-11-10', '2026-11-11', 'Fajar Ramadhan'),
(4, 'Responsi Praktikum Struktur Data', '2026-11-15', '2026-11-15', 'Nadia Putri'),
(5, 'Seminar Nasional Dinamik', '2026-11-20', '2026-11-21', 'Dimas Pratama');

INSERT INTO kebutuhan_sarpras_kegiatan VALUES
(1, 'BRG-001', 'Presentasi pemateri utama'),
(2, 'BRG-002', 'Penyuluhan masyarakat'),
(3, 'BRG-004', 'Dokumentasi pertandingan'),
(4, 'BRG-003', 'Live coding asisten'),
(5, 'BRG-006', 'Live streaming seminar');

INSERT INTO penggunaan_ruang_kegiatan VALUES
(1, 2, '08:00 - 15:00'),
(2, 4, '09:00 - 12:00'),
(3, 1, '08:00 - 17:00'),
(4, 1, '13:00 - 16:00'),
(5, 3, '08:00 - 16:00');

-- Master Jenis Kerusakan (diperlukan untuk pilihan form Lapor Kerusakan)
INSERT INTO jenis_kerusakan (nama_jenis, tingkat_keparahan) VALUES
('Lampu Proyektor Redup / Mati', 'Sedang'),
('Port HDMI / USB Longgar', 'Ringan'),
('Baterai Drop / Tidak Mengisi', 'Ringan'),
('Overheat & Mati Mendadak', 'Berat'),
('Kerusakan Firmware / Sistem', 'Sedang');
