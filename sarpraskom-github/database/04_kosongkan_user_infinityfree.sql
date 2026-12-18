-- ==========================================================
-- SCRIPT MENGOSONGKAN DATA USER UPI & TRANSAKSI TERKAIT
-- Jalankan di phpMyAdmin InfinityFree (Tab SQL) pada database Anda.
-- Data master (admin_prodi, petugas_sarpras, sarana_prasarana,
-- kategori, merk, ruangan, gedung, dll.) TETAP DIPERTAHANKAN.
-- ==========================================================

-- 1. Hapus data turunan laporan kerusakan (agar tidak terblokir Foreign Key)
DELETE FROM penggunaan_suku_cadang;
DELETE FROM tindakan_perbaikan;
DELETE FROM pemeriksaan_kerusakan;
DELETE FROM detail_kerusakan_laporan;
DELETE FROM laporan_kerusakan;

-- 2. Hapus data turunan peminjaman & pengembalian
DELETE FROM pengembalian;
DELETE FROM detail_peminjaman_ruangan;
DELETE FROM detail_peminjaman_barang;
DELETE FROM peminjaman;

-- 3. Hapus data keanggotaan unit mahasiswa & riwayat status barang
DELETE FROM anggota_unit;
DELETE FROM riwayat_status_barang;

-- 4. Kosongkan seluruh akun user UPI (Mahasiswa & Dosen)
DELETE FROM mahasiswa;
DELETE FROM dosen;

-- 5. Kembalikan status seluruh barang agar siap dipinjam
UPDATE sarana_prasarana
SET status_ketersediaan = 'Tersedia',
    id_kondisi = IF(id_kondisi > 2, 2, id_kondisi);

-- 6. Reset nomor urut ID transaksi agar mulai dari #1 lagi
ALTER TABLE peminjaman AUTO_INCREMENT = 1;
ALTER TABLE pengembalian AUTO_INCREMENT = 1;
ALTER TABLE laporan_kerusakan AUTO_INCREMENT = 1;
ALTER TABLE pemeriksaan_kerusakan AUTO_INCREMENT = 1;
ALTER TABLE tindakan_perbaikan AUTO_INCREMENT = 1;
ALTER TABLE riwayat_status_barang AUTO_INCREMENT = 1;
