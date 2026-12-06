<?php

namespace App\Commands;

use App\Libraries\PiketAturan;
use App\Libraries\PiketPemeriksaan;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DateTimeImmutable;
use Throwable;

/**
 * Perintah harian denda piket (Kartu 9).
 *
 *   php spark piket:denda                         pakai tanggal hari ini (WIB)
 *   php spark piket:denda --tanggal 2026-12-13    uji seolah-olah hari ini 13 Des 2026
 *   php spark piket:denda --coba                  tampilkan saja, tidak menyimpan
 */
class DendaPiket extends BaseCommand
{
    protected $group       = 'Kos 15';
    protected $name        = 'piket:denda';
    protected $description = 'Membuat tagihan denda untuk piket yang terlewat tanpa foto.';
    protected $usage       = 'piket:denda [--tanggal YYYY-MM-DD] [--coba]';

    public function run(array $params)
    {
        helper(['tanggal', 'kos']);
        $tanggal = CLI::getOption('tanggal') ?? PiketAturan::hariIni();
        $coba    = array_key_exists('coba', CLI::getOptions()) || array_key_exists('coba', $params);

        $cek = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $tanggal);
        if ($cek === false || $cek->format('Y-m-d') !== $tanggal) {
            CLI::error('Format --tanggal salah. Contoh: --tanggal 2026-12-13');

            return EXIT_USER_INPUT;
        }

        try {
            $hasil = (new PiketPemeriksaan())->dendaTerlewat($tanggal, $coba);
        } catch (Throwable $e) {
            log_message('error', 'piket:denda gagal: ' . $e->getMessage());
            CLI::error('Denda piket gagal: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Tanggal: ' . $tanggal . ($coba ? ' (mode coba, tidak disimpan)' : ''), 'yellow');
        foreach ($hasil as $p) {
            CLI::write('- ' . $p['nama'] . ', ' . $p['area'] . ', ' . $p['tanggal_piket'] . ': ' . rupiah($p['denda']));
        }
        CLI::write(count($hasil) . ($coba ? ' piket akan didenda.' : ' denda dibuat.'), 'green');

        return EXIT_SUCCESS;
    }
}
