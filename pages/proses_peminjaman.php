<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

$role = $_SESSION['role'];

if (!in_array($role, ['mahasiswa', 'dosen'])) {
    header("Location: dashboard.php");
    exit;
}

$pesan = "";
$jenisPesan = "";

$asetQuery = mysqli_query($conn, "
    SELECT id_aset, nama_aset, kode_aset, lokasi,
           jumlah_tersedia, kapasitas
    FROM aset
    WHERE jumlah_tersedia > 0
    ORDER BY nama_aset ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_aset = (int) ($_POST['id_aset'] ?? 0);
    $jumlah = (int) ($_POST['jumlah'] ?? 0);
    $keperluan = trim($_POST['keperluan'] ?? '');
    $tanggal_digunakan = $_POST['tanggal_digunakan'] ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';

    if ($id_aset <= 0 || $jumlah <= 0 || $keperluan === '' ||
        $tanggal_digunakan === '' || $tanggal_selesai === '') {
        $pesan = "Semua kolom wajib diisi dengan benar.";
        $jenisPesan = "error";
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_digunakan) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai) ||
        $tanggal_digunakan < date('Y-m-d') ||
        $tanggal_selesai < $tanggal_digunakan
    ) {
        $pesan = "Tanggal penggunaan tidak valid.";
        $jenisPesan = "error";
    } else {
        $stmtAset = mysqli_prepare(
            $conn,
            "SELECT jumlah_tersedia FROM aset WHERE id_aset = ?"
        );

        mysqli_stmt_bind_param($stmtAset, "i", $id_aset);
        mysqli_stmt_execute($stmtAset);
        $hasilAset = mysqli_stmt_get_result($stmtAset);
        $dataAset = mysqli_fetch_assoc($hasilAset);
        mysqli_stmt_close($stmtAset);

        if (!$dataAset) {
            $pesan = "Aset tidak ditemukan.";
            $jenisPesan = "error";
        } elseif ($jumlah > (int) $dataAset['jumlah_tersedia']) {
            $pesan = "Jumlah yang diminta melebihi stok tersedia saat ini.";
            $jenisPesan = "error";
        } else {
            mysqli_begin_transaction($conn);

            try {
                $id_pengguna = (int) $_SESSION['id_pengguna'];

                $stmtPinjam = mysqli_prepare(
                    $conn,
                    "INSERT INTO peminjaman
                    (id_pengguna, id_petugas, keperluan,
                     tanggal_pengajuan, tanggal_digunakan,
                     tanggal_selesai, status)
                    VALUES (?, NULL, ?, CURDATE(), ?, ?, 'diajukan')"
                );

                mysqli_stmt_bind_param(
                    $stmtPinjam,
                    "isss",
                    $id_pengguna,
                    $keperluan,
                    $tanggal_digunakan,
                    $tanggal_selesai
                );

                if (!mysqli_stmt_execute($stmtPinjam)) {
                    throw new Exception(mysqli_stmt_error($stmtPinjam));
                }

                $id_peminjaman = mysqli_insert_id($conn);
                mysqli_stmt_close($stmtPinjam);

                $stmtDetail = mysqli_prepare(
                    $conn,
                    "INSERT INTO detail_peminjaman
                    (id_peminjaman, id_aset, jumlah)
                    VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "iii",
                    $id_peminjaman,
                    $id_aset,
                    $jumlah
                );

                if (!mysqli_stmt_execute($stmtDetail)) {
                    throw new Exception(mysqli_stmt_error($stmtDetail));
                }

                mysqli_stmt_close($stmtDetail);
                mysqli_commit($conn);

                $pesan = "Pengajuan berhasil dikirim. Nomor peminjaman: " . $id_peminjaman;
                $jenisPesan = "success";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $pesan = "Pengajuan gagal disimpan: " . $e->getMessage();
                $jenisPesan = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Peminjaman</title>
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

        .form-card {
            max-width: 750px;
            background: white;
            padding: 28px;
            border-radius: 12px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .form-card label {
            display: block;
            font-weight: bold;
            color: #334155;
            margin: 18px 0 8px;
        }

        .form-card input,
        .form-card select,
        .form-card textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: white;
        }

        .form-card textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-card button {
            margin-top: 22px;
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #17365d;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .form-card button:hover {
            background: #294e78;
        }

        .pesan {
            padding: 13px;
            border-radius: 7px;
            margin-top: 18px;
        }

        .success {
            color: #166534;
            background: #dcfce7;
        }

        .error {
            color: #991b1b;
            background: #fee2e2;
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
    <a href="riwayat.php">Riwayat Peminjaman</a>
    <a href="../auth/logout.php">Logout</a>
</aside>

<main class="main">
    <h1>Form Pengajuan Peminjaman</h1>
    <p>Silakan lengkapi informasi peminjaman ruangan atau fasilitas kampus.</p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan <?= $jenisPesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="form-card">
        <h3>Informasi Peminjaman</h3>

        <form method="POST">
            <label>Nama Peminjam</label>
            <input
                type="text"
                value="<?= htmlspecialchars($_SESSION['nama']) ?>"
                readonly
            >

            <label>Pilih Aset</label>
            <select name="id_aset" required>
                <option value="">-- Pilih Ruangan atau Fasilitas --</option>

                <?php while ($aset = mysqli_fetch_assoc($asetQuery)): ?>
                    <option value="<?= $aset['id_aset'] ?>"
                        <?= (isset($id_aset) && $id_aset == $aset['id_aset']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($aset['nama_aset']) ?>
                        - Tersedia: <?= $aset['jumlah_tersedia'] ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Jumlah yang Dipinjam</label>
            <input
                type="number"
                name="jumlah"
                min="1"
                value="<?= htmlspecialchars($_POST['jumlah'] ?? '1') ?>"
                required
            >

            <label>Keperluan Peminjaman</label>
            <textarea
                name="keperluan"
                placeholder="Tuliskan tujuan peminjaman..."
                required
            ><?= htmlspecialchars($_POST['keperluan'] ?? '') ?></textarea>

            <label>Tanggal Digunakan</label>
            <input
                type="date"
                name="tanggal_digunakan"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($_POST['tanggal_digunakan'] ?? '') ?>"
                required
            >

            <label>Tanggal Selesai</label>
            <input
                type="date"
                name="tanggal_selesai"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($_POST['tanggal_selesai'] ?? '') ?>"
                required
            >

            <button type="submit">Kirim Pengajuan</button>
        </form>
    </section>
</main>

</body>
</html>
