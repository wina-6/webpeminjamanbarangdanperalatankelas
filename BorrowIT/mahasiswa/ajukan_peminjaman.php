<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_mahasiswa();

// Mengambil seluruh data peminjaman milik mahasiswa yang sedang login
$stmt = mysqli_prepare($conn, "
    SELECT
        peminjaman.*,
        peminjam.nama,
        detail_peminjaman.id_detail,
        detail_peminjaman.id_barang,
        detail_peminjaman.jumlah,
        barang.kode_barang,
        barang.nama_barang,
        kategori.nama_kategori,
        pengembalian.tanggal_pengembalian,
        pengembalian.kondisi_barang,
        pengembalian.status AS status_pengembalian
    FROM peminjaman
    JOIN peminjam
        ON peminjaman.id_peminjam = peminjam.id_peminjam
    JOIN detail_peminjaman
        ON peminjaman.id_peminjaman = detail_peminjaman.id_peminjaman
    JOIN barang
        ON detail_peminjaman.id_barang = barang.id_barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    LEFT JOIN pengembalian
        ON detail_peminjaman.id_detail = pengembalian.id_detail
    WHERE peminjaman.id_peminjam = ?
    ORDER BY peminjaman.id_peminjaman DESC
");

mysqli_stmt_bind_param($stmt, "i", $id_saya);
mysqli_stmt_execute($stmt);
$res_peminjaman = mysqli_stmt_get_result($stmt);
$daftar_peminjaman = $res_peminjaman ? mysqli_fetch_all($res_peminjaman, MYSQLI_ASSOC) : [];
mysqli_stmt_close($stmt);

$daftar_pengembalian = array_values(array_filter($daftar_peminjaman, function ($row) {
    return strtolower(trim($row['status'])) === 'disetujui';
}));

$daftar_barang = mysqli_query($conn, "SELECT id_barang, kode_barang, nama_barang, stok FROM barang");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Saya | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="data-transaksi" class="page-section active">
                <h1>📂Peminjaman Saya</h1>

                <div class="sub-section" id="peminjaman">
                    <h2>📂Peminjaman Barang</h2>
                    <div class="action-row">
                        <?php if ($id_saya > 0) { ?>
                            <button class="btn-blue" type="button" onclick="bukaModalPeminjaman()">
                                + Ajukan Peminjaman
                            </button>
                        <?php } else { ?>
                            <p>Akun kamu belum terhubung ke data peminjam. Hubungi admin.</p>
                        <?php } ?>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Peminjam</th>
                                <th>Kode Barang</th>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                                <th>Tanggal Pinjam</th>
                                <th>Tanggal Kembali</th>
                                <th>Alasan Peminjaman</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($daftar_peminjaman as $data) {
                                $status = trim($data['status']);
                                $status_normal = strtolower($status);

                                if ($status_normal == 'disetujui') {
                                    $class_status = 'status-approved';
                                } elseif ($status_normal == 'ditolak') {
                                    $class_status = 'status-rejected';
                                } elseif ($status_normal == 'menunggu') {
                                    $class_status = 'status-pending';
                                } else {
                                    $class_status = '';
                                }

                                $status_kembali = $data['status_pengembalian'] ?? '';
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($data['nama']); ?></td>
                                    <td><?= htmlspecialchars($data['kode_barang']); ?></td>
                                    <td><?= htmlspecialchars($data['nama_barang']); ?></td>
                                    <td><?= htmlspecialchars($data['nama_kategori'] ?? '-'); ?></td>
                                    <td><?= (int) $data['jumlah']; ?> Unit</td>
                                    <td><?= htmlspecialchars($data['tanggal_pinjam']); ?></td>
                                    <td><?= htmlspecialchars($data['tanggal_kembali']); ?></td>
                                    <td><?= htmlspecialchars($data['alasan']); ?></td>
                                    <td>
                                        <span class="<?= $class_status ?>">
                                            <?= htmlspecialchars($status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($status_kembali == 'Diterima') { ?>
                                            <span class="status-approved">Pengembalian Diterima</span>
                                        <?php } elseif ($status_kembali == 'Menunggu') { ?>
                                            <span class="status-pending">Menunggu Verifikasi</span>
                                        <?php } elseif ($status_kembali == 'Ditolak') { ?>
                                            <span class="status-rejected">Pengembalian Ditolak</span>
                                        <?php } elseif ($status_normal == 'disetujui') { ?>
                                            <form method="POST"
                                                action="../backend/mahasiswa/pengembalian_proses.php"
                                                enctype="multipart/form-data">

                                                <input type="hidden" name="id_detail"
                                                    value="<?= (int) $data['id_detail']; ?>">

                                                <label>Foto Kondisi Barang</label>
                                                <input type="file"
                                                    name="foto_pengembalian"
                                                    accept="image/*"
                                                    capture="environment"
                                                    required>

                                                <button type="submit" name="ajukan_pengembalian" class="btn-blue">
                                                    Ajukan Pengembalian
                                                </button>
                                            </form>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if ($no === 1) { ?>
                                <tr>
                                    <td colspan="11">Belum ada data peminjaman.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="sub-section" id="pengembalian">
                    <h2>🔄Pengajuan &amp; Status Pengembalian</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Kembali</th>
                                <th>Tanggal Pengembalian</th>
                                <th>Kondisi Barang</th>
                                <th>Status Pengembalian</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($daftar_pengembalian as $data) {
                                $status_kembali = $data['status_pengembalian'] ?? '';
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($data['kode_barang']); ?></td>
                                    <td><?= htmlspecialchars($data['nama_barang']); ?></td>
                                    <td><?= htmlspecialchars($data['nama_kategori'] ?? '-'); ?></td>
                                    <td><?= (int) $data['jumlah']; ?> Unit</td>
                                    <td><?= htmlspecialchars($data['tanggal_pinjam']); ?></td>
                                    <td><?= htmlspecialchars($data['tanggal_kembali']); ?></td>
                                    <td><?= htmlspecialchars($data['tanggal_pengembalian'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($data['kondisi_barang'] ?? '-'); ?></td>
                                    <td>
                                        <?php if ($status_kembali === 'Diterima') { ?>
                                            <span class="status-approved">Pengembalian Diterima</span>
                                        <?php } elseif ($status_kembali === 'Menunggu') { ?>
                                            <span class="status-pending">Menunggu Verifikasi</span>
                                        <?php } elseif ($status_kembali === 'Ditolak') { ?>
                                            <span class="status-rejected">Pengembalian Ditolak</span>
                                        <?php } else { ?>
                                            <span class="status-pending">Belum Dikembalikan</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($status_kembali === '') { ?>
                                            <form method="POST"
                                                action="../backend/mahasiswa/pengembalian_proses.php"
                                                enctype="multipart/form-data">

                                                <input type="hidden" name="id_detail"
                                                    value="<?= (int) $data['id_detail']; ?>">

                                                <label>Foto Kondisi Barang</label>
                                                <input type="file"
                                                    name="foto_pengembalian"
                                                    accept="image/*"
                                                    capture="environment"
                                                    required>

                                                <button type="submit" name="ajukan_pengembalian" class="btn-blue">
                                                    Ajukan Pengembalian
                                                </button>
                                            </form>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if ($no === 1) { ?>
                                <tr>
                                    <td colspan="11">Belum ada peminjaman yang disetujui untuk dikembalikan.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    
    <!-- Modal Ajukan Peminjaman -->
    <div id="modalPeminjaman" class="modal-peminjaman">
        <div class="modal-content">
            <h2>Ajukan Peminjaman Barang</h2>

            <form method="POST" action="../backend/mahasiswa/peminjaman_proses.php">
                <label>Nama Peminjam</label>
                <input type="text" readonly
                    value="<?= htmlspecialchars($nama_saya . ' - ' . $_SESSION['username']); ?>">

                <label>Barang yang Dipinjam</label>
                <select name="id_barang" id="id_barang" required>
                    <option value="">Pilih Barang</option>

                    <?php while ($b = mysqli_fetch_assoc($daftar_barang)) { ?>
                        <option
                            value="<?= (int) $b['id_barang']; ?>"
                            data-stok="<?= (int) $b['stok']; ?>">
                            <?= htmlspecialchars($b['nama_barang']); ?>
                            (Stok: <?= (int) $b['stok']; ?>)
                        </option>
                    <?php } ?>
                </select>

                <label>Jumlah Barang</label>
                <input type="number" name="jumlah" id="jumlah_barang"
                    min="1" required>

                <div id="pesanStok"
                    style="display:none; color:red; margin-top:1px; margin-bottom:15px; font-size:13px;">
                </div>

                <label>Tanggal Pinjam</label>
                <input type="date" name="tanggal_pinjam" required>

                <label>Alasan Peminjaman</label>
                <textarea name="alasan" required></textarea>

                <button type="button" class="btn-batal"
                    onclick="tutupModalPeminjaman()">Batal</button>

                <button type="submit" name="ajukan_peminjaman"
                    id="tombolAjukan" class="btn-blue">
                    Ajukan Peminjaman
                </button>
            </form>
        </div>
    </div>


    <script>
        function bukaModalPeminjaman() {
            document.getElementById("modalPeminjaman").style.display = "flex";
        }

        function tutupModalPeminjaman() {
            document.getElementById("modalPeminjaman").style.display = "none";
        }

        const pilihanBarang = document.getElementById("id_barang");
        const jumlahBarang = document.getElementById("jumlah_barang");
        const pesanStok = document.getElementById("pesanStok");
        const tombolAjukan = document.getElementById("tombolAjukan");

        function cekStok() {
            const pilihan = pilihanBarang.options[pilihanBarang.selectedIndex];
            const stok = Number(pilihan.dataset.stok || 0);
            const jumlah = Number(jumlahBarang.value);

            pesanStok.style.display = "none";
            pesanStok.textContent = "";
            tombolAjukan.disabled = false;

            if (!pilihanBarang.value) {
                return;
            }

            if (stok <= 0) {
                pesanStok.textContent =
                    "Maaf, stok barang sedang habis. Kamu tidak bisa meminjam barang ini.";
                pesanStok.style.display = "block";
                tombolAjukan.disabled = true;
            } else if (jumlahBarang.value !== "" && jumlah > stok) {
                pesanStok.textContent =
                    "Jumlah barang melebihi stok yang tersedia. Stok tersedia: " + stok;
                pesanStok.style.display = "block";
                tombolAjukan.disabled = true;
            }
        }

        pilihanBarang.addEventListener("change", cekStok);
        jumlahBarang.addEventListener("input", cekStok);
    </script>
    <script src="../frontend/js/filter.js"></script>
</body>

</html>
