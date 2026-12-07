USE sistem_peminjaman;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Kosongkan tabel agar file ini bisa dijalankan ulang (idempotent)
TRUNCATE TABLE pengembalian;
TRUNCATE TABLE detail_peminjaman;
TRUNCATE TABLE peminjaman;
TRUNCATE TABLE aset;
TRUNCATE TABLE pengguna;
TRUNCATE TABLE kategori_aset;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO kategori_aset (id_kategori, nama_kategori, tipe_aset, denda_terlambat) VALUES
(1,  'Ruang Kelas & Lab',          'Prasarana', 0.00),
(2,  'Auditorium & Hall',          'Prasarana', 0.00),
(3,  'Lapangan & Open Area',       'Prasarana', 0.00),
(4,  'Ruang Rapat & Diskusi',      'Prasarana', 0.00),
(5,  'Proyektor & Visual',         'Sarana',    30000.00),
(6,  'Sound System & Audio',       'Sarana',    40000.00),
(7,  'Perangkat Komputasi',        'Sarana',    60000.00),
(8,  'Kamera & Videografi',        'Sarana',    75000.00),
(9,  'Kursi & Bangku Event',       'Sarana',    5000.00),
(10, 'Meja Lipat & Booth',         'Sarana',    10000.00),
(11, 'Tenda & Gazebo',             'Sarana',    25000.00),
(12, 'Peralatan Olahraga',         'Sarana',    15000.00),
(13, 'Papan Tulis & Display Board','Sarana',    10000.00),
(14, 'Perlengkapan Kelistrikan',   'Sarana',    20000.00),
(15, 'Alat Kebersihan Event',      'Sarana',    10000.00);

INSERT INTO pengguna (id_pengguna, nim_nip, nama, email, no_hp, password, role) VALUES
(1,  '198503122010011001', 'Rizky Pratama',          '198503122010011001@upnvj.ac.id',      '081210000001', '123456789',  'admin'),
(2,  '199002152015021002', 'Dedi Kurniawan',         '199002152015021002@upnvj.ac.id',      '081210000002', '223456789',  'staf'),
(3,  '199205202016022001', 'Siti Nurhaliza',         '199205202016022001@upnvj.ac.id',      '081210000003', '323456789',  'staf'),
(4,  '199108092017011003', 'Ahmad Fauzi',            '199108092017011003@upnvj.ac.id',      '081210000004', '423456789',  'staf'),
(5,  '2510514001',         'Muhammad Attar Rahman',  '2510514001@mahasiswa.upnvj.ac.id',    '081310000005', '523456789',  'mahasiswa'),
(6,  '2510514004',         'Aina Wanda Rahmaliya',   '2510514004@mahasiswa.upnvj.ac.id',    '081310000006', '623456789',  'mahasiswa'),
(7,  '2510514016',         'Sadewo Ahza Hasiqghani', '2510514016@mahasiswa.upnvj.ac.id',    '081310000007', '723456789',  'mahasiswa'),
(8,  '2510514019',         'Khairista Akemi Suryana','2510514019@mahasiswa.upnvj.ac.id',    '081310000008', '823456789',  'mahasiswa'),
(9,  '2410312005',         'Eka Fitriani',           '2410312005@mahasiswa.upnvj.ac.id',    '081310000009', '923456789',  'mahasiswa'),
(10, '2410514006',         'Fajar Ramadhan',         '2410514006@mahasiswa.upnvj.ac.id',    '081310000010', '1023456789', 'mahasiswa'),
(11, '2410711007',         'Gita Permatasari',       '2410711007@mahasiswa.upnvj.ac.id',    '081310000011', '1123456789', 'mahasiswa'),
(12, '2410811008',         'Hafidz Maulana',         '2410811008@mahasiswa.upnvj.ac.id',    '081310000012', '1223456789', 'mahasiswa'),
(13, '198004252008121002', 'Indra Kusuma',           '198004252008121002@upnvj.ac.id',      '081210000013', '1323456789', 'dosen'),
(14, '197809172005012001', 'Maya Anggraini',         '197809172005012001@upnvj.ac.id',      '081210000014', '1423456789', 'dosen'),
(15, '198212302009011003', 'Joko Santoso',           '198212302009011003@upnvj.ac.id',      '081210000015', '1523456789', 'dosen');

INSERT INTO aset (id_aset, id_kategori, kode_aset, nama_aset, lokasi, kapasitas, jumlah_total, jumlah_tersedia) VALUES
(1,  1,  'LAB-KOM-01', 'Lab Komputer L201',                     'Gedung KHD Lt. 2',        40,  1,   1),
(2,  1,  'R-KLS-102',  'Ruang Kelas KHD.102',                   'Gedung KHD Lt. 1',        50,  1,   1),
(3,  2,  'AUD-BTI-01', 'Auditorium Bhinneka Tunggal Ika',       'Gedung Rektorat Lt. 4',   400, 1,   0),
(4,  4,  'R-RPT-FIK',  'Ruang Rapat Dekanat FIK',               'Gedung FIK Lt. 2',        25,  1,   1),
(5,  3,  'LPG-BSK-01', 'Lapangan Basket Kampus Pondok Labu',    'Area Sarpras Olahraga',   100, 1,   1),
(6,  5,  'PRJ-EPS-01', 'Proyektor Epson 3300 Lumens',           'Storage Sarpras FIK',     0,   8,   8),
(7,  7,  'LPT-MAC-01', 'MacBook Air M2 (Operasional Event)',    'Ruang Storage IT',        0,   4,   4),
(8,  8,  'CAM-SON-01', 'Kamera Mirrorless Sony Alpha A6400',    'Gudang Media Sarpras',    0,   3,   2),
(9,  6,  'SND-PRT-01', 'Portable Wireless Sound System 15 Inch','Gudang Sarpras',          0,   5,   4),
(10, 6,  'MIC-WRL-01', 'Set Microphone Wireless Clip-on',       'Gudang Sarpras',          0,   6,   6),
(11, 9,  'KRS-CHT-01', 'Kursi Lipat Chitose',                   'Gudang Utama Rektorat',   0,   250, 200),
(12, 10, 'MJA-LPT-01', 'Meja Lipat Event 120x60 cm',            'Gudang Utama Rektorat',   0,   40,  30),
(13, 11, 'TND-SRN-01', 'Tenda Sarnafil Event 3x3 m',            'Gudang Outdoor',          0,   8,   8),
(14, 12, 'VOL-MKT-01', 'Set Bola Voli & Net Molten',            'Gudang Olahraga',         0,   6,   6),
(15, 14, 'KBL-ROL-01', 'Kabel Rol Outdoor 25 Meter',            'Gudang Sarpras',          0,   10,  8);

INSERT INTO peminjaman (id_peminjaman, id_pengguna, id_petugas, keperluan, tanggal_pengajuan, tanggal_digunakan, tanggal_selesai, status) VALUES
(1,  5,  2,    'Workshop Data Science KSM Veterantech',          '2026-09-01', '2026-09-05', '2026-09-05', 'selesai'),
(2,  6,  3,    'Rapat Kerja Tahunan BEM FIK',                    '2026-09-04', '2026-09-09', '2026-09-09', 'selesai'),
(3,  13, 2,    'Pengujian Pipeline ETL & Riset Basis Data',      '2026-09-08', '2026-09-12', '2026-09-12', 'selesai'),
(4,  7,  4,    'Turnamen Futsal & Basket FIK Cup 2026',          '2026-09-10', '2026-09-16', '2026-09-18', 'selesai'),
(5,  8,  3,    'Dokumentasi & Sesi Foto Pengurus Ormawa',        '2026-09-15', '2026-09-20', '2026-09-20', 'selesai'),
(6,  9,  2,    'Pelatihan Framework Web CodeIgniter 4',          '2026-09-18', '2026-09-24', '2026-09-24', 'selesai'),
(7,  14, 4,    'Kuliah Tamu Big Data & Cloud Computing',         '2026-09-22', '2026-09-28', '2026-09-28', 'selesai'),
(8,  10, 3,    'Kompetisi Competitive Programming Kampus',       '2026-10-02', '2026-10-07', '2026-10-08', 'selesai'),
(9,  11, 2,    'Bazaar Inovasi Kewirausahaan Mahasiswa',         '2026-10-04', '2026-10-11', '2026-10-12', 'selesai'),
(10, 15, 4,    'Workshop Penyusunan Proposal PKM Futuristik',    '2026-10-06', '2026-10-14', '2026-10-14', 'selesai'),
(11, 12, 3,    'Latihan Rutin UKM Olahraga Kampus',              '2026-10-09', '2026-10-15', '2026-10-15', 'selesai'),
(12, 5,  2,    'Rapat Koordinasi Panitia Gelaraksa UPNVJ',       '2026-10-12', '2026-10-18', '2026-10-18', 'selesai'),
(13, 6,  4,    'Pelatihan Analisis Data Menggunakan Python',     '2026-10-15', '2026-10-22', '2026-10-22', 'selesai'),
(14, 13, 3,    'Seminar Nasional AI & Cyber Security',           '2026-10-18', '2026-10-25', '2026-10-26', 'selesai'),
(15, 7,  2,    'Kemah Bakti Mahasiswa di Luar Kampus',           '2026-10-22', '2026-10-29', '2026-10-30', 'selesai'),
(16, 8,  3,    'Pameran UI/UX Design & Prototyping Figma',       '2026-11-02', '2026-11-08', '2026-11-12', 'dipinjam'),
(17, 9,  2,    'Rapat Pleno Evaluasi Kurikulum Data Science',    '2026-11-06', '2026-11-13', '2026-11-13', 'disetujui'),
(18, 10, NULL, 'Kegiatan Bakti Sosial & Donor Darah Kampus',     '2026-11-09', '2026-11-18', '2026-11-18', 'diajukan'),
(19, 11, 4,    'Pentas Seni & Night Music Fest Ormawa',          '2026-11-04', '2026-11-06', '2026-11-06', 'ditolak'),
(20, 14, NULL, 'Kuliah Umum Machine Learning Benchmarking',      '2026-11-10', '2026-11-23', '2026-11-23', 'diajukan');

INSERT INTO detail_peminjaman (id_detail, id_peminjaman, id_aset, jumlah) VALUES
(1,  1,  1,  1),
(2,  1,  6,  1),
(3,  1,  10, 2),
(4,  2,  4,  1),
(5,  2,  6,  1),
(6,  3,  1,  1),
(7,  4,  5,  1),
(8,  4,  9,  1),
(9,  5,  8,  1),
(10, 6,  2,  1),
(11, 6,  6,  1),
(12, 7,  3,  1),
(13, 7,  9,  2),
(14, 8,  1,  1),
(15, 8,  7,  2),
(16, 9,  13, 4),
(17, 9,  12, 10),
(18, 9,  11, 30),
(19, 10, 2,  1),
(20, 10, 6,  1),
(21, 11, 14, 2),
(22, 12, 4,  1),
(23, 13, 1,  1),
(24, 14, 3,  1),
(25, 14, 9,  2),
(26, 14, 10, 4),
(27, 14, 15, 2),
(28, 15, 13, 3),
(29, 15, 9,  1),
(30, 16, 3,  1),
(31, 16, 12, 10),
(32, 16, 11, 50),
(33, 17, 4,  1),
(34, 18, 2,  1),
(35, 18, 11, 20),
(36, 19, 9,  2),
(37, 20, 2,  1),
(38, 20, 6,  1);

INSERT INTO pengembalian (id_pengembalian, id_peminjaman, id_petugas, tanggal_kembali, denda) VALUES
(1,  1,  2, '2026-09-05 00:00:00', 0.00),
(2,  2,  3, '2026-09-09 00:00:00', 0.00),
(3,  3,  2, '2026-09-12 00:00:00', 0.00),
(4,  4,  4, '2026-09-19 00:00:00', 40000.00),
(5,  5,  3, '2026-09-22 00:00:00', 150000.00),
(6,  6,  2, '2026-09-24 00:00:00', 0.00),
(7,  7,  4, '2026-09-28 00:00:00', 0.00),
(8,  8,  3, '2026-10-09 00:00:00', 60000.00),
(9,  9,  2, '2026-10-12 00:00:00', 0.00),
(10, 10, 4, '2026-10-14 00:00:00', 0.00),
(11, 11, 3, '2026-10-16 00:00:00', 15000.00),
(12, 12, 2, '2026-10-18 00:00:00', 0.00),
(13, 13, 4, '2026-10-22 00:00:00', 0.00),
(14, 14, 3, '2026-10-26 00:00:00', 0.00),
(15, 15, 2, '2026-11-01 00:00:00', 100000.00);

ALTER TABLE kategori_aset     AUTO_INCREMENT = 16;
ALTER TABLE pengguna          AUTO_INCREMENT = 16;
ALTER TABLE aset              AUTO_INCREMENT = 16;
ALTER TABLE peminjaman        AUTO_INCREMENT = 21;
ALTER TABLE detail_peminjaman AUTO_INCREMENT = 39;
ALTER TABLE pengembalian      AUTO_INCREMENT = 16;

SELECT 'kategori_aset' AS tabel, COUNT(*) AS jumlah_baris FROM kategori_aset
UNION ALL SELECT 'pengguna',          COUNT(*) FROM pengguna
UNION ALL SELECT 'aset',              COUNT(*) FROM aset
UNION ALL SELECT 'peminjaman',        COUNT(*) FROM peminjaman
UNION ALL SELECT 'detail_peminjaman', COUNT(*) FROM detail_peminjaman
UNION ALL SELECT 'pengembalian',      COUNT(*) FROM pengembalian;