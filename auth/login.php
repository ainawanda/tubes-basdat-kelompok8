
<?php
session_start();
require_once "../config/db.php";

$error = "";

if (isset($_SESSION['id_pengguna'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nim_nip = trim($_POST['nim_nip'] ?? "");
    $password = $_POST['password'] ?? "";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_pengguna, nim_nip, nama, password, role
         FROM pengguna
         WHERE nim_nip = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $nim_nip);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && $password === $user['password']) {
        session_regenerate_id(true);

        $_SESSION['id_pengguna'] = $user['id_pengguna'];
        $_SESSION['nim_nip'] = $user['nim_nip'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        header("Location: ../pages/dashboard.php");
        exit;
    } else {
        $error = "NIM/NIP atau password salah.";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Peminjaman Kampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="login-container">
    <h2>Login</h2>
    <p>Sistem Informasi Peminjaman Ruangan dan Fasilitas Kampus</p>

    <?php if ($error != ""): ?>
        <p class="error-message">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">
        <label>NIM/NIP</label>
        <input type="text" name="nim_nip" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Masuk</button>
    </form>
</div>

</body>
</html>
