
USE sistem_peminjaman;

CREATE USER IF NOT EXISTS 'admin_db'@'localhost'
IDENTIFIED BY 'Admin123!';

CREATE USER IF NOT EXISTS 'staf_db'@'localhost'
IDENTIFIED BY 'Staf123!';

CREATE USER IF NOT EXISTS 'mahasiswa_dosen_db'@'localhost'
IDENTIFIED BY 'User123!';

GRANT ALL PRIVILEGES
ON sistem_peminjaman.*
TO 'admin_db'@'localhost';

GRANT SELECT, INSERT, UPDATE
ON sistem_peminjaman.peminjaman
TO 'staf_db'@'localhost';

GRANT SELECT, INSERT, UPDATE
ON sistem_peminjaman.detail_peminjaman
TO 'staf_db'@'localhost';

GRANT SELECT, INSERT, UPDATE
ON sistem_peminjaman.pengembalian
TO 'staf_db'@'localhost';

GRANT SELECT
ON sistem_peminjaman.aset
TO 'staf_db'@'localhost';

GRANT SELECT
ON sistem_peminjaman.aset
TO 'mahasiswa_dosen_db'@'localhost';

GRANT SELECT
ON sistem_peminjaman.kategori_aset
TO 'mahasiswa_dosen_db'@'localhost';

GRANT SELECT, INSERT
ON sistem_peminjaman.peminjaman
TO 'mahasiswa_dosen_db'@'localhost';

GRANT SELECT, INSERT
ON sistem_peminjaman.detail_peminjaman
TO 'mahasiswa_dosen_db'@'localhost';

SHOW GRANTS FOR 'admin_db'@'localhost';

SHOW GRANTS FOR 'staf_db'@'localhost';

SHOW GRANTS FOR 'mahasiswa_dosen_db'@'localhost';

REVOKE INSERT
ON sistem_peminjaman.peminjaman
FROM 'staf_db'@'localhost';

SHOW GRANTS FOR 'staf_db'@'localhost';
