<?php

use App\Libraries\WhatsappGateway;
use App\Libraries\WhatsappService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan WhatsApp otomatis yang tidak butuh database atau internet.
 *
 * @internal
 */
final class WhatsappAturanTest extends CIUnitTestCase
{
    public function testNomorDinormalkan(): void
    {
        $this->assertSame('6281200000001', WhatsappGateway::normalisasiNomor('081200000001'));
        $this->assertSame('6281200000001', WhatsappGateway::normalisasiNomor('+62 812-0000-0001'));
        $this->assertSame('6281200000001', WhatsappGateway::normalisasiNomor('81200000001'));
        $this->assertNull(WhatsappGateway::normalisasiNomor('061-4567'));
        $this->assertNull(WhatsappGateway::normalisasiNomor(''));
    }

    public function testJawabanFonnte(): void
    {
        $this->assertTrue(WhatsappGateway::bacaJawaban('{"status":true}', 200)['ok']);
        $this->assertSame('Ditolak Fonnte: token invalid', WhatsappGateway::bacaJawaban('{"Status":false,"reason":"token invalid"}', 200)['keterangan']);
        $this->assertFalse(WhatsappGateway::bacaJawaban('<html>', 502)['ok']);
    }

    public function testPesanBasiDanSudahLunasDilewati(): void
    {
        $kini = new DateTimeImmutable('2026-12-05 10:00:00');
        $n    = ['pesan' => 'Pengingat: tagihan', 'waktu_kirim' => '2026-12-05 08:00:00', 'status_tagihan' => 'belum_bayar', 'keterangan_wa' => null];

        $this->assertNull(WhatsappService::alasanLewati($n, $kini, 3));
        $this->assertNotNull(WhatsappService::alasanLewati(['status_tagihan' => 'lunas'] + $n, $kini, 3));

        $lama = ['waktu_kirim' => '2026-11-01 08:00:00'] + $n;
        $this->assertNotNull(WhatsappService::alasanLewati($lama, $kini, 3));
        $this->assertNull(WhatsappService::alasanLewati(['keterangan_wa' => WhatsappService::ULANG_MANUAL] + $lama, $kini, 3));
    }
}
