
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
    header("Location: ../pages/persetujuan.php");
    exit;
}

$id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
$id_petugas = (int) $_SESSION['id_pengguna'];

$stmt = mysqli_prepare(
    $conn,
    "UPDATE peminjaman
     SET status = 'ditolak', id_petugas = ?
     WHERE id_peminjaman = ? AND status = 'diajukan'"
);

mysqli_stmt_bind_param($stmt, "ii", $id_petugas, $id_peminjaman);
mysqli_stmt_execute($stmt);

header("Location: ../pages/persetujuan.php?pesan=ditolak");
exit;
?>
