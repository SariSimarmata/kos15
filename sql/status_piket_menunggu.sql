-- Jalankan SEKALI pada database yang sudah ada (tanpa reset data).
-- Menambah status 'menunggu_konfirmasi' yang dipakai Kartu 8 dan 9.
USE db_kos;

ALTER TABLE piket
  MODIFY status_piket ENUM('terjadwal','menunggu_konfirmasi','selesai','terlambat') NOT NULL DEFAULT 'terjadwal';
