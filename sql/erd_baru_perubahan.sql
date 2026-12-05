-- Perubahan skema sesuai ERD baru. Jalankan SEKALI pada database lama (db_kos) tanpa reset data.
-- Database baru cukup memakai kos15.sql.
USE db_kos;

ALTER TABLE kamar
  ADD COLUMN lantai        TINYINT     NOT NULL DEFAULT 1 AFTER nomor_kamar,
  ADD COLUMN ukuran        VARCHAR(20) NOT NULL DEFAULT '-' AFTER lantai,
  ADD COLUMN jenis_dinding VARCHAR(50) NOT NULL DEFAULT '-' AFTER ukuran,
  ADD CONSTRAINT chk_kamar_lantai CHECK (lantai IN (1, 2));
-- Setelah itu sesuaikan lantai tiap kamar, contoh: UPDATE kamar SET lantai = 2 WHERE nomor_kamar IN ('K-02');

ALTER TABLE pemesanan ADD COLUMN alasan_penolakan TEXT NULL AFTER status_pengajuan;
ALTER TABLE pengajuan_perpanjangan ADD COLUMN alasan_penolakan TEXT NULL AFTER `status`;
ALTER TABLE info_kos ADD COLUMN jadwal_terlambat VARCHAR(50) NOT NULL DEFAULT '1,3,7' AFTER jadwal_pengingat;
ALTER TABLE piket ADD COLUMN area VARCHAR(50) NOT NULL DEFAULT 'Area umum' AFTER id_tagihan;

-- laporan_kerusakan menjadi aduan
ALTER TABLE notifikasi DROP FOREIGN KEY fk_notifikasi_laporan;
RENAME TABLE laporan_kerusakan TO aduan;
ALTER TABLE aduan
  CHANGE id_laporan id_aduan INT NOT NULL AUTO_INCREMENT,
  CHANGE tanggal_lapor tanggal_aduan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHANGE status_perbaikan status_aduan ENUM('dilaporkan','diproses','selesai') NOT NULL DEFAULT 'dilaporkan',
  CHANGE catatan_perbaikan tanggapan TEXT NULL,
  CHANGE foto_perbaikan foto_tanggapan VARCHAR(255) NULL,
  ADD COLUMN kategori VARCHAR(50) NOT NULL DEFAULT 'lainnya' AFTER id_pengguna;
ALTER TABLE notifikasi
  CHANGE id_laporan id_aduan INT NULL,
  MODIFY jenis_notifikasi VARCHAR(50) NOT NULL,
  ADD COLUMN status_wa ENUM('menunggu','terkirim','gagal') NULL,
  ADD COLUMN waktu_kirim_wa DATETIME NULL,
  ADD COLUMN keterangan_wa TEXT NULL,
  ADD CONSTRAINT fk_notifikasi_aduan FOREIGN KEY (id_aduan)
    REFERENCES aduan (id_aduan) ON UPDATE CASCADE ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS biaya_bersama (
  id_biaya          INT           NOT NULL AUTO_INCREMENT,
  periode           DATE          NOT NULL,
  jenis             ENUM('listrik','air','sampah') NOT NULL,
  cakupan           ENUM('lantai_1','lantai_2','semua') NOT NULL,
  meteran_awal      DECIMAL(12,2) NULL,
  meteran_akhir     DECIMAL(12,2) NULL,
  total_biaya       DECIMAL(12,2) NOT NULL,
  jumlah_penanggung INT           NOT NULL,
  tanggal_catat     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_biaya),
  UNIQUE KEY uq_biaya_periode_jenis_cakupan (periode, jenis, cakupan),
  CONSTRAINT chk_biaya_penanggung CHECK (jumlah_penanggung > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
