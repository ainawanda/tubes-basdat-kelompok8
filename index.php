<?php
session_start();

if (isset($_SESSION['id_pengguna'])) {
    header("Location: pages/dashboard.php");
    exit;
}

header("Location: auth/login.php");
exit;
?>
