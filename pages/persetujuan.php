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
        GROUP_CONCAT(
            CONCAT(a.nama_aset, ' (', dp.jumlah, ')')
            SEPARATOR ', '
        ) AS daftar_aset
    FROM peminjaman p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    LEFT JOIN detail_peminjaman dp
        ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN aset a ON dp.id_aset = a.id_aset
    WHERE p.status = 'diajukan'
    GROUP BY
        p.id_peminjaman,
        p.keperluan,
        p.tanggal_pengajuan,
        p.tanggal_digunakan,
        p.tanggal_selesai,
        u.nama
    ORDER BY p.tanggal_pengajuan ASC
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
    <title>Persetujuan Peminjaman</title>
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
            min-width: 850px;
            margin-top: 20px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            font-size: 13px;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            color: #17365d;
        }

        .btn {
            display: inline-block;
            padding: 9px 12px;
            border: none;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            text-decoration: none;
            font-size: 12px;
            margin: 2px;
        }

        .setuju {
            background: #15803d;
        }

        .tolak {
            background: #dc2626;
        }

        .kosong {
            padding: 20px;
            color: #64748b;
            text-align: center;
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
    <a href="persetujuan.php">Persetujuan Peminjaman</a>
    <a href="laporan.php">Laporan</a>
    <a href="../auth/logout.php">Logout</a>
</aside>

<main class="main">
    <h1>Persetujuan Peminjaman</h1>
    <p>Periksa pengajuan sebelum menyetujui atau menolaknya.</p>

    <section class="table-card">
        <h3>Daftar Pengajuan Menunggu</h3>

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
                        <td><?= $row['id_peminjaman'] ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['daftar_aset'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['keperluan']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_digunakan']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_selesai']) ?></td>
                        <td>
                            <form method="POST" action="../proses/setujui.php"
                                onsubmit="return confirm('Setujui pengajuan ini?')">
                                <input type="hidden" name="id_peminjaman"
                                    value="<?= $row['id_peminjaman'] ?>">
                                <button class="btn setuju" type="submit">Setujui</button>
                            </form>

                            <form method="POST" action="../proses/tolak.php"
                                onsubmit="return confirm('Tolak pengajuan ini?')">
                                <input type="hidden" name="id_peminjaman"
                                    value="<?= $row['id_peminjaman'] ?>">
                                <button class="btn tolak" type="submit">Tolak</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="kosong">
                            Belum ada pengajuan yang menunggu persetujuan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
