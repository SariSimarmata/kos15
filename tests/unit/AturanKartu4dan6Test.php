<?php

use App\Models\PemesananModel;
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
}
