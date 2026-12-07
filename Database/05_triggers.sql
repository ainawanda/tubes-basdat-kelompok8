USE sistem_peminjaman;

DROP TRIGGER IF EXISTS trg_before_insert_detail_peminjaman;
DROP TRIGGER IF EXISTS trg_before_insert_pengembalian;
DROP TRIGGER IF EXISTS trg_after_insert_pengembalian;
DROP TRIGGER IF EXISTS trg_before_insert_peminjaman;

DELIMITER $$

-- Trigger 1 (BEFORE INSERT) 
CREATE TRIGGER trg_before_insert_detail_peminjaman
BEFORE INSERT ON detail_peminjaman
FOR EACH ROW
BEGIN
    DECLARE v_tersedia INT;

    SELECT jumlah_tersedia INTO v_tersedia
    FROM aset
    WHERE id_aset = NEW.id_aset;

    IF NEW.jumlah > v_tersedia THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Gagal: Jumlah aset yang dipinjam melebihi stok tersedia.';
    END IF;
END$$

-- Trigger 2 (BEFORE INSERT)
CREATE TRIGGER trg_before_insert_pengembalian
BEFORE INSERT ON pengembalian
FOR EACH ROW
BEGIN
    DECLARE v_tgl_selesai        DATE;
    DECLARE v_hari_terlambat     INT;
    DECLARE v_total_denda_harian DECIMAL(10,2);

    SELECT tanggal_selesai INTO v_tgl_selesai
    FROM peminjaman
    WHERE id_peminjaman = NEW.id_peminjaman;

    SET v_hari_terlambat = DATEDIFF(DATE(NEW.tanggal_kembali), v_tgl_selesai);

    IF v_hari_terlambat > 0 THEN
        SELECT COALESCE(SUM(ka.denda_terlambat * dp.jumlah), 0)
        INTO v_total_denda_harian
        FROM detail_peminjaman dp
        JOIN aset a            ON dp.id_aset = a.id_aset
        JOIN kategori_aset ka  ON a.id_kategori = ka.id_kategori
        WHERE dp.id_peminjaman = NEW.id_peminjaman;

        SET NEW.denda = v_hari_terlambat * v_total_denda_harian;
    ELSE
        SET NEW.denda = 0.00;
    END IF;
END$$

-- Trigger 3 (AFTER INSERT)
CREATE TRIGGER trg_after_insert_pengembalian
AFTER INSERT ON pengembalian
FOR EACH ROW
BEGIN
    UPDATE aset a
    JOIN detail_peminjaman dp ON a.id_aset = dp.id_aset
    SET a.jumlah_tersedia = a.jumlah_tersedia + dp.jumlah
    WHERE dp.id_peminjaman = NEW.id_peminjaman;

    UPDATE peminjaman
    SET status = 'selesai'
    WHERE id_peminjaman = NEW.id_peminjaman;
END$$

-- Trigger 4 BEFORE INSERT
CREATE TRIGGER trg_before_insert_peminjaman
BEFORE INSERT ON peminjaman
FOR EACH ROW
BEGIN
    IF NEW.tanggal_selesai < NEW.tanggal_digunakan THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Gagal: Tanggal selesai tidak boleh lebih awal dari tanggal digunakan.';
    END IF;

    IF NEW.tanggal_digunakan < NEW.tanggal_pengajuan THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Gagal: Tanggal digunakan tidak boleh lebih awal dari tanggal pengajuan.';
    END IF;
END$$

DELIMITER ;

SHOW TRIGGERS;