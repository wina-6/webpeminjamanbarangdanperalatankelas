<?php
require_once __DIR__ . '/../proses.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../admin/pemantauan_laporan.php");
    exit;
}
// PROSES PENOLAKAN DENGAN CATATAN ADMIN
if (isset($_POST['kirim_penolakan'])) {
    $jenis = $_POST['jenis_penolakan'] ?? '';
    $id = (int) ($_POST['id_penolakan'] ?? 0);
    $catatan = trim($_POST['catatan_penolakan'] ?? '');

    if (
        !in_array($jenis, ['peminjaman', 'pengembalian'], true) ||
        $id <= 0 ||
        $catatan === ''
    ) {
        exit("Data penolakan tidak valid. Catatan wajib diisi.");
    }

    // Arahkan ke proses verifikasi yang sudah ada
    if ($jenis === 'peminjaman') {
        $_POST['id_peminjaman'] = $id;
        $_POST['status_baru'] = 'Ditolak';
        $_POST['verifikasi_peminjaman'] = '1';
        $_POST['catatan_admin'] = $catatan;
    } else {
        $_POST['id_pengembalian'] = $id;
        $_POST['verifikasi_pengembalian'] = 'Ditolak';
        $_POST['catatan_admin'] = $catatan;
    }
}
// VERIFIKASI PEMINJAMAN + LOGIKA STOK
if (isset($_POST['verifikasi_peminjaman'])) {
    $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
    $status_baru = $_POST['status_baru'] ?? '';

    if (
        $id_peminjaman <= 0 ||
        !in_array($status_baru, ['Disetujui', 'Ditolak'], true)
    ) {
        exit("Data verifikasi tidak valid.");
    }

    mysqli_begin_transaction($conn);

    try {
        // Kunci transaksi agar tidak diverifikasi dua kali
        $stmt = mysqli_prepare($conn, "
            SELECT id_peminjam, status
            FROM peminjaman
            WHERE id_peminjaman = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $id_peminjaman);
        mysqli_stmt_execute($stmt);
        $peminjaman = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (
            !$peminjaman ||
            !in_array($peminjaman['status'], ['Menunggu', 'Ditolak'], true) ||
            ($peminjaman['status'] === 'Ditolak' && $status_baru !== 'Disetujui')
        ) {
            throw new Exception("Peminjaman tidak ditemukan atau sudah diverifikasi.");
        }

        // Stok hanya dikurangi jika disetujui
        if ($status_baru === 'Disetujui') {
            $stmt = mysqli_prepare($conn, "
                SELECT dp.id_barang, dp.jumlah, b.stok
                FROM detail_peminjaman dp
                JOIN barang b ON b.id_barang = dp.id_barang
                WHERE dp.id_peminjaman = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $id_peminjaman);
            mysqli_stmt_execute($stmt);
            $detail = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($detail) === 0) {
                mysqli_stmt_close($stmt);
                throw new Exception("Detail barang peminjaman tidak ditemukan.");
            }

            while ($barang = mysqli_fetch_assoc($detail)) {
                if ($barang['stok'] < $barang['jumlah']) {
                    mysqli_stmt_close($stmt);
                    throw new Exception("Stok barang tidak mencukupi. Peminjaman tidak dapat disetujui.");
                }

                $update_stok = mysqli_prepare($conn, "
                    UPDATE barang
                    SET stok = stok - ?
                    WHERE id_barang = ?
                    AND stok >= ?
                ");

                mysqli_stmt_bind_param(
                    $update_stok,
                    "iii",
                    $barang['jumlah'],
                    $barang['id_barang'],
                    $barang['jumlah']
                );

                mysqli_stmt_execute($update_stok);

                if (mysqli_stmt_affected_rows($update_stok) !== 1) {
                    mysqli_stmt_close($update_stok);
                    mysqli_stmt_close($stmt);
                    throw new Exception("Gagal memperbarui stok barang.");
                }

                mysqli_stmt_close($update_stok);
            }

            mysqli_stmt_close($stmt);
        }

        // Perbarui status peminjaman
        $stmt = mysqli_prepare($conn, "
            UPDATE peminjaman
            SET status = ?
            WHERE id_peminjaman = ?
        ");

        mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_peminjaman);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Buat notifikasi mahasiswa
        $judul = ($status_baru === 'Disetujui')
            ? "Peminjaman Disetujui"
            : "Peminjaman Ditolak";

        $pesan = ($status_baru === 'Disetujui')
            ? "Pengajuan peminjaman kamu telah disetujui oleh admin."
            : "Pengajuan peminjaman kamu ditolak oleh admin.\n\nCatatan Admin: " . trim($_POST['catatan_admin'] ?? '');

        $stmt = mysqli_prepare($conn, "
            INSERT INTO notifikasi
            (penerima, id_peminjam, judul, pesan)
            VALUES ('mahasiswa', ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iss",
            $peminjaman['id_peminjam'],
            $judul,
            $pesan
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        $_SESSION['pesan_verifikasi'] = "Peminjaman berhasil diperbarui menjadi $status_baru.";
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['pesan_verifikasi'] = $e->getMessage();
    }

    header("Location: ../../admin/pemantauan_laporan.php");
    exit;
}

// VERIFIKASI PENGEMBALIAN + LOGIKA STOK
if (isset($_POST['verifikasi_pengembalian'])) {
    $id_pengembalian = (int) ($_POST['id_pengembalian'] ?? 0);
    $kondisi_barang = $_POST['kondisi_barang'] ?? '';
    $status_baru = $_POST['verifikasi_pengembalian'];
    $deksripsi = trim($_POST['deksripsi'] ?? '');

    if (
        $id_pengembalian <= 0 ||
        !in_array($status_baru, ['Diterima', 'Ditolak'], true) ||
        (
            $status_baru === 'Diterima' &&
            !in_array($kondisi_barang, ['Baik', 'Perlu Perbaikan', 'Rusak'], true)
        )
    ) {
        exit("Data pengembalian tidak valid.");
    }

    if (
        $status_baru === 'Diterima' &&
        $kondisi_barang !== 'Baik' &&
        $deksripsi === ''
    ) {
        exit("Deskripsi kerusakan wajib diisi.");
    }

    mysqli_begin_transaction($conn);

    try {
        // Ambil data pengembalian dan kunci agar tidak diproses dua kali
        $stmt = mysqli_prepare($conn, "
            SELECT
                pg.status,
                dp.id_barang,
                dp.jumlah,
                p.id_peminjam,
                p.status AS status_peminjaman
            FROM pengembalian pg
            JOIN detail_peminjaman dp
                ON pg.id_detail = dp.id_detail
            JOIN peminjaman p
                ON dp.id_peminjaman = p.id_peminjaman
            WHERE pg.id_pengembalian = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $id_pengembalian);
        mysqli_stmt_execute($stmt);
        $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (
            !$data ||
            !in_array($data['status'], ['Menunggu', 'Ditolak'], true) ||
            ($data['status'] === 'Ditolak' && $status_baru !== 'Diterima')
        ) {
            throw new Exception("Pengembalian tidak ditemukan atau sudah diverifikasi.");
        }

        if ($data['status_peminjaman'] !== 'Disetujui') {
            throw new Exception("Status peminjaman belum disetujui.");
        }

        // Ubah status pengembalian
        if ($status_baru === 'Diterima') {

            $stmt = mysqli_prepare($conn, "
                UPDATE pengembalian
                SET kondisi_barang = ?, status = ?
                WHERE id_pengembalian = ?
                AND status IN ('Menunggu', 'Ditolak')
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $kondisi_barang,
                $status_baru,
                $id_pengembalian
            );

        } else {

            $stmt = mysqli_prepare($conn, "
                UPDATE pengembalian
                SET status = ?
                WHERE id_pengembalian = ?
                AND status = 'Menunggu'
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $status_baru,
                $id_pengembalian
            );
        }
                    // Jalankan update status pengembalian
                    mysqli_stmt_execute($stmt);

                    if (mysqli_stmt_affected_rows($stmt) !== 1) {
                        mysqli_stmt_close($stmt);
                        throw new Exception("Gagal memperbarui status pengembalian.");
                    }

                    mysqli_stmt_close($stmt);

                    // Stok hanya bertambah jika pengembalian diterima
                    if ($status_baru === 'Diterima') {
                        $stmt = mysqli_prepare($conn, "
                            UPDATE barang
                            SET stok = stok + ?
                            WHERE id_barang = ?
                        ");

                        mysqli_stmt_bind_param(
                            $stmt,
                            "ii",
                            $data['jumlah'],
                            $data['id_barang']
                        );

                        mysqli_stmt_execute($stmt);

                        if (mysqli_stmt_affected_rows($stmt) !== 1) {
                            mysqli_stmt_close($stmt);
                            throw new Exception("Gagal menambahkan stok barang.");
                        }

                        mysqli_stmt_close($stmt);
                    }

        // Simpan laporan jika barang rusak atau perlu perbaikan
        if ($status_baru === 'Diterima' && $kondisi_barang !== 'Baik') {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO laporan_kerusakan
                (id_pengembalian, deksripsi, status_laporan)
                VALUES (?, ?, 'Menunggu')
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "is",
                $id_pengembalian,
                $deksripsi
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        // Buat notifikasi untuk mahasiswa
        if ($status_baru === 'Diterima') {
            $judul = "Pengembalian Diterima";
            $pesan = "Pengembalian barang kamu telah diterima oleh admin.";
        } else {
            $judul = "Pengembalian Ditolak";
            $pesan = "Pengajuan pengembalian kamu ditolak oleh admin.\n\nCatatan Admin: " . trim($_POST['catatan_admin'] ?? '');
        }

        $stmt = mysqli_prepare($conn, "
            INSERT INTO notifikasi
            (penerima, id_peminjam, judul, pesan)
            VALUES ('mahasiswa', ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iss",
            $data['id_peminjam'],
            $judul,
            $pesan
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        $_SESSION['pesan_verifikasi'] = "Pengembalian berhasil diperbarui menjadi $status_baru.";
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['pesan_verifikasi'] = $e->getMessage();
    }

    header("Location: ../../admin/pemantauan_laporan.php");
    exit;
}

header("Location: ../../admin/pemantauan_laporan.php");
exit;
