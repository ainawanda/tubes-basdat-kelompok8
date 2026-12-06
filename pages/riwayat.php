<?php
session_start();
require_once '../config/db.php';

// Cek login
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id_pengguna = $_SESSION['id_pengguna'];

// Ambil data riwayat peminjaman user (sesuaikan nama tabel & kolom dengan 01_schema.sql)
$query = "SELECT p.*, a.nama_aset 
          FROM peminjaman p 
          JOIN aset a ON p.id_aset = a.id_aset 
          WHERE p.id_pengguna = '$id_pengguna' 
          ORDER BY p.id_peminjaman DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Peminjaman</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Salin struktur sidebar dari dashboard.php / proses_peminjaman.php ke sini -->
    <div class="main-content">
        <h2>Riwayat Peminjaman</h2>
        <p>Daftar pengajuan peminjaman ruangan atau fasilitas Anda.</p>

        <table border="1" cellpadding="10" cellspacing="0" style="width:100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Aset</th>
                    <th>Jumlah</th>
                    <th>Keperluan</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Selesai</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if ($result && mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)): 
                ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row['nama_aset']); ?></td>
                    <td><?= htmlspecialchars($row['jumlah']); ?></td>
                    <td><?= htmlspecialchars($row['keperluan']); ?></td>
                    <td><?= htmlspecialchars($row['tanggal_mulai']); ?></td>
                    <td><?= htmlspecialchars($row['tanggal_selesai']); ?></td>
                    <td><?= htmlspecialchars($row['status']); ?></td>
                </tr>
                <?php 
                    endwhile;
                else: 
                ?>
                <tr>
                    <td colspan="7" style="text-align:center;">Belum ada riwayat peminjaman.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>