<?php
require_once __DIR__ . '/../backend/proses.php';

wajib_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT * FROM peminjam WHERE id_peminjam = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    exit("Data peminjam tidak ditemukan.");
}

$pesan = $_SESSION['pesan_edit_peminjam'] ?? '';
unset($_SESSION['pesan_edit_peminjam']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Peminjam | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="form-edit-peminjam">
        <h2>Edit Data Peminjam</h2>
        <?php if ($pesan !== '') { ?>
            <div class="alert alert-danger"><?= htmlspecialchars($pesan); ?></div>
        <?php } ?>
        <form method="POST" action="../backend/admin/peminjam_proses.php">
            <input type="hidden" name="id_peminjam" value="<?= (int) $data['id_peminjam']; ?>">

            <div class="form-group mb-3">
                <label class="label">Nama</label>
                <input type="text" name="nama" class="form-control"
                    value="<?= htmlspecialchars($data['nama']); ?>" required>
            </div>

            <div class="form-group mb-3">
                <label>NIM</label>
                <input type="text" name="nim" class="form-control"
                    value="<?= htmlspecialchars($data['nim']); ?>" required>
            </div>

            <div class="form-group mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control"
                    value="<?= htmlspecialchars($data['email']); ?>" required>
            </div>

            <div class="form-group mb-3">
                <label>Jurusan</label>
                <input type="text" name="jurusan" class="form-control"
                    value="<?= htmlspecialchars($data['jurusan']); ?>" required>
            </div>

            <div class="form-group mb-3">
                <label>Kata Sandi Baru (kosongkan jika tidak diubah)</label>
                <input type="password" name="password" class="form-control"
                    minlength="6" autocomplete="new-password">
            </div>

            <div class="form-actions">
                <a href="data_transaksi.php" class="btn-batal">Batal</a>
                <button type="submit" class="btn-blue" name="update_peminjam">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</body>

</html>
