<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_mahasiswa();

$pinjaman_saya = [];
$stmt = mysqli_prepare($conn, "
    SELECT peminjaman.*
    FROM peminjaman
    JOIN detail_peminjaman
        ON peminjaman.id_peminjaman = detail_peminjaman.id_peminjaman
    WHERE peminjaman.id_peminjam = ?
");
mysqli_stmt_bind_param($stmt, "i", $id_saya);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) {
    $pinjaman_saya = mysqli_fetch_all($res, MYSQLI_ASSOC);
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="riwayat-peminjaman" class="page-section active">
                <h1>🕘Riwayat Peminjaman</h1>

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Alasan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pinjaman_saya as $i => $row) { ?>
                            <tr>
                                <td><?= $i + 1; ?></td>
                                <td><?= htmlspecialchars($row['tanggal_pinjam']); ?></td>
                                <td><?= htmlspecialchars($row['tanggal_kembali']); ?></td>
                                <td><?= htmlspecialchars($row['alasan']); ?></td>
                                <td><?= htmlspecialchars($row['status']); ?></td>
                            </tr>
                        <?php } ?>
                        <?php if (!$pinjaman_saya) { ?>
                            <tr>
                                <td colspan="5">Belum ada riwayat.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </section>
        </div>
    </div>

    <script src="../frontend/js/filter.js"></script>
</body>

</html>
