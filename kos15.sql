-- =====================================================================
-- db_kos.sql  (VERSI REVISI)
-- Sistem Informasi Manajemen Kos dan Pembayaran Otomatis
-- Sinkron dengan dokumen "Perancangan Basis Data" sub bab 3.1
--   - 19 tabel, 23 relasi (21 relasi 1:N dan 2 relasi 1:1)
-- Target : MariaDB 10.4+ / MySQL 8 (InnoDB, utf8mb4)
-- Zona waktu sistem : WIB (+07:00)
-- Catatan: file ini menghapus tabel lama (DROP TABLE IF EXISTS) lalu
--          membuat ulang seluruh struktur beserta data contoh.
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `db_kos`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `db_kos`;

SET FOREIGN_KEY_CHECKS = 0;

-- Tabel lama dari versi sebelumnya (tidak dipakai lagi)
DROP TABLE IF EXISTS `laporan_kerusakan`;

DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `aduan`;
DROP TABLE IF EXISTS `kunjungan_menginap`;
DROP TABLE IF EXISTS `pengunjung`;
DROP TABLE IF EXISTS `piket`;
DROP TABLE IF EXISTS `rincian_biaya`;
DROP TABLE IF EXISTS `tagihan_bulanan`;
DROP TABLE IF EXISTS `biaya_bersama`;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `tagihan`;
DROP TABLE IF EXISTS `pengajuan_perpanjangan`;
DROP TABLE IF EXISTS `sewa`;
DROP TABLE IF EXISTS `pemesanan`;
DROP TABLE IF EXISTS `survei_kamar`;
DROP TABLE IF EXISTS `pengumuman`;
DROP TABLE IF EXISTS `info_kos`;
DROP TABLE IF EXISTS `media_kamar`;
DROP TABLE IF EXISTS `kamar`;
DROP TABLE IF EXISTS `pengguna`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. STRUKTUR TABEL
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. pengguna
-- ---------------------------------------------------------------------
CREATE TABLE `pengguna` (
  `id_pengguna` INT NOT NULL AUTO_INCREMENT,
  `nama`        VARCHAR(100) NOT NULL COMMENT 'Nama lengkap',
  `username`    VARCHAR(50)  NOT NULL COMMENT 'Untuk login',
  `password`    VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt (password_hash)',
  `no_hp`       VARCHAR(15)  NOT NULL,
  `role`        ENUM('pemilik','penghuni','calon_penghuni') NOT NULL DEFAULT 'calon_penghuni',
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `uq_pengguna_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. kamar
-- ---------------------------------------------------------------------
CREATE TABLE `kamar` (
  `id_kamar`           INT NOT NULL AUTO_INCREMENT,
  `nomor_kamar`        VARCHAR(10)  NOT NULL,
  `lantai`             TINYINT      NOT NULL COMMENT '1 atau 2. Menentukan biaya listrik lantai pada tagihan bulanan',
  `ukuran`             VARCHAR(20)  NOT NULL COMMENT 'Misal 3 x 4 m',
  `jenis_dinding`      VARCHAR(50)  NOT NULL,
  `fasilitas`          TEXT         NOT NULL,
  `harga_sewa_tahunan` DECIMAL(12,2) NOT NULL COMMENT 'Harga sewa per tahun. Listrik, air, sampah ditagih terpisah tiap bulan',
  `status_kamar`       ENUM('terisi','kosong') NOT NULL DEFAULT 'kosong',
  PRIMARY KEY (`id_kamar`),
  UNIQUE KEY `uq_kamar_nomor` (`nomor_kamar`),
  CONSTRAINT `chk_kamar_lantai` CHECK (`lantai` IN (1,2)),
  CONSTRAINT `chk_kamar_harga`  CHECK (`harga_sewa_tahunan` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. media_kamar  (relasi 1: kamar 1 : N media_kamar)
-- ---------------------------------------------------------------------
CREATE TABLE `media_kamar` (
  `id_media` INT NOT NULL AUTO_INCREMENT,
  `id_kamar` INT NOT NULL,
  `jenis`    ENUM('foto','video') NOT NULL,
  `file`     VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_media`),
  KEY `idx_media_kamar` (`id_kamar`),
  CONSTRAINT `fk_media_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. info_kos  (hanya 1 baris, berdiri sendiri)
-- ---------------------------------------------------------------------
CREATE TABLE `info_kos` (
  `id_info`                   INT NOT NULL DEFAULT 1 COMMENT 'Selalu 1 (hanya satu baris)',
  `lokasi`                    VARCHAR(255) NOT NULL,
  `jadwal_pengingat`          VARCHAR(50)  NOT NULL COMMENT 'Hari sebelum jatuh tempo, misal 7,3,1 (H-7, H-3, H-1)',
  `jadwal_terlambat`          VARCHAR(50)  NOT NULL COMMENT 'Hari setelah jatuh tempo, misal 1,3,7',
  `no_whatsapp`               VARCHAR(15)  NOT NULL COMMENT 'WhatsApp pemilik untuk tombol survei',
  `tarif_listrik_per_kwh`     DECIMAL(12,2) NOT NULL,
  `tarif_air_per_m3`          DECIMAL(12,2) NOT NULL,
  `tarif_sampah_per_penghuni` DECIMAL(12,2) NOT NULL DEFAULT 5000.00 COMMENT 'Biaya sampah tetap per penghuni per bulan',
  `denda_piket_per_hari`      DECIMAL(12,2) NOT NULL,
  `tarif_menginap_per_hari`   DECIMAL(12,2) NOT NULL COMMENT 'Tarif tamu menginap per malam',
  `batas_menginap_per_minggu` INT NOT NULL DEFAULT 3 COMMENT 'Batas malam menginap tamu per minggu',
  PRIMARY KEY (`id_info`),
  CONSTRAINT `chk_info_kos_satu_baris` CHECK (`id_info` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. survei_kamar  (relasi 2: kamar 1 : N survei_kamar; tanpa FK ke pengguna)
-- ---------------------------------------------------------------------
CREATE TABLE `survei_kamar` (
  `id_survei`         INT NOT NULL AUTO_INCREMENT,
  `id_kamar`          INT NOT NULL,
  `nama_calon`        VARCHAR(100) NOT NULL COMMENT 'Calon penghuni tanpa akun',
  `no_hp`             VARCHAR(15)  NOT NULL,
  `tanggal_pengajuan` DATETIME NOT NULL DEFAULT current_timestamp(),
  `tanggal_survei`    DATE NOT NULL COMMENT 'Tanggal yang diinginkan',
  `waktu_survei`      TIME NOT NULL COMMENT 'Jam yang diinginkan',
  PRIMARY KEY (`id_survei`),
  KEY `idx_survei_kamar` (`id_kamar`),
  CONSTRAINT `fk_survei_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. pemesanan  (relasi 3: kamar 1:N, relasi 4: pengguna 1:N)
-- ---------------------------------------------------------------------
CREATE TABLE `pemesanan` (
  `id_pemesanan`       INT NOT NULL AUTO_INCREMENT COMMENT 'Dipakai sebagai nomor bukti booking',
  `id_pengguna`        INT NOT NULL,
  `id_kamar`           INT NOT NULL,
  `tanggal_mulai_sewa` DATE NOT NULL,
  `tanggal_pengajuan`  DATETIME NOT NULL DEFAULT current_timestamp(),
  `pakai_dp`           TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = memilih DP 50%. Menjadi 0 jika disetujui pada H-4 atau lebih dekat',
  `status_pengajuan`   ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `alasan_penolakan`   TEXT DEFAULT NULL,
  PRIMARY KEY (`id_pemesanan`),
  KEY `idx_pemesanan_pengguna` (`id_pengguna`),
  KEY `idx_pemesanan_kamar` (`id_kamar`),
  CONSTRAINT `chk_pemesanan_pakai_dp` CHECK (`pakai_dp` IN (0,1)),
  CONSTRAINT `fk_pemesanan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_pemesanan_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. sewa  (relasi 5: pemesanan 1 : N sewa)
--    Pengguna dan kamar diturunkan dari pemesanan.
-- ---------------------------------------------------------------------
CREATE TABLE `sewa` (
  `id_sewa`          INT NOT NULL AUTO_INCREMENT,
  `id_pemesanan`     INT NOT NULL,
  `tanggal_mulai`    DATE NOT NULL,
  `tanggal_berakhir` DATE NOT NULL COMMENT 'Satu tahun setelah tanggal_mulai',
  `status_sewa`      ENUM('menunggu_pembayaran','aktif','selesai','batal') NOT NULL DEFAULT 'menunggu_pembayaran',
  PRIMARY KEY (`id_sewa`),
  KEY `idx_sewa_pemesanan` (`id_pemesanan`),
  KEY `idx_sewa_status_berakhir` (`status_sewa`,`tanggal_berakhir`),
  CONSTRAINT `chk_sewa_tanggal` CHECK (`tanggal_berakhir` > `tanggal_mulai`),
  CONSTRAINT `fk_sewa_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. pengajuan_perpanjangan  (relasi 6: sewa 1 : N)
-- ---------------------------------------------------------------------
CREATE TABLE `pengajuan_perpanjangan` (
  `id_perpanjangan`      INT NOT NULL AUTO_INCREMENT,
  `id_sewa`              INT NOT NULL,
  `tanggal_perpanjangan` DATE NOT NULL COMMENT 'Tanggal mulai sewa baru. H dihitung dari tanggal ini',
  `pakai_dp`             TINYINT(1) NOT NULL DEFAULT 0,
  `status`               ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `alasan_penolakan`     TEXT DEFAULT NULL,
  PRIMARY KEY (`id_perpanjangan`),
  KEY `idx_perpanjangan_sewa` (`id_sewa`),
  CONSTRAINT `chk_perpanjangan_pakai_dp` CHECK (`pakai_dp` IN (0,1)),
  CONSTRAINT `fk_perpanjangan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. tagihan  (relasi 7: sewa 1 : N tagihan)
-- ---------------------------------------------------------------------
CREATE TABLE `tagihan` (
  `id_tagihan`          INT NOT NULL AUTO_INCREMENT,
  `id_sewa`             INT NOT NULL,
  `jenis_tagihan`       ENUM('dp','pelunasan','listrik_air','denda_piket') NOT NULL COMMENT 'pelunasan juga dipakai untuk bayar penuh (100%)',
  `jumlah_tagihan`      DECIMAL(12,2) NOT NULL,
  `tanggal_jatuh_tempo` DATETIME NOT NULL COMMENT 'Batas bayar beserta jam (WIB)',
  `status_tagihan`      ENUM('belum_bayar','lunas','batal') NOT NULL DEFAULT 'belum_bayar',
  PRIMARY KEY (`id_tagihan`),
  KEY `idx_tagihan_sewa` (`id_sewa`),
  KEY `idx_tagihan_jatuh_tempo` (`tanggal_jatuh_tempo`,`status_tagihan`),
  CONSTRAINT `chk_tagihan_jumlah` CHECK (`jumlah_tagihan` >= 0),
  CONSTRAINT `fk_tagihan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. pembayaran  (relasi 8: tagihan 1:N, relasi 9: pengguna 0..1 : N)
-- ---------------------------------------------------------------------
CREATE TABLE `pembayaran` (
  `id_pembayaran`        INT NOT NULL AUTO_INCREMENT,
  `id_tagihan`           INT NOT NULL,
  `id_konfirmator`       INT DEFAULT NULL COMMENT 'Pemilik yang mengonfirmasi/menolak tunai. NULL untuk QRIS',
  `metode`               ENUM('qris','tunai') NOT NULL,
  `order_id`             VARCHAR(50) DEFAULT NULL COMMENT 'Nomor order ke payment gateway. NULL untuk tunai',
  `id_transaksi_gateway` VARCHAR(100) DEFAULT NULL,
  `qris_url`             VARCHAR(255) DEFAULT NULL,
  `waktu_kedaluwarsa`    DATETIME DEFAULT NULL COMMENT 'Batas QRIS, tidak melewati jatuh tempo tagihan',
  `tanggal_bayar`        DATETIME DEFAULT NULL COMMENT 'QRIS: waktu berhasil. Tunai: waktu penyerahan dicatat',
  `jumlah_bayar`         DECIMAL(12,2) NOT NULL,
  `status_pembayaran`    ENUM('menunggu','berhasil','gagal') NOT NULL DEFAULT 'menunggu',
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uq_pembayaran_order` (`order_id`),
  KEY `idx_pembayaran_tagihan` (`id_tagihan`),
  KEY `idx_pembayaran_konfirmator` (`id_konfirmator`),
  KEY `idx_pembayaran_status` (`status_pembayaran`,`waktu_kedaluwarsa`),
  CONSTRAINT `chk_pembayaran_jumlah` CHECK (`jumlah_bayar` > 0),
  CONSTRAINT `chk_pembayaran_tunai_tanpa_gateway` CHECK (
    `metode` = 'qris'
    OR (`order_id` IS NULL AND `id_transaksi_gateway` IS NULL AND `qris_url` IS NULL AND `waktu_kedaluwarsa` IS NULL)
  ),
  CONSTRAINT `fk_pembayaran_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_konfirmator` FOREIGN KEY (`id_konfirmator`) REFERENCES `pengguna` (`id_pengguna`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. biaya_bersama  (dicatat pemilik tiap awal bulan)
-- ---------------------------------------------------------------------
CREATE TABLE `biaya_bersama` (
  `id_biaya`          INT NOT NULL AUTO_INCREMENT,
  `periode`           DATE NOT NULL COMMENT 'Selalu tanggal 1 pada bulan tersebut',
  `jenis`             ENUM('listrik','air','sampah') NOT NULL,
  `cakupan`           ENUM('lantai_1','lantai_2','semua') NOT NULL COMMENT 'Listrik: lantai_1/lantai_2 (dibagi penghuni lantai itu). Air dan sampah: semua (dibagi seluruh penghuni). Air lantai_1/lantai_2 hanya data lama sebelum 5 Des 2026',
  `meteran_awal`      DECIMAL(12,2) DEFAULT NULL COMMENT 'NULL untuk sampah',
  `meteran_akhir`     DECIMAL(12,2) DEFAULT NULL COMMENT 'NULL untuk sampah',
  `total_biaya`       DECIMAL(12,2) NOT NULL COMMENT 'Listrik/air: selisih meteran x tarif. Sampah: tarif per penghuni x jumlah penanggung. Disimpan agar tagihan lama tidak berubah bila tarif berubah',
  `jumlah_penanggung` INT NOT NULL,
  `tanggal_catat`     DATETIME NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_biaya`),
  UNIQUE KEY `uq_biaya_periode_jenis_cakupan` (`periode`,`jenis`,`cakupan`),
  CONSTRAINT `chk_biaya_periode_tgl1` CHECK (DAYOFMONTH(`periode`) = 1),
  CONSTRAINT `chk_biaya_total` CHECK (`total_biaya` >= 0),
  CONSTRAINT `chk_biaya_penanggung` CHECK (`jumlah_penanggung` > 0),
  CONSTRAINT `chk_biaya_cakupan` CHECK (
    (`jenis` = 'listrik' AND `cakupan` IN ('lantai_1','lantai_2'))
    OR (`jenis` = 'air' AND `cakupan` IN ('semua','lantai_1','lantai_2'))
    OR (`jenis` = 'sampah' AND `cakupan` = 'semua')
  ),
  CONSTRAINT `chk_biaya_meteran` CHECK (
    (`jenis` = 'sampah' AND `meteran_awal` IS NULL AND `meteran_akhir` IS NULL)
    OR (`jenis` <> 'sampah' AND `meteran_awal` IS NOT NULL AND `meteran_akhir` IS NOT NULL
        AND `meteran_akhir` >= `meteran_awal`)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. tagihan_bulanan
--     relasi 13: sewa 1:N, relasi 14: tagihan 1:1 (FK di sini, UNIQUE)
-- ---------------------------------------------------------------------
CREATE TABLE `tagihan_bulanan` (
  `id_tagih_bulanan`   INT NOT NULL AUTO_INCREMENT,
  `id_sewa`            INT NOT NULL,
  `id_tagihan`         INT DEFAULT NULL COMMENT 'Tagihan jenis listrik_air. NULL sebelum tagihan dibuat',
  `periode`            DATE NOT NULL COMMENT 'Selalu tanggal 1 pada bulan tersebut',
  `tagihan_listrik`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tagihan_air`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tagihan_sampah`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tagihan_pengunjung` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Total malam kunjungan x tarif menginap',
  PRIMARY KEY (`id_tagih_bulanan`),
  UNIQUE KEY `uq_tagih_bulanan_sewa_periode` (`id_sewa`,`periode`),
  UNIQUE KEY `uq_tagih_bulanan_tagihan` (`id_tagihan`),
  UNIQUE KEY `uq_tagih_bulanan_id_sewa` (`id_tagih_bulanan`,`id_sewa`),
  CONSTRAINT `chk_tagih_bulanan_periode_tgl1` CHECK (DAYOFMONTH(`periode`) = 1),
  CONSTRAINT `chk_tagih_bulanan_nominal` CHECK (
    `tagihan_listrik` >= 0 AND `tagihan_air` >= 0 AND `tagihan_sampah` >= 0 AND `tagihan_pengunjung` >= 0
  ),
  CONSTRAINT `fk_tagih_bulanan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_tagih_bulanan_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. rincian_biaya  (relasi 21 dan 22)
-- ---------------------------------------------------------------------
CREATE TABLE `rincian_biaya` (
  `id_rincian`       INT NOT NULL AUTO_INCREMENT,
  `id_tagih_bulanan` INT NOT NULL,
  `id_biaya`         INT NOT NULL,
  PRIMARY KEY (`id_rincian`),
  UNIQUE KEY `uq_rincian_tagih_biaya` (`id_tagih_bulanan`,`id_biaya`),
  KEY `idx_rincian_biaya` (`id_biaya`),
  CONSTRAINT `fk_rincian_tagih_bulanan` FOREIGN KEY (`id_tagih_bulanan`) REFERENCES `tagihan_bulanan` (`id_tagih_bulanan`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rincian_biaya` FOREIGN KEY (`id_biaya`) REFERENCES `biaya_bersama` (`id_biaya`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- laporan_kerusakan (Kartu 7: kategori aduan, foto boleh kosong)
-- ---------------------------------------------------------------------
CREATE TABLE `laporan_kerusakan` (
  `id_laporan`        INT          NOT NULL AUTO_INCREMENT,
  `id_pengguna`       INT          NOT NULL,
  `kategori`          ENUM('kerusakan','kebisingan','kekhawatiran','lainnya') NOT NULL DEFAULT 'kerusakan',
  `deskripsi`         TEXT         NOT NULL,
  `foto`              VARCHAR(255) NULL,
  `tanggal_lapor`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status_perbaikan`  ENUM('dilaporkan','diproses','selesai') NOT NULL DEFAULT 'dilaporkan',
  `catatan_perbaikan` TEXT         NULL,
  `foto_perbaikan`    VARCHAR(255) NULL,
  `tanggal_selesai`   DATETIME     NULL,
  PRIMARY KEY (`id_laporan`),
  KEY `idx_laporan_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_laporan_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. piket  (relasi 15: sewa 1:N, relasi 16: tagihan 1:1 (FK di sini, UNIQUE))
-- ---------------------------------------------------------------------
CREATE TABLE `piket` (
  `id_piket`      INT NOT NULL AUTO_INCREMENT,
  `id_sewa`       INT NOT NULL,
  `id_tagihan`    INT DEFAULT NULL COMMENT 'Tagihan denda_piket. NULL jika tidak didenda',
  `area`          VARCHAR(50) NOT NULL COMMENT 'Area yang dibersihkan',
  `tanggal_piket` DATE NOT NULL,
  `foto_piket`    VARCHAR(255) DEFAULT NULL,
  `waktu_piket`   DATETIME DEFAULT NULL COMMENT 'Waktu penghuni mengunggah bukti',
  `status_piket`  ENUM('terjadwal','selesai','terlambat') NOT NULL DEFAULT 'terjadwal',
  `catatan_admin` TEXT DEFAULT NULL,
  PRIMARY KEY (`id_piket`),
  UNIQUE KEY `uq_piket_tagihan` (`id_tagihan`),
  KEY `idx_piket_sewa` (`id_sewa`),
  KEY `idx_piket_tanggal` (`tanggal_piket`,`status_piket`),
  CONSTRAINT `fk_piket_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_piket_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. pengunjung
-- ---------------------------------------------------------------------
CREATE TABLE `pengunjung` (
  `id_pengunjung`   INT NOT NULL AUTO_INCREMENT,
  `nama_pengunjung` VARCHAR(100) NOT NULL,
  `no_identitas`    VARCHAR(30)  NOT NULL,
  `no_hp`           VARCHAR(15)  NOT NULL,
  PRIMARY KEY (`id_pengunjung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 16. kunjungan_menginap
--     relasi 12: tagihan_bulanan 0..1 : N, relasi 17: sewa 1:N, relasi 18: pengunjung 1:N
--     Foreign key gabungan (id_tagih_bulanan, id_sewa) memastikan id_sewa kunjungan
--     SAMA dengan id_sewa pada tagihan_bulanan yang memuatnya (aturan integritas 3.1.3).
--     Bila id_tagih_bulanan NULL (belum ditagih), FK gabungan tidak diperiksa.
-- ---------------------------------------------------------------------
CREATE TABLE `kunjungan_menginap` (
  `id_kunjungan`     INT NOT NULL AUTO_INCREMENT,
  `id_pengunjung`    INT NOT NULL,
  `id_sewa`          INT NOT NULL,
  `id_tagih_bulanan` INT DEFAULT NULL COMMENT 'Rincian bulanan yang memuat kunjungan. NULL sebelum ditagih',
  `tanggal_masuk`    DATE NOT NULL,
  `tanggal_keluar`   DATE NOT NULL COMMENT 'Selisih dengan tanggal_masuk = jumlah malam',
  PRIMARY KEY (`id_kunjungan`),
  KEY `idx_kunjungan_pengunjung` (`id_pengunjung`),
  KEY `idx_kunjungan_sewa` (`id_sewa`),
  KEY `idx_kunjungan_tagih_bulanan` (`id_tagih_bulanan`,`id_sewa`),
  CONSTRAINT `chk_kunjungan_tanggal` CHECK (`tanggal_keluar` > `tanggal_masuk`),
  CONSTRAINT `fk_kunjungan_pengunjung` FOREIGN KEY (`id_pengunjung`) REFERENCES `pengunjung` (`id_pengunjung`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_kunjungan_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_kunjungan_tagih_bulanan` FOREIGN KEY (`id_tagih_bulanan`,`id_sewa`)
    REFERENCES `tagihan_bulanan` (`id_tagih_bulanan`,`id_sewa`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 17. aduan  (relasi 10: pengguna 1:N, relasi 23: kamar 0..1 : N)
--     Hanya aduan kerusakan.
-- ---------------------------------------------------------------------
CREATE TABLE `aduan` (
  `id_aduan`        INT NOT NULL AUTO_INCREMENT,
  `id_pengguna`     INT NOT NULL COMMENT 'Penghuni pelapor',
  `id_kamar`        INT DEFAULT NULL COMMENT 'Boleh kosong untuk kerusakan di fasilitas umum',
  `kategori`        VARCHAR(50) NOT NULL COMMENT 'Kategori kerusakan: listrik, air, bangunan, furnitur, fasilitas umum, lainnya',
  `deskripsi`       TEXT NOT NULL,
  `foto`            VARCHAR(255) NOT NULL COMMENT 'Foto kerusakan dari penghuni',
  `tanggal_aduan`   DATETIME NOT NULL DEFAULT current_timestamp(),
  `status_aduan`    ENUM('dilaporkan','diproses','selesai') NOT NULL DEFAULT 'dilaporkan',
  `tanggapan`       TEXT DEFAULT NULL,
  `foto_tanggapan`  VARCHAR(255) DEFAULT NULL,
  `tanggal_selesai` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_aduan`),
  KEY `idx_aduan_pengguna` (`id_pengguna`),
  KEY `idx_aduan_kamar` (`id_kamar`),
  KEY `idx_aduan_status` (`status_aduan`),
  CONSTRAINT `fk_aduan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_aduan_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 18. notifikasi  (relasi 11: pengguna, relasi 19: aduan, relasi 20: tagihan)
-- ---------------------------------------------------------------------
CREATE TABLE `notifikasi` (
  `id_notifikasi`    INT NOT NULL AUTO_INCREMENT,
  `id_pengguna`      INT NOT NULL COMMENT 'Penerima',
  `id_tagihan`       INT DEFAULT NULL COMMENT 'Kosong jika bukan notifikasi tagihan',
  `id_aduan`         INT DEFAULT NULL COMMENT 'Kosong jika bukan notifikasi aduan',
  `jenis_notifikasi` VARCHAR(50) NOT NULL COMMENT 'Misal pengingat_jatuh_tempo, tagihan_terlambat, status_pengajuan, pembayaran, aduan',
  `pesan`            TEXT NOT NULL,
  `waktu_kirim`      DATETIME NOT NULL DEFAULT current_timestamp(),
  `status_baca`      TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 = belum dibaca, 1 = sudah',
  `status_wa`        ENUM('menunggu','terkirim','gagal') DEFAULT NULL COMMENT 'NULL jika tidak dikirim lewat WhatsApp',
  `waktu_kirim_wa`   DATETIME DEFAULT NULL,
  `keterangan_wa`    TEXT DEFAULT NULL COMMENT 'Hasil kirim WhatsApp, misal alasan gagal',
  PRIMARY KEY (`id_notifikasi`),
  KEY `idx_notifikasi_pengguna` (`id_pengguna`,`status_baca`),
  KEY `idx_notifikasi_tagihan` (`id_tagihan`),
  KEY `idx_notifikasi_aduan` (`id_aduan`),
  CONSTRAINT `chk_notifikasi_status_baca` CHECK (`status_baca` IN (0,1)),
  CONSTRAINT `fk_notifikasi_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notifikasi_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notifikasi_aduan` FOREIGN KEY (`id_aduan`) REFERENCES `aduan` (`id_aduan`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 19. pengumuman  (berdiri sendiri)
-- ---------------------------------------------------------------------
CREATE TABLE `pengumuman` (
  `id_pengumuman`  INT NOT NULL AUTO_INCREMENT,
  `jenis`          ENUM('pengumuman','peraturan') NOT NULL,
  `isi`            TEXT NOT NULL,
  `tanggal_terbit` DATETIME NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pengumuman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 2. DATA CONTOH
--    Seluruh data mengikuti aturan bisnis pada dokumen perancangan.
--    Password semua akun contoh sama dengan data sebelumnya (hash bcrypt).
-- =====================================================================

-- pengguna
-- (Rina masih calon_penghuni: sewanya baru menjadi aktif setelah DP dan pelunasan lunas)
INSERT INTO `pengguna` (`id_pengguna`, `nama`, `username`, `password`, `no_hp`, `role`) VALUES
(1, 'Pak Hasan',      'pemilik', '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '081200000001', 'pemilik'),
(3, 'Budi Santoso',   'budi',    '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '081200000003', 'penghuni'),
(4, 'Sari Lestari',   'sari',    '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '081200000004', 'penghuni'),
(5, 'Rina Wulandari', 'rina',    '$2y$10$hayXO/Lz7wVZTo6UY.akEujuXuDtdxh8wujL0t6brEocWpTv.z6ZO', '081200000005', 'calon_penghuni'),
(8, 'nurafiqa',       'Fiqa',    '$2y$10$P4USZ6Zz77/IB4WEf8n7SeTSOxuzFxjICkIm6TgpY.vhD.IjzTu.2', '0830193127',   'calon_penghuni');

-- kamar
INSERT INTO `kamar` (`id_kamar`, `nomor_kamar`, `lantai`, `ukuran`, `jenis_dinding`, `fasilitas`, `harga_sewa_tahunan`, `status_kamar`) VALUES
(1, 'K-01', 1, '3 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, kamar mandi dalam',     7200000.00, 'terisi'),
(2, 'K-02', 1, '3 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, kamar mandi dalam',     7200000.00, 'terisi'),
(3, 'K-03', 1, '3 x 3 m', 'Tembok bata', 'Kasur, lemari, kamar mandi luar',                    6000000.00, 'terisi'),
(5, 'K-05', 2, '4 x 4 m', 'Tembok bata', 'Kasur, lemari, meja belajar, AC, kamar mandi dalam', 9600000.00, 'kosong');

-- media_kamar
INSERT INTO `media_kamar` (`id_media`, `id_kamar`, `jenis`, `file`) VALUES
(1, 1, 'foto',  'kamar/k01_1.jpg'),
(2, 1, 'foto',  'kamar/k01_2.jpg'),
(3, 2, 'foto',  'kamar/k02_1.jpg'),
(4, 3, 'foto',  'kamar/k03_1.jpg'),
(5, 3, 'video', 'kamar/k03_tur.mp4'),
(7, 5, 'foto',  'kamar/k05_1.jpg'),
(8, 5, 'video', 'kamar/k05_tur.mp4');

-- info_kos (hanya 1 baris)
INSERT INTO `info_kos` (`id_info`, `lokasi`, `jadwal_pengingat`, `jadwal_terlambat`, `no_whatsapp`, `tarif_listrik_per_kwh`, `tarif_air_per_m3`, `tarif_sampah_per_penghuni`, `denda_piket_per_hari`, `tarif_menginap_per_hari`, `batas_menginap_per_minggu`) VALUES
(1, 'Jl. Almamater No. 10, Padang Bulan, Medan', '7,3,1', '1,3,7', '081200000001', 1500.00, 5000.00, 5000.00, 20000.00, 5000.00, 3);

-- survei_kamar
INSERT INTO `survei_kamar` (`id_survei`, `id_kamar`, `nama_calon`, `no_hp`, `tanggal_pengajuan`, `tanggal_survei`, `waktu_survei`) VALUES
(1, 3, 'Dimas Pratama',  '081300000001',  '2026-11-15 10:12:00', '2026-11-22', '10:00:00'),
(2, 5, 'Rina Wulandari', '081200000005',  '2026-11-16 19:40:00', '2026-11-23', '15:30:00'),
(3, 3, 'Rina Rinani',    '0813901231',    '2026-11-22 21:08:39', '2026-11-24', '07:00:00'),
(4, 3, 'Rina Rinani',    '0813901231',    '2026-11-26 18:38:05', '2026-11-27', '13:30:00'),
(5, 5, 'fiqa',           '0812523612512', '2026-11-28 16:49:59', '2026-11-29', '10:23:00'),
(6, 5, 'fiqa',           '081231323123',  '2026-11-28 16:56:31', '2026-11-29', '13:00:00');

-- pemesanan
-- #1 dan #2: penghuni aktif memakai DP. #3: ditolak. #4: disetujui, DP dibayar, pelunasan belum.
-- #7: pending, mulai sewa < 5 hari dari pengajuan sehingga tanpa DP (pakai_dp = 0).
INSERT INTO `pemesanan` (`id_pemesanan`, `id_pengguna`, `id_kamar`, `tanggal_mulai_sewa`, `tanggal_pengajuan`, `pakai_dp`, `status_pengajuan`, `alasan_penolakan`) VALUES
(1, 3, 1, '2026-08-01', '2026-07-20 09:00:00', 1, 'approved', NULL),
(2, 4, 2, '2026-09-01', '2026-08-18 14:30:00', 1, 'approved', NULL),
(3, 5, 5, '2026-12-01', '2026-11-17 20:05:00', 0, 'rejected', 'Kamar K-05 sedang dalam perbaikan AC. Silakan pilih kamar lain yang masih kosong.'),
(4, 5, 3, '2026-12-09', '2026-11-22 14:24:27', 1, 'approved', NULL),
(7, 8, 5, '2026-12-01', '2026-11-28 16:48:21', 0, 'pending',  NULL);

-- sewa
INSERT INTO `sewa` (`id_sewa`, `id_pemesanan`, `tanggal_mulai`, `tanggal_berakhir`, `status_sewa`) VALUES
(1, 1, '2026-08-01', '2027-08-01', 'aktif'),
(2, 2, '2026-09-01', '2027-09-01', 'aktif'),
(3, 4, '2026-12-09', '2027-12-09', 'menunggu_pembayaran');

-- pengajuan_perpanjangan: dikosongkan. Pengajuan baru dibuka pada H-60 sampai H-7
-- dari tanggal mulai sewa baru, sehingga belum ada yang memenuhi syarat pada data contoh.

-- tagihan
-- #1-#4  : DP dan pelunasan masing-masing 50% (sewa 1 dan 2), semuanya lunas
-- #5, #7 : tagihan bulanan listrik_air periode Oktober 2026
-- #6     : denda piket sewa 1 (terlambat 1 hari x Rp20.000)
-- #8, #9 : DP lunas dan pelunasan belum dibayar untuk sewa 3 (Rina)
INSERT INTO `tagihan` (`id_tagihan`, `id_sewa`, `jenis_tagihan`, `jumlah_tagihan`, `tanggal_jatuh_tempo`, `status_tagihan`) VALUES
(1, 1, 'dp',          3600000.00, '2026-07-21 10:15:00', 'lunas'),
(2, 1, 'pelunasan',   3600000.00, '2026-07-29 23:59:00', 'lunas'),
(3, 2, 'dp',          3600000.00, '2026-08-19 15:00:00', 'lunas'),
(4, 2, 'pelunasan',   3600000.00, '2026-08-29 23:59:00', 'lunas'),
(5, 2, 'listrik_air',  125000.00, '2026-11-25 23:59:00', 'belum_bayar'),
(6, 1, 'denda_piket',   20000.00, '2026-11-21 23:59:00', 'belum_bayar'),
(7, 1, 'listrik_air',  120000.00, '2026-12-03 23:59:00', 'belum_bayar'),
(8, 3, 'dp',          3000000.00, '2026-11-27 11:39:39', 'lunas'),
(9, 3, 'pelunasan',   3000000.00, '2026-12-06 23:59:00', 'belum_bayar');

-- pembayaran
INSERT INTO `pembayaran` (`id_pembayaran`, `id_tagihan`, `id_konfirmator`, `metode`, `order_id`, `id_transaksi_gateway`, `qris_url`, `waktu_kedaluwarsa`, `tanggal_bayar`, `jumlah_bayar`, `status_pembayaran`) VALUES
(1, 1, NULL, 'qris',  'KOS-20260721-0001', 'TRX-9A1B2C3D', 'https://gateway.example/qris/KOS-20260721-0001', '2026-07-21 10:15:00', '2026-07-21 10:02:11', 3600000.00, 'berhasil'),
(2, 2, 1,    'tunai', NULL, NULL, NULL, NULL, '2026-07-28 16:00:00', 3600000.00, 'berhasil'),
(3, 3, NULL, 'qris',  'KOS-20260819-0002', 'TRX-4E5F6A7B', 'https://gateway.example/qris/KOS-20260819-0002', '2026-08-19 08:30:00', '2026-08-19 08:21:47', 3600000.00, 'berhasil'),
(4, 4, NULL, 'qris',  'KOS-20260828-0003', 'TRX-8C9D0E1F', 'https://gateway.example/qris/KOS-20260828-0003', '2026-08-28 13:15:00', '2026-08-28 13:04:05', 3600000.00, 'berhasil'),
(5, 8, NULL, 'qris',  'KOS-20261126-0004', 'TRX-2B3C4D5E', 'https://gateway.example/qris/KOS-20261126-0004', '2026-11-26 15:30:00', '2026-11-26 15:12:30', 3000000.00, 'berhasil');

-- biaya_bersama (periode Oktober 2026)
-- Listrik lantai 1: (2120 - 2000) kWh x 1.500 = 180.000 dibagi 2 penanggung = 90.000
-- Air (seluruh kos): (310 - 300) m3 x 5.000   =  50.000 dibagi 2 penanggung = 25.000
-- Sampah         : Rp5.000 x 2 penghuni = 10.000 dibagi 2 penanggung =   5.000
-- (Listrik lantai 2 tidak dicatat karena belum ada penghuni di lantai 2)
INSERT INTO `biaya_bersama` (`id_biaya`, `periode`, `jenis`, `cakupan`, `meteran_awal`, `meteran_akhir`, `total_biaya`, `jumlah_penanggung`, `tanggal_catat`) VALUES
(1, '2026-10-01', 'listrik', 'lantai_1', 2000.00, 2120.00, 180000.00, 2, '2026-11-01 09:00:00'),
(2, '2026-10-01', 'air',     'semua',        300.00,  310.00,  50000.00, 2, '2026-11-01 09:00:00'),
(3, '2026-10-01', 'sampah',  'semua',      NULL,    NULL,   10000.00, 2, '2026-11-01 09:00:00');

-- tagihan_bulanan
-- #1 sewa 2: 90.000 + 25.000 + 5.000 + 5.000 (1 malam tamu) = 125.000 -> tagihan #5
-- #2 sewa 1: 90.000 + 25.000 + 5.000 + 0                      = 120.000 -> tagihan #7
INSERT INTO `tagihan_bulanan` (`id_tagih_bulanan`, `id_sewa`, `id_tagihan`, `periode`, `tagihan_listrik`, `tagihan_air`, `tagihan_sampah`, `tagihan_pengunjung`) VALUES
(1, 2, 5, '2026-10-01', 90000.00, 25000.00, 5000.00, 5000.00),
(2, 1, 7, '2026-10-01', 90000.00, 25000.00, 5000.00,    0.00);

-- rincian_biaya (satu listrik sesuai lantai, satu air, satu sampah per tagihan bulanan)
INSERT INTO `rincian_biaya` (`id_rincian`, `id_tagih_bulanan`, `id_biaya`) VALUES
(1, 1, 1), (2, 1, 2), (3, 1, 3),
(4, 2, 1), (5, 2, 2), (6, 2, 3);

-- piket
INSERT INTO `piket` (`id_piket`, `id_sewa`, `id_tagihan`, `area`, `tanggal_piket`, `foto_piket`, `waktu_piket`, `status_piket`, `catatan_admin`) VALUES
(1, 1, NULL, 'Dapur bersama',   '2026-11-07', 'piket/piket_001.jpg', '2026-11-07 18:20:00', 'selesai',   NULL),
(2, 1, 6,    'Lorong lantai 1', '2026-11-14', NULL, NULL,                                   'terlambat', 'Tidak ada bukti piket sampai akhir hari.'),
(3, 2, NULL, 'Dapur bersama',   '2026-12-12', NULL, NULL,                                   'terjadwal', NULL);

-- pengunjung
INSERT INTO `pengunjung` (`id_pengunjung`, `nama_pengunjung`, `no_identitas`, `no_hp`) VALUES
(1, 'Lestari Ayu', '1271000000000001', '081400000001');

-- kunjungan_menginap (1 malam, ditagih pada tagihan bulanan #1 milik sewa 2)
INSERT INTO `kunjungan_menginap` (`id_kunjungan`, `id_pengunjung`, `id_sewa`, `id_tagih_bulanan`, `tanggal_masuk`, `tanggal_keluar`) VALUES
(1, 1, 2, 1, '2026-10-10', '2026-10-11');

-- aduan (hanya kerusakan)
INSERT INTO `aduan` (`id_aduan`, `id_pengguna`, `id_kamar`, `kategori`, `deskripsi`, `foto`, `tanggal_aduan`, `status_aduan`, `tanggapan`, `foto_tanggapan`, `tanggal_selesai`) VALUES
(1, 3, 1, 'air',     'Keran kamar mandi bocor terus.', 'aduan/adu_001.jpg', '2026-10-05 07:45:00', 'selesai',    'Keran sudah diganti baru.', 'aduan/tanggapan_001.jpg', '2026-10-06 15:00:00'),
(2, 4, 2, 'listrik', 'Lampu kamar mati.',              'aduan/adu_002.jpg', '2026-11-18 21:10:00', 'dilaporkan', NULL, NULL, NULL);

-- notifikasi
INSERT INTO `notifikasi` (`id_notifikasi`, `id_pengguna`, `id_tagihan`, `id_aduan`, `jenis_notifikasi`, `pesan`, `waktu_kirim`, `status_baca`, `status_wa`, `waktu_kirim_wa`, `keterangan_wa`) VALUES
(1,  4, 5,    NULL, 'pengingat_jatuh_tempo', 'Tagihan listrik & air Oktober 2026 Rp125.000 jatuh tempo 25 Nov 2026 (H-7).', '2026-11-18 08:00:00', 0, 'terkirim', '2026-11-18 08:00:05', NULL),
(2,  3, 6,    NULL, 'denda',                 'Kamu dikenai denda piket Rp20.000 untuk jadwal 14 Nov 2026.', '2026-11-15 08:00:00', 1, NULL, NULL, NULL),
(3,  3, NULL, 1,    'aduan',                 'Aduan "Keran kamar mandi bocor" sudah selesai diperbaiki.', '2026-10-06 15:05:00', 1, NULL, NULL, NULL),
(4,  1, NULL, 2,    'aduan',                 'Aduan kerusakan baru dari Sari Lestari: lampu kamar mati.', '2026-11-18 21:10:30', 0, NULL, NULL, NULL),
(5,  1, NULL, NULL, 'pemesanan_baru',        'Pemesanan baru PSN-00003 dari Rina Wulandari untuk kamar K-05.', '2026-11-17 20:05:30', 0, NULL, NULL, NULL),
(6,  5, NULL, NULL, 'status_pengajuan',      'Pemesanan PSN-00003 untuk kamar K-05 ditolak oleh pemilik. Kamu bisa memesan kamar lain yang masih kosong.', '2026-11-22 14:21:52', 0, NULL, NULL, NULL),
(7,  1, NULL, NULL, 'pemesanan_baru',        'Pemesanan baru PSN-00004 dari Rina Wulandari untuk kamar K-03, mulai sewa 9 Des 2026.', '2026-11-22 14:24:27', 0, NULL, NULL, NULL),
(8,  5, 8,    NULL, 'status_pengajuan',      'Pemesanan PSN-00004 untuk kamar K-03 disetujui. Masa sewa 9 Des 2026 sampai 9 Des 2027. Silakan bayar DP paling lambat 27 Nov 2026 pukul 11.39.', '2026-11-26 11:39:39', 0, NULL, NULL, NULL),
(9,  1, NULL, NULL, 'pemesanan_baru',        'Pemesanan baru PSN-00007 dari nurafiqa untuk kamar K-05, mulai sewa 1 Des 2026.', '2026-11-28 16:48:21', 0, NULL, NULL, NULL),
(10, 3, 7,    NULL, 'tagihan',               'Tagihan listrik & air Okt 2026 kamar K-01 sebesar Rp120.000 jatuh tempo 3 Des 2026.', '2026-11-30 09:22:42', 1, NULL, NULL, NULL),
(11, 5, 9,    NULL, 'pengingat_jatuh_tempo', 'Pelunasan sewa kamar K-03 Rp3.000.000 jatuh tempo 6 Des 2026 pukul 23.59 (H-3). DP akan hangus jika pelunasan tidak dibayar.', '2026-12-03 08:00:00', 0, 'terkirim', '2026-12-03 08:00:07', NULL);

-- pengumuman
INSERT INTO `pengumuman` (`id_pengumuman`, `jenis`, `isi`, `tanggal_terbit`) VALUES
(1, 'peraturan',  'Tamu menginap maksimal 3 malam per minggu (Senin-Minggu) dan wajib didaftarkan ke pengelola.', '2026-08-01 08:00:00'),
(2, 'peraturan',  'Piket kebersihan sesuai jadwal. Tidak piket tanpa bukti foto dikenai denda sesuai tarif.', '2026-08-01 08:05:00'),
(3, 'pengumuman', 'Perbaikan pompa air hari Sabtu, 28 November 2026, pukul 09.00-12.00. Air mati sementara.', '2026-11-18 17:30:00');

-- =====================================================================
-- 3. AUTO_INCREMENT (melanjutkan dari data contoh)
-- =====================================================================
ALTER TABLE `pengguna`               AUTO_INCREMENT = 9;
ALTER TABLE `kamar`                  AUTO_INCREMENT = 6;
ALTER TABLE `media_kamar`            AUTO_INCREMENT = 9;
ALTER TABLE `info_kos`               AUTO_INCREMENT = 2;
ALTER TABLE `survei_kamar`           AUTO_INCREMENT = 7;
ALTER TABLE `pemesanan`              AUTO_INCREMENT = 8;
ALTER TABLE `sewa`                   AUTO_INCREMENT = 4;
ALTER TABLE `pengajuan_perpanjangan` AUTO_INCREMENT = 1;
ALTER TABLE `tagihan`                AUTO_INCREMENT = 10;
ALTER TABLE `pembayaran`             AUTO_INCREMENT = 6;
ALTER TABLE `biaya_bersama`          AUTO_INCREMENT = 4;
ALTER TABLE `tagihan_bulanan`        AUTO_INCREMENT = 3;
ALTER TABLE `rincian_biaya`          AUTO_INCREMENT = 7;
ALTER TABLE `piket`                  AUTO_INCREMENT = 4;
ALTER TABLE `pengunjung`             AUTO_INCREMENT = 2;
ALTER TABLE `kunjungan_menginap`     AUTO_INCREMENT = 2;
ALTER TABLE `aduan`                  AUTO_INCREMENT = 3;
ALTER TABLE `notifikasi`             AUTO_INCREMENT = 12;
ALTER TABLE `pengumuman`             AUTO_INCREMENT = 4;
