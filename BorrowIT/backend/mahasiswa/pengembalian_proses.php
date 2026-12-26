
<?php
require_once __DIR__ . '/../proses.php';

wajib_mahasiswa();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_pengembalian'])) {
    $id_detail = (int) ($_POST['id_detail'] ?? 0);
    $asal = '../../mahasiswa/ajukan_peminjaman.php';

    if ($id_detail <= 0) {
        exit("Data peminjaman tidak valid.");
    }

    // =====================================
    // 1. VALIDASI FOTO
    // =====================================
    if (!isset($_FILES['foto_pengembalian']) ||
        $_FILES['foto_pengembalian']['error'] !== UPLOAD_ERR_OK) {
        exit("Foto kondisi barang wajib diunggah.");
    }

    $file_foto = $_FILES['foto_pengembalian'];

    // Maksimal 2 MB
    if ($file_foto['size'] > 2 * 1024 * 1024) {
        exit("Ukuran foto maksimal 2 MB.");
    }

    // Periksa tipe file berdasarkan MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file_foto['tmp_name']);
    finfo_close($finfo);

    $tipe_diizinkan = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($tipe_diizinkan[$mime])) {
        exit("Format foto harus JPG, PNG, atau WEBP.");
    }

    // =====================================
    // 2. VALIDASI KEPEMILIKAN PEMINJAMAN
    // =====================================
    $stmt = mysqli_prepare($conn, "
        SELECT COUNT(*)
        FROM detail_peminjaman dp
        JOIN peminjaman p
            ON dp.id_peminjaman = p.id_peminjaman
        WHERE dp.id_detail = ?
        AND p.id_peminjam = ?
        AND p.status = 'Disetujui'
    ");

    mysqli_stmt_bind_param($stmt, "ii", $id_detail, $id_saya);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $jumlah_valid);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ($jumlah_valid == 0) {
        exit("Data peminjaman tidak valid atau belum disetujui.");
    }

    // =====================================
    // 3. CEGAH PENGAJUAN GANDA
    // =====================================
    $stmt = mysqli_prepare($conn, "
        SELECT COUNT(*)
        FROM pengembalian
        WHERE id_detail = ?
        AND status IN ('Menunggu', 'Diterima')
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_detail);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $jumlah_pengembalian);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ($jumlah_pengembalian > 0) {
        exit("Pengajuan pengembalian sudah ada.");
    }

    // =====================================
    // 4. SIMPAN FOTO KE FOLDER
    // =====================================
    $folder_upload = dirname(__DIR__, 2) . '/uploads/pengembalian';

    if (!is_dir($folder_upload)) {
        if (!mkdir($folder_upload, 0755, true)) {
            exit("Folder penyimpanan foto gagal dibuat.");
        }
    }

    $nama_file = bin2hex(random_bytes(16)) . '.' . $tipe_diizinkan[$mime];

    $lokasi_foto = $folder_upload . '/' . $nama_file;
    $path_database = 'uploads/pengembalian/' . $nama_file;

    if (!move_uploaded_file($file_foto['tmp_name'], $lokasi_foto)) {
        exit("Foto gagal diunggah.");
    }

    // 5. SIMPAN DATA PENGEMBALIAN

    $kondisi = "Belum Diperiksa";
    $status = "Menunggu";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO pengembalian
        (id_detail, tanggal_pengembalian, kondisi_barang, status, foto_pengembalian)
        VALUES (?, CURDATE(), ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isss",
        $id_detail,
        $kondisi,
        $status,
        $path_database
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);

        $_SESSION['pesan_verifikasi'] = "Pengajuan pengembalian berhasil dikirim!";


        // 6. AMBIL INFORMASI MAHASISWA DAN BARANG

        $stmt_info = mysqli_prepare($conn, "
            SELECT peminjam.nama, barang.nama_barang
            FROM detail_peminjaman
            JOIN peminjaman
                ON detail_peminjaman.id_peminjaman = peminjaman.id_peminjaman
            JOIN peminjam
                ON peminjaman.id_peminjam = peminjam.id_peminjam
            JOIN barang
                ON detail_peminjaman.id_barang = barang.id_barang
            WHERE detail_peminjaman.id_detail = ?
            AND peminjaman.id_peminjam = ?
        ");

        mysqli_stmt_bind_param($stmt_info, "ii", $id_detail, $id_saya);
        mysqli_stmt_execute($stmt_info);
        mysqli_stmt_bind_result($stmt_info, $nama_peminjam_notif, $nama_barang_notif);
        mysqli_stmt_fetch($stmt_info);
        mysqli_stmt_close($stmt_info);

        // =====================================
        // 7. KIRIM NOTIFIKASI KE ADMIN
        // =====================================
        $judul_notifikasi = "Pengajuan Pengembalian Baru";
        $pesan_notifikasi = "$nama_peminjam_notif mengajukan pengembalian $nama_barang_notif.";

        $stmt_notifikasi = mysqli_prepare($conn, "
            INSERT INTO notifikasi
            (penerima, id_peminjam, jenis_notifikasi, judul, pesan)
            VALUES ('admin', NULL, 'pengajuan_pengembalian', ?, ?)
        ");
        mysqli_stmt_bind_param($stmt_notifikasi, "ss", $judul_notifikasi, $pesan_notifikasi);
        mysqli_stmt_execute($stmt_notifikasi);
        mysqli_stmt_close($stmt_notifikasi);

        header("Location: $asal");
        exit;
    }

    // Jika penyimpanan database gagal, hapus foto yang sudah diunggah
    mysqli_stmt_close($stmt);
    if (file_exists($lokasi_foto)) {
        unlink($lokasi_foto);
    }

    exit("Gagal mengajukan pengembalian.");
}

header("Location: ../../mahasiswa/ajukan_peminjaman.php");
exit;
