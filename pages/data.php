<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

$query = mysqli_query($conn, "
    SELECT a.*, k.nama_kategori, k.tipe_aset
    FROM aset a
    JOIN kategori_aset k ON a.id_kategori = k.id_kategori
    ORDER BY a.id_aset ASC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Aset - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Data Aset Kampus</h1>
        <p>Daftar ruangan dan fasilitas yang tersedia untuk dipinjam.</p>
    </div>

    <section class="card">
        <div class="card-header">
            <h3>Daftar Aset</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Aset</th>
                    <th>Nama Aset</th>
                    <th>Kategori</th>
                    <th>Tipe</th>
                    <th>Lokasi</th>
                    <th>Total</th>
                    <th>Tersedia</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($aset = mysqli_fetch_assoc($query)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($aset['kode_aset']) ?></strong></td>
                    <td><?= htmlspecialchars($aset['nama_aset']) ?></td>
                    <td><?= htmlspecialchars($aset['nama_kategori']) ?></td>
                    <td><?= htmlspecialchars($aset['tipe_aset']) ?></td>
                    <td><?= htmlspecialchars($aset['lokasi']) ?></td>
                    <td><?= $aset['jumlah_total'] ?></td>
                    <td>
                        <?php if ($aset['jumlah_tersedia'] > 0): ?>
                            <span class="badge badge-disetujui"><?= $aset['jumlah_tersedia'] ?> Unit</span>
                        <?php else: ?>
                            <span class="badge badge-ditolak">Habis</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>