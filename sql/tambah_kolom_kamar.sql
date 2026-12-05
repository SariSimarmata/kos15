-- Hanya untuk database LAMA (db_kos). Database revisi sudah punya ketiga kolom ini.
ALTER TABLE kamar
  ADD COLUMN lantai TINYINT NOT NULL DEFAULT 1 AFTER nomor_kamar,
  ADD COLUMN ukuran VARCHAR(20) NOT NULL DEFAULT '-' AFTER lantai,
  ADD COLUMN jenis_dinding VARCHAR(50) NOT NULL DEFAULT '-' AFTER ukuran;
