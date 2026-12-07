<?php

namespace App\Controllers\Penghuni;

use App\Controllers\BaseController;
use App\Libraries\NotifikasiService;
use App\Libraries\PengunjungAturan;
use App\Models\InfoKosModel;
use App\Models\KunjunganMenginapModel;
use App\Models\PengunjungModel;
use App\Models\TagihanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Pengunjung menginap untuk penghuni (KF-26, UC-26): daftar tamu dan catat kunjungan baru.
 * Route dilindungi filter 'peran:penghuni'. Kunjungan selalu dicari memakai id di session,
 * jadi penghuni tidak bisa melihat atau menghapus kunjungan orang lain.
 * Aturan tanggal dan batas per minggu ada di Libraries/PengunjungAturan.
 */
class Pengunjung extends BaseController
{
    protected $helpers = ['form', 'tanggal', 'kos'];

    /** GET /penghuni/pengunjung */
    public function index()
    {
        $idPengguna = (int) session('id_pengguna');
        $model      = model(KunjunganMenginapModel::class);
        $info       = model(InfoKosModel::class)->ambil();
        $hariIni    = TagihanModel::hariIni();
        $sewa       = $model->sewaAktifMilik($idPengguna);

        // Pemakaian minggu ini dan minggu depan per sewa, untuk kotak "sisa kuota"
        $senin      = PengunjungAturan::awalMinggu($hariIni);
        $seninDepan = (new \DateTimeImmutable($senin))->modify('+7 days')->format('Y-m-d');
        $kuota      = [];
        foreach ($sewa as $s) {
            $perMinggu            = PengunjungAturan::malamPerMinggu($model->milikSewa((int) $s['id_sewa']));
            $kuota[$s['id_sewa']] = ['ini' => $perMinggu[$senin] ?? 0, 'depan' => $perMinggu[$seninDepan] ?? 0];
        }

        return view('penghuni/pengunjung', [
            'judul'   => 'Pengunjung Menginap',
            'daftar'  => $model->milikPengguna($idPengguna),
            'sewa'    => $sewa,
            'kuota'   => $kuota,
            'batas'   => (int) $info['batas_menginap_per_minggu'],
            'tarif'   => (float) $info['tarif_menginap_per_hari'],
            'hariIni' => $hariIni,
        ]);
    }

    /** POST /penghuni/pengunjung */
    public function simpan(): RedirectResponse
    {
        $idPengguna = (int) session('id_pengguna');
        $model      = model(KunjunganMenginapModel::class);
        $hariIni    = TagihanModel::hariIni();
        $errors     = [];

        $sewaMilik = $model->sewaAktifMilik($idPengguna);
        $idSewa    = (int) ($this->request->getPost('id_sewa') ?: ($sewaMilik[0]['id_sewa'] ?? 0));
        $sewa      = null;
        foreach ($sewaMilik as $s) {
            if ((int) $s['id_sewa'] === $idSewa) {
                $sewa = $s;
            }
        }
        if ($sewa === null) {
            return redirect()->to('penghuni/pengunjung')->with('gagal', 'Kamu belum punya sewa aktif, jadi belum bisa mendaftarkan tamu.');
        }

        $nama      = trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('nama_pengunjung')));
        $hp        = PengunjungAturan::rapikanHp((string) $this->request->getPost('no_hp'));
        $masuk     = (string) $this->request->getPost('tanggal_masuk');
        $keluar    = (string) $this->request->getPost('tanggal_keluar');

        $panjang = mb_strlen($nama);
        if ($panjang < PengunjungAturan::NAMA_MIN || $panjang > PengunjungAturan::NAMA_MAKS) {
            $errors['nama_pengunjung'] = 'Nama tamu ' . PengunjungAturan::NAMA_MIN . ' sampai ' . PengunjungAturan::NAMA_MAKS . ' karakter.';
        }
        if ($hp === null) {
            $errors['no_hp'] = 'Nomor HP tamu tidak valid. Contoh: 081234567890.';
        }
        if ($errors !== []) {
            return redirect()->to('penghuni/pengunjung')->withInput()->with('errors', $errors);
        }

        // Tamu dengan nomor HP yang sama tidak boleh terdaftar pada malam yang sama, termasuk di kamar lain
        $lainTamu = $model->milikHpTamu($hp);
        $batas    = (int) model(InfoKosModel::class)->ambil()['batas_menginap_per_minggu'];

        $alasan = PengunjungAturan::alasanDitolak($masuk, $keluar, $hariIni, $sewa, $model->milikSewa($idSewa), $lainTamu, $batas);
        if ($alasan !== null) {
            return redirect()->to('penghuni/pengunjung')->withInput()->with('errors', ['tanggal' => $alasan]);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $idPengunjung = model(PengunjungModel::class)->cariAtauBuat($nama, $hp);
            $model->insert([
                'id_pengunjung'    => $idPengunjung,
                'id_sewa'          => $idSewa,
                'id_tagih_bulanan' => null,
                'tanggal_masuk'    => $masuk,
                'tanggal_keluar'   => $keluar,
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('insert kunjungan gagal');
            }
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Catat pengunjung gagal: ' . $e->getMessage());

            return redirect()->to('penghuni/pengunjung')->withInput()->with('gagal', 'Gagal menyimpan. Tidak ada data yang berubah, coba lagi.');
        }

        $malam = PengunjungAturan::malam($masuk, $keluar);
        try {
            (new NotifikasiService())->pengunjungBaru((string) session('nama'), (string) $sewa['nomor_kamar'], $nama, $masuk, $keluar, $malam);
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi pengunjung gagal: ' . $e->getMessage());
        }

        return redirect()->to('penghuni/pengunjung')->with('sukses', 'Tamu ' . $nama . ' terdaftar menginap ' . $malam
            . ' malam. Biayanya masuk tagihan listrik dan air bulan ' . preg_replace('/^\d+ /', '', tanggal_indonesia($keluar)) . '.');
    }

    /** POST /penghuni/pengunjung/{id}/batal : hanya sebelum tamu datang. */
    public function batal(int $id): RedirectResponse
    {
        $k = model(KunjunganMenginapModel::class)->cariMilik($id, (int) session('id_pengguna'));
        if ($k === null) {
            throw PageNotFoundException::forPageNotFound('Kunjungan tidak ditemukan.');
        }
        if (PengunjungAturan::status($k['tanggal_masuk'], $k['tanggal_keluar'], TagihanModel::hariIni()) !== 'akan_datang') {
            return redirect()->to('penghuni/pengunjung')->with('gagal', 'Kunjungan yang sudah dimulai tidak bisa dibatalkan. Hubungi pemilik bila ada kesalahan.');
        }

        try {
            if (! model(KunjunganMenginapModel::class)->hapusBelumDitagih($id)) {
                return redirect()->to('penghuni/pengunjung')->with('gagal', 'Kunjungan ini sudah masuk tagihan.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Batal kunjungan ' . $id . ' gagal: ' . $e->getMessage());

            return redirect()->to('penghuni/pengunjung')->with('gagal', 'Gagal membatalkan. Coba lagi.');
        }

        return redirect()->to('penghuni/pengunjung')->with('sukses', 'Kunjungan ' . $k['nama_pengunjung'] . ' dibatalkan.');
    }
}
