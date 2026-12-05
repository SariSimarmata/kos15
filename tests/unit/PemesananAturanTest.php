<?php

use App\Libraries\PemesananAturan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan tanggal mulai sewa Kartu 3 (paling cepat hari ini + 3 hari, zona WIB).
 * Tes murni, tanpa database.
 *
 * @internal
 */
final class PemesananAturanTest extends CIUnitTestCase
{
    private function wib(string $waktu): DateTimeImmutable
    {
        return new DateTimeImmutable($waktu, new DateTimeZone('Asia/Jakarta'));
    }

    /** Angka 3 hari hanya ada di satu konstanta. */
    public function testAngkaTigaHariDisimpanDiSatuTempat(): void
    {
        $this->assertSame(3, PemesananAturan::MIN_HARI_SEBELUM_MULAI);
    }

    /** TC-22: H+2 ditolak dengan pesan yang menyebut tanggal paling cepat. */
    public function testHPlus2Ditolak(): void
    {
        $sekarang = $this->wib('2026-11-30 10:00:00');

        $this->assertSame('2026-12-03', PemesananAturan::tanggalPalingCepat($sekarang));
        $this->assertSame(
            'Tanggal mulai sewa paling cepat 3 Des 2026.',
            PemesananAturan::alasanTanggalDitolak('2026-12-02', $sekarang)
        );
    }

    /** TC-23: H+3 diterima, begitu juga tanggal sesudahnya. */
    public function testHPlus3Diterima(): void
    {
        $sekarang = $this->wib('2026-11-30 10:00:00');

        $this->assertNull(PemesananAturan::alasanTanggalDitolak('2026-12-03', $sekarang));
        $this->assertNull(PemesananAturan::alasanTanggalDitolak('2026-12-20', $sekarang));
    }

    /** TC-24: tanggal lampau dan hari ini ditolak. */
    public function testTanggalLampauDitolak(): void
    {
        $sekarang = $this->wib('2026-11-30 10:00:00');

        foreach (['2026-11-29', '2026-11-30', '2025-01-01'] as $tanggal) {
            $this->assertStringContainsString(
                'paling cepat 3 Des 2026',
                (string) PemesananAturan::alasanTanggalDitolak($tanggal, $sekarang),
                $tanggal
            );
        }
    }

    /** "Hari ini" mengikuti WIB: 18:00 UTC tanggal 30 sudah 01:00 WIB tanggal 1 Des. */
    public function testHariIniMemakaiZonaWib(): void
    {
        $utcMalam = new DateTimeImmutable('2026-11-30 18:00:00', new DateTimeZone('UTC'));

        $this->assertSame('2026-12-04', PemesananAturan::tanggalPalingCepat($utcMalam));
        $this->assertNotNull(PemesananAturan::alasanTanggalDitolak('2026-12-03', $utcMalam));
    }
}
