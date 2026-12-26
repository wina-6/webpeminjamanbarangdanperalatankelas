<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_admin();

$q_riwayat = mysqli_query($conn, "
    SELECT pm.nama, b.nama_barang, b.kode_barang, k.nama_kategori, dp.jumlah,
           pj.tanggal_pinjam, pj.tanggal_kembali,
           IF(pg.id_pengembalian IS NULL, pj.status, 'Dikembalikan') AS status
    FROM peminjaman pj
    JOIN peminjam pm ON pm.id_peminjam = pj.id_peminjam
    JOIN detail_peminjaman dp ON dp.id_peminjaman = pj.id_peminjaman
    JOIN barang b ON b.id_barang = dp.id_barang
    LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
    LEFT JOIN pengembalian pg ON pg.id_detail = dp.id_detail AND pg.status = 'Diterima'
    ORDER BY pj.id_peminjaman DESC
");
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
                            <th>Nama Peminjam</th>
                            <th>Barang</th>
                            <th>Kode Barang</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while ($q_riwayat && ($r = mysqli_fetch_assoc($q_riwayat))) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <?php foreach (['nama', 'nama_barang', 'kode_barang', 'nama_kategori', 'jumlah', 'tanggal_pinjam', 'tanggal_kembali', 'status'] as $kol) { ?>
                                    <td><?= htmlspecialchars($r[$kol] ?? '-'); ?></td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                        <?php if ($no === 1) { ?>
                            <tr>
                                <td colspan="9">Belum ada riwayat.</td>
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
