<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <h2>Peminjaman Kampus</h2>
        <span>Role: <?= htmlspecialchars($role) ?></span>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            Dashboard
        </a>

        <a href="data.php" class="<?= $current_page === 'data.php' ? 'active' : '' ?>">
            Data Aset
        </a>

        <?php if (in_array($role, ['mahasiswa', 'dosen'])): ?>
            <a href="proses_peminjaman.php" class="<?= $current_page === 'proses_peminjaman.php' ? 'active' : '' ?>">
                Ajukan Peminjaman
            </a>
        <?php endif; ?>

        <a href="riwayat.php" class="<?= $current_page === 'riwayat.php' ? 'active' : '' ?>">
            Riwayat Peminjaman
        </a>

        <?php if (in_array($role, ['admin', 'staf'])): ?>
            <a href="persetujuan.php" class="<?= $current_page === 'persetujuan.php' ? 'active' : '' ?>">
                Persetujuan
            </a>
            <a href="pengembalian.php" class="<?= $current_page === 'pengembalian.php' ? 'active' : '' ?>">
                Pengembalian
            </a>
        <?php endif; ?>

        <a href="laporan.php" class="<?= $current_page === 'laporan.php' ? 'active' : '' ?>">
            Laporan
        </a>

        <a href="../auth/logout.php" class="logout" onclick="return confirm('Yakin ingin keluar?')">
            Logout
        </a>
    </nav>
</aside>