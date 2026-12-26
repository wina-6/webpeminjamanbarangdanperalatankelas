<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_admin();

$query_barang = mysqli_query($conn, "
    SELECT
        barang.*,
        kategori.nama_kategori,

        (
            barang.stok +
            COALESCE((
                SELECT SUM(dp.jumlah)
                FROM detail_peminjaman dp
                JOIN peminjaman p
                    ON dp.id_peminjaman = p.id_peminjaman
                WHERE dp.id_barang = barang.id_barang
                AND p.status = 'Disetujui'
                AND NOT EXISTS (
                    SELECT 1
                    FROM pengembalian pg
                    WHERE pg.id_detail = dp.id_detail
                    AND pg.status = 'Diterima'
                )
            ), 0)
        ) AS total_barang

    FROM barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    ORDER BY barang.id_barang ASC
");

$daftar_kategori_tambah = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$daftar_kategori_edit = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$query_kategori = mysqli_query($conn, "
    SELECT 
        k.id_kategori,
        k.nama_kategori,
        COUNT(b.id_barang) AS jumlah_barang
    FROM kategori k
    LEFT JOIN barang b ON k.id_kategori = b.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.id_kategori ASC
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Barang | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="manajemen-barang" class="page-section active">
                <h1>📦Manajemen Barang</h1>
                <div class="action-row">
                    <button class="btn-blue" type="button"
                        onclick="document.getElementById('modalTambahBarang').style.display='flex'">
                        + Tambah Barang
                    </button>
                </div>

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
                            <th>Aksi</th>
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
                                <td><?= (int) $barang['total_barang']; ?></td>
                                <td><?= (int) $barang['stok']; ?></td>
                                <td>
                                    <span class="status-tag status-active">
                                        <?= htmlspecialchars($barang['kondisi']); ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($barang['lokasi']); ?></td>
                                <td>
                                    <button type="button" class="btn-edit"
                                        onclick='bukaModalEdit(
                                            <?= (int) $barang["id_barang"]; ?>,
                                            <?= htmlspecialchars(json_encode($barang["nama_barang"]), ENT_QUOTES, "UTF-8"); ?>,
                                            <?= htmlspecialchars(json_encode($barang["kode_barang"]), ENT_QUOTES, "UTF-8"); ?>,
                                            <?= (int) $barang["id_kategori"]; ?>,
                                            <?= htmlspecialchars(json_encode($barang["kondisi"]), ENT_QUOTES, "UTF-8"); ?>,
                                            <?= (int) $barang["stok"]; ?>,
                                            <?= htmlspecialchars(json_encode($barang["lokasi"]), ENT_QUOTES, "UTF-8"); ?>
                                        )'>
                                        ✏️
                                    </button>

                                    <form method="POST" action="../backend/admin/barang_proses.php" style="display:inline;"
                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?');">
                                        <input type="hidden" name="id_barang" value="<?= (int) $barang['id_barang']; ?>">
                                        <button type="submit" name="hapus_barang" class="btn-batal">
                                            🗑️
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </section>
                <!-- BAGIAN KELOLA KATEGORI -->
                <section id="kelola-kategori" style="margin-top: 40px;">
                    <h2>📂 Kelola Kategori</h2>
                    <p>Kelola kategori barang yang tersedia dalam sistem.</p>

                    <!-- FORM TAMBAH KATEGORI -->
                    
                    <div class="action-row">
                        <button class="btn-blue" type="button"
                            onclick="document.getElementById('modalTambahKategori').style.display='flex'">
                            + Tambah Kategori
                        </button>
                    </div>


                    <!-- TABEL KATEGORI -->
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Jumlah Barang</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $nomor_kategori = 1;
                            while ($kategori = mysqli_fetch_assoc($query_kategori)) {
                                $id = (int) $kategori['id_kategori'];
                            ?>
                                <tr>
                                    <td><?= $nomor_kategori++; ?></td>

                                    <td>
                                        <form id="editKategori<?= $id; ?>"
                                            method="POST"
                                            action="../backend/admin/kategori_proses.php">

                                            <input type="hidden"
                                                name="id_kategori"
                                                value="<?= $id; ?>">

                                            <input type="text"
                                                name="nama_kategori"
                                                value="<?= htmlspecialchars($kategori['nama_kategori']); ?>"
                                                maxlength="50"
                                                required>
                                        </form>
                                    </td>

                                    <td>
                                        <?= (int) $kategori['jumlah_barang']; ?>
                                    </td>

                                    <td>
                                        <!-- TOMBOL EDIT -->
                                        <button type="submit"
                                                form="editKategori<?= $id; ?>"
                                                name="edit_kategori"
                                                class="btn-edit">
                                            ✏️
                                        </button>

                                        <!-- TOMBOL HAPUS -->
                                        <form method="POST"
                                            action="../backend/admin/kategori_proses.php"
                                            style="display:inline;"
                                            onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">

                                            <input type="hidden"
                                                name="id_kategori"
                                                value="<?= $id; ?>">

                                            <button type="submit"
                                                    name="hapus_kategori"
                                                    class="btn-batal"
                                                    <?= (int) $kategori['jumlah_barang'] > 0
                                                        ? 'disabled title="Kategori masih digunakan barang"'
                                                        : ''; ?>>
                                                🗑️
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>

                    </table>
                </section>

                <!-- MODAL TAMBAH KATEGORI -->
                <div id="modalTambahKategori" class="modal-peminjam">
                    <div class="modal-content">
                        <h2>Tambah Kategori</h2>

                        <form method="POST" action="../backend/admin/kategori_proses.php">

                            <label>Nama Kategori</label>
                            <input type="text"
                                name="nama_kategori"
                                placeholder="Masukkan nama kategori"
                                maxlength="50"
                                required>

                            <div class="aksi-modal">
                                <button type="submit"
                                        name="tambah_kategori"
                                        class="btn-blue">
                                    Simpan Kategori
                                </button>

                                <button type="button"
                                        class="btn-batal"
                                        onclick="document.getElementById('modalTambahKategori').style.display='none'">
                                    Batal
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
        </div>
    </div>

    <!-- MODAL TAMBAH BARANG -->
    <div id="modalTambahBarang" class="modal-peminjam">
        <div class="modal-content">
            <h2>Tambah Barang</h2>

            <form method="POST" action="../backend/admin/barang_proses.php">
                <label>Kategori</label>
                <select name="id_kategori" required>
                    <option value="">Pilih Kategori</option>
                    <?php while ($kategori = mysqli_fetch_assoc($daftar_kategori_tambah)) { ?>
                        <option value="<?= (int) $kategori['id_kategori']; ?>">
                            <?= htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Kode Barang</label>
                <input type="text" name="kode_barang" required>

                <label>Nama Barang</label>
                <input type="text" name="nama_barang" required>

                <label>Jumlah Stok</label>
                <input type="number" name="stok" min="1" required>

                <label>Kondisi</label>
                <select name="kondisi" required>
                    <option value="Baik">Baik</option>
                    <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                    <option value="Rusak">Rusak</option>
                </select>

                <label>Lokasi</label>
                <input type="text" name="lokasi" required>

                <div class="aksi-modal">
                    <button type="submit" name="tambah_barang" class="btn-blue">
                        Simpan Barang
                    </button>
                    <button type="button" class="btn-batal"
                        onclick="document.getElementById('modalTambahBarang').style.display='none'">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT BARANG -->
    <div id="modalEditBarang" class="modal-peminjam">
        <div class="modal-content">
            <h2>Edit Barang</h2>

            <form method="POST" action="../backend/admin/barang_proses.php">
                <input type="hidden" name="id_barang" id="edit_id_barang">

                <label>Kategori</label>
                <select name="id_kategori" id="edit_id_kategori" required>
                    <?php while ($kategori = mysqli_fetch_assoc($daftar_kategori_edit)) { ?>
                        <option value="<?= (int) $kategori['id_kategori']; ?>">
                            <?= htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Kode Barang</label>
                <input type="text" name="kode_barang" id="edit_kode_barang" required>

                <label>Nama Barang</label>
                <input type="text" name="nama_barang" id="edit_nama_barang" required>

                <label>Jumlah Stok</label>
                <input type="number" name="stok" id="edit_stok" min="0" required>

                <label>Kondisi</label>
                <select name="kondisi" id="edit_kondisi" required>
                    <option value="Baik">Baik</option>
                    <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                    <option value="Rusak">Rusak</option>
                </select>

                <label>Lokasi</label>
                <input type="text" name="lokasi" id="edit_lokasi" required>

                <div class="aksi-modal">
                    <button type="submit" name="edit_barang" class="btn-blue">
                        Simpan Perubahan
                    </button>
                    <button type="button" class="btn-batal"
                        onclick="document.getElementById('modalEditBarang').style.display='none'">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function bukaModalEdit(id, nama, kode, kategori, kondisi, stok, lokasi) {
        document.getElementById('edit_id_barang').value = id;
        document.getElementById('edit_nama_barang').value = nama;
        document.getElementById('edit_kode_barang').value = kode;
        document.getElementById('edit_id_kategori').value = kategori;
        document.getElementById('edit_kondisi').value = kondisi;
        document.getElementById('edit_stok').value = stok;
        document.getElementById('edit_lokasi').value = lokasi;

        document.getElementById('modalEditBarang').style.display = 'flex';
    }
    </script>
    <script src="../frontend/js/filter.js"></script>
</body>

</html>
