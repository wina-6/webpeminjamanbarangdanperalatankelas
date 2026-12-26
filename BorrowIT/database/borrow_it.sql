-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 24, 2026 at 05:14 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `borrow_it`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `id_kategori` int NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `kondisi` varchar(30) NOT NULL,
  `stok` int NOT NULL,
  `lokasi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `kode_barang`, `nama_barang`, `kondisi`, `stok`, `lokasi`) VALUES
(1, 1, 'IF-LPT', 'LAPTOP LENOVO', 'Baik', 5, 'RUANG 704'),
(2, 1, 'IF-PYT', 'PROYEKTOR', 'BAIK', 2, 'RUANG 704'),
(3, 2, 'IF-KBL', 'KABEL ROL EKSTENSI', 'BAIK', 10, 'RUANG 704'),
(4, 2, 'IF-PTR', 'POINTER PRESENTASI LASER', 'BAIK', 8, 'RUANG 704'),
(5, 2, 'IF-SPK', 'SPEAKER PORTABEL', 'BAIK', 4, 'RUANG 704'),
(6, 2, 'IF-MIC', 'MICROFON WIRELESS', 'BAIK', 2, 'RUANG 704'),
(7, 2, 'IF-TAB', 'TABLET IPAD SEKOLAH', 'BAIK', 15, 'RUANG 704'),
(8, 3, 'IF-SPD', 'SPIDOL PAPAN TULIS ', 'BAIK', 20, 'RUANG 704'),
(9, 3, 'IF-PNG', 'PENGHAPUS PAPAN TULIS', 'BAIK', 10, 'RUANG 704'),
(10, 3, 'IF-STP', 'STAPLER BESAR & ISI', 'BAIK', 6, 'RUANG 704'),
(11, 3, 'IF-GNT', 'GUNTING & CUTTER', 'BAIK', 7, 'RUANG 704'),
(12, 3, 'IF-PGR', 'PENGGARIS PANJANG 1M', 'BAIK', 5, 'RUANG 704'),
(13, 4, 'IF-PBD', 'PAPAN DADA (CLIPBOARD)', 'BAIK', 30, 'RUANG 704'),
(14, 4, 'IF-KMS', 'KAMUS BAHASA', 'BAIK', 12, 'RUANG 704'),
(15, 4, 'IF-GLB', 'PETA & GLOBE FISIK', 'BAIK', 0, 'RUANG 704'),
(16, 5, 'IF-SPU', 'SAPU', 'BAIK', 6, 'RUANG 704'),
(17, 4, 'IF-PEL', 'KAIN PEL DAN EMBER', 'BAIK', 4, 'RUANG 704'),
(18, 5, 'IF-KMC', 'KEMOCENG', 'BAIK', 5, 'RUANG 704');

-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `id_detail` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_barang` int NOT NULL,
  `jumlah` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_peminjaman`
--

INSERT INTO `detail_peminjaman` (`id_detail`, `id_peminjaman`, `id_barang`, `jumlah`) VALUES
(1, 1, 1, 1),
(2, 2, 3, 2),
(3, 3, 15, 1),
(4, 4, 6, 1),
(5, 5, 15, 2);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Elektronik'),
(2, 'Multimedia'),
(3, 'ATK'),
(4, 'Edukasi'),
(5, 'Fasilitas');

-- --------------------------------------------------------

--
-- Table structure for table `laporan_kerusakan`
--

CREATE TABLE `laporan_kerusakan` (
  `id_laporan` int NOT NULL,
  `id_pengembalian` int DEFAULT NULL,
  `id_barang` int DEFAULT NULL,
  `deksripsi` text NOT NULL,
  `status_laporan` varchar(30) NOT NULL,
  `jumlah` int DEFAULT NULL,
  `tingkat_kerusakan` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `laporan_kerusakan`
--

INSERT INTO `laporan_kerusakan` (`id_laporan`, `id_pengembalian`, `id_barang`, `deksripsi`, `status_laporan`, `jumlah`, `tingkat_kerusakan`) VALUES
(1, NULL, 3, 'kabelnya putus', 'Menunggu', 1, 'Rusak');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int NOT NULL,
  `penerima` varchar(20) NOT NULL,
  `id_peminjam` int DEFAULT NULL,
  `id_peminjaman` int DEFAULT NULL,
  `jenis_notifikasi` varchar(50) DEFAULT NULL,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `status_baca` tinyint(1) NOT NULL DEFAULT '0',
  `tanggal_dibuat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `penerima`, `id_peminjam`, `id_peminjaman`, `jenis_notifikasi`, `judul`, `pesan`, `status_baca`, `tanggal_dibuat`) VALUES
(1, 'admin', NULL, NULL, NULL, 'Pengajuan Peminjaman Baru', 'mahasiswa1 mengajukan peminjaman LAPTOP LENOVO.', 1, '2026-12-24 02:33:45'),
(2, 'mahasiswa', 1, NULL, NULL, 'Peminjaman Disetujui', 'Pengajuan peminjaman kamu telah disetujui oleh admin.', 1, '2026-12-24 02:34:01'),
(3, 'mahasiswa', 1, 1, 'terlambat_h1', 'Peringatan Keterlambatan Pengembalian', 'Barang pinjamanmu sudah melewati batas pengembalian sejak 04-12-2026. Mohon segera menyelesaikan pengembalian.', 1, '2026-12-24 02:34:01'),
(4, 'admin', NULL, NULL, NULL, 'Pengajuan Pengembalian Baru', 'mahasiswa1 mengajukan pengembalian LAPTOP LENOVO.', 1, '2026-12-24 02:35:56'),
(5, 'mahasiswa', 1, NULL, NULL, 'Pengembalian Diterima', 'Pengembalian barang kamu telah diterima oleh admin.', 1, '2026-12-24 02:36:25'),
(6, 'admin', NULL, NULL, NULL, 'Pengajuan Peminjaman Baru', 'mahasiswa1 mengajukan peminjaman KABEL ROL EKSTENSI.', 1, '2026-12-24 02:37:01'),
(7, 'admin', NULL, NULL, NULL, 'Pengajuan Peminjaman Baru', 'mahasiswa1 mengajukan peminjaman PETA & GLOBE FISIK.', 0, '2026-12-24 02:37:57'),
(8, 'mahasiswa', 1, NULL, NULL, 'Peminjaman Ditolak', 'Pengajuan peminjaman kamu ditolak oleh admin.\n\nCatatan Admin: barang sedang dipakai', 1, '2026-12-24 02:38:42'),
(9, 'admin', NULL, NULL, NULL, 'Pengajuan Peminjaman Baru', 'mahasiswa2 mengajukan peminjaman MICROFON WIRELESS.', 0, '2026-12-24 02:41:54'),
(10, 'mahasiswa', 3, NULL, NULL, 'Peminjaman Disetujui', 'Pengajuan peminjaman kamu telah disetujui oleh admin.', 0, '2026-12-24 02:42:14'),
(11, 'mahasiswa', 3, 4, 'terlambat_h1', 'Peringatan Keterlambatan Pengembalian', 'Barang pinjamanmu sudah melewati batas pengembalian sejak 19-12-2026. Mohon segera menyelesaikan pengembalian.', 0, '2026-12-24 02:42:14'),
(12, 'admin', NULL, NULL, NULL, 'Pengajuan Pengembalian Baru', 'mahasiswa2 mengajukan pengembalian MICROFON WIRELESS.', 0, '2026-12-24 02:42:36'),
(13, 'mahasiswa', 3, NULL, NULL, 'Pengembalian Ditolak', 'Pengajuan pengembalian kamu ditolak oleh admin.\n\nCatatan Admin: gambar tidak sesuai dengan barang', 0, '2026-12-24 02:43:36'),
(14, 'admin', NULL, NULL, NULL, 'Pengajuan Peminjaman Baru', 'mahasiswa1 mengajukan peminjaman PETA & GLOBE FISIK.', 0, '2026-12-24 02:44:51'),
(15, 'mahasiswa', 1, NULL, NULL, 'Peminjaman Disetujui', 'Pengajuan peminjaman kamu telah disetujui oleh admin.', 0, '2026-12-24 02:44:59'),
(16, 'mahasiswa', 1, 5, 'terlambat_h1', 'Peringatan Keterlambatan Pengembalian', 'Barang pinjamanmu sudah melewati batas pengembalian sejak 04-12-2026. Mohon segera menyelesaikan pengembalian.', 0, '2026-12-24 02:44:59'),
(17, 'admin', NULL, NULL, NULL, 'Pengajuan Pengembalian Baru', 'mahasiswa1 mengajukan pengembalian PETA & GLOBE FISIK.', 0, '2026-12-24 02:45:28'),
(18, 'mahasiswa', 1, NULL, NULL, 'Pengembalian Ditolak', 'Pengajuan pengembalian kamu ditolak oleh admin.\n\nCatatan Admin: barang yg akan dikembalikan tidak sesuai dengan gambar', 0, '2026-12-24 02:46:03');

-- --------------------------------------------------------

--
-- Table structure for table `peminjam`
--

CREATE TABLE `peminjam` (
  `id_peminjam` int NOT NULL,
  `nama` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `nim` varchar(20) NOT NULL,
  `email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `jurusan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `peminjam`
--

INSERT INTO `peminjam` (`id_peminjam`, `nama`, `nim`, `email`, `jurusan`) VALUES
(1, 'mahasiswa1', '23108090', 'mahasiswa@gmail.com', 'Informatika'),
(3, 'mahasiswa2', '1234567', 'mahasiswa2@gmail.com', 'Geomatika');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int NOT NULL,
  `id_peminjam` int NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date NOT NULL,
  `alasan` text NOT NULL,
  `status` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_peminjam`, `tanggal_pinjam`, `tanggal_kembali`, `alasan`, `status`) VALUES
(1, 1, '2026-12-01', '2026-12-04', 'Praktikum', 'Disetujui'),
(2, 1, '2026-12-03', '2026-12-06', 'tes a', 'Menunggu'),
(3, 1, '2026-12-09', '2026-12-12', 'tes b', 'Ditolak'),
(4, 3, '2026-12-16', '2026-12-19', 'tes c', 'Disetujui'),
(5, 1, '2026-12-01', '2026-12-04', 'tes d', 'Disetujui');

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int NOT NULL,
  `id_detail` int NOT NULL,
  `tanggal_pengembalian` date NOT NULL,
  `kondisi_barang` varchar(30) NOT NULL,
  `status` varchar(30) NOT NULL,
  `foto_pengembalian` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_detail`, `tanggal_pengembalian`, `kondisi_barang`, `status`, `foto_pengembalian`) VALUES
(1, 1, '2026-12-24', 'Baik', 'Diterima', 'uploads/pengembalian/af95756a0b9d8091d9636c4ddfdb75ca.png'),
(2, 4, '2026-12-24', 'Belum Diperiksa', 'Ditolak', 'uploads/pengembalian/5a093ec823a714f7f706f6619188d4ee.jpg'),
(3, 5, '2026-12-24', 'Belum Diperiksa', 'Ditolak', 'uploads/pengembalian/b3fd01535e4c4681062a1950869ba1a3.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$QUvzCihj6WRdPfhfFBJXue4sUg/nqthUUjFWzzwkkHi2qYzLFUuaW', 'admin'),
(5, '23108090', '$2y$10$hudVQp7DCXyARUxKmGzhgeVrD5zbq5yR7b/gPnyxIxXAQ6TDAG0si', 'mahasiswa'),
(7, '1234567', '$2y$10$2ck0oIaulSt.35tmNpX10OuT/fmeNhBdvV7hY3VMPTqMgg5ldfCM2', 'mahasiswa');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`);

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `laporan_kerusakan`
--
ALTER TABLE `laporan_kerusakan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD KEY `id_pengembalian` (`id_pengembalian`),
  ADD KEY `idx_id_barang` (`id_barang`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `id_peminjam` (`id_peminjam`),
  ADD KEY `id_peminjaman` (`id_peminjaman`);

--
-- Indexes for table `peminjam`
--
ALTER TABLE `peminjam`
  ADD PRIMARY KEY (`id_peminjam`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `id_peminjam` (`id_peminjam`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD KEY `id_detail` (`id_detail`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `laporan_kerusakan`
--
ALTER TABLE `laporan_kerusakan`
  MODIFY `id_laporan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `peminjam`
--
ALTER TABLE `peminjam`
  MODIFY `id_peminjam` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
