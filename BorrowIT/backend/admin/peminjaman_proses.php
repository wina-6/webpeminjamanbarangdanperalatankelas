<?php
require_once __DIR__ . '/../proses.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_peminjaman'])) {
    $id_peminjam = (int) ($_POST['id_peminjam'] ?? 0);
    $id_barang = (int) ($_POST['id_barang'] ?? 0);
    $jumlah = (int) ($_POST['jumlah'] ?? 0);
    $tanggal_pinjam = $_POST['tanggal_pinjam'] ?? '';
    $alasan = trim($_POST['alasan'] ?? '');

    $tanggal_obj = DateTime::createFromFormat('!Y-m-d', $tanggal_pinjam);

    if (!$tanggal_obj || $tanggal_obj->format('Y-m-d') !== $tanggal_pinjam) {
        exit("Tanggal pinjam tidak valid.");
    }

    $tanggal_kembali = (clone $tanggal_obj)
        ->modify('+3 days')
        ->format('Y-m-d');

    $status = "Menunggu";

    if ($id_peminjam <= 0 || $id_barang <= 0 || $jumlah <= 0 || $alasan === '') {
        exit("Data peminjaman tidak valid.");
    }

    mysqli_begin_transaction($conn);

    try {
        // Memeriksa stok barang sebelum pengajuan disimpan
        $stmt_stok = mysqli_prepare($conn, "
            SELECT stok
            FROM barang
            WHERE id_barang = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt_stok, "i", $id_barang);
        mysqli_stmt_execute($stmt_stok);
        $data_stok = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_stok));
        mysqli_stmt_close($stmt_stok);

        if (!$data_stok) {
            mysqli_rollback($conn);
            exit("Barang tidak ditemukan.");
        }

        if ($data_stok['stok'] <= 0) {
            mysqli_rollback($conn);
            exit("Maaf, stok barang sedang habis. Kamu tidak bisa meminjam barang ini.");
        }

        if ($jumlah > $data_stok['stok']) {
            mysqli_rollback($conn);
            exit("Jumlah yang kamu minta melebihi stok tersedia.");
        }

        // 1. Menyimpan data peminjaman
        $stmt = mysqli_prepare($conn, "
            INSERT INTO peminjaman
            (id_peminjam, tanggal_pinjam, tanggal_kembali, alasan, status)
            VALUES (?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issss",
            $id_peminjam,
            $tanggal_pinjam,
            $tanggal_kembali,
            $alasan,
            $status
        );

        mysqli_stmt_execute($stmt);
        $id_peminjaman = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // 2. Menyimpan detail barang yang dipinjam
        $stmt_detail = mysqli_prepare($conn, "
            INSERT INTO detail_peminjaman
            (id_peminjaman, id_barang, jumlah)
            VALUES (?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt_detail,
            "iii",
            $id_peminjaman,
            $id_barang,
            $jumlah
        );

        mysqli_stmt_execute($stmt_detail);
        mysqli_stmt_close($stmt_detail);

        mysqli_commit($conn);

        $_SESSION['pesan_verifikasi'] = "Pengajuan peminjaman berhasil disimpan.";
        header("Location: ../../admin/data_transaksi.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conn);
        exit("Gagal mengajukan peminjaman: " . htmlspecialchars($e->getMessage()));
    }
}

header("Location: ../../admin/data_transaksi.php");
exit;
