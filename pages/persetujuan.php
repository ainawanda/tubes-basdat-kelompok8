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

$query = mysqli_query($conn, "
    SELECT
        p.id_peminjaman,
        p.keperluan,
        p.tanggal_pengajuan,
        p.tanggal_digunakan,
        p.tanggal_selesai,
        u.nama,
        GROUP_CONCAT(CONCAT(a.nama_aset, ' (', dp.jumlah, ')') SEPARATOR ', ') AS daftar_aset
    FROM peminjaman p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN aset a ON dp.id_aset = a.id_aset
    WHERE p.status = 'diajukan'
    GROUP BY p.id_peminjaman, p.keperluan, p.tanggal_pengajuan, p.tanggal_digunakan, p.tanggal_selesai, u.nama
    ORDER BY p.tanggal_pengajuan ASC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

$notif = $_GET['pesan'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Peminjaman - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Persetujuan Peminjaman</h1>
        <p>Periksa pengajuan sebelum menyetujui atau menolaknya.</p>
    </div>

    <?php if ($notif === 'disetujui'): ?>
        <div class="alert alert-success">Pengajuan berhasil disetujui dan stok aset telah diperbarui.</div>
    <?php elseif ($notif === 'ditolak'): ?>
        <div class="alert alert-error">Pengajuan peminjaman telah ditolak.</div>
    <?php elseif ($notif === 'gagal'): ?>
        <div class="alert alert-error">Gagal memproses pengajuan (stok tidak mencukupi atau sudah diproses).</div>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h3>Daftar Pengajuan Menunggu</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Aset dan Jumlah</th>
                    <th>Keperluan</th>
                    <th>Tanggal Penggunaan</th>
                    <th>Tanggal Selesai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($query)): ?>
                    <tr>
                        <td>#<?= $row['id_peminjaman'] ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><strong><?= htmlspecialchars($row['daftar_aset'] ?? '-') ?></strong></td>
                        <td><?= htmlspecialchars($row['keperluan']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_digunakan']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_selesai']) ?></td>
                        <td style="display:flex; gap:6px;">
                            <form method="POST" action="../proses/setujui.php" onsubmit="return confirm('Setujui pengajuan ini?')">
                                <input type="hidden" name="id_peminjaman" value="<?= $row['id_peminjaman'] ?>">
                                <button class="btn btn-success" type="submit">Setujui</button>
                            </form>
                            <form method="POST" action="../proses/tolak.php" onsubmit="return confirm('Tolak pengajuan ini?')">
                                <input type="hidden" name="id_peminjaman" value="<?= $row['id_peminjaman'] ?>">
                                <button class="btn btn-danger" type="submit">Tolak</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada pengajuan yang menunggu persetujuan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>