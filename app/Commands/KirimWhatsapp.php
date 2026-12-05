<?php

namespace App\Commands;

use App\Libraries\WhatsappGateway;
use App\Libraries\WhatsappService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Mengirim antrean WhatsApp:  php spark wa:kirim
 * Dijadwalkan tiap 5 menit lewat Task Scheduler (lihat README bagian WhatsApp Otomatis).
 */
class KirimWhatsapp extends BaseCommand
{
    protected $group       = 'Kos 15';
    protected $name        = 'wa:kirim';
    protected $description = 'Mengirim notifikasi yang menunggu di antrean WhatsApp.';
    protected $usage       = 'wa:kirim';

    public function run(array $params)
    {
        try {
            $hasil = (new WhatsappService())->prosesAntrean();
        } catch (Throwable $e) {
            log_message('error', 'wa:kirim gagal: ' . $e->getMessage());
            CLI::error('Antrean WhatsApp gagal diproses: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        if (! $hasil['siap']) {
            CLI::error('FONNTE_TOKEN di .env belum diisi. Pesan tetap menunggu.');

            return EXIT_ERROR;
        }

        CLI::write('Layanan: ' . WhatsappGateway::nama() . '. Terkirim: ' . $hasil['terkirim'] . ', gagal: ' . $hasil['gagal'] . ', ditunda: ' . $hasil['ditunda'] . '.');

        return EXIT_SUCCESS;
    }
}
