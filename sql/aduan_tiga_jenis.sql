-- Kartu 7: Aduan (kerusakan, kebisingan, ketidaknyamanan)
-- Untuk database yang dibuat dari kos15.sql lama. Aman dijalankan berulang kali.
-- Database dari db_kos.sql final (Piaa) sudah memuat perubahan ini, jadi tidak perlu.

ALTER TABLE aduan
  ADD COLUMN IF NOT EXISTS jenis_aduan
      ENUM('kerusakan','kebisingan','ketidaknyamanan') NOT NULL DEFAULT 'kerusakan'
      AFTER id_kamar,
  MODIFY COLUMN kategori VARCHAR(50) DEFAULT NULL
      COMMENT 'Sub-kategori kerusakan: listrik, air, bangunan, furnitur, fasilitas umum, lainnya. Kosong untuk kebisingan dan ketidaknyamanan',
  MODIFY COLUMN foto VARCHAR(255) DEFAULT NULL
      COMMENT 'Foto dari penghuni. Wajib di aplikasi untuk kerusakan, opsional untuk jenis lain',
  ADD INDEX IF NOT EXISTS idx_aduan_jenis (jenis_aduan);
