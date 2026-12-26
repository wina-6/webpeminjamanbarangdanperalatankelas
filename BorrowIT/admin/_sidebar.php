<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<div id="sidebar">
    <div class="brand-title">🔹Borrow IT</div>
    <p><small>Peminjaman Barang dan Peralatan Kelas</small></p>
    <ul class="nav-list">
        <li>
            <a class="nav-link <?= $halaman_aktif === 'dasbor.php' ? 'active' : ''; ?>" href="dasbor.php">
                📊Dasbor
            </a>
        </li>
        <li>
            <a class="nav-link <?= ($halaman_aktif === 'data_transaksi.php' || $halaman_aktif === 'edit_peminjam.php') ? 'active' : ''; ?>" href="data_transaksi.php">
                👥Data Peminjam &amp; Transaksi
            </a>
        </li>
        <li>
            <a class="nav-link <?= $halaman_aktif === 'manajemen_barang.php' ? 'active' : ''; ?>" href="manajemen_barang.php">
                📦Manajemen Barang
            </a>
        </li>
        <li>
            <a class="nav-link <?= $halaman_aktif === 'pemantauan_laporan.php' ? 'active' : ''; ?>" href="pemantauan_laporan.php">
                📋Pemantauan & Laporan
            </a>
        </li>
        <li>
            <a class="nav-link <?= $halaman_aktif === 'riwayat.php' ? 'active' : ''; ?>" href="riwayat.php">
                🕘Riwayat Peminjaman
            </a>
        </li>
        <li>
            <a class="nav-link <?= $halaman_aktif === 'notifikasi.php' ? 'active' : ''; ?>" href="notifikasi.php">
                🔔Notifikasi
                <?php if (!empty($jumlah_notifikasi_baru) && $jumlah_notifikasi_baru > 0) { ?>
                    <span class="notification-badge">
                        <?= $jumlah_notifikasi_baru > 99 ? '99+' : $jumlah_notifikasi_baru; ?>
                    </span>
                <?php } ?>
            </a>
        </li>
        <li>
            <a class="nav-link <?= $halaman_aktif === 'akun.php' ? 'active' : ''; ?>" href="akun.php">
                ⚙️Akun dan Pengaturan
            </a>
        </li>
        <li class="nav-logout">
            <a class="nav-link" href="../backend/logout.php">🚪Keluar</a>
        </li>
    </ul>
</div>
