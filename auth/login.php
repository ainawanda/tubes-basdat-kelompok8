
<?php
session_start();

require_once "../config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nim_nip = trim($_POST["nim_nip"]);
    $password = $_POST["password"];

    $query = "SELECT * FROM pengguna WHERE nim_nip = ?";
    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param($stmt, "s", $nim_nip);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user) {

        // Mendukung password biasa maupun password_hash
        $password_valid = password_verify($password, $user["password"])
            || hash_equals((string)$user["password"], $password);

        if ($password_valid) {

            $_SESSION["id_pengguna"] = $user["id_pengguna"];
            $_SESSION["nim_nip"] = $user["nim_nip"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["role"] = $user["role"];

            header("Location: ../pages/dashboard.php");
            exit;

        } else {
            $error = "Password yang kamu masukkan salah.";
        }

    } else {
        $error = "NIM/NIP tidak ditemukan.";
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
<body class="login-page">
    <div class="login-box">
        <h1>Login</h1>
        <p>Sistem Informasi Peminjaman Ruangan dan Fasilitas Kampus</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>NIM / NIP</label>
            <input type="text" name="nim_nip"
                   placeholder="Masukkan NIM atau NIP" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>
