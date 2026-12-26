<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_mahasiswa();

$pinjaman_saya = [];

$stmt = mysqli_prepare($conn, "
    SELECT DISTINCT peminjaman.*
    FROM peminjaman
    JOIN detail_peminjaman
        ON peminjaman.id_peminjaman = detail_peminjaman.id_peminjaman
    WHERE peminjaman.id_peminjam = ?
    ORDER BY peminjaman.tanggal_pinjam DESC
");

mysqli_stmt_bind_param($stmt, "i", $id_saya);
mysqli_stmt_execute($stmt);

$res = mysqli_stmt_get_result($stmt);

if ($res) {
    $pinjaman_saya = mysqli_fetch_all($res, MYSQLI_ASSOC);
}

mysqli_stmt_close($stmt);

$jumlah_status = array_count_values(
    array_column($pinjaman_saya, 'status')
);

// Fungsi untuk menampilkan tabel detail
function tampilkanDetailPengajuan($data) {
    if (empty($data)) {
        echo '<p>Belum ada pengajuan untuk ditampilkan.</p>';
        return;
    }

    echo '<div class="dashboard-table-scroll">';
    echo '<table class="dashboard-detail-table">';
    echo '<thead><tr>
            <th>ID Pengajuan</th>
            <th>Tanggal Pinjam</th>
            <th>Tanggal Kembali</th>
            <th>Status</th>
          </tr></thead><tbody>';

    foreach ($data as $item) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($item['id_peminjaman'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($item['tanggal_pinjam'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($item['tanggal_kembali'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($item['status'] ?? '-') . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

$pengajuan_menunggu = array_filter($pinjaman_saya, function ($item) {
    return $item['status'] === 'Menunggu';
});

$pengajuan_disetujui = array_filter($pinjaman_saya, function ($item) {
    return $item['status'] === 'Disetujui';
});
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dasbor Mahasiswa | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="dasbor" class="page-section active">
                <h1>📊Dasbor</h1>

                <p style="margin-bottom: 18px;">Halo, <?= htmlspecialchars($nama_saya); ?>!</p>
                <div class="stats-grid">

                    <button type="button" class="stat-card stat-card-button"
                        data-target="detail-total"
                        data-title="Semua Pengajuan Saya">
                        <h4>Total Pengajuan Saya</h4>
                        <div class="value"><?= count($pinjaman_saya); ?></div>
                        <span class="stat-hint">Klik untuk melihat detail</span>
                    </button>

                    <button type="button" class="stat-card stat-card-button"
                        data-target="detail-menunggu"
                        data-title="Pengajuan Menunggu Verifikasi">
                        <h4>Menunggu Verifikasi</h4>
                        <div class="value"><?= $jumlah_status['Menunggu'] ?? 0; ?></div>
                        <span class="stat-hint">Klik untuk melihat detail</span>
                    </button>

                    <button type="button" class="stat-card stat-card-button"
                        data-target="detail-disetujui"
                        data-title="Pengajuan Disetujui">
                        <h4>Disetujui</h4>
                        <div class="value"><?= $jumlah_status['Disetujui'] ?? 0; ?></div>
                        <span class="stat-hint">Klik untuk melihat detail</span>
                    </button>

                </div>
                <div id="dashboardDetail" class="dashboard-detail-panel" hidden>

                    <div class="dashboard-detail-header">
                        <h2 id="dashboardDetailTitle">Detail Pengajuan</h2>

                        <button type="button" id="tutupDetailDashboard">
                            Tutup
                        </button>
                    </div>

                    <div id="detail-total" class="dashboard-detail-view" hidden>
                        <?php tampilkanDetailPengajuan($pinjaman_saya); ?>
                    </div>

                    <div id="detail-menunggu" class="dashboard-detail-view" hidden>
                        <?php tampilkanDetailPengajuan($pengajuan_menunggu); ?>
                    </div>

                    <div id="detail-disetujui" class="dashboard-detail-view" hidden>
                        <?php tampilkanDetailPengajuan($pengajuan_disetujui); ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
</body>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const kartu = document.querySelectorAll('.stat-card-button');
    const panel = document.getElementById('dashboardDetail');
    const judul = document.getElementById('dashboardDetailTitle');
    const tombolTutup = document.getElementById('tutupDetailDashboard');
    const semuaDetail = document.querySelectorAll('.dashboard-detail-view');

    kartu.forEach(function (tombol) {

        tombol.addEventListener('click', function () {

            const target = document.getElementById(tombol.dataset.target);

            if (!target) return;

            if (!panel.hidden && !target.hidden) {
                panel.hidden = true;
                tombol.classList.remove('active');
                return;
            }

            semuaDetail.forEach(detail => detail.hidden = true);
            kartu.forEach(item => item.classList.remove('active'));

            target.hidden = false;
            panel.hidden = false;

            judul.textContent = tombol.dataset.title;
            tombol.classList.add('active');

            panel.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });
        });

    });

    tombolTutup.addEventListener('click', function () {
        panel.hidden = true;
        kartu.forEach(item => item.classList.remove('active'));
    });

});
</script>

</html>
