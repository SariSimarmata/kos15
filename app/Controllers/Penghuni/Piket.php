<?php

namespace App\Controllers\Penghuni;

use App\Controllers\BaseController;
use App\Libraries\NotifikasiService;
use App\Libraries\PiketAturan;
use App\Models\PiketModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Piket untuk penghuni (Kartu 8): lihat jadwal sendiri dan kirim foto bukti dari kamera.
 * Route dilindungi filter 'peran:penghuni'. Piket selalu dicari memakai id di session,
 * jadi penghuni tidak bisa membuka atau mengirim foto untuk piket orang lain.
 */
class Piket extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    /** GET /penghuni/piket */
    public function index()
    {
        return view('penghuni/piket', [
            'judul'   => 'Piket',
            'daftar'  => model(PiketModel::class)->milikPengguna((int) session('id_pengguna')),
            'hariIni' => PiketAturan::hariIni(),
        ]);
    }

    /** POST /penghuni/piket/{id}/foto */
    public function unggah(int $id): RedirectResponse
    {
        $idPengguna = (int) session('id_pengguna');
        $model      = model(PiketModel::class);
        $piket      = $model->cariMilik($id, $idPengguna);
        if ($piket === null) {
            throw PageNotFoundException::forPageNotFound('Jadwal piket tidak ditemukan.');
        }

        // Waktu dari SERVER, dipakai untuk cek hari piket dan untuk dicatat. Tidak ada waktu dari form/ponsel.
        $sekarang = kos_now();

        $alasan = PiketAturan::alasanTidakBolehUnggah($piket['tanggal_piket'], $piket['status_piket'], $sekarang);
        if ($alasan !== null) {
            return redirect()->to('penghuni/piket')->with('gagal', $alasan);
        }

        $file = $this->request->getFile('foto');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to('penghuni/piket')->with('gagal', 'Ambil foto dengan kamera terlebih dahulu.');
        }
        if (! $file->isValid()) {
            return redirect()->to('penghuni/piket')->with('gagal', 'Foto gagal diunggah: ' . $file->getErrorString());
        }

        // Tipe dibaca server dari isi file. Isinya juga harus benar-benar gambar.
        $alasan = PiketAturan::alasanFotoDitolak($file->getMimeType(), (int) $file->getSize());
        if ($alasan === null && @getimagesize($file->getRealPath()) === false) {
            $alasan = 'File harus berupa foto JPG, PNG, atau WebP.';
        }
        if ($alasan !== null) {
            return redirect()->to('penghuni/piket')->with('gagal', $alasan);
        }

        $folder = WRITEPATH . PiketAturan::FOLDER;
        if (! is_dir($folder) && ! mkdir($folder, 0775, true) && ! is_dir($folder)) {
            log_message('error', 'Folder foto piket tidak bisa dibuat: ' . $folder);

            return redirect()->to('penghuni/piket')->with('gagal', 'Gagal menyimpan foto. Coba lagi.');
        }

        $namaBaru = $file->getRandomName();
        try {
            $file->move($folder, $namaBaru);
            $waktu = $sekarang->format('Y-m-d H:i:s');

            if (! $model->catatFoto($id, $namaBaru, $waktu)) {
                // Kiriman lain sudah masuk lebih dulu (klik ganda): buang file ini
                @unlink($folder . $namaBaru);

                return redirect()->to('penghuni/piket')->with('gagal', 'Foto piket ini sudah dikirim.');
            }
        } catch (Throwable $e) {
            @unlink($folder . $namaBaru);
            log_message('error', 'Kirim foto piket ' . $id . ' gagal: ' . $e->getMessage());

            return redirect()->to('penghuni/piket')->with('gagal', 'Gagal menyimpan foto. Tidak ada data yang berubah, coba lagi.');
        }

        // Foto sudah tersimpan. Gagal kirim notifikasi tidak boleh membatalkannya.
        try {
            (new NotifikasiService())->piketFotoMasuk((string) $piket['nama'], (string) $piket['nomor_kamar'], (string) $piket['area'], $waktu);
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi foto piket ' . $id . ' gagal: ' . $e->getMessage());
        }

        return redirect()->to('penghuni/piket')->with('sukses', 'Foto piket terkirim. Menunggu konfirmasi pemilik.');
    }

    /** GET /penghuni/piket/{id}/foto: foto milik sendiri. */
    public function foto(int $id)
    {
        $piket = model(PiketModel::class)->cariMilik($id, (int) session('id_pengguna'));
        $path  = $piket === null ? '' : WRITEPATH . PiketAturan::FOLDER . basename((string) $piket['foto_piket']);
        if ($piket === null || empty($piket['foto_piket']) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('Foto piket tidak ditemukan.');
        }

        return $this->response
            ->setContentType((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path))
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($path));
    }
}
