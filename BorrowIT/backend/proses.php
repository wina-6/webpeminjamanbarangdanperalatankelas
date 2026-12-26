<?php
require_once __DIR__ . '/configuration/auth.php';
require_once __DIR__ . '/configuration/koneksi.php';

// Identitas pengguna yang sedang login
$id_saya = 0;
$nama_saya = $_SESSION['username'] ?? '';

if (sudah_login() && is_mahasiswa()) {
    $q = mysqli_prepare(
        $conn,
        "SELECT id_peminjam, nama FROM peminjam WHERE nim = ?"
    );

    mysqli_stmt_bind_param($q, "s", $_SESSION['username']);
    mysqli_stmt_execute($q);

    if ($saya = mysqli_fetch_assoc(mysqli_stmt_get_result($q))) {
        $id_saya = (int) $saya['id_peminjam'];
        $nama_saya = $saya['nama'];
    }

    mysqli_stmt_close($q);
}

// Menampilkan pesan alert hasil aksi lalu menghapusnya dari session
function tampilkan_pesan_flash() {
    if (isset($_SESSION['pesan_verifikasi'])) {
        echo "<script>alert(" . json_encode($_SESSION['pesan_verifikasi']) . ");</script>";
        unset($_SESSION['pesan_verifikasi']);
    }
}

