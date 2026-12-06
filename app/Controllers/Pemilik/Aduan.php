<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Libraries\AduanAturan;
use App\Libraries\NotifikasiService;
use App\Models\AduanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Pemilik membaca aduan dan mengubah statusnya (Kartu 7).
 * Route dilindungi filter 'peran:pemilik' di Config/Routes.php.
 *
 *   GET  pemilik/aduan?status=...&jenis=...  daftar (dengan nama pelapor dan kamar)
 *   GET  pemilik/aduan/{id}                  detail dan form ubah status
 *   POST pemilik/aduan/{id}/status           dilaporkan -> diproses -> selesai
 *   GET  pemilik/aduan/{id}/foto             foto dari penghuni
 */
class Aduan extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    /** GET /pemilik/aduan */
    public function index()
    {
        $model = model(AduanModel::class);

        $status = (string) $this->request->getGet('status');
        if (! array_key_exists($status, AduanAturan::STATUS)) {
            $status = '';
        }
        $jenis = (string) $this->request->getGet('jenis');
        if (! array_key_exists($jenis, AduanAturan::JENIS)) {
            $jenis = '';
        }

        return view('pemilik/aduan/index', [
            'judul'  => 'Aduan',
            'status' => $status,
            'jenis'  => $jenis,
            'daftar' => $model->daftarPemilik($status, $jenis),
            'jumlah' => $model->hitungPerStatus(),
        ]);
    }

    /** GET /pemilik/aduan/{id} */
    public function detail(int $id)
    {
        $aduan = $this->cari($id);

        return view('pemilik/aduan/detail', [
            'judul'   => 'Detail Aduan',
            'aduan'   => $aduan,
            'berikut' => AduanAturan::statusBerikut($aduan['status_aduan']),
        ]);
    }

    /** POST /pemilik/aduan/{id}/status */
    public function ubahStatus(int $id): RedirectResponse
    {
        $aduan   = $this->cari($id);
        $dari    = (string) $aduan['status_aduan'];
        $kembali = 'pemilik/aduan/' . $id;

        $berikut = AduanAturan::statusBerikut($dari);
        if ($berikut === null) {
            return redirect()->to($kembali)->with('gagal', 'Aduan ini sudah selesai dan tidak bisa diubah lagi.');
        }

        // Status tujuan dari form harus persis satu langkah ke depan.
        $ke = (string) $this->request->getPost('status_aduan');
        if ($ke !== $berikut) {
            return redirect()->to($kembali)->with(
                'gagal',
                'Status hanya bisa maju satu langkah: ' . AduanAturan::STATUS[$dari] . ' lalu ' . AduanAturan::STATUS[$berikut] . '.'
            );
        }

        $tanggapan = trim((string) $this->request->getPost('tanggapan'));
        if ($ke === 'selesai' && $tanggapan === '') {
            return redirect()->to($kembali)->withInput()->with('gagal', 'Catatan wajib diisi saat menandai aduan selesai.');
        }
        if (mb_strlen($tanggapan) > AduanAturan::TANGGAPAN_MAKS) {
            return redirect()->to($kembali)->withInput()->with('gagal', 'Catatan maksimal ' . AduanAturan::TANGGAPAN_MAKS . ' karakter.');
        }
        if ($tanggapan === '') {
            $tanggapan = $aduan['tanggapan'] !== null ? (string) $aduan['tanggapan'] : null;
        }

        $sekarang = kos_now()->format('Y-m-d H:i:s');
        try {
            $berubah = model(AduanModel::class)->ubahStatus($id, $dari, $ke, $tanggapan, $sekarang);
        } catch (Throwable $e) {
            log_message('error', 'Ubah status aduan ' . $id . ' gagal: ' . $e->getMessage());

            return redirect()->to($kembali)->with('gagal', 'Status gagal diubah dan tidak ada data yang berubah. Coba lagi.');
        }

        if (! $berubah) {
            return redirect()->to($kembali)->with('gagal', 'Status aduan sudah diubah oleh orang lain. Muat ulang halaman ini.');
        }

        // Status sudah berubah. Gagal kirim notifikasi tidak boleh membatalkannya.
        try {
            (new NotifikasiService())->aduanStatusBerubah((int) $aduan['id_pengguna'], $id, (string) $aduan['deskripsi'], $ke);
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi status aduan ' . $id . ' gagal: ' . $e->getMessage());
        }

        return redirect()->to($kembali)->with('sukses', 'Status aduan menjadi ' . mb_strtolower(AduanAturan::STATUS[$ke]) . '.');
    }

    /** GET /pemilik/aduan/{id}/foto */
    public function foto(int $id)
    {
        $aduan = $this->cari($id);
        $path  = WRITEPATH . AduanAturan::FOLDER . basename((string) $aduan['foto']);
        if (empty($aduan['foto']) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('Foto aduan tidak ditemukan.');
        }

        return $this->response
            ->setContentType((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path))
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($path));
    }

    private function cari(int $id): array
    {
        $aduan = model(AduanModel::class)->cariLengkap($id);
        if ($aduan === null) {
            throw PageNotFoundException::forPageNotFound('Aduan tidak ditemukan.');
        }

        return $aduan;
    }
}
