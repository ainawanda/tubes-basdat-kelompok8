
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
    SELECT p.id_peminjaman, u.nama, p.keperluan,
           p.tanggal_pengajuan, p.status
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
    <title>Dashboard - Sistem Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            display: block;
            background: #f1f5f9;
            color: #1e293b;
        }

        .sidebar {
            position: fixed;
            width: 240px;
            height: 100vh;
            background: #17365d;
            color: white;
            padding: 28px 20px;
        }

        .sidebar h2 {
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

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            color: #17365d;
            margin-bottom: 8px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card, .table-card {
            background: white;
            padding: 23px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .stat-card p {
            color: #64748b;
            margin-bottom: 12px;
        }

        .stat-card h2 {
            font-size: 30px;
            color: #17365d;
        }

        .table-card {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        th {
            color: #17365d;
            background: #f8fafc;
        }

        .status {
            font-weight: bold;
            color: #2563eb;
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

<?php if (in_array($_SESSION['role'], ['admin', 'staf'])): ?>
<a href="persetujuan.php">Persetujuan Peminjaman</a>
<?php endif; ?>

<a href="proses_peminjaman.php">Peminjaman</a>
<a href="laporan.php">Laporan</a>
<a href="../auth/logout.php">Logout</a>
</aside>

<main class="main">
    <div class="header">
        <h1>Dashboard</h1>
        <p>Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?>.</p>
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

    <section class="table-card">
        <h3>Pengajuan Peminjaman Terbaru</h3>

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
                <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>
                <tr>
                    <td><?= $row['id_peminjaman'] ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['keperluan']) ?></td>
                    <td><?= $row['tanggal_pengajuan'] ?></td>
                    <td class="status"><?= htmlspecialchars($row['status']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
