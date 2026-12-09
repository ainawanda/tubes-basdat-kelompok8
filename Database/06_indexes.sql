
USE sistem_peminjaman;

CREATE INDEX idx_aset_nama
ON aset(nama_aset);

CREATE INDEX idx_aset_lokasi
ON aset(lokasi);

CREATE INDEX idx_peminjaman_status_tanggal
ON peminjaman(status, tanggal_pengajuan);

SHOW INDEX FROM aset;

SHOW INDEX FROM peminjaman;

EXPLAIN
SELECT *
FROM aset
WHERE nama_aset = 'Proyektor Epson 3300 Lumens';

EXPLAIN
SELECT *
FROM aset
WHERE lokasi = 'Storage Sarpras FIK';

EXPLAIN
SELECT *
FROM peminjaman
WHERE status = 'selesai'
AND tanggal_pengajuan = '2026-09-01';
