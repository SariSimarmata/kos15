<?php

use App\Libraries\PenjadwalWhatsapp;
use App\Libraries\WhatsappGateway;
use App\Libraries\WhatsappService;
use App\Models\InfoKosModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan penjadwal WhatsApp: jam pengingat, percobaan ulang saat perangkat putus (tanpa database atau internet).
 *
 * @internal
 */
final class PenjadwalWhatsappTest extends CIUnitTestCase
{
    private static function wib(string $waktu): DateTimeImmutable
    {
        return new DateTimeImmutable($waktu, new DateTimeZone('Asia/Jakarta'));
    }

    public function testPengingatBelumWaktunyaSebelumJam(): void
    {
        $this->assertFalse(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 07:59:00'), '08:00', null));
        $this->assertFalse(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 07:59:00'), '08:00', '2026-12-05'));
    }

    public function testPengingatJalanTepatPadaJamDanSesudahnya(): void
    {
        $this->assertTrue(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 08:00:00'), '08:00', '2026-12-05'));
        // Komputer baru menyala sesudah jam itu: pengingat hari ini tetap dibuat
        $this->assertTrue(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 14:30:00'), '08:00', '2026-12-05'));
        $this->assertTrue(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 14:30:00'), '08:00', null));
    }

    public function testPengingatTidakDiulangDiHariYangSama(): void
    {
        $this->assertFalse(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 08:01:00'), '08:00', '2026-12-06'));
        $this->assertFalse(PenjadwalWhatsapp::waktunyaPengingat(self::wib('2026-12-06 23:59:00'), '08:00', '2026-12-06'));
    }

    public function testJamDirapikan(): void
    {
        $this->assertSame('08:00', InfoKosModel::rapikanJam('8:00'));
        $this->assertSame('08:00', InfoKosModel::rapikanJam('08.00'));
        $this->assertSame('17:30', InfoKosModel::rapikanJam('17:30:00'));
        $this->assertSame('00:00', InfoKosModel::rapikanJam('0:0' . '0'));
        $this->assertNull(InfoKosModel::rapikanJam('24:00'));
        $this->assertNull(InfoKosModel::rapikanJam('12:60'));
        $this->assertNull(InfoKosModel::rapikanJam('pagi'));
        $this->assertNull(InfoKosModel::rapikanJam(''));
    }

    public function testJamKosongMemakaiBawaanDanJamSalahDitolak(): void
    {
        $dasar = ['lokasi' => 'Jl. Contoh 1', 'no_whatsapp' => '081200000001', 'jadwal_pengingat' => '7,3,1', 'batas_menginap_per_minggu' => '3'];

        $this->assertSame('08:00', InfoKosModel::normalisasi($dasar)['jam_pengingat']);
        $this->assertSame('17:30', InfoKosModel::normalisasi($dasar + ['jam_pengingat' => '17:30'])['jam_pengingat']);

        // Yang tidak masuk akal dibiarkan apa adanya, lalu ditolak aturan regex
        $salah = InfoKosModel::normalisasi($dasar + ['jam_pengingat' => '25:99'])['jam_pengingat'];
        $this->assertSame('25:99', $salah);
        $this->assertSame(0, preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $salah));
    }

    public function testPerangkatPutusDitandaiSementara(): void
    {
        $putus = WhatsappGateway::bacaJawaban('{"status":false,"reason":"request invalid on disconnected device"}', 200);
        $this->assertFalse($putus['ok']);
        $this->assertTrue($putus['sementara']);

        $this->assertFalse(WhatsappGateway::bacaJawaban('{"status":false,"reason":"token invalid"}', 200)['sementara']);
        $this->assertFalse(WhatsappGateway::bacaJawaban('{"status":true}', 200)['sementara']);
        $this->assertFalse(WhatsappGateway::bacaJawaban('<html>', 502)['sementara']);
    }

    public function testKirimUlangManualTetapLolosWalauKeteranganBerubah(): void
    {
        $kini = new DateTimeImmutable('2026-12-05 10:00:00');
        $lama = ['pesan' => 'Pengingat: tagihan', 'waktu_kirim' => '2026-11-01 08:00:00', 'status_tagihan' => 'belum_bayar'];

        $this->assertNotNull(WhatsappService::alasanLewati($lama + ['keterangan_wa' => 'Ditunda, dicoba lagi otomatis: x'], $kini, 3));
        $this->assertNull(WhatsappService::alasanLewati(
            $lama + ['keterangan_wa' => WhatsappService::ULANG_MANUAL . ' Ditunda, dicoba lagi otomatis: x'],
            $kini,
            3
        ));
    }
}
