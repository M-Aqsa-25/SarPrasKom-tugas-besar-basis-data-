USE db_sarpraskom;

-- Data Master (Minimal 5 baris)
INSERT INTO mahasiswa VALUES
('2507583', 'Muhammad Aqsah Aufasyaif', 2025, 'aqsah@upi.edu', '081234567801'),
('2501102', 'Rina Nuraini', 2025, 'rina.n@upi.edu', '081234567802'),
('2403310', 'Fajar Ramadhan', 2024, 'fajar.r@upi.edu', '081234567803'),
('2405521', 'Nadia Putri', 2024, 'nadia.p@upi.edu', '081234567804'),
('2308812', 'Dimas Pratama', 2023, 'dimas.p@upi.edu', '081234567805');

INSERT INTO unit_organisasi (nama_unit, jenis_unit, kontak) VALUES
('Kemakom UPI', 'Himpunan', '081200001111'),
('Panitia P2M Pilkom', 'Kepanitiaan', '081200002222'),
('Komunitas Robotika Pilkom', 'UKM', '081200003333'),
('Asisten Lab Komputasi', 'Laboratorium', '081200004444'),
('Panitia Dinamik', 'Kepanitiaan', '081200005555');

INSERT INTO anggota_unit VALUES
('2507583', 1, 'Staf Kominfo', '2026/2027'),
('2507583', 5, 'Divisi Teknis', '2026'),
('2501102', 1, 'Sekretaris', '2026/2027'),
('2403310', 3, 'Ketua', '2026/2027'),
('2405521', 4, 'Koordinator Lab', '2026/2027');

INSERT INTO dosen VALUES
('0012048501', 'Dr. Budi Santoso, M.Kom.', 'budi.s@upi.edu', '081311110001'),
('0023088802', 'Siti Aminah, M.T.', 'siti.a@upi.edu', '081311110002'),
('0015019003', 'Hendra Wijaya, M.Cs.', 'hendra.w@upi.edu', '081311110003'),
('0009118204', 'Dr. Rini Kusuma, M.Pd.', 'rini.k@upi.edu', '081311110004'),
('0030058705', 'Agus Setiawan, M.Kom.', 'agus.s@upi.edu', '081311110005');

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

-- ==========================================================
-- DATA TRANSAKSI PEMINJAMAN (20 BARIS SESUAI KETENTUAN)
-- ==========================================================
INSERT INTO peminjaman (id_kegiatan, nim, nidn, id_petugas, tanggal_ajukan, tanggal_pinjam, tanggal_rencana_kembali, status_peminjaman) VALUES
(1, '2507583', NULL, 1, '2026-10-30 09:00:00', '2026-11-01', '2026-11-02', 'Selesai'),
(2, '2501102', NULL, 2, '2026-11-03 10:15:00', '2026-11-05', '2026-11-06', 'Selesai'),
(3, '2403310', NULL, 4, '2026-11-08 11:00:00', '2026-11-10', '2026-11-11', 'Selesai'),
(4, '2405521', NULL, 1, '2026-11-13 08:30:00', '2026-11-15', '2026-11-15', 'Selesai'),
(5, '2308812', NULL, 5, '2026-11-18 14:20:00', '2026-11-20', '2026-11-21', 'Selesai'),
(NULL, NULL, '0012048501', 1, '2026-11-21 07:45:00', '2026-11-22', '2026-11-22', 'Selesai'),
(NULL, NULL, '0023088802', 2, '2026-11-22 09:10:00', '2026-11-23', '2026-11-23', 'Selesai'),
(NULL, '2507583', NULL, 3, '2026-11-23 13:00:00', '2026-11-24', '2026-11-25', 'Selesai'),
(NULL, '2501102', NULL, 1, '2026-11-24 10:00:00', '2026-11-25', '2026-11-26', 'Selesai'),
(NULL, NULL, '0015019003', 4, '2026-11-25 08:00:00', '2026-11-26', '2026-11-26', 'Selesai'),
(1, '2507583', NULL, 1, '2026-11-26 09:30:00', '2026-11-27', '2026-11-28', 'Selesai'),
(2, '2403310', NULL, 2, '2026-11-27 11:45:00', '2026-11-28', '2026-11-29', 'Selesai'),
(NULL, NULL, '0009118204', 5, '2026-11-28 08:15:00', '2026-11-29', '2026-11-29', 'Selesai'),
(3, '2405521', NULL, 3, '2026-11-29 14:00:00', '2026-11-30', '2026-12-01', 'Selesai'),
(NULL, '2308812', NULL, 1, '2026-11-30 15:10:00', '2026-12-01', '2026-12-02', 'Selesai'),
(4, '2507583', NULL, 2, '2026-12-01 09:00:00', '2026-12-02', '2026-12-03', 'Selesai'),
(NULL, NULL, '0030058705', 4, '2026-12-02 10:20:00', '2026-12-03', '2026-12-03', 'Selesai'),
(5, '2501102', NULL, 1, '2026-12-03 11:00:00', '2026-12-04', '2026-12-05', 'Selesai'),
(NULL, '2403310', NULL, 3, '2026-12-04 13:30:00', '2026-12-05', '2026-12-06', 'Disetujui'),
(NULL, '2507583', NULL, 1, '2026-12-05 16:00:00', '2026-12-06', '2026-12-07', 'Menunggu');

INSERT INTO detail_peminjaman_barang VALUES
(1, 'BRG-001', 'Baik'), (2, 'BRG-002', 'Baik'), (3, 'BRG-004', 'Baik'), (4, 'BRG-003', 'Baik'),
(5, 'BRG-006', 'Baik'), (6, 'BRG-001', 'Baik'), (7, 'BRG-002', 'Baik'), (8, 'BRG-005', 'Baik'),
(9, 'BRG-003', 'Baik'), (10, 'BRG-004', 'Baik'), (11, 'BRG-001', 'Baik'), (12, 'BRG-002', 'Baik'),
(13, 'BRG-006', 'Baik'), (14, 'BRG-005', 'Baik'), (15, 'BRG-003', 'Baik'), (16, 'BRG-001', 'Baik'),
(17, 'BRG-004', 'Baik'), (18, 'BRG-002', 'Baik'), (19, 'BRG-005', 'Baik'), (20, 'BRG-003', 'Baik');

INSERT INTO detail_peminjaman_ruangan VALUES
(1, 2, '08:00 - 15:00'), (2, 4, '09:00 - 12:00'), (3, 1, '08:00 - 17:00'),
(4, 1, '13:00 - 16:00'), (5, 3, '08:00 - 16:00');

INSERT INTO pengembalian (id_peminjaman, id_petugas, tanggal_kembali, kondisi_kembali, catatan) VALUES
(1, 1, '2026-11-02', 'Baik', 'Lengkap beserta tas dan kabel'),
(2, 2, '2026-11-06', 'Baik', 'Tepat waktu'),
(3, 4, '2026-11-11', 'Baik', 'Baterai penuh'),
(4, 1, '2026-11-15', 'Baik', 'Aman'),
(5, 5, '2026-11-21', 'Baik', 'Kabel tergulung rapi');

-- ==========================================================
-- DATA TRANSAKSI KERUSAKAN & PERBAIKAN
-- ==========================================================
INSERT INTO jenis_kerusakan (nama_jenis, tingkat_keparahan) VALUES
('Lampu Proyektor Redup / Mati', 'Sedang'),
('Port HDMI / USB Longgar', 'Ringan'),
('Baterai Drop / Tidak Mengisi', 'Ringan'),
('Overheat & Mati Mendadak', 'Berat'),
('Kerusakan Firmware / Sistem', 'Sedang');

INSERT INTO laporan_kerusakan (kode_barang, nim, nidn, id_petugas, tanggal_lapor, deskripsi_kerusakan, status_laporan) VALUES
('BRG-002', '2507583', NULL, NULL, '2026-11-07 10:00:00', 'Tampilan proyektor mulai redup dan berkedip saat dipakai kuliah', 'Selesai'),
('BRG-006', NULL, '0012048501', NULL, '2026-11-12 13:20:00', 'Kabel USB webcam terdeteksi putus-putus di laptop', 'Selesai'),
('BRG-004', '2403310', NULL, NULL, '2026-11-18 15:00:00', 'Baterai cepat habis dalam 15 menit perekaman', 'Selesai'),
('BRG-005', NULL, NULL, 3, '2026-11-25 09:30:00', 'Port ether2 tidak menyala indikator LED-nya', 'Dalam Perbaikan'),
('BRG-001', '2501102', NULL, NULL, '2026-12-04 11:00:00', 'Port HDMI 1 tidak menampilkan sinyal gambar', 'Diperiksa');

-- Kembalikan status barang yang laporannya sudah 'Selesai' menjadi 'Tersedia'
UPDATE sarana_prasarana SET status_ketersediaan = 'Tersedia', id_kondisi = 2 WHERE kode_barang IN ('BRG-002', 'BRG-006', 'BRG-004');
UPDATE sarana_prasarana SET status_ketersediaan = 'Dalam Perbaikan' WHERE kode_barang = 'BRG-005';

INSERT INTO detail_kerusakan_laporan VALUES
(1, 1, 'Modul Lampu Proyektor'),
(2, 2, 'Konektor USB'),
(3, 3, 'Kompartemen Baterai'),
(4, 2, 'Port Ether2'),
(5, 2, 'Panel Input Belakang');

INSERT INTO pemeriksaan_kerusakan (id_laporan, id_petugas, tanggal_periksa, hasil_diagnosa, rekomendasi) VALUES
(1, 3, '2026-11-08', 'Jam pakai lampu sudah melewati 3000 jam', 'Ganti Suku Cadang'),
(2, 3, '2026-11-13', 'Kabel ekstensi bawaan aus', 'Ganti Suku Cadang'),
(3, 4, '2026-11-19', 'Sel baterai lithium sudah menggembung', 'Ganti Suku Cadang'),
(4, 3, '2026-11-26', 'IC regulator port ether2 perlu diservis', 'Servis Vendor'),
(5, 3, '2026-12-05', 'Pin konektor HDMI bengkok', 'Perbaikan Mandiri');

INSERT INTO tindakan_perbaikan (id_pemeriksaan, id_petugas, id_supplier, tanggal_mulai, tanggal_selesai, tindakan, biaya, status_perbaikan) VALUES
(1, 3, 1, '2026-11-08', '2026-11-09', 'Penggantian unit lampu ELPLP97 baru', 850000.00, 'Selesai'),
(2, 3, 3, '2026-11-13', '2026-11-13', 'Pemasangan kabel ekstensi HDMI/USB baru', 120000.00, 'Selesai'),
(3, 4, 5, '2026-11-19', '2026-11-20', 'Penggantian baterai NP-FW50', 350000.00, 'Selesai'),
(4, 3, 4, '2026-11-27', NULL, 'Dikirim ke teknisi mitra MikroTik Bandung', 450000.00, 'Proses'),
(5, 3, NULL, '2026-12-05', NULL, 'Pembersihan & pelurusan pin konektor', 0.00, 'Proses');

INSERT INTO penggunaan_suku_cadang VALUES
(1, 'SP-001', 1),
(2, 'SP-003', 1),
(3, 'SP-004', 1);