<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_mahasiswa();

$query_barang = mysqli_query($conn, "
    SELECT
        barang.*,
        kategori.nama_kategori
    FROM barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    ORDER BY barang.id_barang ASC
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="manajemen-barang" class="page-section active">
                <h1>📦Daftar Barang</h1>
                <div class="action-row"></div>

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kode Barang</th>
                            <th>Kategori</th>
                            <th>Total</th>
                            <th>Tersedia</th>
                            <th>Kondisi</th>
                            <th>Lokasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while ($barang = mysqli_fetch_assoc($query_barang)) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($barang['nama_barang']); ?></td>
                                <td><?= htmlspecialchars($barang['kode_barang']); ?></td>
                                <td><?= htmlspecialchars($barang['nama_kategori'] ?? '-'); ?></td>
                                <td><?= (int) $barang['stok']; ?></td>
                                <td><?= (int) $barang['stok']; ?></td>
                                <td>
                                    <span class="status-tag status-active">
                                        <?= htmlspecialchars($barang['kondisi']); ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($barang['lokasi']); ?></td>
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
