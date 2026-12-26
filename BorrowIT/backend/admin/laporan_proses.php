<?php
require_once __DIR__ . '/../proses.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../admin/pemantauan_laporan.php");
    exit;
}

// PROSES PEMBUATAN LAPORAN KERUSAKAN MANUAL OLEH ADMIN
if (isset($_POST['buat_laporan_kerusakan'])) {
    $id_barang = (int) ($_POST['id_barang'] ?? 0);
    $deksripsi = trim($_POST['deksripsi'] ?? '');
    $jumlah = (int) ($_POST['jumlah'] ?? 0);
$tingkat_kerusakan = $_POST['tingkat_kerusakan'] ?? '';

    if (
        $id_barang <= 0 ||
        $jumlah <= 0 ||
        !in_array($tingkat_kerusakan, ['Rusak', 'Perlu Perbaikan'], true) ||
        $deksripsi === ''
    ) {
        exit("Semua data laporan kerusakan wajib diisi dengan benar.");
    }

    $stmt_cek = mysqli_prepare($conn, "
        SELECT COUNT(*)
        FROM barang
        WHERE id_barang = ?
    ");

    mysqli_stmt_bind_param($stmt_cek, "i", $id_barang);
    mysqli_stmt_execute($stmt_cek);
    mysqli_stmt_bind_result($stmt_cek, $jumlah_barang);
    mysqli_stmt_fetch($stmt_cek);
    mysqli_stmt_close($stmt_cek);

    if ($jumlah_barang == 0) {
        exit("Barang tidak ditemukan.");
    }

    $stmt_laporan = mysqli_prepare($conn, "
        INSERT INTO laporan_kerusakan
        (id_pengembalian, id_barang, jumlah, tingkat_kerusakan, deksripsi, status_laporan)
        VALUES (NULL, ?, ?, ?, ?, 'Menunggu')
    ");

    if (!$stmt_laporan) {
        exit("Gagal menyiapkan laporan kerusakan.");
    }

    mysqli_stmt_bind_param(
        $stmt_laporan,
        "iiss",
        $id_barang,
        $jumlah,
        $tingkat_kerusakan,
        $deksripsi
    );

    if (mysqli_stmt_execute($stmt_laporan)) {
        mysqli_stmt_close($stmt_laporan);
        $_SESSION['pesan_verifikasi'] = "Laporan kerusakan berhasil ditambahkan.";
        header("Location: ../../admin/pemantauan_laporan.php");
        exit;
    }

    mysqli_stmt_close($stmt_laporan);
    exit("Gagal menyimpan laporan kerusakan.");
}

// PROSES MENGUBAH STATUS LAPORAN KERUSAKAN
if (isset($_POST['ubah_status_laporan'])) {
    $id_laporan = (int) ($_POST['id_laporan'] ?? 0);
    $status_baru = $_POST['status_laporan'] ?? '';

    $status_valid = [
        'Menunggu',
        'Dalam Perbaikan',
        'Selesai'
    ];

    if ($id_laporan <= 0 || !in_array($status_baru, $status_valid, true)) {
        exit("Data laporan atau status tidak valid.");
    }

    $stmt_status = mysqli_prepare($conn, "
        UPDATE laporan_kerusakan
        SET status_laporan = ?
        WHERE id_laporan = ?
    ");

    mysqli_stmt_bind_param($stmt_status, "si", $status_baru, $id_laporan);

    if (mysqli_stmt_execute($stmt_status)) {
        mysqli_stmt_close($stmt_status);
        $_SESSION['pesan_verifikasi'] = "Status laporan berhasil diubah menjadi $status_baru.";
        header("Location: ../../admin/pemantauan_laporan.php");
        exit;
    }

    mysqli_stmt_close($stmt_status);
    exit("Gagal mengubah status laporan.");
}

header("Location: ../../admin/pemantauan_laporan.php");
exit;
