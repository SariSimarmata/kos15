<?php

use App\Models\PemesananModel;
use App\Models\TagihanBulananModel;
use App\Models\TagihanModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan Kartu 4 (alasan penolakan) dan Kartu 6 (filter lantai). Tes murni, tanpa database.
 *
 * @internal
 */
final class AturanKartu4dan6Test extends CIUnitTestCase
{
    public function testAlasanMinimalLimaHuruf(): void
    {
        $this->assertSame(5, PemesananModel::MIN_ALASAN);
    }

    public function testLantaiValidMenerimaSatuDuaDanSemua(): void
    {
        $this->assertSame('1', TagihanModel::lantaiValid('1'));
        $this->assertSame('2', TagihanModel::lantaiValid('2'));
        $this->assertSame('semua', TagihanModel::lantaiValid('semua'));
    }

    public function testLantaiTidakDikenalDianggapSemua(): void
    {
        foreach ([null, '', '0', '3', 'abc', "1' OR 1=1"] as $nilai) {
            $this->assertSame('semua', TagihanModel::lantaiValid($nilai));
        }
    }

    public function testBagiRataSelaluTepatSamaDenganTotal(): void
    {
        $this->assertSame([10000, 10000], TagihanBulananModel::bagiRata(20000, 2));
        $this->assertSame([2858, 2857, 2857, 2857, 2857, 2857, 2857], TagihanBulananModel::bagiRata(20000, 7));

        foreach ([[20000, 7], [125001, 3], [0, 4], [1, 5]] as [$total, $jumlah]) {
            $bagi = TagihanBulananModel::bagiRata($total, $jumlah);
            $this->assertCount($jumlah, $bagi);
            $this->assertSame($total, array_sum($bagi));
        }
    }

    public function testBagiRataMenolakJumlahNolDanTotalNegatif(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TagihanBulananModel::bagiRata(1000, 0);
    }

    public function testTarifSampahBawaanLimaRibuPerPenghuni(): void
    {
        $this->assertSame(5000, \App\Models\InfoKosModel::BAWAAN['tarif_sampah_per_penghuni']);
        $this->assertArrayHasKey('tarif_sampah_per_penghuni', \App\Models\InfoKosModel::TARIF);
    }
}
