<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id_pengguna = (int) $_SESSION['id_pengguna'];
$role = $_SESSION['role'];

$where = in_array($role, ['admin', 'staf']) ? "" : "WHERE p.id_pengguna = $id_pengguna";

$query = mysqli_query($conn, "
    SELECT
        p.id_peminjaman,
        u.nama AS nama_peminjam,
        p.keperluan,
        p.tanggal_pengajuan,
        p.tanggal_digunakan,
        p.tanggal_selesai,
        p.status,
        GROUP_CONCAT(CONCAT(a.nama_aset, ' (', dp.jumlah, ')') SEPARATOR ', ') AS daftar_aset
    FROM peminjaman p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN aset a ON dp.id_aset = a.id_aset
    $where
    GROUP BY p.id_peminjaman, u.nama, p.keperluan, p.tanggal_pengajuan, p.tanggal_digunakan, p.tanggal_selesai, p.status
    ORDER BY p.id_peminjaman DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Riwayat Peminjaman</h1>
        <p>Pantau seluruh riwayat dan status pengajuan peminjaman ruangan maupun fasilitas.</p>
    </div>

    <section class="card">
        <div class="card-header">
            <h3>Daftar Riwayat</h3>
            <?php if (in_array($role, ['mahasiswa', 'dosen'])): ?>
                <a href="proses_peminjaman.php" class="btn btn-primary">+ Ajukan Baru</a>
            <?php endif; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <?php if (in_array($role, ['admin', 'staf'])): ?>
                        <th>Peminjam</th>
                    <?php endif; ?>
                    <th>Aset & Jumlah</th>
                    <th>Keperluan</th>
                    <th>Tgl Pengajuan</th>
                    <th>Jadwal Pakai</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query && mysqli_num_rows($query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($query)): ?>
                        <tr>
                            <td>#<?= $row['id_peminjaman'] ?></td>
                            <?php if (in_array($role, ['admin', 'staf'])): ?>
                                <td><?= htmlspecialchars($row['nama_peminjam']) ?></td>
                            <?php endif; ?>
                            <td><strong><?= htmlspecialchars($row['daftar_aset'] ?? '-') ?></strong></td>
                            <td><?= htmlspecialchars($row['keperluan']) ?></td>
                            <td><?= htmlspecialchars($row['tanggal_pengajuan']) ?></td>
                            <td><?= htmlspecialchars($row['tanggal_digunakan']) ?> s/d <?= htmlspecialchars($row['tanggal_selesai']) ?></td>
                            <td>
                                <span class="badge badge-<?= htmlspecialchars($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada riwayat peminjaman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>