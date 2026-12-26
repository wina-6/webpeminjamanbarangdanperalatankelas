<?php
// Pengecekan login dan role. Panggil di bagian paling atas halaman.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sudah_login() {
    return isset($_SESSION['id_user'], $_SESSION['role']);
}

function is_admin() {
    return sudah_login() && $_SESSION['role'] === 'admin';
}

function is_mahasiswa() {
    return sudah_login() && $_SESSION['role'] === 'mahasiswa';
}

// Menentukan path relatif ke index.php berdasarkan kedalaman pemanggilan
function url_login() {
    return file_exists(__DIR__ . '/../../index.php')
        ? (strpos($_SERVER['PHP_SELF'], '/backend/') !== false ? '../../index.php' : '../index.php')
        : 'index.php';
}

// Untuk halaman/aksi yang hanya boleh dibuka admin
function wajib_admin() {
    if (!sudah_login()) {
        header("Location: " . url_login());
        exit;
    }
    if (!is_admin()) {
        http_response_code(403);
        exit("Akses ditolak. Halaman ini khusus admin.");
    }
}

// Untuk halaman/aksi yang hanya boleh dibuka mahasiswa
function wajib_mahasiswa() {
    if (!sudah_login()) {
        header("Location: " . url_login());
        exit;
    }
    if (!is_mahasiswa()) {
        http_response_code(403);
        exit("Akses ditolak. Halaman ini khusus mahasiswa.");
    }
}

// Untuk skrip pembuatan akun: hanya boleh dari komputer server sendiri
function wajib_localhost() {
    if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit("Akses ditolak.");
    }
}

// Cek apakah username (NIM) sudah dipakai
function username_dipakai($conn, $username) {
    $q = mysqli_prepare($conn, "SELECT 1 FROM users WHERE username = ?");
    mysqli_stmt_bind_param($q, "s", $username);
    mysqli_stmt_execute($q);
    $ada = mysqli_num_rows(mysqli_stmt_get_result($q)) > 0;
    mysqli_stmt_close($q);
    return $ada;
}

// Akun mahasiswa: username = NIM
function buat_akun_mahasiswa($conn, $nim, $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $q = mysqli_prepare(
        $conn,
        "INSERT INTO users (username, password, role) VALUES (?, ?, 'mahasiswa')"
    );
    mysqli_stmt_bind_param($q, "ss", $nim, $hash);
    $ok = mysqli_stmt_execute($q);
    mysqli_stmt_close($q);
    return $ok;
}
