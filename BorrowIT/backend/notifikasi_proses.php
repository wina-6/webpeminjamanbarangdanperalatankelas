<?php
require_once __DIR__ . '/proses.php';

// ========================================
// NOTIFIKASI OTOMATIS PENGEMBALIAN (H-1 & H+1)
// ========================================
function buat_notifikasi_otomatis($conn) {
    // 1. Membuat pengingat H-1
    $sql_pengingat = "
        INSERT INTO notifikasi
        (
            penerima,
            id_peminjam,
            id_peminjaman,
            jenis_notifikasi,
            judul,
            pesan
        )
        SELECT
            'mahasiswa',
            p.id_peminjam,
            p.id_peminjaman,
            'pengingat_h1',
            'Pengingat Pengembalian Besok',
            CONCAT(
                'Besok, ',
                DATE_FORMAT(p.tanggal_kembali, '%d-%m-%Y'),
                ', adalah batas pengembalian barang pinjamanmu. Mohon kembalikan tepat waktu.'
            )
        FROM peminjaman p
        WHERE p.status = 'Disetujui'
        AND p.tanggal_kembali = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        AND EXISTS (
            SELECT 1
            FROM detail_peminjaman dp
            WHERE dp.id_peminjaman = p.id_peminjaman
            AND NOT EXISTS (
                SELECT 1
                FROM pengembalian pg
                WHERE pg.id_detail = dp.id_detail
                AND pg.status = 'Diterima'
            )
        )
        AND NOT EXISTS (
            SELECT 1
            FROM notifikasi n
            WHERE n.penerima = 'mahasiswa'
            AND n.id_peminjam = p.id_peminjam
            AND n.id_peminjaman = p.id_peminjaman
            AND n.jenis_notifikasi = 'pengingat_h1'
        )
    ";

    mysqli_query($conn, $sql_pengingat);

    // 2. Membuat peringatan keterlambatan H+1
    $sql_terlambat = "
        INSERT INTO notifikasi
        (
            penerima,
            id_peminjam,
            id_peminjaman,
            jenis_notifikasi,
            judul,
            pesan
        )
        SELECT
            'mahasiswa',
            p.id_peminjam,
            p.id_peminjaman,
            'terlambat_h1',
            'Peringatan Keterlambatan Pengembalian',
            CONCAT(
                'Barang pinjamanmu sudah melewati batas pengembalian sejak ',
                DATE_FORMAT(p.tanggal_kembali, '%d-%m-%Y'),
                '. Mohon segera menyelesaikan pengembalian.'
            )
        FROM peminjaman p
        WHERE p.status = 'Disetujui'
        AND p.tanggal_kembali < CURDATE()
        AND EXISTS (
            SELECT 1
            FROM detail_peminjaman dp
            WHERE dp.id_peminjaman = p.id_peminjaman
            AND NOT EXISTS (
                SELECT 1
                FROM pengembalian pg
                WHERE pg.id_detail = dp.id_detail
                AND pg.status = 'Diterima'
            )
        )
        AND NOT EXISTS (
            SELECT 1
            FROM notifikasi n
            WHERE n.penerima = 'mahasiswa'
            AND n.id_peminjam = p.id_peminjam
            AND n.id_peminjaman = p.id_peminjaman
            AND n.jenis_notifikasi = 'terlambat_h1'
        )
    ";

    mysqli_query($conn, $sql_terlambat);
}

// Menghitung jumlah notifikasi yang belum dibaca
function hitung_notifikasi_baru($conn, $is_admin, $id_saya) {
    if ($is_admin) {
        $q = mysqli_query($conn, "
            SELECT COUNT(*) AS total
            FROM notifikasi
            WHERE penerima = 'admin'
            AND status_baca = 0
        ");
        if ($q) {
            $data = mysqli_fetch_assoc($q);
            return (int) $data['total'];
        }
        return 0;
    }

    $stmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total
        FROM notifikasi
        WHERE penerima = 'mahasiswa'
        AND id_peminjam = ?
        AND status_baca = 0
    ");
    mysqli_stmt_bind_param($stmt, "i", $id_saya);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return (int) $total;
}

// Mengambil daftar notifikasi berdasarkan role
function ambil_notifikasi($conn, $is_admin, $id_saya) {
    if ($is_admin) {
        return mysqli_query($conn, "
            SELECT *
            FROM notifikasi
            WHERE penerima = 'admin'
            ORDER BY tanggal_dibuat DESC
        ");
    }

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM notifikasi
        WHERE penerima = 'mahasiswa'
        AND id_peminjam = ?
        ORDER BY tanggal_dibuat DESC
    ");
    mysqli_stmt_bind_param($stmt, "i", $id_saya);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// Jalankan pembuatan pengingat otomatis saat pengguna login
if (sudah_login()) {
    buat_notifikasi_otomatis($conn);
    $jumlah_notifikasi_baru = hitung_notifikasi_baru($conn, is_admin(), $id_saya);
} else {
    $jumlah_notifikasi_baru = 0;
}

// Proses menandai notifikasi sudah dibaca (saat dipanggil langsung via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tandai_dibaca'])) {
    if (!sudah_login()) {
        header("Location: ../index.php");
        exit;
    }

    $id_notifikasi = (int) ($_POST['id_notifikasi'] ?? 0);

    if ($id_notifikasi <= 0) {
        exit("ID notifikasi tidak valid.");
    }

    if (is_admin()) {
        $stmt = mysqli_prepare($conn, "
            UPDATE notifikasi
            SET status_baca = 1
            WHERE id_notifikasi = ?
            AND penerima = 'admin'
            AND status_baca = 0
        ");
        mysqli_stmt_bind_param($stmt, "i", $id_notifikasi);
    } else {
        $stmt = mysqli_prepare($conn, "
            UPDATE notifikasi
            SET status_baca = 1
            WHERE id_notifikasi = ?
            AND penerima = 'mahasiswa'
            AND id_peminjam = ?
            AND status_baca = 0
        ");
        mysqli_stmt_bind_param($stmt, "ii", $id_notifikasi, $id_saya);
    }

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        exit("Gagal memperbarui status notifikasi.");
    }

    mysqli_stmt_close($stmt);
    $_SESSION['pesan_verifikasi'] = "Notifikasi berhasil ditandai sudah dibaca.";

    $tujuan = is_admin() ? '../admin/notifikasi.php' : '../mahasiswa/notifikasi.php';
    header("Location: $tujuan");
    exit;
}
