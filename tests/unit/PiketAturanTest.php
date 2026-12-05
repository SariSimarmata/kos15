<?php

use App\Libraries\PiketAturan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan piket Kartu 8. Tes murni, tanpa database.
 *
 * @internal
 */
final class PiketAturanTest extends CIUnitTestCase
{
    private function wib(string $waktu): DateTimeImmutable
    {
        return new DateTimeImmutable($waktu, new DateTimeZone('Asia/Jakarta'));
    }

    /** TC-1: foto hanya bisa dikirim pada hari piket (zona WIB). */
    public function testFotoHanyaBisaDikirimPadaHariPiket(): void
    {
        $sekarang = $this->wib('2026-12-12 07:30:00');

        $this->assertNull(PiketAturan::alasanTidakBolehUnggah('2026-12-12', 'terjadwal', $sekarang));
        $this->assertStringContainsString('hari piket', (string) PiketAturan::alasanTidakBolehUnggah('2026-12-13', 'terjadwal', $sekarang));
        $this->assertStringContainsString('sudah lewat', (string) PiketAturan::alasanTidakBolehUnggah('2026-12-11', 'terjadwal', $sekarang));

        // 18:00 UTC tanggal 11 sudah 01:00 WIB tanggal 12, jadi dihitung hari piket tanggal 12
        $utcMalam = new DateTimeImmutable('2026-12-11 18:00:00', new DateTimeZone('UTC'));
        $this->assertNull(PiketAturan::alasanTidakBolehUnggah('2026-12-12', 'terjadwal', $utcMalam));
        $this->assertNotNull(PiketAturan::alasanTidakBolehUnggah('2026-12-11', 'terjadwal', $utcMalam));
    }

    /** TC-2: hanya status terjadwal yang bisa dikirimi foto; status baru menunggu_konfirmasi dikenal. */
    public function testHanyaStatusTerjadwalYangBisaDikirimiFoto(): void
    {
        $sekarang = $this->wib('2026-12-12 07:30:00');

        foreach (['menunggu_konfirmasi', 'selesai', 'terlambat'] as $status) {
            $this->assertNotNull(PiketAturan::alasanTidakBolehUnggah('2026-12-12', $status, $sekarang), $status);
        }
        $this->assertArrayHasKey('menunggu_konfirmasi', PiketAturan::STATUS);
        $this->assertArrayHasKey('menunggu_konfirmasi', PiketAturan::LENCANA);

        // Jadwal hanya boleh diubah pemilik selama foto belum dikirim
        $this->assertTrue(PiketAturan::bolehUbahJadwal('terjadwal'));
        $this->assertFalse(PiketAturan::bolehUbahJadwal('menunggu_konfirmasi'));
    }

    /** TC-3: file harus foto (JPG/PNG/WebP) dan tidak lebih dari 5 MB. */
    public function testFileHarusFotoDanTidakMelebihiBatas(): void
    {
        foreach (['image/jpeg', 'image/png', 'image/webp'] as $mime) {
            $this->assertNull(PiketAturan::alasanFotoDitolak($mime, 1024), $mime);
        }
        foreach ([null, 'application/pdf', 'video/mp4', 'image/gif', 'text/x-php', 'application/x-httpd-php'] as $mime) {
            $this->assertNotNull(PiketAturan::alasanFotoDitolak($mime, 1024), (string) $mime);
        }

        $this->assertNull(PiketAturan::alasanFotoDitolak('image/jpeg', PiketAturan::FOTO_MAKS_BYTE));
        $this->assertNotNull(PiketAturan::alasanFotoDitolak('image/jpeg', PiketAturan::FOTO_MAKS_BYTE + 1));
        $this->assertNotNull(PiketAturan::alasanFotoDitolak('image/jpeg', 0));
    }

    /** TC-4: notifikasi untuk pemilik memuat penghuni, kamar, area, dan waktu server. */
    public function testNotifikasiPemilikMemuatPenghuniKamarAreaDanWaktu(): void
    {
        $pesan = PiketAturan::pesanFotoMasuk('Budi Santoso', '101', 'Dapur bersama', '2026-12-12 07:30:15');

        $this->assertStringContainsString('Budi Santoso', $pesan);
        $this->assertStringContainsString('Kamar 101', $pesan);
        $this->assertStringContainsString('Dapur bersama', $pesan);
        $this->assertStringContainsString('12/12/2026 07:30 WIB', $pesan);
        $this->assertStringContainsString('Menunggu konfirmasi', $pesan);

        // Jenis 'piket' harus diterima NotifikasiModel::kirim()
        $this->assertContains('piket', \App\Models\NotifikasiModel::JENIS);
    }
}
