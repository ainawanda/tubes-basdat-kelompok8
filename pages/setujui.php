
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
    header("Location: ../pages/persetujuan.php");
    exit;
}

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT status FROM peminjaman
         WHERE id_peminjaman = ? FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_peminjaman);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $peminjaman = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);

    if (!$peminjaman || $peminjaman['status'] !== 'diajukan') {
        throw new Exception("Pengajuan tidak ditemukan atau sudah diproses.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_aset, jumlah
         FROM detail_peminjaman
         WHERE id_peminjaman = ?
         ORDER BY id_aset
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_peminjaman);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);

    $details = [];

    while ($detail = mysqli_fetch_assoc($hasil)) {
        $details[] = $detail;
    }

    mysqli_stmt_close($stmt);

    if (count($details) === 0) {
        throw new Exception("Detail aset peminjaman tidak ditemukan.");
    }

    foreach ($details as $detail) {
        $id_aset = (int) $detail['id_aset'];
        $jumlah = (int) $detail['jumlah'];

        $stmtAset = mysqli_prepare(
            $conn,
            "SELECT jumlah_tersedia
             FROM aset
             WHERE id_aset = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmtAset, "i", $id_aset);
        mysqli_stmt_execute($stmtAset);
        $hasilAset = mysqli_stmt_get_result($stmtAset);
        $aset = mysqli_fetch_assoc($hasilAset);
        mysqli_stmt_close($stmtAset);

        if (!$aset || (int) $aset['jumlah_tersedia'] < $jumlah) {
            throw new Exception("Stok aset tidak mencukupi untuk pengajuan ini.");
        }

        $stmtUpdate = mysqli_prepare(
            $conn,
            "UPDATE aset
             SET jumlah_tersedia = jumlah_tersedia - ?
             WHERE id_aset = ?"
        );

        mysqli_stmt_bind_param($stmtUpdate, "ii", $jumlah, $id_aset);

        if (!mysqli_stmt_execute($stmtUpdate)) {
            throw new Exception(mysqli_stmt_error($stmtUpdate));
        }

        mysqli_stmt_close($stmtUpdate);
    }

    $stmtUpdatePinjam = mysqli_prepare(
        $conn,
        "UPDATE peminjaman
         SET status = 'disetujui', id_petugas = ?
         WHERE id_peminjaman = ?"
    );

    mysqli_stmt_bind_param(
        $stmtUpdatePinjam,
        "ii",
        $id_petugas,
        $id_peminjaman
    );

    if (!mysqli_stmt_execute($stmtUpdatePinjam)) {
        throw new Exception(mysqli_stmt_error($stmtUpdatePinjam));
    }

    mysqli_stmt_close($stmtUpdatePinjam);

    mysqli_commit($conn);

    header("Location: ../pages/persetujuan.php?pesan=disetujui");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    header("Location: ../pages/persetujuan.php?pesan=gagal");
    exit;
}
?>
