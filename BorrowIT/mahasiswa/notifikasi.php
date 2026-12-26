<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_mahasiswa();

$query_notifikasi = ambil_notifikasi($conn, false, $id_saya);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Mahasiswa | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="notifikasi" class="page-section active">
                <h1>🔔 Notifikasi Masuk</h1>

                <div class="sub-section">
                    <table>
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Pesan</th>
                                <th>Waktu</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($query_notifikasi && mysqli_num_rows($query_notifikasi) > 0) {
                                while ($data = mysqli_fetch_assoc($query_notifikasi)) {
                                    $belum_dibaca = (int) $data['status_baca'] === 0;
                            ?>
                                <tr class="<?= $belum_dibaca ? 'unread' : ''; ?>">
                                    <td><?= htmlspecialchars($data['judul']); ?></td>
                                    <td><?= htmlspecialchars($data['pesan']); ?></td>
                                    <td><?= htmlspecialchars(date('d M Y, H:i', strtotime($data['tanggal_dibuat']))); ?></td>
                                    <td><?= $belum_dibaca ? 'Belum Dibaca' : 'Sudah Dibaca'; ?></td>
                                    <td>
                                        <?php if ($belum_dibaca) { ?>
                                            <form method="POST" action="../backend/notifikasi_proses.php">
                                                <input type="hidden" name="id_notifikasi" value="<?= (int) $data['id_notifikasi']; ?>">
                                                <button type="submit" name="tandai_dibaca" class="btn-blue">
                                                    Tandai Sudah Dibaca
                                                </button>
                                            </form>
                                        <?php } else { ?>
                                            <span class="status-approved">Sudah Dibaca</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="5">Belum ada notifikasi.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</body>

</html>
