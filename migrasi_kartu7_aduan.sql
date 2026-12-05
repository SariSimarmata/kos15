-- Kartu 7: Aduan menggantikan Kerusakan
-- Jalankan SEKALI pada database yang sudah ada (data lama tetap aman).
-- Database baru cukup memakai kos15.sql yang sudah diperbarui.

ALTER TABLE laporan_kerusakan
  ADD COLUMN kategori ENUM('kerusakan','kebisingan','kekhawatiran','lainnya')
      NOT NULL DEFAULT 'kerusakan' AFTER id_pengguna,
  MODIFY COLUMN foto VARCHAR(255) NULL;

-- Semua data lama otomatis berkategori 'kerusakan' (nilai DEFAULT di atas).
