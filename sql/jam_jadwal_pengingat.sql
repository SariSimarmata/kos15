-- Perbaikan untuk WhatsApp otomatis (5 Des 2026). Jalankan SEKALI di phpMyAdmin (tab SQL) pada database db_kos.
-- Aman dijalankan ulang (MariaDB 10.4+), data tidak berubah.

-- 1. Jam kirim pengingat tagihan (H-7, H-3, H-1), diatur pemilik di halaman Info Kos.
ALTER TABLE `info_kos`
  ADD COLUMN IF NOT EXISTS `jam_pengingat` VARCHAR(5) NOT NULL DEFAULT '08:00'
  COMMENT 'Jam (WIB, HH:MM) pengingat tagihan dibuat dan dikirim lewat WhatsApp';

-- 2. Kolom ini dipakai form Info Kos tetapi belum ada di sebagian salinan db_kos.
--    Tanpa kolom ini menyimpan Info Kos selalu error "Unknown column 'tarif_sampah_per_penghuni'".
ALTER TABLE `info_kos`
  ADD COLUMN IF NOT EXISTS `tarif_sampah_per_penghuni` DECIMAL(12,2) NOT NULL DEFAULT 5000.00
  COMMENT 'Biaya sampah tetap per penghuni per bulan';
