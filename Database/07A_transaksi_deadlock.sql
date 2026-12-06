
-- TERMINAL 1 - SIMULASI DEADLOCK

    -- 1. Mulai transaksi
START TRANSACTION;

-- 2. Kunci baris aset dengan id_aset = 1
UPDATE aset 
SET jumlah_tersedia = jumlah_tersedia - 1 
WHERE id_aset = 1;

-- Pindah ke Terminal 2

-- 3. Setelah Terminal 2 mengunci id_aset = 2, jalankan query ini di Terminal 1
-- (Terminal 1 akan menunggu karena id_aset = 2 sedang dikunci Terminal 2)
UPDATE aset 
SET jumlah_tersedia = jumlah_tersedia - 1 
WHERE id_aset = 2;

COMMIT;