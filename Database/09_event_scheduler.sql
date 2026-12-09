SET GLOBAL event_scheduler = ON;

SHOW VARIABLES LIKE 'event_scheduler';

-- Tabel untuk Event 1 (Rekap Harian)
CREATE TABLE rekap_harian (
    id_rekap INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_rekap DATE NOT NULL UNIQUE,
    total_transaksi INT DEFAULT 0,
    total_denda DECIMAL(12,2) DEFAULT 0.00,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel untuk Event 2 (Arsip Peminjaman)
CREATE TABLE arsip_peminjaman (
    id_peminjaman INT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_petugas INT NULL,
    keperluan TEXT NOT NULL,
    tanggal_pengajuan DATE NOT NULL,
    tanggal_digunakan DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    status ENUM('diajukan', 'disetujui', 'dipinjam', 'selesai', 'ditolak') NOT NULL,
    tanggal_diarsipkan TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

DELIMITER $$

CREATE EVENT evt_rekap_harian_peminjaman
ON SCHEDULE EVERY 1 DAY
STARTS CONCAT(CURDATE(), ' 23:59:00')
DO
BEGIN
    DECLARE v_total_transaksi INT DEFAULT 0;
    DECLARE v_total_denda DECIMAL(12,2) DEFAULT 0.00;

    -- Hitung total transaksi peminjaman pada hari ini
    SELECT COUNT(*) INTO v_total_transaksi
    FROM peminjaman
    WHERE tanggal_pengajuan = CURDATE();

    -- Hitung total denda dari pengembalian pada hari ini
    SELECT COALESCE(SUM(denda), 0.00) INTO v_total_denda
    FROM pengembalian
    WHERE DATE(tanggal_kembali) = CURDATE();

    -- Masukkan ke tabel rekap (update jika tanggal hari ini sudah ada)
    INSERT INTO rekap_harian (tanggal_rekap, total_transaksi, total_denda)
    VALUES (CURDATE(), v_total_transaksi, v_total_denda)
    ON DUPLICATE KEY UPDATE
        total_transaksi = v_total_transaksi,
        total_denda = v_total_denda,
        dibuat_pada = CURRENT_TIMESTAMP;
END$$

DELIMITER ;


DELIMITER $$

CREATE EVENT evt_arsip_peminjaman_lama
ON SCHEDULE EVERY 1 DAY
STARTS CONCAT(CURDATE() + INTERVAL 1 DAY, ' 00:05:00')
DO
BEGIN
    -- 1. Salin data yang memenuhi syarat ke tabel arsip_peminjaman
    INSERT INTO arsip_peminjaman (
        id_peminjaman, id_pengguna, id_petugas, keperluan, 
        tanggal_pengajuan, tanggal_digunakan, tanggal_selesai, status
    )
    SELECT 
        id_peminjaman, id_pengguna, id_petugas, keperluan, 
        tanggal_pengajuan, tanggal_digunakan, tanggal_selesai, status
    FROM peminjaman
    WHERE status = 'selesai' 
      AND DATEDIFF(CURDATE(), tanggal_selesai) > 30;

    -- 2. Hapus data yang sudah diarsipkan dari tabel utama peminjaman
    DELETE FROM peminjaman
    WHERE status = 'selesai' 
      AND DATEDIFF(CURDATE(), tanggal_selesai) > 30;
END$$

DELIMITER ;
