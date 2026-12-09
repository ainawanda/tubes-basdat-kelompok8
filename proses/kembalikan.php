<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (!in_array($_SESSION['role'], ['admin', 'staf'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/pengembalian.php");
    exit;
}

$id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
$id_petugas = (int) $_SESSION['id_pengguna'];
$tanggal_input = trim($_POST['tanggal_kembali'] ?? '');

if ($id_peminjaman <= 0) {
    header("Location: ../pages/pengembalian.php?pesan=gagal");
    exit;
}

if ($tanggal_input === '') {
    $tanggal_kembali = date('Y-m-d H:i:s');
} else {
    $tanggal_input = str_replace('T', ' ', $tanggal_input);
    $dt = DateTime::createFromFormat('Y-m-d H:i', $tanggal_input)
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $tanggal_input)
        ?: DateTime::createFromFormat('Y-m-d', $tanggal_input);

    if (!$dt) {
        header("Location: ../pages/pengembalian.php?pesan=gagal");
        exit;
    }

    $tanggal_kembali = $dt->format('Y-m-d H:i:s');
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $stmt = mysqli_prepare($conn, "CALL sp_proses_pengembalian(?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iis", $id_peminjaman, $id_petugas, $tanggal_kembali);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: ../pages/pengembalian.php?pesan=berhasil");
    exit;
} catch (Throwable $e) {
    header("Location: ../pages/pengembalian.php?pesan=gagal");
    exit;
}
?>
