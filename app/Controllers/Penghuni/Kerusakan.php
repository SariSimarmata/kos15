<?php

namespace App\Controllers\Penghuni;

use App\Controllers\BaseController;
use App\Libraries\NotifikasiService;
use App\Models\LaporanKerusakanModel;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Aduan untuk penghuni (kerusakan, kebisingan, kekhawatiran, lainnya).
 * Route dilindungi filter 'peran:penghuni' di Config/Routes.php.
 *
 *   GET  penghuni/kerusakan          aduan bersama (hanya kategori kerusakan, hanya baca, TANPA nama pelapor)
 *   GET  penghuni/kerusakan/saya     laporan milik penghuni yang login
 *   GET  penghuni/kerusakan/baru     form laporan
 *   POST penghuni/kerusakan/simpan   simpan laporan
 *
 * Pelapor dan kamar tidak pernah dibaca dari form: pelapor = akun yang login (session),
 * kamar = kamar dari sewa aktifnya.
 */
class Kerusakan extends BaseController
{
    protected $helpers = ['form', 'url', 'tanggal', 'kos'];

    /** GET /penghuni/kerusakan */
    public function index()
    {
        return view('penghuni/kerusakan/daftar', [
            'judul'   => 'Aduan',
            'mode'    => 'bersama',
            'laporan' => model(LaporanKerusakanModel::class)->bersama(),
        ]);
    }

    /** GET /penghuni/kerusakan/saya */
    public function saya()
    {
        return view('penghuni/kerusakan/daftar', [
            'judul'   => 'Aduan',
            'mode'    => 'saya',
            'laporan' => model(LaporanKerusakanModel::class)->milikPengguna((int) session('id_pengguna')),
        ]);
    }

    /** GET /penghuni/kerusakan/baru */
    public function baru()
    {
        return view('penghuni/kerusakan/form', [
            'judul' => 'Buat Aduan',
            'kamar' => model(LaporanKerusakanModel::class)->kamarAktif((int) session('id_pengguna')),
        ]);
    }

    /** POST /penghuni/kerusakan/simpan */
    public function simpan(): RedirectResponse
    {
        $model      = model(LaporanKerusakanModel::class);
        $idPengguna = (int) session('id_pengguna');

        // Kamar dari sewa aktif. Isian "kamar" dari form (kalau ada) diabaikan.
        $kamar = $model->kamarAktif($idPengguna);
        if ($kamar === null) {
            return redirect()->to('penghuni/kerusakan/baru')
                ->with('gagal', 'Aduan hanya bisa dibuat oleh penghuni dengan sewa aktif.');
        }

        $galat = [];
        if (! $this->validate(LaporanKerusakanModel::aturanLaporan(), LaporanKerusakanModel::pesanLaporan())) {
            $galat = $this->validator->getErrors();
        }

        $foto      = $this->request->getFile('foto');
        $galatFoto = LaporanKerusakanModel::galatFoto($foto, false); // foto boleh kosong
        if ($galatFoto !== null) {
            $galat['foto'] = $galatFoto;
        }

        if ($galat !== []) {
            return redirect()->back()->withInput()->with('errors', $galat);
        }

        $deskripsi = trim((string) $this->request->getPost('deskripsi'));
        $kategori  = (string) $this->request->getPost('kategori');
        $namaFoto  = null;

        try {
            if ($foto !== null && $foto->getError() !== UPLOAD_ERR_NO_FILE) {
                $namaFoto = LaporanKerusakanModel::simpanFoto($foto);
            }

            $berhasil = $model->insert([
                'id_pengguna'      => $idPengguna,
                'kategori'         => $kategori,
                'deskripsi'        => $deskripsi,
                'foto'             => $namaFoto,
                'tanggal_lapor'    => kos_now()->format('Y-m-d H:i:s'),
                'status_perbaikan' => 'dilaporkan',
            ]);
            if ($berhasil === false) {
                throw new \RuntimeException('insert laporan ditolak model');
            }
            $idLaporan = (int) $model->getInsertID();
        } catch (Throwable $e) {
            // Laporan gagal disimpan: jangan tinggalkan foto yatim di folder
            LaporanKerusakanModel::hapusFoto($namaFoto);
            log_message('error', 'Simpan aduan gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()
                ->with('gagal', 'Aduan gagal disimpan dan tidak ada data yang berubah. Coba lagi.');
        }

        // Notifikasi ke pemilik. Kalau gagal, laporan tetap tersimpan.
        try {
            (new NotifikasiService())->laporanKerusakan(
                $idLaporan,
                (string) session('nama'),
                (string) $kamar['nomor_kamar'],
                $deskripsi,
                $kategori
            );
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi aduan ' . $idLaporan . ' gagal: ' . $e->getMessage());
        }

        return redirect()->to('penghuni/kerusakan/saya')
            ->with('sukses', 'Aduan dari kamar ' . $kamar['nomor_kamar'] . ' terkirim. Pemilik sudah diberi tahu.');
    }
}
