-- CATATAN: skrip ini hanya untuk database LAMA. Database hasil import SQL terbaru tidak punya status kosong, jadi tidak perlu dijalankan.
-- Jalankan SEKALI pada database lama. Kode lama menyimpan status 'kedaluwarsa' yang tidak ada di ENUM,
-- sehingga MySQL non-strict menyimpannya sebagai teks kosong.
USE db_kos;
UPDATE pembayaran SET status_pembayaran = 'gagal' WHERE status_pembayaran = '';
