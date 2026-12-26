<?php
require_once __DIR__ . '/../proses.php';

wajib_mahasiswa();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_peminjaman'])) {
    // Mahasiswa hanya bisa mengajukan atas namanya sendiri
    $id_peminjam = $id_saya;

    $id_barang = (int) ($_POST['id_barang'] ?? 0);
    $jumlah = (int) ($_POST['jumlah'] ?? 0);
    $tanggal_pinjam = $_POST['tanggal_pinjam'] ?? '';
    $alasan = trim($_POST['alasan'] ?? '');

    $tanggal_obj = DateTime::createFromFormat('!Y-m-d', $tanggal_pinjam);

    if (!$tanggal_obj || $tanggal_obj->format('Y-m-d') !== $tanggal_pinjam) {
        exit("Tanggal pinjam tidak valid.");
    }

    // Menentukan tanggal kembali otomatis, maksimal 3 hari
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

        // 3. Membuat notifikasi untuk admin
        $stmt_info = mysqli_prepare($conn, "
            SELECT peminjam.nama, barang.nama_barang
            FROM peminjam
            JOIN barang ON barang.id_barang = ?
            WHERE peminjam.id_peminjam = ?
        ");

        mysqli_stmt_bind_param($stmt_info, "ii", $id_barang, $id_peminjam);
        mysqli_stmt_execute($stmt_info);
        mysqli_stmt_bind_result($stmt_info, $nama_peminjam_notif, $nama_barang_notif);
        mysqli_stmt_fetch($stmt_info);
        mysqli_stmt_close($stmt_info);

        $judul_notifikasi = "Pengajuan Peminjaman Baru";
        $pesan_notifikasi = "$nama_peminjam_notif mengajukan peminjaman $nama_barang_notif.";

        $stmt_notifikasi = mysqli_prepare($conn, "
            INSERT INTO notifikasi
            (penerima, id_peminjam, jenis_notifikasi, judul, pesan)
            VALUES ('admin', NULL, 'pengajuan_peminjaman', ?, ?)
        ");

        mysqli_stmt_bind_param($stmt_notifikasi, "ss", $judul_notifikasi, $pesan_notifikasi);
        mysqli_stmt_execute($stmt_notifikasi);
        mysqli_stmt_close($stmt_notifikasi);

        mysqli_commit($conn);

        $_SESSION['pesan_verifikasi'] = "Pengajuan peminjaman berhasil dikirim!";
        header("Location: ../../mahasiswa/ajukan_peminjaman.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conn);
        exit("Gagal mengajukan peminjaman: " . htmlspecialchars($e->getMessage()));
    }
}

header("Location: ../../mahasiswa/ajukan_peminjaman.php");
exit;
