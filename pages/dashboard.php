<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

function ambilJumlah($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($result);
    return $data['total'] ?? 0;
}

$totalAset = ambilJumlah($conn, "SELECT COUNT(*) AS total FROM aset");
$totalPeminjaman = ambilJumlah($conn, "SELECT COUNT(*) AS total FROM peminjaman");
$menunggu = ambilJumlah($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'diajukan'");
$totalPengguna = ambilJumlah($conn, "SELECT COUNT(*) AS total FROM pengguna");

$riwayat = mysqli_query($conn, "
    SELECT p.id_peminjaman, u.nama, p.keperluan, p.tanggal_pengajuan, p.status
    FROM peminjaman p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    ORDER BY p.id_peminjaman DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Selamat datang kembali, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>.</p>
    </div>

    <section class="stats">
        <div class="stat-card">
            <p>Total Jenis Aset</p>
            <h2><?= $totalAset ?></h2>
        </div>
        <div class="stat-card">
            <p>Total Peminjaman</p>
            <h2><?= $totalPeminjaman ?></h2>
        </div>
        <div class="stat-card">
            <p>Pengajuan Menunggu</p>
            <h2><?= $menunggu ?></h2>
        </div>
        <div class="stat-card">
            <p>Total Pengguna</p>
            <h2><?= $totalPengguna ?></h2>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h3>Pengajuan Peminjaman Terbaru</h3>
            <a href="riwayat.php" class="btn btn-primary">Lihat Semua</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Pengguna</th>
                    <th>Keperluan</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($riwayat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td>#<?= $row['id_peminjaman'] ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['keperluan']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_pengajuan']) ?></td>
                        <td>
                            <span class="badge badge-<?= htmlspecialchars($row['status']) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada data pengajuan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>