<?php
require_once __DIR__ . '/configuration/auth.php';
require_once __DIR__ . '/configuration/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

// Mengambil data dari form
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

// Mencari username di tabel users
$query = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($query, "s", $username);
mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);
$user = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($query);

// Memeriksa username, password, dan role
if (
    $user &&
    password_verify($password, $user['password']) &&
    in_array($user['role'], ['admin', 'mahasiswa'], true) &&
    $user['role'] === $role
) {
    session_regenerate_id(true);
    $_SESSION['id_user'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    if ($user['role'] === 'admin') {
        header("Location: ../admin/dasbor.php");
    } else {
        header("Location: ../mahasiswa/dasbor.php");
    }
    exit;
}

if (!$user) {
    $_SESSION['login_error'] = "Username tidak ditemukan.";
} elseif (!password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = "Kata sandi salah.";
} else {
    $_SESSION['login_error'] = "Role tidak sesuai. Pilihanmu: '" . $role . "', terdaftar sebagai: '" . $user['role'] . "'.";
}

header("Location: ../index.php?gagal=1");
exit;
