<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_mahasiswa();

$foto = glob(dirname(__DIR__) . '/frontend/assets/uploads/foto_' . (int) ($_SESSION['id_user'] ?? 0) . '.*');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun dan Pengaturan Mahasiswa | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="akun-pengaturan" class="page-section active">
                <h1>⚙️Akun dan Pengaturan</h1>
                <div class="profile-card">
                    <div class="profile-header">
                        <?php if ($foto) { ?>
                            <img class="avatar-large foto-profil" alt="Foto profil"
                                src="../frontend/assets/uploads/<?= basename($foto[0]) . '?v=' . filemtime($foto[0]); ?>">
                        <?php } else { ?>
                            <div class="avatar-large">👤</div>
                        <?php } ?>
                        <form method="POST" action="../backend/upload_foto.php" enctype="multipart/form-data">
                            <label class="btn-blue" style="cursor:pointer">Ubah Foto
                                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" hidden onchange="this.form.submit()">
                            </label>
                        </form>
                    </div>
                    <div class="input-group">
                        <label>Nama</label>
                        <input type="text" readonly value="<?= htmlspecialchars($nama_saya); ?>">
                    </div>
                    <div class="input-group">
                        <label>NIM</label>
                        <input type="text" readonly value="<?= htmlspecialchars($_SESSION['username']); ?>">
                    </div>
                </div>
            </section>
        </div>
    </div>
</body>

</html>
