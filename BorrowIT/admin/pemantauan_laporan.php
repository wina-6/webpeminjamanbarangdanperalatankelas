<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_admin();

// Mengambil data peminjaman yang menunggu verifikasi
$query_verifikasi = mysqli_query($conn, "
    SELECT
        peminjaman.*,
        peminjam.nama,
        GROUP_CONCAT(CONCAT(barang.nama_barang, ' (', detail_peminjaman.jumlah, ')') SEPARATOR ', ') AS daftar_barang
    FROM peminjaman
    JOIN peminjam
        ON peminjaman.id_peminjam = peminjam.id_peminjam
    LEFT JOIN detail_peminjaman
        ON peminjaman.id_peminjaman = detail_peminjaman.id_peminjaman
    LEFT JOIN barang
        ON detail_peminjaman.id_barang = barang.id_barang
    WHERE peminjaman.status IN ('Menunggu', 'Ditolak')
    GROUP BY peminjaman.id_peminjaman
");

// Mengambil data pengembalian yang menunggu verifikasi
$query_pengembalian = mysqli_query($conn, "
    SELECT
        pengembalian.id_pengembalian,
        pengembalian.tanggal_pengembalian,
        pengembalian.kondisi_barang,
        pengembalian.status,
        pengembalian.foto_pengembalian,
        peminjam.nama,
        peminjaman.tanggal_pinjam,
        barang.nama_barang
    FROM pengembalian
    JOIN detail_peminjaman
        ON pengembalian.id_detail = detail_peminjaman.id_detail
    JOIN peminjaman
        ON detail_peminjaman.id_peminjaman = peminjaman.id_peminjaman
    JOIN peminjam
        ON peminjaman.id_peminjam = peminjam.id_peminjam
    JOIN barang
        ON detail_peminjaman.id_barang = barang.id_barang
    WHERE pengembalian.status IN ('Menunggu', 'Ditolak')
");

// Mengambil semua laporan kerusakan
$query_laporan_kerusakan = mysqli_query($conn, "
    SELECT
        lk.id_laporan,
        lk.deksripsi,
        lk.status_laporan,
        COALESCE(lk.jumlah, dp.jumlah) AS jumlah_tampil,
        COALESCE(lk.tingkat_kerusakan, pk.kondisi_barang) AS tingkat_tampil,
        COALESCE(DATE_FORMAT(pk.tanggal_pengembalian, '%d-%m-%Y'), '-') AS tanggal_pengembalian,
        COALESCE(pm.nama, 'Laporan Manual') AS nama,
        COALESCE(b.nama_barang, '-') AS nama_barang,
        COALESCE(b.kode_barang, '-') AS kode_barang,
        COALESCE(k.nama_kategori, '-') AS nama_kategori
    FROM laporan_kerusakan lk
    LEFT JOIN pengembalian pk
        ON lk.id_pengembalian = pk.id_pengembalian
    LEFT JOIN detail_peminjaman dp
        ON pk.id_detail = dp.id_detail
    LEFT JOIN peminjaman p
        ON dp.id_peminjaman = p.id_peminjaman
    LEFT JOIN peminjam pm
        ON p.id_peminjam = pm.id_peminjam
    LEFT JOIN barang b
        ON b.id_barang = COALESCE(lk.id_barang, dp.id_barang)
    LEFT JOIN kategori k
        ON b.id_kategori = k.id_kategori
    ORDER BY lk.id_laporan DESC
");

$daftar_barang_laporan = mysqli_query($conn, "
    SELECT id_barang, kode_barang, nama_barang
    FROM barang
    ORDER BY nama_barang ASC
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemantauan & Laporan | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="pemantauan-laporan" class="page-section active">
                <h1>📋Pemantauan & Laporan</h1>

                <div class="sub-section" id="verifikasi">
                    <h2>🛡️Persetujuan Verifikasi Admin</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Peminjam</th>
                                <th>Barang</th>
                                <th>Tanggal Pinjam</th>
                                <th>Alasan</th>
                                <th>Aksi Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if ($query_verifikasi && mysqli_num_rows($query_verifikasi) > 0) {
                                while ($data = mysqli_fetch_assoc($query_verifikasi)) {
                            ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($data['nama'] ?? ''); ?></td>
                                        <td><?= htmlspecialchars($data['daftar_barang'] ?: '-'); ?></td>
                                        <td><?= htmlspecialchars($data['tanggal_pinjam'] ?? ''); ?></td>
                                        <td><?= htmlspecialchars($data['alasan'] ?? ''); ?></td>
                                        <td>
                                            <form method="POST" action="../backend/admin/verifikasi_proses.php" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= (int) $data['id_peminjaman']; ?>">
                                                <input type="hidden" name="status_baru" value="Disetujui">
                                                <button type="submit" name="verifikasi_peminjaman" class="btn-submit">Setujui</button>
                                            </form>

                                            <form method="POST" action="../backend/admin/verifikasi_proses.php" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= (int) $data['id_peminjaman']; ?>">
                                                <input type="hidden" name="status_baru" value="Ditolak">
                                                <button type="button" class="btn-danger"
                                                    onclick="bukaModalPenolakan('peminjaman', <?= (int) $data['id_peminjaman']; ?>)"
                                                    <?= ($data['status'] ?? '') === 'Ditolak' ? 'disabled' : ''; ?>>
                                                    Tolak
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="6">Belum ada pengajuan yang menunggu verifikasi.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="sub-section" id="verifikasi-pengembalian">
                    <h2>📦 Verifikasi Pengembalian</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Peminjam</th>
                                <th>Barang</th>
                                <th>Tanggal Pinjam</th>
                                <th>Tanggal Pengajuan Kembali</th>
                                <th>Kondisi Barang</th>
                                <th>Foto Barang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if ($query_pengembalian && mysqli_num_rows($query_pengembalian) > 0) {
                                while ($data = mysqli_fetch_assoc($query_pengembalian)) {
                            ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($data['nama']); ?></td>
                                        <td><?= htmlspecialchars($data['nama_barang']); ?></td>
                                        <td><?= htmlspecialchars($data['tanggal_pinjam']); ?></td>
                                        <td><?= htmlspecialchars($data['tanggal_pengembalian']); ?></td>
                                        <td><?= htmlspecialchars($data['kondisi_barang']); ?></td>
                                        <td>
                                            <?php if (!empty($data['foto_pengembalian'])) { ?>
                                                <a href="../<?= htmlspecialchars($data['foto_pengembalian']); ?>"
                                                target="_blank" rel="noopener noreferrer">
                                                    <img
                                                        src="../<?= htmlspecialchars($data['foto_pengembalian']); ?>"
                                                        alt="Foto kondisi barang"
                                                        style="width: 100px; height: 80px; object-fit: cover; border-radius: 8px;">
                                                </a>
                                            <?php } else { ?>
                                                -
                                            <?php } ?>
                                        </td>
                                        <td><?= htmlspecialchars($data['status']); ?></td>
                                        <td>
                                            <form method="POST" action="../backend/admin/verifikasi_proses.php">
                                                <input type="hidden" name="id_pengembalian" value="<?= (int) $data['id_pengembalian']; ?>">

                                                <select name="kondisi_barang" required>
                                                    <option value="Baik">Baik</option>
                                                    <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                                                    <option value="Rusak">Rusak</option>
                                                </select>

                                                <textarea name="deksripsi" placeholder="Jelaskan kerusakan barang (jika ada)" rows="2"></textarea>

                                                <small class="pesan-error-deskripsi" style="color: red; display: none;">
                                                    Deskripsi kerusakan wajib diisi.
                                                </small>

                                                <button type="submit" name="verifikasi_pengembalian" value="Diterima"
                                                    class="btn-submit"
                                                    <?= ($data['status'] ?? '') === 'Diterima' ? 'disabled' : ''; ?>>
                                                    Terima
                                                </button>

                                                <button type="button" class="btn-danger"
                                                    onclick="bukaModalPenolakan('pengembalian', <?= (int) $data['id_pengembalian']; ?>)"
                                                    <?= ($data['status'] ?? '') !== 'Menunggu' ? 'disabled' : ''; ?>>
                                                    Tolak
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="9">Belum ada pengajuan pengembalian.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="sub-section" id="laporan-kerusakan">
                    <h2>⚠️Laporan Kerusakan Barang</h2>
                    <div class="action-row">
                        <button class="btn-blue" type="button"
                            onclick="document.getElementById('modalLaporanKerusakan').style.display='flex'">
                            + Buat Laporan
                        </button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Kode Barang</th>
                                <th>Kategori</th>
                                <th>Peminjam</th>
                                <th>Tanggal</th>
                                <th>Jumlah</th>
                                <th>Detail Kerusakan</th>
                                <th>Tingkat</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if ($query_laporan_kerusakan && mysqli_num_rows($query_laporan_kerusakan) > 0) {
                                while ($data = mysqli_fetch_assoc($query_laporan_kerusakan)) {
                                    $status_laporan = $data['status_laporan'] ?? '-';

                                    if ($status_laporan === 'Menunggu') {
                                        $class_laporan = 'status-laporan-menunggu';
                                    } elseif ($status_laporan === 'Dalam Perbaikan') {
                                        $class_laporan = 'status-laporan-perbaikan';
                                    } elseif ($status_laporan === 'Selesai') {
                                        $class_laporan = 'status-laporan-selesai';
                                    } else {
                                        $class_laporan = '';
                                    }
                            ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($data['nama_barang'] ?? '-'); ?></td>
                                        <td><?= htmlspecialchars($data['kode_barang'] ?? '-'); ?></td>
                                        <td><?= htmlspecialchars($data['nama_kategori'] ?? '-'); ?></td>
                                        <td><?= htmlspecialchars($data['nama'] ?? '-'); ?></td>
                                        <td><?= htmlspecialchars($data['tanggal_pengembalian'] ?? '-'); ?></td>
                                        <td>
                                            <?= htmlspecialchars(
                                                (string)($data['jumlah_tampil'] ?? '-')
                                            ); ?>
                                        </td>
                                        <td><?= htmlspecialchars($data['deksripsi'] ?? '-'); ?></td>
                                        <td>
                                            <?= htmlspecialchars($data['tingkat_tampil'] ?? '-'); ?>
                                        </td>
                                        <td>
                                            <span class="status-laporan <?= $class_laporan; ?>">
                                                <?= htmlspecialchars($status_laporan); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" action="../backend/admin/laporan_proses.php">
                                                <input type="hidden" name="id_laporan" value="<?= (int) $data['id_laporan']; ?>">

                                                <select name="status_laporan" required>
                                                    <option value="Menunggu" <?= $data['status_laporan'] === 'Menunggu' ? 'selected' : ''; ?>>
                                                        Menunggu
                                                    </option>
                                                    <option value="Dalam Perbaikan" <?= $data['status_laporan'] === 'Dalam Perbaikan' ? 'selected' : ''; ?>>
                                                        Dalam Perbaikan
                                                    </option>
                                                    <option value="Selesai" <?= $data['status_laporan'] === 'Selesai' ? 'selected' : ''; ?>>
                                                        Selesai
                                                    </option>
                                                </select>

                                                <button type="submit" name="ubah_status_laporan" class="btn-blue">
                                                    Simpan
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="11">Belum ada laporan kerusakan.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal Buat Laporan Kerusakan -->
    <div id="modalLaporanKerusakan" class="modal-peminjaman">
        <div class="modal-content">
            <h2>⚠️ Buat Laporan Kerusakan</h2>

            <form method="POST" action="../backend/admin/laporan_proses.php">
                <label>Nama Barang</label>
                <select name="id_barang" required>
                    <option value="">Pilih Barang</option>
                    <?php
                    if ($daftar_barang_laporan) {
                        while ($b = mysqli_fetch_assoc($daftar_barang_laporan)) {
                    ?>
                        <option value="<?= (int) $b['id_barang']; ?>">
                            <?= htmlspecialchars($b['kode_barang']); ?> - <?= htmlspecialchars($b['nama_barang']); ?>
                        </option>
                    <?php
                        }
                    }
                    ?>
                </select>
                <label>Jumlah Barang Rusak</label>
                <input
                    type="number"
                    name="jumlah"
                    min="1"
                    placeholder="Masukkan jumlah barang"
                    required
                >

                <label>Tingkat Kerusakan</label>
                <select name="tingkat_kerusakan" required>
                    <option value="">Pilih Tingkat Kerusakan</option>
                    <option value="Rusak">Rusak</option>
                    <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                </select>

                <label>Deskripsi Kerusakan</label>
                <textarea name="deksripsi" rows="4" placeholder="Jelaskan kerusakan barang secara lengkap..." required></textarea>

                <button type="button" class="btn-batal"
                    onclick="document.getElementById('modalLaporanKerusakan').style.display='none'">
                    Batal
                </button>
                <button type="submit" name="buat_laporan_kerusakan" class="btn-blue">
                    Simpan Laporan
                </button>
            </form>
        </div>
    </div>
    <!-- MODAL CATATAN PENOLAKAN -->
    <div id="modalPenolakan" class="modal-peminjaman">
        <div class="modal-content">
            <h2>Catatan Penolakan</h2>

            <form id="formPenolakan" method="POST"
                action="../backend/admin/verifikasi_proses.php">

                <input type="hidden" name="jenis_penolakan" id="jenisPenolakan">
                <input type="hidden" name="id_penolakan" id="idPenolakan">

                <label>Alasan Penolakan</label>
                <textarea name="catatan_penolakan"
                    rows="4"
                    placeholder="Tuliskan alasan penolakan..."
                    required></textarea>

                <button type="button" class="btn-batal"
                    onclick="document.getElementById('modalPenolakan').style.display='none'">
                    Batal
                </button>

                <button type="submit" name="kirim_penolakan" class="btn-danger">
                    Kirim Penolakan
                </button>
            </form>
        </div>
    </div>

    <script src="../frontend/js/filter.js"></script>
    <script>
        function bukaModalPenolakan(jenis, id) {
        document.getElementById('jenisPenolakan').value = jenis;
        document.getElementById('idPenolakan').value = id;
        document.getElementById('modalPenolakan').style.display = 'flex';
    }
        document.querySelectorAll('#verifikasi-pengembalian form').forEach(function(form) {
        const kondisi = form.querySelector('[name="kondisi_barang"]');
        const deskripsi = form.querySelector('[name="deksripsi"]');
        const pesan = form.querySelector('.pesan-error-deskripsi');

        form.addEventListener('submit', function(event) {
            if (
                kondisi.value !== 'Baik' &&
                deskripsi.value.trim() === '' &&
                event.submitter?.value === 'Diterima'
            ) {
                event.preventDefault();
                pesan.style.display = 'block';
            }
        });

        deskripsi.addEventListener('input', function() {
            if (deskripsi.value.trim() !== '') {
                pesan.style.display = 'none';
            }
        });

        kondisi.addEventListener('change', function() {
            pesan.style.display = 'none';
        });
    });
    </script>
</body>

</html>
