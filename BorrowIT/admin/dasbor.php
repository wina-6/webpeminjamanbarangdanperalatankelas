<?php
require_once __DIR__ . '/../backend/notifikasi_proses.php';

wajib_admin();

$total_barang = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM barang"))[0];
$sedang_dipinjam = (int) mysqli_fetch_row(mysqli_query($conn, "
    SELECT COUNT(*)
    FROM peminjaman pj
    WHERE pj.status = 'Disetujui'
    AND EXISTS (
        SELECT 1
        FROM detail_peminjaman dp
        LEFT JOIN pengembalian pg
            ON pg.id_detail = dp.id_detail AND pg.status = 'Diterima'
        WHERE dp.id_peminjaman = pj.id_peminjaman
        AND pg.id_pengembalian IS NULL
    )
"))[0];
$menunggu_verifikasi = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM peminjaman WHERE status = 'Menunggu'"))[0];
$terlambat = (int) mysqli_fetch_row(mysqli_query($conn, "
    SELECT COUNT(*)
    FROM peminjaman pj
    WHERE pj.status = 'Disetujui'
    AND pj.tanggal_kembali < CURDATE()
    AND EXISTS (
        SELECT 1
        FROM detail_peminjaman dp
        LEFT JOIN pengembalian pg
            ON pg.id_detail = dp.id_detail AND pg.status = 'Diterima'
        WHERE dp.id_peminjaman = pj.id_peminjaman
        AND pg.id_pengembalian IS NULL
    )
"))[0];
// ========================================
// REKAP PEMINJAMAN
// ========================================

// 1. Total seluruh pengajuan peminjaman
$total_peminjaman = (int) mysqli_fetch_row(mysqli_query($conn, "
    SELECT COUNT(*)
    FROM peminjaman
"))[0];


// 2. Pengembalian tepat waktu
$tepat_waktu = (int) mysqli_fetch_row(mysqli_query($conn, "
    SELECT COUNT(DISTINCT pg.id_pengembalian)
    FROM pengembalian pg
    JOIN detail_peminjaman dp
        ON pg.id_detail = dp.id_detail
    JOIN peminjaman pj
        ON dp.id_peminjaman = pj.id_peminjaman
    WHERE pg.status = 'Diterima'
    AND DATE(pg.tanggal_pengembalian) <= pj.tanggal_kembali
"))[0];


// 3. Jumlah barang yang memiliki laporan kerusakan
$jumlah_kerusakan = (int) mysqli_fetch_row(mysqli_query($conn, "
    SELECT COUNT(*)
    FROM laporan_kerusakan
"))[0];
?>

<?php
// FUNGSI MENGAMBIL DATA UNTUK DETAIL DASHBOARD 
function ambilDataDashboard($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);

    if (!$hasil) {
        return [];
    }

    return mysqli_fetch_all($hasil, MYSQLI_ASSOC);
}

// 1. DETAIL SELURUH BARANG
$detail_barang = ambilDataDashboard($conn, "
    SELECT kode_barang, nama_barang, stok, kondisi, lokasi
    FROM barang
    ORDER BY nama_barang ASC
");

// 2. DETAIL BARANG YANG SEDANG DIPINJAM
$sql_aktif = "
    SELECT
        pm.nama,
        b.kode_barang,
        b.nama_barang,
        dp.jumlah,
        pj.tanggal_pinjam,
        pj.tanggal_kembali
    FROM peminjaman pj
    JOIN peminjam pm ON pm.id_peminjam = pj.id_peminjam
    JOIN detail_peminjaman dp ON dp.id_peminjaman = pj.id_peminjaman
    JOIN barang b ON b.id_barang = dp.id_barang
    LEFT JOIN pengembalian pg
        ON pg.id_detail = dp.id_detail
        AND pg.status = 'Diterima'
    WHERE pj.status = 'Disetujui'
    AND pg.id_pengembalian IS NULL
    ORDER BY pj.tanggal_pinjam DESC
";
$detail_dipinjam = ambilDataDashboard($conn, $sql_aktif);

// 3. DETAIL PENGAJUAN MENUNGGU VERIFIKASI
$detail_menunggu = ambilDataDashboard($conn, "
    SELECT
        pm.nama,
        b.nama_barang,
        dp.jumlah,
        pj.tanggal_pinjam,
        pj.tanggal_kembali
    FROM peminjaman pj
    JOIN peminjam pm ON pm.id_peminjam = pj.id_peminjam
    JOIN detail_peminjaman dp ON dp.id_peminjaman = pj.id_peminjaman
    JOIN barang b ON b.id_barang = dp.id_barang
    WHERE pj.status = 'Menunggu'
    ORDER BY pj.tanggal_pinjam DESC
");

// 4. DETAIL PEMINJAMAN TERLAMBAT//
$sql_terlambat = "
    SELECT
        pm.nama,
        b.nama_barang,
        dp.jumlah,
        pj.tanggal_kembali
    FROM peminjaman pj
    JOIN peminjam pm ON pm.id_peminjam = pj.id_peminjam
    JOIN detail_peminjaman dp ON dp.id_peminjaman = pj.id_peminjaman
    JOIN barang b ON b.id_barang = dp.id_barang
    LEFT JOIN pengembalian pg
        ON pg.id_detail = dp.id_detail
        AND pg.status = 'Diterima'
    WHERE pj.status = 'Disetujui'
    AND pj.tanggal_kembali < CURDATE()
    AND pg.id_pengembalian IS NULL
    ORDER BY pj.tanggal_kembali ASC
";
$detail_terlambat = ambilDataDashboard($conn, $sql_terlambat);

// FUNGSI MENAMPILKAN TABEL DETAIL //
function tampilkanTabelDashboard($data, $kolom) {
    if (empty($data)) {
        echo '<p class="dashboard-empty">Belum ada data untuk ditampilkan.</p>';
        return;
    }

    echo '<div class="dashboard-table-scroll"><table class="dashboard-detail-table"><thead><tr>';

    foreach ($kolom as $judul => $field) {
        echo '<th>' . htmlspecialchars($judul) . '</th>';
    }

    echo '</tr></thead><tbody>';

    foreach ($data as $baris) {
        echo '<tr>';

        foreach ($kolom as $field) {
            echo '<td>' . htmlspecialchars(
                (string)($baris[$field] ?? '-'),
                ENT_QUOTES,
                'UTF-8'
            ) . '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

// 5. DETAIL SELURUH PEMINJAMAN
$detail_total_peminjaman = ambilDataDashboard($conn, "
    SELECT
        pj.id_peminjaman,
        pm.nama,
        GROUP_CONCAT(
            CONCAT(b.nama_barang, ' (', dp.jumlah, ')')
            SEPARATOR ', '
        ) AS daftar_barang,
        pj.tanggal_pinjam,
        pj.tanggal_kembali,
        pj.status
    FROM peminjaman pj
    JOIN peminjam pm
        ON pj.id_peminjam = pm.id_peminjam
    LEFT JOIN detail_peminjaman dp
        ON pj.id_peminjaman = dp.id_peminjaman
    LEFT JOIN barang b
        ON dp.id_barang = b.id_barang
    GROUP BY pj.id_peminjaman
    ORDER BY pj.tanggal_pinjam DESC
");

// 6. DETAIL PENGEMBALIAN TEPAT WAKTU
$detail_tepat_waktu = ambilDataDashboard($conn, "
    SELECT
        pm.nama,
        b.nama_barang,
        dp.jumlah,
        pg.tanggal_pengembalian,
        pj.tanggal_kembali
    FROM pengembalian pg
    JOIN detail_peminjaman dp
        ON pg.id_detail = dp.id_detail
    JOIN peminjaman pj
        ON dp.id_peminjaman = pj.id_peminjaman
    JOIN peminjam pm
        ON pj.id_peminjam = pm.id_peminjam
    JOIN barang b
        ON dp.id_barang = b.id_barang
    WHERE pg.status = 'Diterima'
    AND DATE(pg.tanggal_pengembalian) <= pj.tanggal_kembali
    ORDER BY pg.tanggal_pengembalian DESC
");


// 7. DETAIL KERUSAKAN
// 7. DETAIL KERUSAKAN
$detail_kerusakan = ambilDataDashboard($conn, "
    SELECT
        COALESCE(pm.nama, 'Laporan Manual') AS nama,
        COALESCE(b.nama_barang, '-') AS nama_barang,
        COALESCE(lk.jumlah, dp.jumlah) AS jumlah,
        COALESCE(lk.tingkat_kerusakan, pg.kondisi_barang) AS kondisi_barang,
        lk.deksripsi AS deksripsi,
        lk.status_laporan
    FROM laporan_kerusakan lk
    LEFT JOIN pengembalian pg
        ON lk.id_pengembalian = pg.id_pengembalian
    LEFT JOIN detail_peminjaman dp
        ON pg.id_detail = dp.id_detail
    LEFT JOIN peminjaman pj
        ON dp.id_peminjaman = pj.id_peminjaman
    LEFT JOIN peminjam pm
        ON pj.id_peminjam = pm.id_peminjam
    LEFT JOIN barang b
        ON b.id_barang = COALESCE(lk.id_barang, dp.id_barang)
    ORDER BY lk.id_laporan DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dasbor Admin | Borrow IT</title>
    <link rel="stylesheet" href="../frontend/css/stylefrontend_pbl.css">
</head>

<body>
    <?php tampilkan_pesan_flash(); ?>

    <div id="main-container">
        <?php include __DIR__ . '/_sidebar.php'; ?>

        <div id="content-area">
            <section id="dasbor" class="page-section active">
                <h1>📊Dasbor</h1>

                <div class="stats-grid">

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-barang"
                        data-title="Daftar Seluruh Barang">

                        <span class="stat-icon">📦</span>
                        <h4>Total Barang</h4>
                        <div class="value"><?= $total_barang; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-dipinjam"
                        data-title="Barang Sedang Dipinjam">

                        <span class="stat-icon">📋</span>
                        <h4>Sedang Dipinjam</h4>
                        <div class="value"><?= $sedang_dipinjam; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-menunggu"
                        data-title="Menunggu Verifikasi">

                        <span class="stat-icon">⏳</span>
                        <h4>Menunggu Verifikasi</h4>
                        <div class="value"><?= $menunggu_verifikasi; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-terlambat"
                        data-title="Peminjaman Terlambat">

                        <span class="stat-icon">⚠️</span>
                        <h4>Terlambat Dikembalikan</h4>
                        <div class="value"><?= $terlambat; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>
                </div>
                
                <!-- REKAP PEMINJAMAN -->
                <h2 style="margin-top: 35px; margin-bottom: 18px;">
                    📑 Rekap Peminjaman
                </h2>

                <div class="stats-grid">

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-total-peminjaman"
                        data-title="Detail Total Peminjaman">

                        <span class="stat-icon">📋</span>
                        <h4>Total Peminjaman</h4>
                        <div class="value"><?= $total_peminjaman; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-tepat-waktu"
                        data-title="Detail Pengembalian Tepat Waktu">

                        <span class="stat-icon">✅</span>
                        <h4>Tepat Waktu</h4>
                        <div class="value"><?= $tepat_waktu; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>

                    <button type="button"
                        class="stat-card stat-card-button"
                        data-target="detail-kerusakan"
                        data-title="Detail Laporan Kerusakan">

                        <span class="stat-icon">🔧</span>
                        <h4>Kerusakan</h4>
                        <div class="value"><?= $jumlah_kerusakan; ?></div>
                        <span class="stat-hint">Lihat detail →</span>
                    </button>

                </div>


                <!-- AREA DETAIL DASHBOARD -->
                <div id="dashboardDetail" class="dashboard-detail-panel" hidden>

                    <div class="dashboard-detail-header">
                        <h2 id="dashboardDetailTitle">Detail Dashboard</h2>

                        <button type="button" id="tutupDetailDashboard">
                            ✕ Tutup
                        </button>
                    </div>

                    <!-- DETAIL TOTAL BARANG -->
                    <div id="detail-barang" class="dashboard-detail-view" hidden>
                        <?php
                        tampilkanTabelDashboard($detail_barang, [
                            'Kode Barang' => 'kode_barang',
                            'Nama Barang' => 'nama_barang',
                            'Stok' => 'stok',
                            'Kondisi' => 'kondisi',
                            'Lokasi' => 'lokasi'
                        ]);
                        ?>
                    </div>

                    <!-- DETAIL BARANG DIPINJAM -->
                    <div id="detail-dipinjam" class="dashboard-detail-view" hidden>
                        <?php
                        tampilkanTabelDashboard($detail_dipinjam, [
                            'Peminjam' => 'nama',
                            'Kode Barang' => 'kode_barang',
                            'Nama Barang' => 'nama_barang',
                            'Jumlah' => 'jumlah',
                            'Tanggal Pinjam' => 'tanggal_pinjam',
                            'Batas Kembali' => 'tanggal_kembali'
                        ]);
                        ?>
                    </div>

                    <!-- DETAIL MENUNGGU VERIFIKASI -->
                    <div id="detail-menunggu" class="dashboard-detail-view" hidden>
                        <?php
                        tampilkanTabelDashboard($detail_menunggu, [
                            'Peminjam' => 'nama',
                            'Nama Barang' => 'nama_barang',
                            'Jumlah' => 'jumlah',
                            'Tanggal Pinjam' => 'tanggal_pinjam',
                            'Batas Kembali' => 'tanggal_kembali'
                        ]);
                        ?>
                    </div>

                    <!-- DETAIL TERLAMBAT -->
                    <div id="detail-terlambat" class="dashboard-detail-view" hidden>
                        <?php
                        tampilkanTabelDashboard($detail_terlambat, [
                            'Peminjam' => 'nama',
                            'Nama Barang' => 'nama_barang',
                            'Jumlah' => 'jumlah',
                            'Batas Kembali' => 'tanggal_kembali'
                        ]);
                        ?>
                    </div>

                    <!-- DETAIL TOTAL PEMINJAMAN -->
                    <div id="detail-total-peminjaman"
                        class="dashboard-detail-view" hidden>

                        <?php
                        tampilkanTabelDashboard($detail_total_peminjaman, [
                            'ID Peminjaman' => 'id_peminjaman',
                            'Nama Peminjam' => 'nama',
                            'Daftar Barang' => 'daftar_barang',
                            'Tanggal Pinjam' => 'tanggal_pinjam',
                            'Batas Kembali' => 'tanggal_kembali',
                            'Status' => 'status'
                        ]);
                        ?>

                    </div>

                    <!-- DETAIL TEPAT WAKTU -->
                    <div id="detail-tepat-waktu"
                        class="dashboard-detail-view" hidden>

                        <?php
                        tampilkanTabelDashboard($detail_tepat_waktu, [
                            'Peminjam' => 'nama',
                            'Nama Barang' => 'nama_barang',
                            'Jumlah' => 'jumlah',
                            'Tanggal Pengembalian' => 'tanggal_pengembalian',
                            'Batas Kembali' => 'tanggal_kembali'
                        ]);
                        ?>

                    </div>

                    <!-- DETAIL KERUSAKAN -->
                    <div id="detail-kerusakan"
                        class="dashboard-detail-view" hidden>

                        <?php
                        tampilkanTabelDashboard($detail_kerusakan, [
                            'Peminjam' => 'nama',
                            'Nama Barang' => 'nama_barang',
                            'Jumlah' => 'jumlah',
                            'Kondisi Barang' => 'kondisi_barang',
                            'Deskripsi Kerusakan' => 'deksripsi',
                            'Status Laporan' => 'status_laporan'
                        ]);
                        ?>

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

            const targetId = tombol.dataset.target;
            const target = document.getElementById(targetId);

            if (!target) return;

            // Jika kartu yang sama diklik lagi, sembunyikan detail
            if (
                !panel.hidden &&
                !target.hidden
            ) {
                panel.hidden = true;
                tombol.classList.remove('active');
                return;
            }

            // Sembunyikan seluruh detail sebelumnya
            semuaDetail.forEach(function (detail) {
                detail.hidden = true;
            });

            kartu.forEach(function (item) {
                item.classList.remove('active');
            });

            // Tampilkan detail yang dipilih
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

        kartu.forEach(function (item) {
            item.classList.remove('active');
        });
    });

});
</script>

</html>
