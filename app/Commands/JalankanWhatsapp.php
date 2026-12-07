<?php

namespace App\Commands;

use App\Libraries\PenjadwalWhatsapp;
use App\Libraries\WhatsappGateway;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Penjadwal WhatsApp otomatis:  php spark wa:jalan
 *
 * Biarkan terus berjalan (jendela terminal terbuka, atau klik jalankan_wa.bat) di samping `php spark serve`.
 * Tiap menit: membuat pengingat H-n pada jam yang diatur di Info Kos, lalu mengirim antrean WhatsApp.
 * Tidak perlu Task Scheduler. Bila lebih suka Task Scheduler, jadwalkan `wa:jalan --sekali` tiap 1 menit.
 */
class JalankanWhatsapp extends BaseCommand
{
    protected $group       = 'Kos 15';
    protected $name        = 'wa:jalan';
    protected $description = 'Penjadwal WhatsApp: pengingat tagihan pada jam yang diatur, lalu kirim antrean, tiap menit.';
    protected $usage       = 'wa:jalan [--sekali]';
    protected $options     = [
        '--sekali' => 'Satu putaran saja lalu berhenti (untuk Task Scheduler tiap 1 menit).',
    ];

    private const JEDA_DETIK = 60;

    public function run(array $params)
    {
        $sekali = array_key_exists('sekali', CLI::getOptions()) || in_array('--sekali', $params, true) || in_array('sekali', $params, true);

        CLI::write('Penjadwal WhatsApp Kos 15 (layanan: ' . WhatsappGateway::nama() . ').', 'green');
        if (! $sekali) {
            CLI::write('Biarkan jendela ini terbuka. Tekan Ctrl+C untuk berhenti.', 'light_gray');
        }

        $pertama = true;
        do {
            try {
                $hasil = (new PenjadwalWhatsapp())->tik();
                if ($pertama) {
                    CLI::write('Pengingat tagihan dikirim tiap hari pukul ' . $hasil['jam'] . ' WIB.');
                    $pertama = false;
                }
                $this->laporkan($hasil);
            } catch (Throwable $e) {
                log_message('error', 'wa:jalan: ' . $e->getMessage());
                CLI::error($this->stempel() . ' Gagal: ' . $e->getMessage());

                try {
                    db_connect()->reconnect();
                } catch (Throwable) {
                    // dicoba lagi pada putaran berikutnya
                }

                if ($sekali) {
                    return EXIT_ERROR;
                }
            }

            if ($sekali) {
                break;
            }
            sleep(self::JEDA_DETIK);
        } while (true);

        return EXIT_SUCCESS;
    }

    private function laporkan(array $hasil): void
    {
        if ($hasil['galat_pengingat'] !== null) {
            CLI::error($this->stempel() . ' Pengingat gagal dibuat: ' . $hasil['galat_pengingat'] . ' (dicoba lagi menit depan)');
        }
        if ($hasil['pengingat'] !== null) {
            CLI::write($this->stempel() . ' Pengingat dibuat: ' . count($hasil['pengingat']['dikirim'])
                . ', dilewati (sudah ada): ' . count($hasil['pengingat']['dilewati']) . '.', 'yellow');
        }
        if (($hasil['galat_piket'] ?? null) !== null) {
            CLI::error($this->stempel() . ' Piket harian gagal: ' . $hasil['galat_piket'] . ' (dicoba lagi menit depan)');
        }
        if (($hasil['piket'] ?? null) !== null) {
            CLI::write($this->stempel() . ' Piket harian: denda ' . count($hasil['piket']['denda'])
                . ', pengingat ' . count($hasil['piket']['pengingat']['dikirim']) . '.', 'yellow');
        }

        $a = $hasil['antrean'];
        if (! ($a['siap'] ?? true)) {
            CLI::error($this->stempel() . ' FONNTE_TOKEN di .env belum diisi. Pesan tetap menunggu.');

            return;
        }
        if (($a['terkirim'] ?? 0) + ($a['gagal'] ?? 0) + ($a['ditunda'] ?? 0) > 0) {
            CLI::write($this->stempel() . ' Antrean: terkirim ' . $a['terkirim'] . ', gagal ' . $a['gagal']
                . ', ditunda ' . ($a['ditunda'] ?? 0) . '.', ($a['gagal'] ?? 0) > 0 || ($a['ditunda'] ?? 0) > 0 ? 'red' : 'green');
        }
    }

    private function stempel(): string
    {
        return '[' . PenjadwalWhatsapp::sekarang()->format('d-m H:i:s') . ']';
    }
}
