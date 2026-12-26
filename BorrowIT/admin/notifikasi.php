<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_admin();

$query_notifikasi = ambil_notifikasi($conn, true, 0);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Admin | Borrow IT</title>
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
                                <th>Detail</th>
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
                                        <button type="button" class="btn-detail"
                                            title="Lihat Detail"
                                            data-judul="<?= htmlspecialchars($data['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-pesan="<?= htmlspecialchars($data['pesan'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-jenis="<?= htmlspecialchars($data['jenis_notifikasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-tanggal="<?= htmlspecialchars(date('d M Y, H:i', strtotime($data['tanggal_dibuat'])), ENT_QUOTES, 'UTF-8'); ?>"
                                            onclick="bukaDetailNotifikasi(this)">
                                            👁
                                        </button>
                                    </td>
                                    <td>
                                        <?php if ($belum_dibaca) { ?>
                                            <form method="POST" action="../backend/notifikasi_proses.php">
                                                <input type="hidden" name="id_notifikasi" value="<?= (int) $data['id_notifikasi']; ?>">
                                                <button type="submit" name="tandai_dibaca" class="btn-blue">
                                                    Tandai Sudah Dibaca
                                                </button>
                                            </form>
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
    <!--pop up detail notifikasi -->
    <div id="modalDetailNotifikasi" class="modal-peminjam">
        <div class="modal-content">
            <h2 id="detailJudul">Detail Notifikasi</h2>

            <p><strong>Jenis Notifikasi:</strong></p>
            <p id="detailJenis"></p>

            <p><strong>Pesan:</strong></p>
            <p id="detailPesan"></p>

            <p><strong>Tanggal:</strong></p>
            <p id="detailTanggal"></p>

            <div class="aksi-modal">
                <button type="button" class="btn-batal"
                    onclick="tutupDetailNotifikasi()">
                    Tutup
                </button>
            </div>
        </div>
    </div>
<script>
function bukaDetailNotifikasi(tombol) {
    const jenisNotifikasi = {
        pengajuan_peminjaman: 'Pengajuan Peminjaman',
        pengajuan_pengembalian: 'Pengajuan Pengembalian',
        pengingat_h1: 'Pengingat Pengembalian',
        terlambat_h1: 'Keterlambatan Pengembalian'
    };

    const jenis = tombol.dataset.jenis;

    document.getElementById('detailJudul').textContent = tombol.dataset.judul;
    document.getElementById('detailJenis').textContent =
        jenisNotifikasi[jenis] || 'Tidak diketahui';
    document.getElementById('detailPesan').textContent = tombol.dataset.pesan;
    document.getElementById('detailTanggal').textContent = tombol.dataset.tanggal;
    document.getElementById('modalDetailNotifikasi').style.display = 'flex';
}
function tutupDetailNotifikasi() {
    document.getElementById('modalDetailNotifikasi').style.display = 'none';
}
</script>
</body>
</html>
