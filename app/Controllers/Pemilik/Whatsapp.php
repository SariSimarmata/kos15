<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Libraries\PenjadwalWhatsapp;
use App\Libraries\WhatsappGateway;
use App\Libraries\WhatsappService;
use App\Models\NotifikasiModel;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Halaman pemilik "WhatsApp Otomatis": pantau antrean, kirim sekarang, kirim ulang yang gagal.
 * Route dilindungi filter 'peran:pemilik'; POST dilindungi CSRF.
 */
class Whatsapp extends BaseController
{
    protected $helpers = ['tanggal'];

    private const STATUS = ['menunggu', 'terkirim', 'gagal'];

    /** GET pemilik/whatsapp?status=menunggu|terkirim|gagal */
    public function index()
    {
        $filter = (string) $this->request->getGet('status');
        $filter = in_array($filter, self::STATUS, true) ? $filter : 'semua';

        $jumlah = [];
        foreach (self::STATUS as $s) {
            $jumlah[$s] = model(NotifikasiModel::class)->where('status_wa', $s)->countAllResults();
        }

        $model = model(NotifikasiModel::class);
        $model->select('notifikasi.*, pengguna.nama, pengguna.no_hp')
            ->join('pengguna', 'pengguna.id_pengguna = notifikasi.id_pengguna');
        $filter === 'semua'
            ? $model->where('status_wa IS NOT NULL', null, false)
            : $model->where('status_wa', $filter);

        return view('pemilik/whatsapp/index', [
            'judul'   => 'WhatsApp Otomatis',
            'pesan'   => $model->orderBy('id_notifikasi', 'DESC')->paginate(15),
            'pager'   => $model->pager,
            'filter'  => $filter,
            'jumlah'  => $jumlah,
            'gateway' => WhatsappGateway::nama(),
            'siap'    => (new WhatsappGateway())->siap(),
            'aktif'   => filter_var(env('WHATSAPP_AKTIF', true), FILTER_VALIDATE_BOOLEAN),
            'aturan'  => config('Whatsapp')->kirim,
            'jadwal'  => (new PenjadwalWhatsapp())->status(),
        ]);
    }

    /** POST pemilik/whatsapp/kirim */
    public function kirim(): RedirectResponse
    {
        try {
            $hasil = (new WhatsappService())->prosesAntrean();
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp: ' . $e->getMessage());

            return redirect()->to('pemilik/whatsapp')->with('gagal', 'Antrean belum bisa diproses. Coba lagi.');
        }

        if (! $hasil['siap']) {
            return redirect()->to('pemilik/whatsapp')->with('gagal', 'FONNTE_TOKEN di .env belum diisi. Pesan tetap menunggu.');
        }

        return redirect()->to('pemilik/whatsapp')
            ->with($hasil['ditunda'] > 0 ? 'gagal' : 'sukses', 'Antrean diproses: ' . $hasil['terkirim'] . ' terkirim, ' . $hasil['gagal'] . ' gagal'
                . ($hasil['ditunda'] > 0 ? ', ' . $hasil['ditunda'] . ' ditunda karena WhatsApp di Fonnte sedang putus (cek status Connected di dashboard Fonnte, akan dicoba lagi otomatis)' : '') . '.');
    }

    /** POST pemilik/whatsapp/{id}/ulang */
    public function ulang(int $idNotifikasi): RedirectResponse
    {
        return (new WhatsappService())->kirimUlang($idNotifikasi)
            ? redirect()->to('pemilik/whatsapp?status=menunggu')->with('sukses', 'Pesan masuk antrean lagi.')
            : redirect()->to('pemilik/whatsapp')->with('gagal', 'Hanya pesan gagal yang bisa dikirim ulang.');
    }
}
