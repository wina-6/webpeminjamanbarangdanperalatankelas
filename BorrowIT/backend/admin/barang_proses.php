<?php
require_once __DIR__ . '/../proses.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../admin/manajemen_barang.php");
    exit;
}

// PROSES TAMBAH BARANG
if (isset($_POST['tambah_barang'])) {
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $kode_barang = trim($_POST['kode_barang'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $kondisi = trim($_POST['kondisi'] ?? '');
    $stok = (int) ($_POST['stok'] ?? 0);
    $lokasi = trim($_POST['lokasi'] ?? '');

    if (
        $id_kategori <= 0 ||
        $kode_barang === '' ||
        $nama_barang === '' ||
        $stok <= 0 ||
        $lokasi === '' ||
        !in_array($kondisi, ['Baik', 'Perlu Perbaikan', 'Rusak'], true)
    ) {
        exit("Data barang tidak valid.");
    }

    $stmt_cek = mysqli_prepare($conn, "SELECT id_kategori FROM kategori WHERE id_kategori = ?");
    mysqli_stmt_bind_param($stmt_cek, "i", $id_kategori);
    mysqli_stmt_execute($stmt_cek);
    $kategori_valid = mysqli_stmt_get_result($stmt_cek)->num_rows > 0;
    mysqli_stmt_close($stmt_cek);

    if (!$kategori_valid) {
        exit("Kategori tidak ditemukan.");
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO barang
        (id_kategori, kode_barang, nama_barang, kondisi, stok, lokasi)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isssis",
        $id_kategori,
        $kode_barang,
        $nama_barang,
        $kondisi,
        $stok,
        $lokasi
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $_SESSION['pesan_verifikasi'] = "Barang berhasil ditambahkan.";
        header("Location: ../../admin/manajemen_barang.php");
        exit;
    }

    $err = htmlspecialchars(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    exit("Gagal menambahkan barang: " . $err);
}

// PROSES EDIT BARANG
if (isset($_POST['edit_barang'])) {
    $id_barang = (int) ($_POST['id_barang'] ?? 0);
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $kode_barang = trim($_POST['kode_barang'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $kondisi = trim($_POST['kondisi'] ?? '');
    $stok = (int) ($_POST['stok'] ?? 0);
    $lokasi = trim($_POST['lokasi'] ?? '');

    if (
        $id_barang <= 0 ||
        $id_kategori <= 0 ||
        $kode_barang === '' ||
        $nama_barang === '' ||
        $stok < 0 ||
        $lokasi === '' ||
        !in_array($kondisi, ['Baik', 'Perlu Perbaikan', 'Rusak'], true)
    ) {
        exit("Data barang tidak valid.");
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE barang
        SET id_kategori = ?,
            kode_barang = ?,
            nama_barang = ?,
            kondisi = ?,
            stok = ?,
            lokasi = ?
        WHERE id_barang = ?
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isssisi",
        $id_kategori,
        $kode_barang,
        $nama_barang,
        $kondisi,
        $stok,
        $lokasi,
        $id_barang
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $_SESSION['pesan_verifikasi'] = "Barang berhasil diperbarui.";
        header("Location: ../../admin/manajemen_barang.php");
        exit;
    }

    mysqli_stmt_close($stmt);
    exit("Gagal mengedit barang.");
}

// PROSES HAPUS BARANG
if (isset($_POST['hapus_barang'])) {
    $id_barang = (int) ($_POST['id_barang'] ?? 0);

    if ($id_barang <= 0) {
        exit("ID barang tidak valid.");
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM barang WHERE id_barang = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_barang);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $_SESSION['pesan_verifikasi'] = "Barang berhasil dihapus.";
        header("Location: ../../admin/manajemen_barang.php");
        exit;
    }

    mysqli_stmt_close($stmt);
    exit("Gagal menghapus barang. Barang mungkin masih memiliki riwayat transaksi.");
}

header("Location: ../../admin/manajemen_barang.php");
exit;
