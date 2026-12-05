
USE sistem_peminjaman;

CREATE OR REPLACE VIEW view_laporan_peminjaman AS
SELECT
    p.tanggal_pengajuan,
    COUNT(DISTINCT p.id_peminjaman) AS jumlah_transaksi,
    COUNT(DISTINCT p.id_pengguna) AS jumlah_pengguna,
    COALESCE(SUM(dp.jumlah), 0) AS total_aset_dipinjam
FROM peminjaman p
LEFT JOIN detail_peminjaman dp
    ON p.id_peminjaman = dp.id_peminjaman
GROUP BY p.tanggal_pengajuan;

CREATE OR REPLACE VIEW view_stok_kritis AS
SELECT
    a.id_aset,
    a.kode_aset,
    a.nama_aset,
    ka.nama_kategori,
    ka.tipe_aset,
    a.lokasi,
    a.jumlah_total,
    a.jumlah_tersedia
FROM aset a
JOIN kategori_aset ka
    ON a.id_kategori = ka.id_kategori
WHERE a.jumlah_tersedia < 5;

SELECT * FROM view_laporan_peminjaman;

SELECT * FROM view_stok_kritis;
