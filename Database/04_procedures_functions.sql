
USE sistem_peminjaman;

DELIMITER //

-- =========================================
-- FUNCTION 1: Mengecek ketersediaan aset
-- =========================================

DROP FUNCTION IF EXISTS fn_status_ketersediaan_aset//

CREATE FUNCTION fn_status_ketersediaan_aset(
    p_id_aset INT
)
RETURNS VARCHAR(30)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_stok INT DEFAULT NULL;
    DECLARE v_status VARCHAR(30);

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_stok = NULL;

    SELECT jumlah_tersedia
    INTO v_stok
    FROM aset
    WHERE id_aset = p_id_aset;

    IF v_stok IS NULL THEN
        SET v_status = 'Aset tidak ditemukan';
    ELSEIF v_stok > 0 THEN
        SET v_status = 'Tersedia';
    ELSE
        SET v_status = 'Tidak tersedia';
    END IF;

    RETURN v_status;
END//


-- =========================================
-- FUNCTION 2: Menghitung peminjaman pengguna
-- =========================================

DROP FUNCTION IF EXISTS fn_total_peminjaman_user//

CREATE FUNCTION fn_total_peminjaman_user(
    p_id_pengguna INT
)
RETURNS INT
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_total
    FROM peminjaman
    WHERE id_pengguna = p_id_pengguna;

    RETURN v_total;
END//


-- =========================================
-- FUNCTION 3: Menghitung denda keterlambatan
-- =========================================

DROP FUNCTION IF EXISTS fn_hitung_denda//

CREATE FUNCTION fn_hitung_denda(
    p_id_peminjaman INT,
    p_tanggal_kembali DATETIME
)
RETURNS DECIMAL(10,2)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total_denda DECIMAL(10,2) DEFAULT 0;

    SELECT COALESCE(
        SUM(
            GREATEST(
                DATEDIFF(
                    DATE(p_tanggal_kembali),
                    p.tanggal_selesai
                ),
                0
            ) * ka.denda_terlambat * dp.jumlah
        ),
        0
    )
    INTO v_total_denda
    FROM peminjaman p
    JOIN detail_peminjaman dp
        ON p.id_peminjaman = dp.id_peminjaman
    JOIN aset a
        ON dp.id_aset = a.id_aset
    JOIN kategori_aset ka
        ON a.id_kategori = ka.id_kategori
    WHERE p.id_peminjaman = p_id_peminjaman;

    RETURN v_total_denda;
END//


-- =========================================
-- PROCEDURE 1: Menyetujui peminjaman
-- =========================================

DROP PROCEDURE IF EXISTS sp_setujui_peminjaman//

CREATE PROCEDURE sp_setujui_peminjaman(
    IN p_id_peminjaman INT,
    IN p_id_petugas INT
)
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_jumlah_detail INT DEFAULT 0;
    DECLARE v_jumlah_valid INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status
    INTO v_status
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'diajukan' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Peminjaman tidak ditemukan atau sudah diproses';
    END IF;

    SELECT COUNT(*)
    INTO v_jumlah_detail
    FROM detail_peminjaman
    WHERE id_peminjaman = p_id_peminjaman;

    SELECT COUNT(*)
    INTO v_jumlah_valid
    FROM detail_peminjaman dp
    JOIN aset a
        ON dp.id_aset = a.id_aset
    WHERE dp.id_peminjaman = p_id_peminjaman
      AND a.jumlah_tersedia >= dp.jumlah;

    IF v_jumlah_detail = 0 OR v_jumlah_detail <> v_jumlah_valid THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok aset tidak mencukupi';
    END IF;

    UPDATE aset a
    JOIN detail_peminjaman dp
        ON a.id_aset = dp.id_aset
    SET a.jumlah_tersedia = a.jumlah_tersedia - dp.jumlah
    WHERE dp.id_peminjaman = p_id_peminjaman;

    UPDATE peminjaman
    SET status = 'disetujui',
        id_petugas = p_id_petugas
    WHERE id_peminjaman = p_id_peminjaman;

    COMMIT;
END//


-- =========================================
-- PROCEDURE 2: Memproses pengembalian
-- =========================================

DROP PROCEDURE IF EXISTS sp_proses_pengembalian//

CREATE PROCEDURE sp_proses_pengembalian(
    IN p_id_peminjaman INT,
    IN p_id_petugas INT,
    IN p_tanggal_kembali DATETIME
)
BEGIN
    DECLARE v_status VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status
    INTO v_status
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status NOT IN ('disetujui', 'dipinjam') THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Peminjaman tidak dapat diproses untuk pengembalian';
    END IF;

    INSERT INTO pengembalian (
        id_peminjaman,
        id_petugas,
        tanggal_kembali,
        denda
    )
    VALUES (
        p_id_peminjaman,
        p_id_petugas,
        p_tanggal_kembali,
        0
    );

    COMMIT;
END//


-- =========================================
-- PROCEDURE 3: Menampilkan riwayat peminjaman
-- =========================================

DROP PROCEDURE IF EXISTS sp_riwayat_peminjaman_user//

CREATE PROCEDURE sp_riwayat_peminjaman_user(
    IN p_id_pengguna INT
)
BEGIN
    SELECT
        p.id_peminjaman,
        p.keperluan,
        p.tanggal_pengajuan,
        p.tanggal_digunakan,
        p.tanggal_selesai,
        p.status,
        GROUP_CONCAT(
            CONCAT(a.nama_aset, ' (', dp.jumlah, ')')
            SEPARATOR ', '
        ) AS daftar_aset
    FROM peminjaman p
    LEFT JOIN detail_peminjaman dp
        ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN aset a
        ON dp.id_aset = a.id_aset
    WHERE p.id_pengguna = p_id_pengguna
    GROUP BY
        p.id_peminjaman,
        p.keperluan,
        p.tanggal_pengajuan,
        p.tanggal_digunakan,
        p.tanggal_selesai,
        p.status
    ORDER BY p.id_peminjaman DESC;
END//

DELIMITER ;
