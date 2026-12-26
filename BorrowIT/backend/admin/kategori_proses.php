
<?php
require_once __DIR__ . '/../proses.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../admin/manajemen_barang.php");
    exit;
}

// TAMBAH KATEGORI
if (isset($_POST['tambah_kategori'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '' || strlen($nama) > 50) {
        $_SESSION['pesan_verifikasi'] = "Nama kategori tidak valid.";
        header("Location: ../../admin/manajemen_barang.php#kelola-kategori");
        exit;
    }

    $cek = mysqli_prepare($conn,
        "SELECT id_kategori FROM kategori WHERE LOWER(nama_kategori) = LOWER(?)"
    );
    mysqli_stmt_bind_param($cek, "s", $nama);
    mysqli_stmt_execute($cek);

    if (mysqli_stmt_get_result($cek)->num_rows > 0) {
        mysqli_stmt_close($cek);
        $_SESSION['pesan_verifikasi'] = "Kategori sudah tersedia.";
        header("Location: ../../admin/manajemen_barang.php#kelola-kategori");
        exit;
    }
    mysqli_stmt_close($cek);

    $stmt = mysqli_prepare($conn,
        "INSERT INTO kategori (nama_kategori) VALUES (?)"
    );
    mysqli_stmt_bind_param($stmt, "s", $nama);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['pesan_verifikasi'] = "Kategori berhasil ditambahkan.";
    } else {
        $_SESSION['pesan_verifikasi'] = "Gagal menambahkan kategori.";
    }

    mysqli_stmt_close($stmt);
}

// EDIT KATEGORI
elseif (isset($_POST['edit_kategori'])) {
    $id = (int) ($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($id <= 0 || $nama === '' || strlen($nama) > 50) {
        $_SESSION['pesan_verifikasi'] = "Data kategori tidak valid.";
        header("Location: ../../admin/manajemen_barang.php#kelola-kategori");
        exit;
    }

    $cek = mysqli_prepare($conn,
        "SELECT id_kategori FROM kategori
         WHERE LOWER(nama_kategori) = LOWER(?) AND id_kategori != ?"
    );
    mysqli_stmt_bind_param($cek, "si", $nama, $id);
    mysqli_stmt_execute($cek);

    if (mysqli_stmt_get_result($cek)->num_rows > 0) {
        mysqli_stmt_close($cek);
        $_SESSION['pesan_verifikasi'] = "Nama kategori sudah digunakan.";
        header("Location: ../../admin/manajemen_barang.php#kelola-kategori");
        exit;
    }
    mysqli_stmt_close($cek);

    $stmt = mysqli_prepare($conn,
        "UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?"
    );
    mysqli_stmt_bind_param($stmt, "si", $nama, $id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['pesan_verifikasi'] = "Kategori berhasil diperbarui.";
    } else {
        $_SESSION['pesan_verifikasi'] = "Gagal memperbarui kategori.";
    }

    mysqli_stmt_close($stmt);
}

// HAPUS KATEGORI
elseif (isset($_POST['hapus_kategori'])) {
    $id = (int) ($_POST['id_kategori'] ?? 0);

    // Cegah penghapusan kategori yang masih digunakan barang
    $cek = mysqli_prepare($conn,
        "SELECT COUNT(*) AS jumlah FROM barang WHERE id_kategori = ?"
    );
    mysqli_stmt_bind_param($cek, "i", $id);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);
    $data = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($cek);

    if ($id <= 0 || (int) $data['jumlah'] > 0) {
        $_SESSION['pesan_verifikasi'] =
            "Kategori tidak dapat dihapus karena masih digunakan oleh barang.";
    } else {
        $stmt = mysqli_prepare($conn,
            "DELETE FROM kategori WHERE id_kategori = ?"
        );
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['pesan_verifikasi'] = "Kategori berhasil dihapus.";
        } else {
            $_SESSION['pesan_verifikasi'] = "Gagal menghapus kategori.";
        }

        mysqli_stmt_close($stmt);
    }
}

header("Location: ../../admin/manajemen_barang.php#kelola-kategori");
exit;
