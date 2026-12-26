<?php
require_once __DIR__ . '/configuration/auth.php';

if (!sudah_login()) {
    header("Location: ../index.php");
    exit;
}

function kembali($pesan) {
    $tujuan = is_admin() ? '../admin/akun.php' : '../mahasiswa/akun.php';
    echo "<script>alert(" . json_encode($pesan) . "); window.location=" . json_encode($tujuan) . ";</script>";
    exit;
}

$file = $_FILES['foto'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
    kembali("Gagal. Pilih foto maksimal 2 MB.");
}

$info = getimagesize($file['tmp_name']);
$jenis = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!$info || !isset($jenis[$info['mime']])) {
    kembali("Format foto harus JPG, PNG, atau WEBP.");
}

$folder = dirname(__DIR__) . '/frontend/assets/uploads';
if (!is_dir($folder)) {
    mkdir($folder, 0755, true);
}

$nama = $folder . '/foto_' . (int) $_SESSION['id_user'];
$lama = glob($nama . '.*');
$tujuan_file = $nama . '.' . $jenis[$info['mime']];

if (!move_uploaded_file($file['tmp_name'], $tujuan_file)) {
    kembali("Foto gagal disimpan.");
}

foreach ($lama as $f) {
    if ($f !== $tujuan_file) {
        unlink($f);
    }
}

kembali("Foto profil berhasil diubah.");
