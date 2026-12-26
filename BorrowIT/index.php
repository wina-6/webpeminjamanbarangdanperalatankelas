<?php
require_once __DIR__ . '/backend/configuration/auth.php';

// Jika sudah login, arahkan langsung ke dasbor sesuai role
if (sudah_login()) {
    if (is_admin()) {
        header("Location: admin/dasbor.php");
    } else {
        header("Location: mahasiswa/dasbor.php");
    }
    exit;
}

$login_error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow IT | Masuk</title>
    <link rel="stylesheet" href="frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <div id="login-page">
        <div class="login-card">
            <div class="login-brand">
                <div class="logo-box">b</div>
                <h2>Borrow IT</h2>
                <p>Peminjaman Barang dan Peralatan Kelas</p>
            </div>

            <h3 class="login-title">Masuk</h3>
            <?php if (isset($_GET['gagal']) || $login_error !== '') { ?>
                <p style="color:#dc2626; margin-bottom:12px;">
                    <?= htmlspecialchars($login_error !== '' ? $login_error : 'Username, password, atau role salah!'); ?>
                </p>
            <?php } ?>

            <form action="backend/proses_login.php" method="POST">
                <div class="input-group">
                    <label>Masuk sebagai</label>
                    <label style="display:inline; margin-right:16px;">
                        <input type="radio" name="role" value="mahasiswa" style="width:auto;" checked> Mahasiswa
                    </label>
                    <label style="display:inline;">
                        <input type="radio" name="role" value="admin" style="width:auto;"> Admin
                    </label>
                </div>

                <div class="input-group">
                    <label>Nama Pengguna / NIM</label>
                    <input type="text" name="username" placeholder="Masukkan Username / NIM" required>
                </div>

                <div class="input-group">
                    <label>Kata Sandi</label>
                    <input type="password" name="password" placeholder="Masukkan Kata Sandi" required>
                </div>

                <button type="submit" class="btn-login">Masuk</button>
            </form>

            <a href="#" class="forgot-link">Lupa kata sandi?</a>
        </div>
    </div>
</body>

</html>
