<?php
require_once __DIR__ . '/../proses.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../admin/data_transaksi.php");
    exit;
}

// proses tambah peminjam
if (isset($_POST['tambah_peminjam'])) {
    $nama = trim($_POST['nama'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $nim === '' || $email === '' || $jurusan === '' || strlen($password) < 6) {
        echo "<script>alert('Data peminjam tidak valid atau kata sandi kurang dari 6 karakter.'); window.location='../../admin/data_transaksi.php';</script>";
        exit;
    }

    if (username_dipakai($conn, $nim)) {
        echo "<script>alert('NIM sudah dipakai akun lain!'); window.location='../../admin/data_transaksi.php';</script>";
        exit;
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO peminjam (nama, nim, email, jurusan)
        VALUES (?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param($stmt, "ssss", $nama, $nim, $email, $jurusan);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        buat_akun_mahasiswa($conn, $nim, $password);
        $_SESSION['pesan_verifikasi'] = "Data peminjam berhasil ditambahkan.";
        header("Location: ../../admin/data_transaksi.php");
        exit;
    }

    $err = mysqli_error($conn);
    mysqli_stmt_close($stmt);
    exit("Gagal menambahkan data: " . htmlspecialchars($err));
}

// proses update peminjam
if (isset($_POST['update_peminjam'])) {
    $id = (int) ($_POST['id_peminjam'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $sandi = $_POST['password'] ?? '';

    if ($id <= 0 || $nama === '' || $nim === '' || $email === '' || $jurusan === '') {
        exit("Data peminjam tidak valid.");
    }

    $stmt_lama = mysqli_prepare($conn, "SELECT nim FROM peminjam WHERE id_peminjam = ?");
    mysqli_stmt_bind_param($stmt_lama, "i", $id);
    mysqli_stmt_execute($stmt_lama);
    $data_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_lama));
    mysqli_stmt_close($stmt_lama);

    if (!$data_lama) {
        exit("Data peminjam tidak ditemukan.");
    }

    $nim_lama = $data_lama['nim'];

    if ($nim !== $nim_lama && username_dipakai($conn, $nim)) {
        $_SESSION['pesan_edit_peminjam'] = "NIM tersebut sudah dipakai akun lain.";
        header("Location: ../../admin/edit_peminjam.php?id=" . $id);
        exit;
    }

    $update = mysqli_prepare($conn, "
        UPDATE peminjam
        SET nama = ?, nim = ?, email = ?, jurusan = ?
        WHERE id_peminjam = ?
    ");
    mysqli_stmt_bind_param($update, "ssssi", $nama, $nim, $email, $jurusan, $id);
    mysqli_stmt_execute($update);
    mysqli_stmt_close($update);

    // username akun mahasiswa mengikuti NIM
    $akun = mysqli_prepare($conn, "
        UPDATE users
        SET username = ?
        WHERE username = ? AND role = 'mahasiswa'
    ");
    mysqli_stmt_bind_param($akun, "ss", $nim, $nim_lama);
    mysqli_stmt_execute($akun);
    mysqli_stmt_close($akun);

    // Isi kata sandi = atur ulang, atau buat akun jika belum ada
    if ($sandi !== '') {
        if (username_dipakai($conn, $nim)) {
            $hash = password_hash($sandi, PASSWORD_DEFAULT);
            $ubah = mysqli_prepare($conn, "
                UPDATE users
                SET password = ?
                WHERE username = ? AND role = 'mahasiswa'
            ");
            mysqli_stmt_bind_param($ubah, "ss", $hash, $nim);
            mysqli_stmt_execute($ubah);
            mysqli_stmt_close($ubah);
        } else {
            buat_akun_mahasiswa($conn, $nim, $sandi);
        }
    }

    $_SESSION['pesan_verifikasi'] = "Data peminjam berhasil diperbarui.";
    header("Location: ../../admin/data_transaksi.php");
    exit;
}

// proses hapus peminjam
if (isset($_POST['hapus_peminjam'])) {
    $id = (int) ($_POST['id_peminjam'] ?? 0);

    if ($id <= 0) {
        exit("ID peminjam tidak valid.");
    }

    // memeriksa transaksi peminjam
    $cek = mysqli_prepare($conn, "SELECT 1 FROM peminjaman WHERE id_peminjam = ?");
    mysqli_stmt_bind_param($cek, "i", $id);
    mysqli_stmt_execute($cek);
    $punya_transaksi = mysqli_stmt_get_result($cek)->num_rows > 0;
    mysqli_stmt_close($cek);

    if ($punya_transaksi) {
        echo "<script>
            alert('Data tidak bisa dihapus karena masih memiliki transaksi peminjaman!');
            window.location='../../admin/data_transaksi.php';
        </script>";
        exit;
    }

    // hapus akun login mahasiswanya
    $hapus_user = mysqli_prepare($conn, "
        DELETE users FROM users
        JOIN peminjam ON users.username = peminjam.nim
        WHERE peminjam.id_peminjam = ? AND users.role = 'mahasiswa'
    ");
    mysqli_stmt_bind_param($hapus_user, "i", $id);
    mysqli_stmt_execute($hapus_user);
    mysqli_stmt_close($hapus_user);

    // menghapus data peminjam
    $hapus_peminjam = mysqli_prepare($conn, "DELETE FROM peminjam WHERE id_peminjam = ?");
    mysqli_stmt_bind_param($hapus_peminjam, "i", $id);
    mysqli_stmt_execute($hapus_peminjam);
    mysqli_stmt_close($hapus_peminjam);

    $_SESSION['pesan_verifikasi'] = "Data peminjam berhasil dihapus.";
    header("Location: ../../admin/data_transaksi.php");
    exit;
}

header("Location: ../../admin/data_transaksi.php");
exit;
