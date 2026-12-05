<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Kartu 3: tamu yang menekan "Pesan Kamar" diarahkan ke Daftar. Filter peran menolak
 * sebelum controller jalan, jadi tes ini tidak menyentuh database.
 *
 * @internal
 */
final class PesanKamarTamuTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /** TC-25: tamu ke halaman Daftar dengan pesan singkat, tujuan kamar disimpan untuk setelah masuk. */
    public function testTamuDiarahkanKeDaftarDanKamarDiingat(): void
    {
        $hasil = $this->get('pemesanan/baru/5');

        $this->assertTrue($hasil->isRedirect());
        $this->assertStringContainsString('daftar', $hasil->getRedirectUrl());
        $this->assertStringNotContainsString('login', $hasil->getRedirectUrl());
        $this->assertStringContainsString('Daftar dulu', (string) session('gagal'));

        // Setelah daftar lalu masuk, Auth::attemptLogin memakai alamat ini
        $this->assertStringContainsString('pemesanan/baru/5', (string) session('redirect_url'));
    }

    /** Halaman lain yang wajib login tetap ke Masuk, bukan Daftar. */
    public function testHalamanLainTetapKeLogin(): void
    {
        $hasil = $this->get('notifikasi');

        $this->assertTrue($hasil->isRedirect());
        $this->assertStringContainsString('login', $hasil->getRedirectUrl());
    }
}
