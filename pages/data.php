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
    <style>
        body {
            display: block;
            background: #f1f5f9;
        }

        .sidebar {
            position: fixed;
            width: 240px;
            height: 100vh;
            background: #17365d;
            padding: 28px 20px;
        }

        .sidebar h2 {
            color: white;
            font-size: 19px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 8px;
        }

        .sidebar a:hover {
            background: #294e78;
        }

        .main {
            margin-left: 240px;
            padding: 35px;
        }

        .main h1 {
            color: #17365d;
            margin-bottom: 10px;
        }

        .table-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            margin-top: 25px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 750px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #f8fafc;
            color: #17365d;
        }

        .tersedia {
            color: #15803d;
            font-weight: bold;
        }

        .habis {
            color: #dc2626;
            font-weight: bold;
        }

        @media(max-width: 700px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <h2>Peminjaman Kampus</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="data.php">Data Aset</a>
    <a href="proses_peminjaman.php">Peminjaman</a>
    <a href="laporan.php">Laporan</a>
    <a href="../auth/logout.php">Logout</a>
</aside>

<main class="main">
    <h1>Data Aset Kampus</h1>
    <p>Daftar ruangan dan fasilitas yang tersedia untuk dipinjam.</p>

    <section class="table-card">
        <h3>Daftar Aset</h3>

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
                <?php $no = 1; ?>
                <?php while ($aset = mysqli_fetch_assoc($query)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($aset['kode_aset']) ?></td>
                    <td><?= htmlspecialchars($aset['nama_aset']) ?></td>
                    <td><?= htmlspecialchars($aset['nama_kategori']) ?></td>
                    <td><?= htmlspecialchars($aset['tipe_aset']) ?></td>
                    <td><?= htmlspecialchars($aset['lokasi']) ?></td>
                    <td><?= $aset['jumlah_total'] ?></td>
                    <td class="<?= $aset['jumlah_tersedia'] > 0 ? 'tersedia' : 'habis' ?>">
                        <?= $aset['jumlah_tersedia'] ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
