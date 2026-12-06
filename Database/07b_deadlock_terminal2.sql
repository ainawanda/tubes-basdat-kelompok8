START TRANSACTION;

-- 2. Kunci baris aset dengan id_aset = 2
UPDATE aset 
SET jumlah_tersedia = jumlah_tersedia - 1 
WHERE id_aset = 2;

--Kembali ke Terminal 1

-- 3. Setelah Terminal 1 menunggu, jalankan query ini di Terminal 2
-- (MySQL akan mendeteksi DEADLOCK dan membatalkan salah satu transaksi: Error 1213)
UPDATE aset 
SET jumlah_tersedia = jumlah_tersedia - 1 
WHERE id_aset = 1;

COMMIT;
