<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id_pengguna = (int) $_SESSION['id_pengguna'];
$role = $_SESSION['role'];

$tgl_awal = $_GET['tgl_awal'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';
$status_filter = $_GET['status'] ?? '';

$conditions = [];

if (!in_array($role, ['admin', 'staf'])) {
    $conditions[] = "p.id_pengguna = $id_pengguna";
}
if ($tgl_awal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_awal)) {
    $conditions[] = "p.tanggal_pengajuan >= '$tgl_awal'";
}
if ($tgl_akhir !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_akhir)) {
    $conditions[] = "p.tanggal_pengajuan <= '$tgl_akhir'";
}
if (in_array($status_filter, ['diajukan', 'disetujui', 'ditolak', 'selesai'])) {
    $conditions[] = "p.status = '$status_filter'";
}

$where = count($conditions) > 0 ? "WHERE " . implode(" AND ", $conditions) : "";

$query = mysqli_query($conn, "
    SELECT
        p.id_peminjaman,
        u.nama AS nama_peminjam,
        u.role AS role_peminjam,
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
    GROUP BY p.id_peminjaman, u.nama, u.role, p.keperluan, p.tanggal_pengajuan, p.tanggal_digunakan, p.tanggal_selesai, p.status
    ORDER BY p.tanggal_pengajuan DESC, p.id_peminjaman DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Peminjaman - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
            margin-bottom: 20px;
        }
        .filter-bar .fg {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-bar label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }
        .filter-bar input, .filter-bar select {
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 13px;
        }
        @media print {
            .sidebar, .no-print { display: none !important; }
            .main { margin-left: 0; padding: 0; }
            .card { border: none; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Laporan Peminjaman Aset</h1>
        <p>Rekapitulasi data pengajuan peminjaman berdasarkan rentang waktu dan status.</p>
    </div>

    <section class="card">
        <form method="GET" class="filter-bar no-print">
            <div class="fg">
                <label>Dari Tanggal</label>
                <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>">
            </div>
            <div class="fg">
                <label>Sampai Tanggal</label>
                <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>">
            </div>
            <div class="fg">
                <label>Status</label>
                <select name="status">
                    <option value="">-- Semua Status --</option>
                    <option value="diajukan" <?= $status_filter === 'diajukan' ? 'selected' : '' ?>>Diajukan</option>
                    <option value="disetujui" <?= $status_filter === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                    <option value="ditolak" <?= $status_filter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    <option value="selesai" <?= $status_filter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter Data</button>
            <a href="laporan.php" class="btn" style="background:#e2e8f0; color:#334155;">Reset</a>
            <button type="button" onclick="window.print()" class="btn btn-success" style="margin-left:auto;">
                Cetak Laporan
            </button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID</th>
                    <th>Nama Peminjam</th>
                    <th>Aset Dipinjam</th>
                    <th>Keperluan</th>
                    <th>Tgl Pengajuan</th>
                    <th>Tgl Pakai</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query && mysqli_num_rows($query) > 0): ?>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($query)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>#<?= $row['id_peminjaman'] ?></td>
                            <td><?= htmlspecialchars($row['nama_peminjam']) ?></td>
                            <td><?= htmlspecialchars($row['daftar_aset'] ?? '-') ?></td>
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
                        <td colspan="8" class="empty-state">Tidak ada data laporan untuk filter tersebut.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>