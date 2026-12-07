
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

if ($id_peminjaman <= 0) {
    header("Location: ../pages/persetujuan.php?pesan=gagal");
    exit;
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $stmt = mysqli_prepare(
        $conn,
        "CALL sp_setujui_peminjaman(?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $id_peminjaman,
        $id_petugas
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: ../pages/persetujuan.php?pesan=disetujui");
    exit;

} catch (Throwable $e) {
    header("Location: ../pages/persetujuan.php?pesan=gagal");
    exit;
}
?>
