<?php

namespace App\Commands;

use App\Libraries\PiketAturan;
use App\Libraries\PiketHarian;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Tugas piket harian: denda piket yang terlewat lalu pengingat piket hari ini dan besok.
 *
 *   php spark piket:harian                         pakai tanggal hari ini (WIB)
 *   php spark piket:harian --tanggal 2026-12-10    uji seolah-olah hari ini 10 Des 2026
 *   php spark piket:harian --coba                  tampilkan saja, tidak menyimpan
 *
 * Tidak perlu dijadwalkan terpisah bila `php spark wa:jalan` sudah berjalan,
 * karena penjadwal itu menjalankannya sekali sehari pada jam pengingat.
 */
class PiketHarianCommand extends BaseCommand
{
    protected $group       = 'Kos 15';
    protected $name        = 'piket:harian';
    protected $description = 'Denda piket yang terlewat, lalu pengingat piket hari ini (H) dan besok (H-1).';
    protected $usage       = 'piket:harian [--tanggal YYYY-MM-DD] [--coba]';
    protected $options     = [
        '--tanggal' => 'Tanggal uji (YYYY-MM-DD). Kosong = hari ini (WIB).',
        '--coba'    => 'Hanya tampilkan, tanpa menyimpan denda atau notifikasi.',
    ];

    public function run(array $params)
    {
        helper(['tanggal', 'kos']);
        $teks = CLI::getOption('tanggal') ?? $params['tanggal'] ?? null;
        $teks = is_string($teks) ? $teks : PiketAturan::hariIni();
        $coba = array_key_exists('coba', CLI::getOptions()) || array_key_exists('coba', $params);

        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $teks, new DateTimeZone(PiketAturan::ZONA_WAKTU));
        if ($tanggal === false || $tanggal->format('Y-m-d') !== $teks) {
            CLI::error('Format --tanggal salah. Contoh: --tanggal 2026-12-10');

            return EXIT_USER_INPUT;
        }

        try {
            $hasil = (new PiketHarian())->jalankan($tanggal, $coba);
        } catch (Throwable $e) {
            log_message('error', 'piket:harian gagal: ' . $e->getMessage());
            CLI::error('Piket harian gagal: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Tanggal: ' . $hasil['tanggal'] . ($coba ? ' (mode coba, tidak disimpan)' : ''), 'yellow');

        if ($hasil['galat_denda'] !== null) {
            CLI::error('Denda gagal: ' . $hasil['galat_denda']);
        }
        CLI::write('Denda ' . ($coba ? 'yang akan dibuat' : 'dibuat') . ': ' . count($hasil['denda']), 'green');
        foreach ($hasil['denda'] as $p) {
            CLI::write('  - ' . $p['nama'] . ', ' . $p['area'] . ', ' . $p['tanggal_piket'] . ': ' . rupiah($p['denda']));
        }

        CLI::write('Pengingat ' . ($coba ? 'yang akan dikirim' : 'dikirim') . ': ' . count($hasil['pengingat']['dikirim']), 'green');
        foreach ($hasil['pengingat']['dikirim'] as $r) {
            CLI::write('  - ' . $r['h'] . ' ' . $r['penghuni'] . ', ' . $r['area'] . ', ' . $r['tanggal']);
        }
        if ($hasil['pengingat']['dilewati'] !== []) {
            CLI::write('Dilewati, sudah diingatkan: ' . count($hasil['pengingat']['dilewati']), 'light_gray');
        }

        log_message('info', 'piket:harian {tgl}: {d} denda, {p} pengingat{coba}.', [
            'tgl'  => $hasil['tanggal'],
            'd'    => count($hasil['denda']),
            'p'    => count($hasil['pengingat']['dikirim']),
            'coba' => $coba ? ' (coba)' : '',
        ]);

        return EXIT_SUCCESS;
    }
}
