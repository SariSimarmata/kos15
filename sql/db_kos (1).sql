-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 10:08 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_kos`
--

-- --------------------------------------------------------

--
-- Table structure for table `aduan`
--

CREATE TABLE `aduan` (
  `id_aduan` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL COMMENT 'Penghuni pelapor',
  `id_kamar` int(11) DEFAULT NULL COMMENT 'Boleh kosong untuk kerusakan di fasilitas umum',
  `jenis_aduan` enum('kerusakan','kebisingan','ketidaknyamanan') NOT NULL DEFAULT 'kerusakan',
  `kategori` varchar(50) DEFAULT NULL COMMENT 'Sub-kategori kerusakan: listrik, air, bangunan, furnitur, fasilitas umum, lainnya. Kosong untuk kebisingan dan ketidaknyamanan',
  `deskripsi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL COMMENT 'Foto dari penghuni. Wajib di aplikasi untuk kerusakan, opsional untuk jenis lain',
  `tanggal_aduan` datetime NOT NULL DEFAULT current_timestamp(),
  `status_aduan` enum('dilaporkan','diproses','selesai') NOT NULL DEFAULT 'dilaporkan',
  `tanggapan` text DEFAULT NULL,
  `foto_tanggapan` varchar(255) DEFAULT NULL,
  `tanggal_selesai` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `aduan`
--

INSERT INTO `aduan` (`id_aduan`, `id_pengguna`, `id_kamar`, `jenis_aduan`, `kategori`, `deskripsi`, `foto`, `tanggal_aduan`, `status_aduan`, `tanggapan`, `foto_tanggapan`, `tanggal_selesai`) VALUES
(1, 3, 1, 'kerusakan', 'air', 'Keran kamar mandi bocor terus.', 'aduan/adu_001.jpg', '2026-10-05 07:45:00', 'selesai', 'Keran sudah diganti baru.', 'aduan/tanggapan_001.jpg', '2026-10-06 15:00:00'),
(2, 4, 2, 'kerusakan', 'listrik', 'Lampu kamar mati.', 'aduan/adu_002.jpg', '2026-11-18 21:10:00', 'dilaporkan', NULL, NULL, NULL),
(3, 3, 3, 'kebisingan', NULL, 'Kamar sebelah berisik sampai larut malam.', NULL, '2026-11-25 23:30:00', 'dilaporkan', NULL, NULL, NULL),
(4, 4, NULL, 'ketidaknyamanan', NULL, 'Dapur bersama sering kotor dan berbau.', NULL, '2026-11-26 08:15:00', 'dilaporkan', NULL, NULL, NULL),
(5, 9, NULL, 'ketidaknyamanan', NULL, 'sampah menimbulkan bau yang tidak sedap', NULL, '2026-12-07 02:28:50', 'selesai', 'sudah diangkut petugas sampah ya..', NULL, '2026-12-07 02:31:05');

-- --------------------------------------------------------

--
-- Table structure for table `biaya_bersama`
--

CREATE TABLE `biaya_bersama` (
  `id_biaya` int(11) NOT NULL,
  `periode` date NOT NULL COMMENT 'Selalu tanggal 1 pada bulan tersebut',
  `jenis` enum('listrik','air','sampah') NOT NULL,
  `cakupan` enum('lantai_1','lantai_2','semua') NOT NULL COMMENT 'Listrik: lantai_1/lantai_2. Air dan sampah: semua',
  `meteran_awal` decimal(12,2) DEFAULT NULL COMMENT 'NULL untuk sampah',
  `meteran_akhir` decimal(12,2) DEFAULT NULL COMMENT 'NULL untuk sampah',
  `total_biaya` decimal(12,2) NOT NULL COMMENT 'Listrik/air: selisih meteran x tarif. Disimpan agar tagihan lama tidak berubah bila tarif berubah',
  `jumlah_penanggung` int(11) NOT NULL,
  `tanggal_catat` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `biaya_bersama`
--

INSERT INTO `biaya_bersama` (`id_biaya`, `periode`, `jenis`, `cakupan`, `meteran_awal`, `meteran_akhir`, `total_biaya`, `jumlah_penanggung`, `tanggal_catat`) VALUES
(1, '2026-10-01', 'listrik', 'lantai_1', 2000.00, 2120.00, 180000.00, 2, '2026-11-01 09:00:00'),
(2, '2026-10-01', 'air', 'semua', 300.00, 310.00, 50000.00, 2, '2026-11-01 09:00:00'),
(3, '2026-10-01', 'sampah', 'semua', NULL, NULL, 10000.00, 2, '2026-11-01 09:00:00'),
(4, '2026-11-01', 'listrik', 'lantai_1', 1300.00, 1410.00, 165000.00, 2, '2026-12-07 02:38:30'),
(5, '2026-11-01', 'air', 'semua', 208.00, 220.00, 60000.00, 2, '2026-12-07 02:38:30'),
(6, '2026-11-01', 'sampah', 'semua', NULL, NULL, 10000.00, 2, '2026-12-07 02:38:30');

-- --------------------------------------------------------

--
-- Table structure for table `info_kos`
--

CREATE TABLE `info_kos` (
  `id_info` int(11) NOT NULL DEFAULT 1,
  `lokasi` varchar(255) NOT NULL,
  `jadwal_pengingat` varchar(50) NOT NULL COMMENT 'Hari sebelum jatuh tempo, misal 7,3,1 (H-7, H-3, H-1)',
  `jadwal_terlambat` varchar(50) NOT NULL COMMENT 'Hari setelah jatuh tempo, misal 1,3,7',
  `no_whatsapp` varchar(15) NOT NULL COMMENT 'WhatsApp pemilik untuk tombol survei',
  `tarif_listrik_per_kwh` decimal(12,2) NOT NULL,
  `tarif_air_per_m3` decimal(12,2) NOT NULL,
  `denda_piket_per_hari` decimal(12,2) NOT NULL,
  `tarif_menginap_per_hari` decimal(12,2) NOT NULL COMMENT 'Tarif tamu menginap per malam',
  `batas_menginap_per_minggu` int(11) NOT NULL DEFAULT 3 COMMENT 'Batas malam menginap tamu per minggu',
  `jam_pengingat` varchar(5) NOT NULL DEFAULT '08:00',
  `tarif_sampah_per_penghuni` decimal(12,2) NOT NULL DEFAULT 5000.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `info_kos`
--

INSERT INTO `info_kos` (`id_info`, `lokasi`, `jadwal_pengingat`, `jadwal_terlambat`, `no_whatsapp`, `tarif_listrik_per_kwh`, `tarif_air_per_m3`, `denda_piket_per_hari`, `tarif_menginap_per_hari`, `batas_menginap_per_minggu`, `jam_pengingat`, `tarif_sampah_per_penghuni`) VALUES
(1, 'Jl. Almamater No. 10, Padang Bulan, Medan', '7,3,1', '1,3,7', '081200000001', 1500.00, 5000.00, 20000.00, 5000.00, 3, '07:00', 5000.00);

-- --------------------------------------------------------

--
-- Table structure for table `kamar`
--

CREATE TABLE `kamar` (
  `id_kamar` int(11) NOT NULL,
  `nomor_kamar` varchar(10) NOT NULL COMMENT 'Lantai 1: 101-109. Lantai 2: 201-210',
  `lantai` tinyint(4) NOT NULL COMMENT '1 atau 2. Menentukan biaya listrik lantai pada tagihan bulanan',
  `ukuran` varchar(20) NOT NULL COMMENT 'Misal 3 x 4 m',
  `jenis_dinding` varchar(50) NOT NULL,
  `fasilitas` text NOT NULL,
  `harga_sewa_tahunan` decimal(12,2) NOT NULL COMMENT 'Harga sewa per tahun. Listrik, air, sampah ditagih terpisah tiap bulan',
  `status_kamar` enum('terisi','kosong') NOT NULL DEFAULT 'kosong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kamar`
--

INSERT INTO `kamar` (`id_kamar`, `nomor_kamar`, `lantai`, `ukuran`, `jenis_dinding`, `fasilitas`, `harga_sewa_tahunan`, `status_kamar`) VALUES
(1, '101', 1, '3 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, kamar mandi dalam', 7200000.00, 'terisi'),
(2, '102', 1, '3 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, kamar mandi dalam', 7200000.00, 'terisi'),
(3, '103', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(4, '104', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(5, '201', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'terisi'),
(6, '105', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(7, '106', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(8, '107', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(9, '108', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(10, '109', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar', 6000000.00, 'terisi'),
(11, '202', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(12, '203', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(13, '204', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(14, '205', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(15, '206', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(16, '207', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(17, '208', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(18, '209', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong'),
(19, '210', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong');

-- --------------------------------------------------------

--
-- Table structure for table `kunjungan_menginap`
--

CREATE TABLE `kunjungan_menginap` (
  `id_kunjungan` int(11) NOT NULL,
  `id_pengunjung` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `id_tagih_bulanan` int(11) DEFAULT NULL COMMENT 'Rincian bulanan yang memuat kunjungan. NULL sebelum ditagih',
  `tanggal_masuk` date NOT NULL,
  `tanggal_keluar` date NOT NULL COMMENT 'Selisih dengan tanggal_masuk = jumlah malam'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kunjungan_menginap`
--

INSERT INTO `kunjungan_menginap` (`id_kunjungan`, `id_pengunjung`, `id_sewa`, `id_tagih_bulanan`, `tanggal_masuk`, `tanggal_keluar`) VALUES
(1, 1, 2, 1, '2026-10-10', '2026-10-11'),
(2, 2, 4, NULL, '2026-12-10', '2026-12-12'),
(3, 3, 6, NULL, '2026-12-11', '2026-12-13');

-- --------------------------------------------------------

--
-- Table structure for table `media_kamar`
--

CREATE TABLE `media_kamar` (
  `id_media` int(11) NOT NULL,
  `id_kamar` int(11) NOT NULL,
  `jenis` enum('foto','video') NOT NULL,
  `file` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `media_kamar`
--

INSERT INTO `media_kamar` (`id_media`, `id_kamar`, `jenis`, `file`) VALUES
(1, 1, 'foto', 'kamar/k01_1.jpg'),
(2, 1, 'foto', 'kamar/k01_2.jpg'),
(3, 2, 'foto', 'kamar/k02_1.jpg'),
(4, 3, 'foto', 'kamar/k03_1.jpg'),
(5, 3, 'video', 'kamar/k03_tur.mp4'),
(7, 5, 'foto', 'kamar/k05_1.jpg'),
(8, 5, 'video', 'kamar/k05_tur.mp4');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL COMMENT 'Penerima',
  `id_tagihan` int(11) DEFAULT NULL COMMENT 'Kosong jika bukan notifikasi tagihan',
  `id_aduan` int(11) DEFAULT NULL COMMENT 'Kosong jika bukan notifikasi aduan',
  `jenis_notifikasi` varchar(50) NOT NULL COMMENT 'Misal pengingat_jatuh_tempo, tagihan_terlambat, status_pengajuan, pembayaran, aduan',
  `pesan` text NOT NULL,
  `waktu_kirim` datetime NOT NULL DEFAULT current_timestamp(),
  `status_baca` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 = belum dibaca, 1 = sudah',
  `status_wa` enum('menunggu','terkirim','gagal') DEFAULT NULL COMMENT 'NULL jika tidak dikirim lewat WhatsApp',
  `waktu_kirim_wa` datetime DEFAULT NULL,
  `keterangan_wa` text DEFAULT NULL COMMENT 'Hasil kirim WhatsApp, misal alasan gagal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_pengguna`, `id_tagihan`, `id_aduan`, `jenis_notifikasi`, `pesan`, `waktu_kirim`, `status_baca`, `status_wa`, `waktu_kirim_wa`, `keterangan_wa`) VALUES
(1, 4, 5, NULL, 'pengingat_jatuh_tempo', 'Tagihan listrik & air Oktober 2026 Rp125.000 jatuh tempo 25 Nov 2026 (H-7).', '2026-11-18 08:00:00', 1, 'terkirim', '2026-11-18 08:00:05', NULL),
(2, 3, 6, NULL, 'denda', 'Kamu dikenai denda piket Rp20.000 untuk jadwal 14 Nov 2026.', '2026-11-15 08:00:00', 1, NULL, NULL, NULL),
(3, 3, NULL, 1, 'aduan', 'Aduan \"Keran kamar mandi bocor\" sudah selesai diperbaiki.', '2026-10-06 15:05:00', 1, NULL, NULL, NULL),
(4, 1, NULL, 2, 'aduan', 'Aduan kerusakan baru dari Sari Lestari: lampu kamar mati.', '2026-11-18 21:10:30', 0, NULL, NULL, NULL),
(5, 1, NULL, NULL, 'pemesanan_baru', 'Pemesanan baru PSN-00003 dari Rina Wulandari untuk kamar 201.', '2026-11-17 20:05:30', 0, NULL, NULL, NULL),
(6, 5, NULL, NULL, 'status_pengajuan', 'Pemesanan PSN-00003 untuk kamar 201 ditolak oleh pemilik. Kamu bisa memesan kamar lain yang masih kosong.', '2026-11-22 14:21:52', 0, NULL, NULL, NULL),
(7, 1, NULL, NULL, 'pemesanan_baru', 'Pemesanan baru PSN-00004 dari Rina Wulandari untuk kamar 103, mulai sewa 9 Des 2026.', '2026-11-22 14:24:27', 0, NULL, NULL, NULL),
(8, 5, 8, NULL, 'status_pengajuan', 'Pemesanan PSN-00004 untuk kamar 103 disetujui. Masa sewa 9 Des 2026 sampai 9 Des 2027. Silakan bayar DP paling lambat 27 Nov 2026 pukul 11.39.', '2026-11-26 11:39:39', 0, NULL, NULL, NULL),
(9, 1, NULL, NULL, 'pemesanan_baru', 'Pemesanan baru PSN-00007 dari nurafiqa untuk kamar 201, mulai sewa 1 Des 2026.', '2026-11-28 16:48:21', 0, NULL, NULL, NULL),
(10, 3, 7, NULL, 'tagihan', 'Tagihan listrik & air Okt 2026 kamar 101 sebesar Rp120.000 jatuh tempo 3 Des 2026.', '2026-11-30 09:22:42', 1, NULL, NULL, NULL),
(11, 5, 9, NULL, 'pengingat_jatuh_tempo', 'Pelunasan sewa kamar 103 Rp3.000.000 jatuh tempo 6 Des 2026 pukul 23.59 (H-3). DP akan hangus jika pelunasan tidak dibayar.', '2026-12-03 08:00:00', 0, 'terkirim', '2026-12-03 08:00:07', NULL),
(12, 4, 5, NULL, 'pembayaran', 'Pembayaran QRIS Rp125.000 untuk tagihan Listrik & air berhasil. Tagihan sudah lunas.', '2026-12-05 21:04:11', 1, 'gagal', '2026-12-05 22:20:59', 'Ditolak Fonnte: request invalid on disconnected device'),
(13, 1, 5, NULL, 'pembayaran', 'Sari Lestari (Kamar 102) membayar tagihan Listrik & air Rp125.000 lewat QRIS.', '2026-12-05 21:04:11', 0, 'gagal', '2026-12-05 22:21:00', 'Ditolak Fonnte: request invalid on disconnected device'),
(18, 3, NULL, NULL, 'tagihan', 'Tes WhatsApp otomatis Kos 15.', '2026-12-05 23:43:35', 0, 'terkirim', '2026-12-05 23:45:54', 'Diterima Fonnte.'),
(19, 3, 7, NULL, 'tagihan', 'Pengingat: tagihan Listrik & air Rp120.000 jatuh tempo 8 Des 2026 (H-3). Bayar lewat QRIS atau tunai ke pemilik.', '2026-12-05 23:48:54', 0, 'terkirim', '2026-12-05 23:48:55', 'Diterima Fonnte.'),
(21, 5, 9, NULL, 'tagihan', 'Pengingat: tagihan Pelunasan sewa Rp3.000.000 jatuh tempo 6 Des 2026 (H-1). Besok terakhir, segera bayar.', '2026-12-05 23:54:57', 0, 'terkirim', '2026-12-05 23:54:59', 'Diterima Fonnte.'),
(22, 1, NULL, NULL, 'pemesanan', 'Pemesanan baru PSN-00008 dari Sari Simarmata untuk kamar 104, mulai sewa 9 Des 2026.', '2026-12-06 18:51:25', 1, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(23, 9, NULL, NULL, 'pemesanan', 'Pemesanan kamar 104 ditolak oleh pemilik. Alasan: survei dlu ya kak, setelah survei baru ajukan pemesanan lagi. Kamu bisa memesan kamar lain yang masih kosong.', '2026-12-06 19:04:21', 1, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(24, 1, NULL, NULL, 'pemesanan', 'Pemesanan baru PSN-00009 dari Sari Simarmata untuk kamar 106, mulai sewa 3 Feb 2027.', '2026-12-06 19:20:46', 0, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(25, 9, NULL, NULL, 'pemesanan', 'Pemesanan PSN-00009 untuk kamar 106 disetujui. Masa sewa 3 Feb 2027 sampai 3 Feb 2028. Silakan buka menu Tagihan untuk memilih skema pembayaran (DP 50% atau Lunas).', '2026-12-07 02:19:34', 1, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(26, 1, 10, NULL, 'pembayaran', 'Sari Simarmata (Kamar 106) melapor pembayaran tunai Rp3.000.000. Mohon konfirmasi pembayaran tunai.', '2026-12-07 02:22:27', 0, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(27, 1, NULL, 5, 'aduan', 'Aduan ketidaknyamanan baru dari Sari Simarmata: sampah menimbulkan bau yang tidak sedap', '2026-12-07 02:28:50', 0, NULL, NULL, NULL),
(28, 9, 10, NULL, 'pembayaran', 'Pembayaran tunai Rp3.000.000 untuk tagihan DP sewa ditolak pemilik. Alasan: wow bs ditolak. Tagihan tetap belum dibayar.', '2026-12-07 02:29:28', 1, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(29, 9, NULL, 5, 'aduan', 'Status aduanmu (\"sampah menimbulkan bau yang tidak sedap\") sekarang diproses.', '2026-12-07 02:30:49', 0, NULL, NULL, NULL),
(30, 9, NULL, 5, 'aduan', 'Status aduanmu (\"sampah menimbulkan bau yang tidak sedap\") sekarang selesai.', '2026-12-07 02:31:05', 0, NULL, NULL, NULL),
(31, 3, 12, NULL, 'tagihan', 'Tagihan listrik, air & sampah Nov 2026 kamar 101 sebesar Rp117.500 jatuh tempo 25 Des 2026.', '2026-12-07 02:38:30', 0, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(32, 4, 13, NULL, 'tagihan', 'Tagihan listrik, air & sampah Nov 2026 kamar 102 sebesar Rp117.500 jatuh tempo 25 Des 2026.', '2026-12-07 02:38:30', 0, 'terkirim', '2026-12-07 02:43:55', 'SIMULASI: pesan tidak benar-benar dikirim.'),
(33, 1, 10, NULL, 'pembayaran', 'Sari Simarmata (Kamar 106) melapor pembayaran tunai Rp3.000.000. Mohon konfirmasi pembayaran tunai.', '2026-12-07 02:44:58', 0, 'menunggu', NULL, NULL),
(34, 9, 10, NULL, 'pembayaran', 'Pembayaran tunai Rp3.000.000 untuk tagihan DP sewa sudah dikonfirmasi pemilik. Tagihan sudah lunas.', '2026-12-07 02:45:20', 0, 'menunggu', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_tagihan` int(11) NOT NULL,
  `id_konfirmator` int(11) DEFAULT NULL COMMENT 'Pemilik yang mengonfirmasi/menolak tunai. NULL untuk QRIS',
  `metode` enum('qris','tunai') NOT NULL,
  `order_id` varchar(50) DEFAULT NULL COMMENT 'Nomor order ke payment gateway. NULL untuk tunai',
  `id_transaksi_gateway` varchar(100) DEFAULT NULL,
  `qris_url` varchar(255) DEFAULT NULL,
  `waktu_kedaluwarsa` datetime DEFAULT NULL COMMENT 'Batas QRIS, tidak melewati jatuh tempo tagihan',
  `tanggal_bayar` datetime DEFAULT NULL COMMENT 'QRIS: waktu berhasil. Tunai: waktu penyerahan dicatat',
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('menunggu','berhasil','gagal') NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_tagihan`, `id_konfirmator`, `metode`, `order_id`, `id_transaksi_gateway`, `qris_url`, `waktu_kedaluwarsa`, `tanggal_bayar`, `jumlah_bayar`, `status_pembayaran`) VALUES
(1, 1, NULL, 'qris', 'KOS-20260721-0001', 'TRX-9A1B2C3D', 'https://gateway.example/qris/KOS-20260721-0001', '2026-07-21 10:15:00', '2026-07-21 10:02:11', 3600000.00, 'berhasil'),
(2, 2, 1, 'tunai', NULL, NULL, NULL, NULL, '2026-07-28 16:00:00', 3600000.00, 'berhasil'),
(3, 3, NULL, 'qris', 'KOS-20260819-0002', 'TRX-4E5F6A7B', 'https://gateway.example/qris/KOS-20260819-0002', '2026-08-19 08:30:00', '2026-08-19 08:21:47', 3600000.00, 'berhasil'),
(4, 4, NULL, 'qris', 'KOS-20260828-0003', 'TRX-8C9D0E1F', 'https://gateway.example/qris/KOS-20260828-0003', '2026-08-28 13:15:00', '2026-08-28 13:04:05', 3600000.00, 'berhasil'),
(5, 8, NULL, 'qris', 'KOS-20261126-0004', 'TRX-2B3C4D5E', 'https://gateway.example/qris/KOS-20261126-0004', '2026-11-26 15:30:00', '2026-11-26 15:12:30', 3000000.00, 'berhasil'),
(6, 5, NULL, 'qris', 'KOSD-20261205-0005-20E03D', 'DS3870726BB0L46SMO3Y1OFQ', 'https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=SP260XAQQS20SFA5EVX', '2026-12-05 21:16:01', '2026-12-05 21:04:11', 125000.00, 'berhasil'),
(7, 10, 1, 'tunai', NULL, NULL, NULL, NULL, '2026-12-07 02:22:27', 3000000.00, 'gagal'),
(8, 10, 1, 'tunai', NULL, NULL, NULL, NULL, '2026-12-07 02:45:20', 3000000.00, 'berhasil');

-- --------------------------------------------------------

--
-- Table structure for table `pemesanan`
--

CREATE TABLE `pemesanan` (
  `id_pemesanan` int(11) NOT NULL COMMENT 'Dipakai sebagai nomor bukti booking',
  `id_pengguna` int(11) NOT NULL,
  `id_kamar` int(11) NOT NULL,
  `tanggal_mulai_sewa` date NOT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `pakai_dp` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = memilih DP 50%. Menjadi 0 jika disetujui pada H-4 atau lebih dekat',
  `status_pengajuan` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `alasan_penolakan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pemesanan`
--

INSERT INTO `pemesanan` (`id_pemesanan`, `id_pengguna`, `id_kamar`, `tanggal_mulai_sewa`, `tanggal_pengajuan`, `pakai_dp`, `status_pengajuan`, `alasan_penolakan`) VALUES
(1, 3, 1, '2026-08-01', '2026-07-20 09:00:00', 1, 'approved', NULL),
(2, 4, 2, '2026-09-01', '2026-08-18 14:30:00', 1, 'approved', NULL),
(3, 5, 5, '2026-12-01', '2026-11-17 20:05:00', 0, 'rejected', 'Kamar 201 sedang dalam perbaikan AC. Silakan pilih kamar lain yang masih kosong.'),
(4, 5, 3, '2026-12-09', '2026-11-22 14:24:27', 1, 'approved', NULL),
(7, 8, 5, '2026-12-01', '2026-11-28 16:48:21', 0, 'pending', NULL),
(8, 9, 4, '2026-12-09', '2026-12-06 11:51:25', 0, 'rejected', 'survei dlu ya kak, setelah survei baru ajukan pemesanan lagi'),
(9, 9, 7, '2027-02-03', '2026-12-06 12:20:46', 1, 'approved', NULL),
(10, 9, 1, '2026-01-01', '2025-12-20 10:00:00', 1, 'approved', NULL),
(11, 10, 2, '2026-02-01', '2026-01-20 10:00:00', 1, 'approved', NULL),
(12, 11, 3, '2026-03-01', '2026-02-20 10:00:00', 1, 'approved', NULL),
(13, 12, 4, '2026-04-01', '2026-03-20 10:00:00', 1, 'approved', NULL),
(14, 13, 6, '2026-05-01', '2026-04-20 10:00:00', 1, 'approved', NULL),
(15, 14, 7, '2026-06-01', '2026-05-20 10:00:00', 1, 'approved', NULL),
(16, 15, 8, '2026-07-01', '2026-06-20 10:00:00', 1, 'approved', NULL),
(17, 16, 9, '2026-08-01', '2026-07-20 10:00:00', 1, 'approved', NULL),
(18, 17, 10, '2026-09-01', '2026-08-20 10:00:00', 1, 'approved', NULL),
(19, 18, 5, '2026-10-01', '2026-09-20 10:00:00', 1, 'approved', NULL),
(20, 5, 11, '2026-12-15', '2026-12-01 10:00:00', 1, 'approved', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_perpanjangan`
--

CREATE TABLE `pengajuan_perpanjangan` (
  `id_perpanjangan` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `tanggal_perpanjangan` date NOT NULL COMMENT 'Tanggal mulai sewa baru. H dihitung dari tanggal ini',
  `pakai_dp` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `alasan_penolakan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengajuan_perpanjangan`
--

INSERT INTO `pengajuan_perpanjangan` (`id_perpanjangan`, `id_sewa`, `tanggal_perpanjangan`, `pakai_dp`, `status`, `alasan_penolakan`) VALUES
(1, 5, '2026-12-21', 1, 'pending', NULL),
(2, 6, '2026-12-16', 0, 'pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL COMMENT 'Nama lengkap',
  `username` varchar(50) NOT NULL COMMENT 'Untuk login',
  `password` varchar(255) NOT NULL COMMENT 'Hash bcrypt (password_hash)',
  `no_hp` varchar(15) NOT NULL,
  `role` enum('pemilik','penghuni','calon_penghuni') NOT NULL DEFAULT 'calon_penghuni'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `username`, `password`, `no_hp`, `role`) VALUES
(1, 'Pak Hasan', 'pemilik', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '081200000001', 'pemilik'),
(3, 'Budi Santoso', 'budi', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '089612518144', 'penghuni'),
(4, 'Sari Lestari', 'sari', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '081200000004', 'penghuni'),
(5, 'Rina Wulandari', 'rina', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '082274579228', 'calon_penghuni'),
(8, 'nurafiqa', 'Fiqa', '$2y$10$P4USZ6Zz77/IB4WEf8n7SeTSOxuzFxjICkIm6TgpY.vhD.IjzTu.2', '0830193127', 'calon_penghuni'),
(9, 'Sari Simarmata', 'Sari1', '$2y$10$PrXbz/fFpWjLlUD6wWDUouHZam1ZAsTfk1FCZ/K56mINDiuOjHcXG', '083155338426', 'penghuni'),
(10, 'Nurhabibah Syafitri', 'nurhabibah', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0822222222', 'penghuni'),
(11, 'Henri Santoso', 'henri', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0833333333', 'penghuni'),
(12, 'Nur Afiqah', 'nur_afiqah', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0844444444', 'penghuni'),
(13, 'Novita Tri Aulia', 'novita', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0855555555', 'penghuni'),
(14, 'Enjelina Sitanggang', 'enjelina', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0866666666', 'penghuni'),
(15, 'Budi Santoso 2', 'budi2', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0877777777', 'penghuni'),
(16, 'Ani Lestari', 'ani', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0888888888', 'penghuni'),
(17, 'Dodi Pratama', 'dodi', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0899999999', 'penghuni'),
(18, 'Citra Dewi', 'citra', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '0810000000', 'penghuni');

-- --------------------------------------------------------

--
-- Table structure for table `pengumuman`
--

CREATE TABLE `pengumuman` (
  `id_pengumuman` int(11) NOT NULL,
  `jenis` enum('pengumuman','peraturan') NOT NULL,
  `isi` text NOT NULL,
  `tanggal_terbit` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengumuman`
--

INSERT INTO `pengumuman` (`id_pengumuman`, `jenis`, `isi`, `tanggal_terbit`) VALUES
(1, 'peraturan', 'Tamu menginap maksimal 3 malam per minggu (Senin-Minggu) dan wajib didaftarkan ke pengelola.', '2026-08-01 08:00:00'),
(2, 'peraturan', 'Piket kebersihan sesuai jadwal. Tidak piket tanpa bukti foto dikenai denda sesuai tarif.', '2026-08-01 08:05:00'),
(3, 'pengumuman', 'Perbaikan pompa air hari Sabtu, 28 November 2026, pukul 09.00-12.00. Air mati sementara.', '2026-11-18 17:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `pengunjung`
--

CREATE TABLE `pengunjung` (
  `id_pengunjung` int(11) NOT NULL,
  `nama_pengunjung` varchar(100) NOT NULL,
  `no_identitas` varchar(30) NOT NULL,
  `no_hp` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengunjung`
--

INSERT INTO `pengunjung` (`id_pengunjung`, `nama_pengunjung`, `no_identitas`, `no_hp`) VALUES
(1, 'Lestari Ayu', '1271000000000001', '081400000001'),
(2, 'Tamu Sari', '1271000000000002', '081400000002'),
(3, 'Tamu Nurhabibah', '1271000000000003', '081400000003');

-- --------------------------------------------------------

--
-- Table structure for table `piket`
--

CREATE TABLE `piket` (
  `id_piket` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `id_tagihan` int(11) DEFAULT NULL COMMENT 'Tagihan denda_piket. NULL jika tidak didenda',
  `area` varchar(50) NOT NULL COMMENT 'Area yang dibersihkan',
  `tanggal_piket` date NOT NULL,
  `foto_piket` varchar(255) DEFAULT NULL,
  `waktu_piket` datetime DEFAULT NULL COMMENT 'Waktu penghuni mengunggah bukti',
  `status_piket` enum('terjadwal','selesai','terlambat') NOT NULL DEFAULT 'terjadwal',
  `catatan_admin` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `piket`
--

INSERT INTO `piket` (`id_piket`, `id_sewa`, `id_tagihan`, `area`, `tanggal_piket`, `foto_piket`, `waktu_piket`, `status_piket`, `catatan_admin`) VALUES
(1, 1, NULL, 'Dapur bersama', '2026-11-07', 'piket/piket_001.jpg', '2026-11-07 18:20:00', 'selesai', NULL),
(2, 1, 6, 'Lorong lantai 1', '2026-11-14', NULL, NULL, 'terlambat', 'Tidak ada bukti piket sampai akhir hari.'),
(3, 2, NULL, 'Dapur bersama', '2026-12-12', NULL, NULL, 'terjadwal', NULL),
(4, 4, NULL, 'Dapur Bersama', '2026-12-07', NULL, NULL, 'terjadwal', NULL),
(5, 6, NULL, 'Lorong Lantai 1', '2026-12-07', NULL, NULL, 'terjadwal', NULL),
(6, 7, NULL, 'Kamar Mandi Lantai 1', '2026-12-07', NULL, NULL, 'terjadwal', NULL),
(7, 8, NULL, 'Dapur Bersama', '2026-12-08', NULL, NULL, 'terjadwal', NULL),
(8, 9, NULL, 'Lorong Lantai 2', '2026-12-08', NULL, NULL, 'terjadwal', NULL),
(9, 10, NULL, 'Kamar Mandi Lantai 2', '2026-12-08', NULL, NULL, 'terjadwal', NULL),
(10, 11, NULL, 'Area Parkir', '2026-12-08', NULL, NULL, 'terjadwal', NULL),
(11, 12, NULL, 'Dapur Bersama', '2026-12-09', NULL, NULL, 'terjadwal', NULL),
(12, 13, NULL, 'Lorong Lantai 1', '2026-12-09', NULL, NULL, 'terjadwal', NULL),
(13, 14, NULL, 'Taman Depan', '2026-12-09', NULL, NULL, 'terjadwal', NULL),
(14, 4, NULL, 'Dapur Bersama', '2026-12-10', NULL, NULL, 'terjadwal', NULL),
(15, 6, NULL, 'Lorong Lantai 1', '2026-12-10', NULL, NULL, 'terjadwal', NULL),
(16, 7, NULL, 'Kamar Mandi Lantai 1', '2026-12-10', NULL, NULL, 'terjadwal', NULL),
(17, 8, NULL, 'Lorong Lantai 2', '2026-12-10', NULL, NULL, 'terjadwal', NULL),
(18, 9, NULL, 'Kamar Mandi Lantai 2', '2026-12-10', NULL, NULL, 'terjadwal', NULL),
(19, 10, NULL, 'Dapur Bersama', '2026-12-11', NULL, NULL, 'terjadwal', NULL),
(20, 11, NULL, 'Area Parkir', '2026-12-11', NULL, NULL, 'terjadwal', NULL),
(21, 12, NULL, 'Taman Depan', '2026-12-11', NULL, NULL, 'terjadwal', NULL),
(22, 13, NULL, 'Dapur Bersama', '2026-12-12', NULL, NULL, 'terjadwal', NULL),
(23, 14, NULL, 'Lorong Lantai 1', '2026-12-12', NULL, NULL, 'terjadwal', NULL),
(24, 4, NULL, 'Kamar Mandi Lantai 1', '2026-12-12', NULL, NULL, 'terjadwal', NULL),
(25, 6, NULL, 'Lorong Lantai 2', '2026-12-12', NULL, NULL, 'terjadwal', NULL),
(26, 7, NULL, 'Dapur Bersama', '2026-12-13', NULL, NULL, 'terjadwal', NULL),
(27, 8, NULL, 'Area Parkir', '2026-12-13', NULL, NULL, 'terjadwal', NULL),
(28, 9, NULL, 'Taman Depan', '2026-12-13', NULL, NULL, 'terjadwal', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rincian_biaya`
--

CREATE TABLE `rincian_biaya` (
  `id_rincian` int(11) NOT NULL,
  `id_tagih_bulanan` int(11) NOT NULL,
  `id_biaya` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rincian_biaya`
--

INSERT INTO `rincian_biaya` (`id_rincian`, `id_tagih_bulanan`, `id_biaya`) VALUES
(1, 1, 1),
(2, 1, 2),
(3, 1, 3),
(4, 2, 1),
(5, 2, 2),
(6, 2, 3),
(7, 3, 4),
(8, 3, 5),
(9, 3, 6),
(10, 4, 4),
(11, 4, 5),
(12, 4, 6);

-- --------------------------------------------------------

--
-- Table structure for table `sewa`
--

CREATE TABLE `sewa` (
  `id_sewa` int(11) NOT NULL,
  `id_pemesanan` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_berakhir` date NOT NULL COMMENT 'Satu tahun setelah tanggal_mulai',
  `status_sewa` enum('menunggu_pembayaran','aktif','selesai','batal') NOT NULL DEFAULT 'menunggu_pembayaran'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sewa`
--

INSERT INTO `sewa` (`id_sewa`, `id_pemesanan`, `tanggal_mulai`, `tanggal_berakhir`, `status_sewa`) VALUES
(1, 1, '2026-08-01', '2027-08-01', 'aktif'),
(2, 2, '2026-09-01', '2027-09-01', 'aktif'),
(3, 4, '2026-12-09', '2027-12-09', 'menunggu_pembayaran'),
(4, 9, '2027-02-03', '2028-02-03', 'menunggu_pembayaran'),
(5, 10, '2026-01-01', '2026-12-20', 'aktif'),
(6, 11, '2026-02-01', '2026-12-15', 'aktif'),
(7, 12, '2026-03-01', '2027-02-28', 'aktif'),
(8, 13, '2026-04-01', '2027-03-31', 'aktif'),
(9, 14, '2026-05-01', '2027-04-30', 'aktif'),
(10, 15, '2026-06-01', '2027-05-31', 'aktif'),
(11, 16, '2026-07-01', '2027-06-30', 'aktif'),
(12, 17, '2026-08-01', '2027-07-31', 'aktif'),
(13, 18, '2026-09-01', '2027-08-31', 'aktif'),
(14, 19, '2026-10-01', '2027-09-30', 'aktif'),
(15, 20, '2026-12-15', '2027-12-15', 'menunggu_pembayaran');

-- --------------------------------------------------------

--
-- Table structure for table `survei_kamar`
--

CREATE TABLE `survei_kamar` (
  `id_survei` int(11) NOT NULL,
  `id_kamar` int(11) NOT NULL,
  `nama_calon` varchar(100) NOT NULL COMMENT 'Calon penghuni tanpa akun',
  `no_hp` varchar(15) NOT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_survei` date NOT NULL COMMENT 'Tanggal yang diinginkan',
  `waktu_survei` time NOT NULL COMMENT 'Jam yang diinginkan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `survei_kamar`
--

INSERT INTO `survei_kamar` (`id_survei`, `id_kamar`, `nama_calon`, `no_hp`, `tanggal_pengajuan`, `tanggal_survei`, `waktu_survei`) VALUES
(1, 3, 'Dimas Pratama', '081300000001', '2026-11-15 10:12:00', '2026-11-22', '10:00:00'),
(2, 5, 'Rina Wulandari', '081200000005', '2026-11-16 19:40:00', '2026-11-23', '15:30:00'),
(3, 3, 'Rina Rinani', '0813901231', '2026-11-22 21:08:39', '2026-11-24', '07:00:00'),
(4, 3, 'Rina Rinani', '0813901231', '2026-11-26 18:38:05', '2026-11-27', '13:30:00'),
(5, 5, 'fiqa', '0812523612512', '2026-11-28 16:49:59', '2026-11-29', '10:23:00'),
(6, 5, 'fiqa', '081231323123', '2026-11-28 16:56:31', '2026-11-29', '13:00:00'),
(7, 4, 'Sari Simarmata', '083155338426', '2026-12-06 18:44:19', '2026-12-07', '13:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `tagihan`
--

CREATE TABLE `tagihan` (
  `id_tagihan` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `jenis_tagihan` enum('dp','pelunasan','listrik_air','denda_piket') NOT NULL COMMENT 'pelunasan juga dipakai untuk bayar penuh (100%)',
  `jumlah_tagihan` decimal(12,2) NOT NULL,
  `tanggal_jatuh_tempo` datetime NOT NULL COMMENT 'Batas bayar beserta jam (WIB)',
  `status_tagihan` enum('belum_bayar','lunas','batal') NOT NULL DEFAULT 'belum_bayar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tagihan`
--

INSERT INTO `tagihan` (`id_tagihan`, `id_sewa`, `jenis_tagihan`, `jumlah_tagihan`, `tanggal_jatuh_tempo`, `status_tagihan`) VALUES
(1, 1, 'dp', 3600000.00, '2026-07-21 10:15:00', 'lunas'),
(2, 1, 'pelunasan', 3600000.00, '2026-07-29 23:59:00', 'lunas'),
(3, 2, 'dp', 3600000.00, '2026-08-19 15:00:00', 'lunas'),
(4, 2, 'pelunasan', 3600000.00, '2026-08-29 23:59:00', 'lunas'),
(5, 2, 'listrik_air', 125000.00, '2026-11-25 23:59:00', 'lunas'),
(6, 1, 'denda_piket', 20000.00, '2026-11-21 23:59:00', 'belum_bayar'),
(7, 1, 'listrik_air', 120000.00, '2026-12-08 23:59:00', 'belum_bayar'),
(8, 3, 'dp', 3000000.00, '2026-11-27 11:39:39', 'lunas'),
(9, 3, 'pelunasan', 3000000.00, '2026-12-06 23:59:00', 'belum_bayar'),
(10, 4, 'dp', 3000000.00, '2026-12-08 02:21:57', 'lunas'),
(11, 4, 'pelunasan', 3000000.00, '2027-01-31 23:59:59', 'belum_bayar'),
(12, 1, 'listrik_air', 117500.00, '2026-12-25 00:00:00', 'belum_bayar'),
(13, 2, 'listrik_air', 117500.00, '2026-12-25 00:00:00', 'belum_bayar'),
(14, 15, 'dp', 4800000.00, '2026-12-06 23:59:00', 'belum_bayar');

-- --------------------------------------------------------

--
-- Table structure for table `tagihan_bulanan`
--

CREATE TABLE `tagihan_bulanan` (
  `id_tagih_bulanan` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `id_tagihan` int(11) DEFAULT NULL COMMENT 'Tagihan jenis listrik_air. NULL sebelum tagihan dibuat',
  `periode` date NOT NULL COMMENT 'Selalu tanggal 1 pada bulan tersebut',
  `tagihan_listrik` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tagihan_air` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tagihan_sampah` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tagihan_pengunjung` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Total malam kunjungan x tarif menginap'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tagihan_bulanan`
--

INSERT INTO `tagihan_bulanan` (`id_tagih_bulanan`, `id_sewa`, `id_tagihan`, `periode`, `tagihan_listrik`, `tagihan_air`, `tagihan_sampah`, `tagihan_pengunjung`) VALUES
(1, 2, 5, '2026-10-01', 90000.00, 25000.00, 5000.00, 5000.00),
(2, 1, 7, '2026-10-01', 90000.00, 25000.00, 5000.00, 0.00),
(3, 1, 12, '2026-11-01', 82500.00, 30000.00, 5000.00, 0.00),
(4, 2, 13, '2026-11-01', 82500.00, 30000.00, 5000.00, 0.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `aduan`
--
ALTER TABLE `aduan`
  ADD PRIMARY KEY (`id_aduan`),
  ADD KEY `idx_aduan_pengguna` (`id_pengguna`),
  ADD KEY `idx_aduan_kamar` (`id_kamar`),
  ADD KEY `idx_aduan_status` (`status_aduan`),
  ADD KEY `idx_aduan_jenis` (`jenis_aduan`);

--
-- Indexes for table `biaya_bersama`
--
ALTER TABLE `biaya_bersama`
  ADD PRIMARY KEY (`id_biaya`),
  ADD UNIQUE KEY `uq_biaya_periode_jenis_cakupan` (`periode`,`jenis`,`cakupan`);

--
-- Indexes for table `info_kos`
--
ALTER TABLE `info_kos`
  ADD PRIMARY KEY (`id_info`);

--
-- Indexes for table `kamar`
--
ALTER TABLE `kamar`
  ADD PRIMARY KEY (`id_kamar`),
  ADD UNIQUE KEY `uq_kamar_nomor` (`nomor_kamar`);

--
-- Indexes for table `kunjungan_menginap`
--
ALTER TABLE `kunjungan_menginap`
  ADD PRIMARY KEY (`id_kunjungan`),
  ADD KEY `idx_kunjungan_pengunjung` (`id_pengunjung`),
  ADD KEY `idx_kunjungan_sewa` (`id_sewa`),
  ADD KEY `idx_kunjungan_tagih_bulanan` (`id_tagih_bulanan`,`id_sewa`);

--
-- Indexes for table `media_kamar`
--
ALTER TABLE `media_kamar`
  ADD PRIMARY KEY (`id_media`),
  ADD KEY `idx_media_kamar` (`id_kamar`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_pengguna` (`id_pengguna`,`status_baca`),
  ADD KEY `idx_notifikasi_tagihan` (`id_tagihan`),
  ADD KEY `idx_notifikasi_aduan` (`id_aduan`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `uq_pembayaran_order` (`order_id`),
  ADD KEY `idx_pembayaran_tagihan` (`id_tagihan`),
  ADD KEY `idx_pembayaran_konfirmator` (`id_konfirmator`),
  ADD KEY `idx_pembayaran_status` (`status_pembayaran`,`waktu_kedaluwarsa`);

--
-- Indexes for table `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD PRIMARY KEY (`id_pemesanan`),
  ADD KEY `idx_pemesanan_pengguna` (`id_pengguna`),
  ADD KEY `idx_pemesanan_kamar` (`id_kamar`);

--
-- Indexes for table `pengajuan_perpanjangan`
--
ALTER TABLE `pengajuan_perpanjangan`
  ADD PRIMARY KEY (`id_perpanjangan`),
  ADD KEY `idx_perpanjangan_sewa` (`id_sewa`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_pengguna_username` (`username`);

--
-- Indexes for table `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id_pengumuman`);

--
-- Indexes for table `pengunjung`
--
ALTER TABLE `pengunjung`
  ADD PRIMARY KEY (`id_pengunjung`);

--
-- Indexes for table `piket`
--
ALTER TABLE `piket`
  ADD PRIMARY KEY (`id_piket`),
  ADD UNIQUE KEY `uq_piket_tagihan` (`id_tagihan`),
  ADD KEY `idx_piket_sewa` (`id_sewa`),
  ADD KEY `idx_piket_tanggal` (`tanggal_piket`,`status_piket`);

--
-- Indexes for table `rincian_biaya`
--
ALTER TABLE `rincian_biaya`
  ADD PRIMARY KEY (`id_rincian`),
  ADD UNIQUE KEY `uq_rincian_tagih_biaya` (`id_tagih_bulanan`,`id_biaya`),
  ADD KEY `idx_rincian_biaya` (`id_biaya`);

--
-- Indexes for table `sewa`
--
ALTER TABLE `sewa`
  ADD PRIMARY KEY (`id_sewa`),
  ADD KEY `idx_sewa_pemesanan` (`id_pemesanan`),
  ADD KEY `idx_sewa_status_berakhir` (`status_sewa`,`tanggal_berakhir`);

--
-- Indexes for table `survei_kamar`
--
ALTER TABLE `survei_kamar`
  ADD PRIMARY KEY (`id_survei`),
  ADD KEY `idx_survei_kamar` (`id_kamar`);

--
-- Indexes for table `tagihan`
--
ALTER TABLE `tagihan`
  ADD PRIMARY KEY (`id_tagihan`),
  ADD KEY `idx_tagihan_sewa` (`id_sewa`),
  ADD KEY `idx_tagihan_jatuh_tempo` (`tanggal_jatuh_tempo`,`status_tagihan`);

--
-- Indexes for table `tagihan_bulanan`
--
ALTER TABLE `tagihan_bulanan`
  ADD PRIMARY KEY (`id_tagih_bulanan`),
  ADD UNIQUE KEY `uq_tagih_bulanan_sewa_periode` (`id_sewa`,`periode`),
  ADD UNIQUE KEY `uq_tagih_bulanan_id_sewa` (`id_tagih_bulanan`,`id_sewa`),
  ADD UNIQUE KEY `uq_tagih_bulanan_tagihan` (`id_tagihan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `aduan`
--
ALTER TABLE `aduan`
  MODIFY `id_aduan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `biaya_bersama`
--
ALTER TABLE `biaya_bersama`
  MODIFY `id_biaya` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kamar`
--
ALTER TABLE `kamar`
  MODIFY `id_kamar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `kunjungan_menginap`
--
ALTER TABLE `kunjungan_menginap`
  MODIFY `id_kunjungan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `media_kamar`
--
ALTER TABLE `media_kamar`
  MODIFY `id_media` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `pemesanan`
--
ALTER TABLE `pemesanan`
  MODIFY `id_pemesanan` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Dipakai sebagai nomor bukti booking', AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `pengajuan_perpanjangan`
--
ALTER TABLE `pengajuan_perpanjangan`
  MODIFY `id_perpanjangan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `pengumuman`
--
ALTER TABLE `pengumuman`
  MODIFY `id_pengumuman` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pengunjung`
--
ALTER TABLE `pengunjung`
  MODIFY `id_pengunjung` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `piket`
--
ALTER TABLE `piket`
  MODIFY `id_piket` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `rincian_biaya`
--
ALTER TABLE `rincian_biaya`
  MODIFY `id_rincian` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `sewa`
--
ALTER TABLE `sewa`
  MODIFY `id_sewa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `survei_kamar`
--
ALTER TABLE `survei_kamar`
  MODIFY `id_survei` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tagihan`
--
ALTER TABLE `tagihan`
  MODIFY `id_tagihan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tagihan_bulanan`
--
ALTER TABLE `tagihan_bulanan`
  MODIFY `id_tagih_bulanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `aduan`
--
ALTER TABLE `aduan`
  ADD CONSTRAINT `fk_aduan_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_aduan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `kunjungan_menginap`
--
ALTER TABLE `kunjungan_menginap`
  ADD CONSTRAINT `fk_kunjungan_pengunjung` FOREIGN KEY (`id_pengunjung`) REFERENCES `pengunjung` (`id_pengunjung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kunjungan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kunjungan_tagih_bulanan` FOREIGN KEY (`id_tagih_bulanan`,`id_sewa`) REFERENCES `tagihan_bulanan` (`id_tagih_bulanan`, `id_sewa`) ON UPDATE CASCADE;

--
-- Constraints for table `media_kamar`
--
ALTER TABLE `media_kamar`
  ADD CONSTRAINT `fk_media_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_aduan` FOREIGN KEY (`id_aduan`) REFERENCES `aduan` (`id_aduan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifikasi_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifikasi_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_konfirmator` FOREIGN KEY (`id_konfirmator`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON UPDATE CASCADE;

--
-- Constraints for table `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD CONSTRAINT `fk_pemesanan_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pemesanan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `pengajuan_perpanjangan`
--
ALTER TABLE `pengajuan_perpanjangan`
  ADD CONSTRAINT `fk_perpanjangan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON UPDATE CASCADE;

--
-- Constraints for table `piket`
--
ALTER TABLE `piket`
  ADD CONSTRAINT `fk_piket_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_piket_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON UPDATE CASCADE;

--
-- Constraints for table `rincian_biaya`
--
ALTER TABLE `rincian_biaya`
  ADD CONSTRAINT `fk_rincian_biaya` FOREIGN KEY (`id_biaya`) REFERENCES `biaya_bersama` (`id_biaya`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rincian_tagih_bulanan` FOREIGN KEY (`id_tagih_bulanan`) REFERENCES `tagihan_bulanan` (`id_tagih_bulanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sewa`
--
ALTER TABLE `sewa`
  ADD CONSTRAINT `fk_sewa_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `survei_kamar`
--
ALTER TABLE `survei_kamar`
  ADD CONSTRAINT `fk_survei_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`) ON UPDATE CASCADE;

--
-- Constraints for table `tagihan`
--
ALTER TABLE `tagihan`
  ADD CONSTRAINT `fk_tagihan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON UPDATE CASCADE;

--
-- Constraints for table `tagihan_bulanan`
--
ALTER TABLE `tagihan_bulanan`
  ADD CONSTRAINT `fk_tagih_bulanan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tagih_bulanan_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
