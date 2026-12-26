<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_admin();

// Mengambil semua data peminjam
$query = mysqli_query($conn, "SELECT * FROM peminjam");
if (!$query) {
    $query = false;
    $pesan_error_peminjam = "Gagal mengambil data peminjam: " . mysqli_error($conn);
}

// Mengambil semua data peminjaman
$query_peminjaman = mysqli_query($conn, "
    SELECT
        peminjaman.*,
        peminjam.nama,
        detail_peminjaman.id_detail,
        detail_peminjaman.id_barang,
        detail_peminjaman.jumlah,
        barang.kode_barang,
        barang.nama_barang,
        kategori.nama_kategori,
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
");

if (!$query_peminjaman) {
    $pesan_error_peminjaman = "Gagal mengambil data peminjaman: " . mysqli_error($conn);
}

// Mengambil data pengembalian yang sudah diterima admin
$query_riwayat_pengembalian = mysqli_query($conn, "
    SELECT
        pengembalian.id_pengembalian,
        pengembalian.status,
        pengembalian.tanggal_pengembalian,
        peminjaman.tanggal_pinjam,
        peminjam.nama,
        barang.kode_barang,
        barang.nama_barang,
        barang.lokasi,
        kategori.nama_kategori,
        detail_peminjaman.jumlah
    FROM pengembalian
    LEFT JOIN detail_peminjaman
        ON pengembalian.id_detail = detail_peminjaman.id_detail
    LEFT JOIN peminjaman
        ON detail_peminjaman.id_peminjaman = peminjaman.id_peminjaman
    LEFT JOIN peminjam
        ON peminjaman.id_peminjam = peminjam.id_peminjam
    LEFT JOIN barang
        ON detail_peminjaman.id_barang = barang.id_barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    ORDER BY pengembalian.tanggal_pengembalian DESC
");

$daftar_peminjam = mysqli_query($conn, "SELECT id_peminjam, nama, nim FROM peminjam");
$daftar_barang = mysqli_query($conn, "SELECT id_barang, kode_barang, nama_barang, stok FROM barang");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peminjam &amp; Transaksi | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="data-transaksi" class="page-section active">
                <h1>👥Data Peminjam &amp; Transaksi</h1>

                <div class="sub-section" id="data-peminjam">
                    <h2>👥Data Peminjam</h2>
                    <div class="action-row">
                        <button class="btn-blue" type="button"
                            onclick="document.getElementById('form-peminjam').style.display = 'flex'">
                            + Tambah Peminjam
                        </button>
                    </div>

                    <!-- FORM TAMBAH PEMINJAM -->
                    <div id="form-peminjam" class="modal-peminjam">
                        <div class="modal-content">
                            <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                                <h3>Tambah Data Peminjam</h3>
                                <button type="button" class="btn-close"
                                    onclick="document.getElementById('form-peminjam').style.display='none'">
                                    &times;
                                </button>
                            </div>

                            <form method="POST" action="../backend/admin/peminjam_proses.php">
                                <div class="form-group">
                                    <label>Nama Peminjam</label>
                                    <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
                                </div>

                                <div class="form-group">
                                    <label>NIM</label>
                                    <input type="text" name="nim" placeholder="Masukkan NIM" required>
                                </div>

                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" placeholder="Masukkan email" required>
                                </div>

                                <div class="form-group">
                                    <label>Kata Sandi Awal (untuk login mahasiswa)</label>
                                    <input type="password" name="password" minlength="6" autocomplete="new-password" required>
                                </div>

                                <div class="form-group">
                                    <label>Jurusan</label>
                                    <select name="jurusan" required>
                                        <option value="">Pilih Jurusan</option>
                                        <option value="Informatika">Informatika</option>
                                        <option value="Geomatika">Geomatika</option>
                                        <option value="Animasi">Animasi</option>
                                        <option value="Multimedia">Multimedia</option>
                                        <option value="Keamanan Siber">Keamanan Siber</option>
                                        <option value="RPL">RPL</option>
                                        <option value="Permainan">Permainan</option>
                                    </select>
                                </div>

                                <button type="submit" name="tambah_peminjam" class="btn-blue">
                                    Simpan
                                </button>
                            </form>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIM</th>
                                <th>Email</th>
                                <th>Jurusan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;

                            if (isset($pesan_error_peminjam)) {
                                echo '<tr><td colspan="6">' . htmlspecialchars($pesan_error_peminjam) . '</td></tr>';
                            }

                            while ($query && ($data = mysqli_fetch_assoc($query))) {
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($data['nama']); ?></td>
                                    <td><?= htmlspecialchars($data['nim']); ?></td>
                                    <td><?= htmlspecialchars($data['email']); ?></td>
                                    <td><?= htmlspecialchars($data['jurusan']); ?></td>
                                    <td>
                                        <a href="edit_peminjam.php?id=<?= (int) $data['id_peminjam']; ?>">
                                            <button type="button" class="btn-blue">Edit</button>
                                        </a>
                                        <form method="POST" action="../backend/admin/peminjam_proses.php"
                                            onsubmit="return confirm('Yakin ingin menghapus data peminjam ini?');"
                                            style="display:inline;">
                                            <input type="hidden" name="id_peminjam" value="<?= (int) $data['id_peminjam']; ?>">
                                            <button type="submit" name="hapus_peminjam" class="btn-delete">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php
                            }
                            if ($no === 1 && !isset($pesan_error_peminjam)) {
                                echo '<tr><td colspan="6">Belum ada data peminjam.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="sub-section" id="peminjaman">
                    <h2>📂Peminjaman Barang</h2>
                    <div class="action-row">
                        <button class="btn-blue" type="button" onclick="bukaModalPeminjaman()">
                            + Ajukan Peminjaman
                        </button>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Peminjam</th>
                                <th>Kode Barang</th>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th>Tanggal Pinjam</th>
                                <th>Tanggal Kembali</th>
                                <th>Alasan Peminjaman</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (isset($pesan_error_peminjaman)) {
                                echo '<tr><td colspan="10">' . htmlspecialchars($pesan_error_peminjaman) . '</td></tr>';
                            }

                            $no = 1;
                            while ($query_peminjaman && ($data = mysqli_fetch_assoc($query_peminjaman))) {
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
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="sub-section" id="pengembalian">
                    <h2>🔄Pengembalian Barang</h2>
                    <div class="action-row"></div>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Peminjam</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Lokasi Asal</th>
                                <th>Jumlah</th>
                                <th>Tanggal Pinjam</th>
                                <th>Tanggal Kembali</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if ($query_riwayat_pengembalian && mysqli_num_rows($query_riwayat_pengembalian) > 0) {
                                while ($data = mysqli_fetch_assoc($query_riwayat_pengembalian)) {
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($data['nama'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($data['kode_barang'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($data['nama_barang'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($data['nama_kategori'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($data['lokasi'] ?? '-'); ?></td>
                                    <td><?= (int)($data['jumlah'] ?? 0); ?> Unit</td>
                                    <td><?= htmlspecialchars($data['tanggal_pinjam'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($data['tanggal_pengembalian'] ?? '-'); ?></td>
                                    <td>
                                        <span class="status-tag 
                                            <?= $data['status'] == 'Diterima' ? 'status-active' : 
                                                ($data['status'] == 'Ditolak' ? 'status-rejected' : 'status-pending'); ?>">
                                            <?= htmlspecialchars($data['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="10">Belum ada pengembalian barang yang diterima.</td>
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

            <form method="POST" action="../backend/admin/peminjaman_proses.php">
                <label>Nama Peminjam</label>
                <select name="id_peminjam" required>
                    <option value="">Pilih Peminjam</option>
                    <?php while ($p = mysqli_fetch_assoc($daftar_peminjam)) { ?>
                        <option value="<?= (int) $p['id_peminjam']; ?>">
                            <?= htmlspecialchars($p['nama']); ?> - <?= htmlspecialchars($p['nim']); ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Barang yang Dipinjam</label>
                <select name="id_barang" required>
                    <option value="">Pilih Barang</option>
                    <?php while ($b = mysqli_fetch_assoc($daftar_barang)) { ?>
                        <option value="<?= (int) $b['id_barang']; ?>">
                            <?= htmlspecialchars($b['nama_barang']); ?> (Stok: <?= (int) $b['stok']; ?>)
                        </option>
                    <?php } ?>
                </select>

                <label>Jumlah Barang</label>
                <input type="number" name="jumlah" min="1" required>

                <label>Tanggal Pinjam</label>
                <input type="date" name="tanggal_pinjam" required>

                <label>Alasan Peminjaman</label>
                <textarea name="alasan" required></textarea>

                <button type="button" class="btn-batal" onclick="tutupModalPeminjaman()">Batal</button>
                <button type="submit" name="ajukan_peminjaman" class="btn-blue">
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
    </script>
    <script src="../frontend/js/filter.js"></script>
</body>

</html>
