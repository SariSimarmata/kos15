<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * TC-5: hak akses halaman piket. Filter peran menolak sebelum controller jalan,
 * jadi tes ini tidak menyentuh database.
 *
 * @internal
 */
final class HakAksesPiketTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const HALAMAN_PEMILIK  = ['pemilik/piket', 'pemilik/piket/tambah', 'pemilik/piket/1/ubah', 'pemilik/piket/1/foto'];
    private const HALAMAN_PENGHUNI = ['penghuni/piket', 'penghuni/piket/1/foto'];

    private function sebagai(string $peran): self
    {
        return $this->withSession(['logged_in' => true, 'role' => $peran, 'id_pengguna' => 99, 'nama' => 'Uji']);
    }

    public function testHalamanPiketHanyaUntukPeranYangSesuai(): void
    {
        // Tamu diarahkan ke login
        foreach ([...self::HALAMAN_PEMILIK, ...self::HALAMAN_PENGHUNI] as $url) {
            $hasil = $this->get($url);
            $this->assertTrue($hasil->isRedirect(), $url);
            $this->assertStringContainsString('login', $hasil->getRedirectUrl(), $url);
        }

        // Penghuni tidak boleh membuka halaman pemilik; pemilik tidak boleh membuka halaman penghuni
        foreach (self::HALAMAN_PEMILIK as $url) {
            $this->sebagai('penghuni')->get($url)->assertStatus(403);
        }
        foreach (self::HALAMAN_PENGHUNI as $url) {
            $this->sebagai('pemilik')->get($url)->assertStatus(403);
        }

        // Aksi ubah data juga dijaga: penghuni tidak bisa membuat jadwal, pemilik tidak bisa mengirim foto
        $this->sebagai('penghuni')->post('pemilik/piket/simpan')->assertStatus(403);
        $this->sebagai('pemilik')->post('penghuni/piket/1/foto')->assertStatus(403);
    }
}
