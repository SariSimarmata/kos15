<?php

namespace App\Controllers\Penghuni;

use App\Controllers\BaseController;
use App\Libraries\AduanAturan;
use App\Libraries\NotifikasiService;
use App\Models\AduanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Aduan untuk penghuni (Kartu 7): kerusakan, kebisingan, ketidaknyamanan.
 * Route dilindungi filter 'peran:penghuni' di Config/Routes.php.
 *
 *   GET  penghuni/aduan              aduan kerusakan semua penghuni (hanya baca, TANPA pelapor)
 *   GET  penghuni/aduan/saya         semua aduan milik sendiri beserta statusnya
 *   GET  penghuni/aduan/baru         form aduan
 *   POST penghuni/aduan              simpan aduan
 *   GET  penghuni/aduan/{id}/foto    foto aduan (kerusakan, atau milik sendiri)
 *
 * Aduan kebisingan dan ketidaknyamanan tidak pernah dimuat untuk penghuni lain.
 */
class Aduan extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    /** GET /penghuni/aduan */
    public function index()
    {
        return view('penghuni/aduan/daftar', [
            'judul'  => 'Aduan',
            'mode'   => 'bersama',
            'daftar' => model(AduanModel::class)->bersama(),
        ]);
    }

    /** GET /penghuni/aduan/saya */
    public function saya()
    {
        return view('penghuni/aduan/daftar', [
            'judul'  => 'Aduan',
            'mode'   => 'saya',
            'daftar' => model(AduanModel::class)->milikPengguna((int) session('id_pengguna')),
        ]);
    }

    /** GET /penghuni/aduan/baru */
    public function baru()
    {
        return view('penghuni/aduan/form', [
            'judul' => 'Buat Aduan',
            'kamar' => model(AduanModel::class)->kamarAktif((int) session('id_pengguna')),
        ]);
    }

    /** POST /penghuni/aduan */
    public function simpan(): RedirectResponse
    {
        $idPengguna = (int) session('id_pengguna');
        $model      = model(AduanModel::class);

        $jenis     = (string) $this->request->getPost('jenis_aduan');
        $sub       = (string) $this->request->getPost('kategori');
        $deskripsi = trim((string) $this->request->getPost('deskripsi'));
        $galat     = [];

        if (! array_key_exists($jenis, AduanAturan::JENIS)) {
            $galat['jenis_aduan'] = 'Pilih jenis aduan.';
        }

        $panjang = mb_strlen($deskripsi);
        if ($deskripsi === '') {
            $galat['deskripsi'] = 'Isi aduan wajib diisi.';
        } elseif ($panjang < AduanAturan::DESKRIPSI_MIN) {
            $galat['deskripsi'] = 'Isi aduan minimal ' . AduanAturan::DESKRIPSI_MIN . ' karakter.';
        } elseif ($panjang > AduanAturan::DESKRIPSI_MAKS) {
            $galat['deskripsi'] = 'Isi aduan maksimal ' . AduanAturan::DESKRIPSI_MAKS . ' karakter.';
        }

        // Sub-kategori hanya untuk kerusakan. Jenis lain menyimpan NULL.
        $kategori = null;
        if ($jenis === AduanAturan::JENIS_UMUM) {
            if (! array_key_exists($sub, AduanAturan::SUBKATEGORI)) {
                $galat['kategori'] = 'Pilih jenis kerusakan.';
            } else {
                $kategori = $sub;
            }
        }

        // Foto: wajib untuk kerusakan, opsional untuk jenis lain. Tipe dibaca server dari isi file.
        $file      = $this->request->getFile('foto');
        $adaFoto   = $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE;
        if ($adaFoto) {
            if (! $file->isValid()) {
                $galat['foto'] = 'Foto gagal diunggah: ' . $file->getErrorString();
            } else {
                $alasan = AduanAturan::alasanFotoDitolak((string) $file->getMimeType(), (int) $file->getSize());
                if ($alasan === null && @getimagesize($file->getRealPath()) === false) {
                    $alasan = 'File harus berupa foto JPG, PNG, atau WebP.';
                }
                if ($alasan !== null) {
                    $galat['foto'] = $alasan;
                }
            }
        } elseif (AduanAturan::fotoWajib($jenis)) {
            $galat['foto'] = 'Foto wajib dilampirkan untuk aduan kerusakan.';
        }

        if ($galat !== []) {
            return redirect()->back()->withInput()->with('errors', $galat);
        }

        // Kamar dari sewa aktif. Kerusakan di fasilitas umum tidak terkait kamar.
        $kamar   = $model->kamarAktif($idPengguna);
        $idKamar = ($kamar !== null && $kategori !== AduanAturan::SUB_FASILITAS_UMUM) ? (int) $kamar['id_kamar'] : null;

        $namaFoto = null;
        if ($adaFoto) {
            $folder = WRITEPATH . AduanAturan::FOLDER;
            if (! is_dir($folder) && ! mkdir($folder, 0775, true) && ! is_dir($folder)) {
                log_message('error', 'Folder foto aduan tidak bisa dibuat: ' . $folder);

                return redirect()->back()->withInput()->with('gagal', 'Gagal menyimpan foto. Coba lagi.');
            }
            $namaFoto = $file->getRandomName();
        }

        try {
            if ($adaFoto) {
                $file->move($folder, $namaFoto);
            }

            $model->insert([
                'id_pengguna'  => $idPengguna,
                'id_kamar'     => $idKamar,
                'jenis_aduan'  => $jenis,
                'kategori'     => $kategori,
                'deskripsi'    => $deskripsi,
                'foto'         => $namaFoto,
                'tanggal_aduan' => kos_now()->format('Y-m-d H:i:s'),
                'status_aduan' => 'dilaporkan',
            ]);
            $idAduan = (int) $model->getInsertID();
        } catch (Throwable $e) {
            if ($namaFoto !== null) {
                @unlink(WRITEPATH . AduanAturan::FOLDER . $namaFoto);
            }
            log_message('error', 'Simpan aduan gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('gagal', 'Aduan gagal disimpan dan tidak ada data yang berubah. Coba lagi.');
        }

        // Aduan sudah tersimpan. Gagal kirim notifikasi tidak boleh membatalkannya.
        try {
            (new NotifikasiService())->aduanBaru(
                $idAduan,
                (string) session('nama'),
                $kamar['nomor_kamar'] ?? null,
                $jenis,
                $deskripsi
            );
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi aduan ' . $idAduan . ' gagal: ' . $e->getMessage());
        }

        return redirect()->to('penghuni/aduan/saya')->with('sukses', 'Aduan terkirim. Pemilik sudah diberi tahu.');
    }

    /** GET /penghuni/aduan/{id}/foto: hanya kerusakan, atau aduan milik sendiri. */
    public function foto(int $id)
    {
        $aduan = model(AduanModel::class)->cariUntukPenghuni($id, (int) session('id_pengguna'));
        $path  = $aduan === null ? '' : WRITEPATH . AduanAturan::FOLDER . basename((string) $aduan['foto']);
        if ($aduan === null || empty($aduan['foto']) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('Foto aduan tidak ditemukan.');
        }

        return $this->response
            ->setContentType((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path))
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($path));
    }
}
