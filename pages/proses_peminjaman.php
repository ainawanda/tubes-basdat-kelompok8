<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (!in_array($_SESSION['role'], ['mahasiswa', 'dosen'])) {
    header("Location: dashboard.php");
    exit;
}

$pesan = "";
$jenisPesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_aset = (int) ($_POST['id_aset'] ?? 0);
    $jumlah = (int) ($_POST['jumlah'] ?? 0);
    $keperluan = trim($_POST['keperluan'] ?? '');
    $tanggal_digunakan = $_POST['tanggal_digunakan'] ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';

    if ($id_aset <= 0 || $jumlah <= 0 || $keperluan === '' ||
        $tanggal_digunakan === '' || $tanggal_selesai === '') {
        $pesan = "Semua kolom wajib diisi dengan benar.";
        $jenisPesan = "alert-error";
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_digunakan) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai) ||
        $tanggal_digunakan < date('Y-m-d') ||
        $tanggal_selesai < $tanggal_digunakan
    ) {
        $pesan = "Tanggal penggunaan tidak valid.";
        $jenisPesan = "alert-error";
    } else {
        $stmtAset = mysqli_prepare($conn, "SELECT jumlah_tersedia FROM aset WHERE id_aset = ?");
        mysqli_stmt_bind_param($stmtAset, "i", $id_aset);
        mysqli_stmt_execute($stmtAset);
        $dataAset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAset));
        mysqli_stmt_close($stmtAset);

        if (!$dataAset) {
            $pesan = "Aset tidak ditemukan.";
            $jenisPesan = "alert-error";
        } elseif ($jumlah > (int) $dataAset['jumlah_tersedia']) {
            $pesan = "Jumlah yang diminta melebihi stok tersedia saat ini.";
            $jenisPesan = "alert-error";
        } else {
            mysqli_begin_transaction($conn);
            try {
                $id_pengguna = (int) $_SESSION['id_pengguna'];

                $stmtPinjam = mysqli_prepare($conn, "
                    INSERT INTO peminjaman (id_pengguna, id_petugas, keperluan, tanggal_pengajuan, tanggal_digunakan, tanggal_selesai, status)
                    VALUES (?, NULL, ?, CURDATE(), ?, ?, 'diajukan')
                ");
                mysqli_stmt_bind_param($stmtPinjam, "isss", $id_pengguna, $keperluan, $tanggal_digunakan, $tanggal_selesai);
                if (!mysqli_stmt_execute($stmtPinjam)) {
                    throw new Exception(mysqli_stmt_error($stmtPinjam));
                }
                $id_peminjaman = mysqli_insert_id($conn);
                mysqli_stmt_close($stmtPinjam);

                $stmtDetail = mysqli_prepare($conn, "INSERT INTO detail_peminjaman (id_peminjaman, id_aset, jumlah) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmtDetail, "iii", $id_peminjaman, $id_aset, $jumlah);
                if (!mysqli_stmt_execute($stmtDetail)) {
                    throw new Exception(mysqli_stmt_error($stmtDetail));
                }
                mysqli_stmt_close($stmtDetail);

                mysqli_commit($conn);
                $pesan = "Pengajuan berhasil dikirim! Nomor peminjaman: #" . $id_peminjaman;
                $jenisPesan = "alert-success";
                $_POST = []; // reset form setelah sukses
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $pesan = "Pengajuan gagal disimpan: " . $e->getMessage();
                $jenisPesan = "alert-error";
            }
        }
    }
}

$asetQuery = mysqli_query($conn, "
    SELECT id_aset, nama_aset, kode_aset, lokasi, jumlah_tersedia
    FROM aset
    WHERE jumlah_tersedia > 0
    ORDER BY nama_aset ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Peminjaman - Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main">
    <div class="page-header">
        <h1>Form Pengajuan Peminjaman</h1>
        <p>Silakan lengkapi informasi peminjaman ruangan atau fasilitas kampus.</p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $jenisPesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="card form-card">
        <div class="card-header">
            <h3>Informasi Peminjaman</h3>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Nama Peminjam</label>
                <input type="text" value="<?= htmlspecialchars($_SESSION['nama']) ?>" readonly>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Pilih Aset</label>
                    <select name="id_aset" required>
                        <option value="">-- Pilih Ruangan atau Fasilitas --</option>
                        <?php while ($aset = mysqli_fetch_assoc($asetQuery)): ?>
                            <option value="<?= $aset['id_aset'] ?>" <?= (($_POST['id_aset'] ?? '') == $aset['id_aset']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($aset['nama_aset']) ?> (Tersedia: <?= $aset['jumlah_tersedia'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jumlah yang Dipinjam</label>
                    <input type="number" name="jumlah" min="1" value="<?= htmlspecialchars($_POST['jumlah'] ?? '1') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Keperluan Peminjaman</label>
                <textarea name="keperluan" rows="3" placeholder="Tuliskan tujuan peminjaman..." required><?= htmlspecialchars($_POST['keperluan'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Tanggal Digunakan</label>
                    <input type="date" name="tanggal_digunakan" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['tanggal_digunakan'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['tanggal_selesai'] ?? '') ?>" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:12px;">
                Kirim Pengajuan
            </button>
        </form>
    </section>
</main>

</body>
</html>