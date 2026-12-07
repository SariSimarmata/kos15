<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Libraries\NotifikasiService;
use App\Models\InfoKosModel;
use App\Models\KunjunganMenginapModel;
use App\Models\TagihanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Pengunjung menginap untuk pemilik: pantau semua tamu dan hapus kunjungan yang salah.
 * Route dilindungi filter 'peran:pemilik'. Biaya tamu ditagih otomatis saat Input Meteran.
 */
class Pengunjung extends BaseController
{
    protected $helpers = ['form', 'tanggal', 'kos'];

    public const FILTER = [
        ''              => 'Semua',
        'menginap'      => 'Sedang menginap',
        'akan_datang'   => 'Akan datang',
        'selesai'       => 'Selesai',
        'belum_ditagih' => 'Belum ditagih',
    ];

    /** GET /pemilik/pengunjung?filter=... */
    public function index()
    {
        $filter = (string) $this->request->getGet('filter');
        if (! array_key_exists($filter, self::FILTER)) {
            $filter = '';
        }
        $hariIni = TagihanModel::hariIni();
        $model   = model(KunjunganMenginapModel::class);
        $info    = model(InfoKosModel::class)->ambil();

        return view('pemilik/pengunjung/index', [
            'judul'   => 'Pengunjung Menginap',
            'filter'  => $filter,
            'daftar'  => $model->daftarPemilik($filter, $hariIni),
            'jumlah'  => $model->hitungPemilik($hariIni),
            'hariIni' => $hariIni,
            'tarif'   => (float) $info['tarif_menginap_per_hari'],
            'batas'   => (int) $info['batas_menginap_per_minggu'],
        ]);
    }

    /** POST /pemilik/pengunjung/{id}/hapus : hanya yang belum ditagih, alasan wajib. */
    public function hapus(int $id): RedirectResponse
    {
        $model = model(KunjunganMenginapModel::class);
        $k     = $model->cariLengkap($id);
        if ($k === null) {
            throw PageNotFoundException::forPageNotFound('Kunjungan tidak ditemukan.');
        }
        $alasan = trim((string) $this->request->getPost('alasan'));
        if ($alasan === '' || mb_strlen($alasan) > 200) {
            return redirect()->back()->with('gagal', 'Alasan hapus wajib diisi, maksimal 200 karakter.');
        }
        if ($k['id_tagih_bulanan'] !== null) {
            return redirect()->back()->with('gagal', 'Kunjungan yang sudah masuk tagihan tidak bisa dihapus.');
        }

        try {
            if (! $model->hapusBelumDitagih($id)) {
                return redirect()->back()->with('gagal', 'Kunjungan ini baru saja masuk tagihan, jadi tidak dihapus.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Hapus kunjungan ' . $id . ' gagal: ' . $e->getMessage());

            return redirect()->back()->with('gagal', 'Gagal menghapus. Tidak ada data yang berubah, coba lagi.');
        }

        try {
            (new NotifikasiService())->pengunjungDihapus((int) $k['id_pengguna'], (string) $k['nama_pengunjung'], (string) $k['tanggal_masuk'], $alasan);
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi hapus kunjungan gagal: ' . $e->getMessage());
        }

        return redirect()->back()->with('sukses', 'Kunjungan ' . $k['nama_pengunjung'] . ' (kamar ' . $k['nomor_kamar'] . ') dihapus.');
    }
}
