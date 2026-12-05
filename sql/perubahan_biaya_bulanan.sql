-- Perubahan aturan tagihan bulanan (5 Des 2026). Jalankan SEKALI pada database lama (db_kos) tanpa reset data.
-- Database baru cukup memakai kos15.sql.
--
-- Aturan baru:
--   Listrik : per lantai (meteran awal dan akhir tiap lantai), dibagi penghuni lantai itu.
--   Air     : satu meteran untuk seluruh kos (cakupan 'semua'), dibagi seluruh penghuni.
--   Sampah  : tarif tetap per penghuni (info_kos.tarif_sampah_per_penghuni, bawaan Rp5.000).
USE db_kos;

ALTER TABLE info_kos
  ADD COLUMN tarif_sampah_per_penghuni DECIMAL(12,2) NOT NULL DEFAULT 5000.00
    COMMENT 'Biaya sampah tetap per penghuni per bulan' AFTER tarif_air_per_m3;

-- Air kini boleh bercakupan 'semua'. Baris air lama (lantai_1/lantai_2) tetap diterima agar riwayat tidak rusak.
ALTER TABLE biaya_bersama DROP CONSTRAINT chk_biaya_cakupan;
ALTER TABLE biaya_bersama
  ADD CONSTRAINT chk_biaya_cakupan CHECK (
    (jenis = 'listrik' AND cakupan IN ('lantai_1','lantai_2'))
    OR (jenis = 'air' AND cakupan IN ('semua','lantai_1','lantai_2'))
    OR (jenis = 'sampah' AND cakupan = 'semua')
  );
