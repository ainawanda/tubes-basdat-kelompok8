<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (!in_array($_SESSION['role'], ['admin', 'staf'])) {
    header("Location: dashboard.php");
    exit;
}

$aktifQuery = mysqli_query($conn, "
    SELECT
        p.id_peminjaman,
        p.tanggal_digunakan,
        p.tanggal_selesai,
        p.status,
        u.nama AS nama_peminjam,
        GROUP_CONCAT(CONCAT(a.nama_aset, ' (', dp.jumlah, ')') SEPARATOR ', ') AS daftar_aset
    FROM peminjaman p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN aset a ON dp.id_aset = a.id_aset
    WHERE p.status IN ('disetujui', 'dipinjam')
    GROUP BY p.id_peminjaman, p.tanggal_digunakan, p.tanggal_selesai, p.status, u.nama
    ORDER BY p.tanggal_selesai ASC, p.id_peminjaman ASC
");

if (!$aktifQuery) {
    die("Query gagal: " . mysqli_error($conn));
}

$riwayatQuery = mysqli_query($conn, "
    SELECT
        pg.id_pengembalian,
        pg.id_peminjaman,
        pg.tanggal_kembali,
        pg.denda,
        peminjam.nama AS nama_peminjam,
        petugas.nama AS nama_petugas,
        GROUP_CONCAT(CONCAT(a.nama_aset, ' (', dp.jumlah, ')') SEPARATOR ', ') AS daftar_aset
    FROM pengembalian pg
    JOIN peminjaman p ON pg.id_peminjaman = p.id_peminjaman
    JOIN pengguna peminjam ON p.id_pengguna = peminjam.id_pengguna
    JOIN pengguna petugas ON pg.id_petugas = petugas.id_pengguna
    LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN aset a ON dp.id_aset = a.id_aset
    GROUP BY pg.id_pengembalian, pg.id_peminjaman, pg.tanggal_kembali, pg.denda, peminjam.nama, petugas.nama
    ORDER BY pg.id_pengembalian DESC
    LIMIT 10
");

$notif = $_GET['pesan'] ?? '';
$defaultTanggalKembali = date('Y-m-d\TH:i');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Aset - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Pengembalian Aset</h1>
        <p>Proses pengembalian aset yang sedang dipinjam, hitung denda otomatis, dan pulihkan stok.</p>
    </div>

    <?php if ($notif === 'berhasil'): ?>
        <div class="alert alert-success">Pengembalian berhasil diproses. Stok aset telah dipulihkan dan status peminjaman diperbarui menjadi selesai.</div>
    <?php elseif ($notif === 'gagal'): ?>
        <div class="alert alert-error">Gagal memproses pengembalian. Pastikan status peminjaman valid atau belum pernah dikembalikan.</div>
    <?php endif; ?>

    <section class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3>Daftar Peminjaman Aktif</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Aset & Jumlah</th>
                    <th>Jadwal Pakai</th>
                    <th>Status</th>
                    <th>Tanggal Kembali & Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($aktifQuery) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($aktifQuery)): ?>
                    <tr>
                        <td>#<?= $row['id_peminjaman'] ?></td>
                        <td><?= htmlspecialchars($row['nama_peminjam']) ?></td>
                        <td><strong><?= htmlspecialchars($row['daftar_aset'] ?? '-') ?></strong></td>
                        <td><?= htmlspecialchars($row['tanggal_digunakan']) ?> s/d <?= htmlspecialchars($row['tanggal_selesai']) ?></td>
                        <td>
                            <span class="badge badge-<?= htmlspecialchars($row['status']) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="../proses/kembalikan.php" onsubmit="return confirm('Proses pengembalian peminjaman #<?= $row['id_peminjaman'] ?>?')" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <input type="hidden" name="id_peminjaman" value="<?= $row['id_peminjaman'] ?>">
                                <input type="datetime-local" name="tanggal_kembali" value="<?= $defaultTanggalKembali ?>" required style="padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                                <button class="btn btn-success" type="submit">Kembalikan</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-state">Tidak ada peminjaman aktif yang menunggu pengembalian.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="card">
        <div class="card-header">
            <h3>Riwayat Pengembalian Terbaru</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID Kembali</th>
                    <th>ID Pinjam</th>
                    <th>Peminjam</th>
                    <th>Aset & Jumlah</th>
                    <th>Tanggal Kembali</th>
                    <th>Denda</th>
                    <th>Petugas Penerima</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($riwayatQuery && mysqli_num_rows($riwayatQuery) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($riwayatQuery)): ?>
                    <tr>
                        <td>#<?= $row['id_pengembalian'] ?></td>
                        <td>#<?= $row['id_peminjaman'] ?></td>
                        <td><?= htmlspecialchars($row['nama_peminjam']) ?></td>
                        <td><strong><?= htmlspecialchars($row['daftar_aset'] ?? '-') ?></strong></td>
                        <td><?= htmlspecialchars($row['tanggal_kembali']) ?></td>
                        <td>Rp <?= number_format((float) $row['denda'], 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($row['nama_petugas']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada riwayat pengembalian.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
