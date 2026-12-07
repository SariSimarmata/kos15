<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Libraries\NotifikasiService;
use App\Libraries\PiketAturan;
use App\Libraries\PiketBergilir;
use App\Libraries\PiketPemeriksaan;
use App\Models\PiketModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Throwable;

/**
 * Jadwal piket oleh pemilik (Kartu 8): buat, ubah, dan lihat foto bukti.
 * Route dilindungi filter 'peran:pemilik' di Config/Routes.php. Semua aksi ubah memakai POST + CSRF.
 * Terima/tolak foto (Kartu 9); aturan dendanya ada di Libraries/PiketPemeriksaan.
 */
class Piket extends BaseController
{
    protected $helpers = ['form', 'url', 'tanggal', 'kos'];

    /** GET /pemilik/piket?status=terjadwal|menunggu_konfirmasi|selesai|terlambat */
    public function index()
    {
        $model  = model(PiketModel::class);
        $status = (string) $this->request->getGet('status');
        if (! array_key_exists($status, PiketAturan::STATUS)) {
            $status = '';
        }

        return view('pemilik/piket/index', [
            'judul'  => 'Piket',
            'status' => $status,
            'daftar' => $model->daftarPemilik($status),
            'jumlah' => $model->hitungPerStatus(),
        ]);
    }

    /** GET /pemilik/piket/tambah */
    public function tambah()
    {
        return view('pemilik/piket/form', [
            'judul' => 'Tambah Jadwal Piket',
            'item'  => ['id_sewa' => '', 'area' => '', 'tanggal_piket' => PiketAturan::hariIni()],
            'sewa'  => model(PiketModel::class)->sewaAktif(),
            'ubah'  => false,
        ]);
    }

    /** POST /pemilik/piket/simpan */
    public function simpan(): RedirectResponse
    {
        $kembali = $this->validasi(true, null);
        if (is_string($kembali)) {
            return redirect()->back()->withInput()->with('errors', $this->validator?->getErrors() ?: ['sewa' => $kembali]);
        }
        [$sewa, $area, $tanggal] = $kembali;

        try {
            $berhasil = model(PiketModel::class)->insert([
                'id_sewa'       => (int) $sewa['id_sewa'],
                'area'          => $area,
                'tanggal_piket' => $tanggal,
                'status_piket'  => 'terjadwal',
            ]);
            if ($berhasil === false) {
                throw new \RuntimeException('insert piket ditolak model');
            }
        } catch (Throwable $e) {
            log_message('error', 'Tambah piket gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('gagal', 'Gagal menyimpan. Tidak ada data yang berubah, coba lagi.');
        }

        $this->beriTahuPenghuni((int) $sewa['id_pengguna'], $area, $tanggal);

        return redirect()->to('pemilik/piket')->with('sukses', 'Jadwal piket ' . $sewa['nama'] . ' berhasil dibuat.');
    }

    /** GET /pemilik/piket/{id}/ubah */
    public function ubah(int $id)
    {
        $piket = $this->cari($id);
        if (! PiketAturan::bolehUbahJadwal($piket['status_piket'])) {
            return redirect()->to('pemilik/piket')->with('gagal', 'Jadwal yang fotonya sudah dikirim tidak bisa diubah.');
        }

        return view('pemilik/piket/form', [
            'judul' => 'Ubah Jadwal Piket',
            'item'  => $piket,
            'sewa'  => model(PiketModel::class)->sewaAktif(),
            'ubah'  => true,
        ]);
    }

    /** POST /pemilik/piket/{id}/perbarui */
    public function perbarui(int $id): RedirectResponse
    {
        $piket = $this->cari($id);
        if (! PiketAturan::bolehUbahJadwal($piket['status_piket'])) {
            return redirect()->to('pemilik/piket')->with('gagal', 'Jadwal yang fotonya sudah dikirim tidak bisa diubah.');
        }

        $kembali = $this->validasi(false, $piket);
        if (is_string($kembali)) {
            return redirect()->back()->withInput()->with('errors', $this->validator?->getErrors() ?: ['sewa' => $kembali]);
        }
        [$sewa, $area, $tanggal] = $kembali;

        try {
            // Syarat status ikut di WHERE: jika penghuni sempat mengirim foto, ubah jadwal tidak menimpa.
            $db = db_connect();
            $db->table('piket')->where('id_piket', $id)->where('status_piket', 'terjadwal')->update([
                'id_sewa'       => (int) $sewa['id_sewa'],
                'area'          => $area,
                'tanggal_piket' => $tanggal,
            ]);
            if ($db->affectedRows() === 0 && ($piket['id_sewa'] != $sewa['id_sewa'] || $piket['area'] !== $area || $piket['tanggal_piket'] !== $tanggal)) {
                return redirect()->to('pemilik/piket')->with('gagal', 'Jadwal tidak diubah karena penghuni baru saja mengirim foto.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Ubah piket ' . $id . ' gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('gagal', 'Gagal menyimpan. Tidak ada data yang berubah, coba lagi.');
        }

        $berubah = $piket['id_sewa'] != $sewa['id_sewa'] || $piket['area'] !== $area || $piket['tanggal_piket'] !== $tanggal;
        if ($berubah) {
            $this->beriTahuPenghuni((int) $sewa['id_pengguna'], $area, $tanggal);
        }

        return redirect()->to('pemilik/piket')->with('sukses', 'Jadwal piket berhasil diperbarui.');
    }

    // ------------------------------------------------------------------
    //  Jadwal bergilir otomatis
    // ------------------------------------------------------------------

    /** GET /pemilik/piket/bergilir */
    public function bergilir()
    {
        $besok = (new \DateTimeImmutable(PiketAturan::hariIni()))->modify('+1 day')->format('Y-m-d');

        return view('pemilik/piket/bergilir', [
            'judul'  => 'Jadwal Piket Bergilir',
            'input'  => [
                'tanggal_mulai' => $besok,
                'jumlah_hari'   => 7,
                'hari'          => array_keys(PiketBergilir::NAMA_HARI),
                'area'          => array_map(static fn ($l) => implode("\n", $l), PiketBergilir::AREA_BAWAAN),
            ],
            'rencana' => null,
            'errors'  => [],
        ]);
    }

    /** POST /pemilik/piket/bergilir/pratinjau : tampilkan susunan tanpa menyimpan. */
    public function bergilirPratinjau()
    {
        [$input, $errors] = $this->bacaInputBergilir();

        return view('pemilik/piket/bergilir', [
            'judul'   => 'Jadwal Piket Bergilir',
            'input'   => $input,
            'rencana' => $errors === [] ? $this->rencanaBergilir($input) : null,
            'errors'  => $errors,
        ]);
    }

    /** POST /pemilik/piket/bergilir/simpan : susun ulang dari input yang sama lalu simpan. */
    public function bergilirSimpan(): RedirectResponse
    {
        [$input, $errors] = $this->bacaInputBergilir();
        if ($errors !== []) {
            return redirect()->to('pemilik/piket/bergilir')->with('gagal', implode(' ', $errors));
        }

        $rencana = $this->rencanaBergilir($input);
        if ($rencana['jadwal'] === []) {
            return redirect()->to('pemilik/piket')->with('gagal', 'Tidak ada jadwal baru. Semua area pada tanggal itu sudah terjadwal atau belum ada penghuni aktif.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            foreach ($rencana['jadwal'] as $j) {
                $db->table('piket')->insert([
                    'id_sewa'       => $j['id_sewa'],
                    'area'          => $j['area'],
                    'tanggal_piket' => $j['tanggal'],
                    'status_piket'  => 'terjadwal',
                ]);
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('insert jadwal bergilir gagal');
            }
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Simpan jadwal bergilir gagal: ' . $e->getMessage());

            return redirect()->to('pemilik/piket/bergilir')->with('gagal', 'Gagal menyimpan. Tidak ada jadwal yang dibuat, coba lagi.');
        }

        // Satu notifikasi per penghuni berisi semua jadwalnya, supaya WhatsApp tidak banjir.
        $perOrang = [];
        foreach ($rencana['jadwal'] as $j) {
            $perOrang[$j['id_pengguna']][] = $j;
        }
        foreach ($perOrang as $idPengguna => $daftar) {
            try {
                (new NotifikasiService())->piketBergilir((int) $idPengguna, $daftar);
            } catch (Throwable $e) {
                log_message('error', 'Notifikasi jadwal bergilir gagal: ' . $e->getMessage());
            }
        }

        return redirect()->to('pemilik/piket')->with('sukses', count($rencana['jadwal']) . ' jadwal piket bergilir dibuat untuk '
            . count($perOrang) . ' penghuni.');
    }

    /** POST /pemilik/piket/{id}/hapus : hanya jadwal yang belum dikirimi foto. */
    public function hapus(int $id): RedirectResponse
    {
        $piket = $this->cari($id);
        if (! PiketAturan::bolehUbahJadwal($piket['status_piket'])) {
            return redirect()->to('pemilik/piket')->with('gagal', 'Jadwal yang fotonya sudah dikirim atau sudah didenda tidak bisa dihapus.');
        }

        try {
            if (! model(PiketModel::class)->hapusTerjadwal($id)) {
                return redirect()->to('pemilik/piket')->with('gagal', 'Jadwal tidak dihapus karena penghuni baru saja mengirim foto.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Hapus piket ' . $id . ' gagal: ' . $e->getMessage());

            return redirect()->to('pemilik/piket')->with('gagal', 'Gagal menghapus. Tidak ada data yang berubah, coba lagi.');
        }

        // Penghuni hanya diberi tahu jika jadwalnya belum lewat.
        if ($piket['tanggal_piket'] >= PiketAturan::hariIni()) {
            try {
                (new NotifikasiService())->piketDibatalkan((int) $piket['id_pengguna'], (string) $piket['area'], (string) $piket['tanggal_piket']);
            } catch (Throwable $e) {
                log_message('error', 'Notifikasi hapus piket gagal: ' . $e->getMessage());
            }
        }

        return redirect()->to('pemilik/piket')->with('sukses', 'Jadwal piket ' . $piket['nama'] . ' tanggal '
            . tanggal_indonesia($piket['tanggal_piket']) . ' dihapus.');
    }

    /**
     * Baca dan periksa input form bergilir.
     *
     * @return array{0: array, 1: list<string>} [input yang sudah dirapikan, daftar galat]
     */
    private function bacaInputBergilir(): array
    {
        $errors = [];
        $mulai  = (string) $this->request->getPost('tanggal_mulai');
        $jumlah = (int) $this->request->getPost('jumlah_hari');
        $hari   = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->request->getPost('hari')),
            static fn ($h) => $h >= 1 && $h <= 7
        )));
        sort($hari);

        $area = [];
        foreach (array_keys(PiketBergilir::KELOMPOK) as $k) {
            $area[$k] = (string) $this->request->getPost('area_' . $k);
        }

        $cek = \DateTimeImmutable::createFromFormat('!Y-m-d', $mulai);
        if ($cek === false || $cek->format('Y-m-d') !== $mulai) {
            $errors[] = 'Tanggal mulai tidak valid.';
        } elseif ($mulai < PiketAturan::hariIni()) {
            $errors[] = 'Tanggal mulai tidak boleh sebelum hari ini.';
        }
        if ($jumlah < 1 || $jumlah > PiketBergilir::HARI_MAKS) {
            $errors[] = 'Lama jadwal 1 sampai ' . PiketBergilir::HARI_MAKS . ' hari.';
        }
        if ($hari === []) {
            $errors[] = 'Pilih minimal satu hari piket.';
        }

        $adaArea = false;
        foreach ($area as $k => $teks) {
            $daftar = PiketBergilir::uraiArea($teks);
            if (count($daftar) > PiketBergilir::AREA_MAKS_PER) {
                $errors[] = 'Area ' . mb_strtolower(PiketBergilir::KELOMPOK[$k]) . ' maksimal ' . PiketBergilir::AREA_MAKS_PER . '.';
            }
            foreach ($daftar as $a) {
                $panjang = mb_strlen($a);
                if ($panjang < PiketAturan::AREA_MIN || $panjang > PiketAturan::AREA_MAKS) {
                    $errors[] = 'Nama area "' . $a . '" harus ' . PiketAturan::AREA_MIN . ' sampai ' . PiketAturan::AREA_MAKS . ' karakter.';
                }
            }
            $adaArea = $adaArea || $daftar !== [];
        }
        if (! $adaArea) {
            $errors[] = 'Isi minimal satu area.';
        }

        return [['tanggal_mulai' => $mulai, 'jumlah_hari' => $jumlah, 'hari' => $hari, 'area' => $area], $errors];
    }

    /** Susun jadwal dari input (tanpa menyimpan). */
    private function rencanaBergilir(array $input): array
    {
        $tanggal = PiketBergilir::tanggal($input['tanggal_mulai'], $input['jumlah_hari'], $input['hari']);
        $area    = array_map([PiketBergilir::class, 'uraiArea'], $input['area']);
        if ($tanggal === []) {
            return ['jadwal' => [], 'dilewati' => [], 'kosong' => [], 'tanggal' => []];
        }

        $model = model(PiketModel::class);
        $awal  = $tanggal[0];
        $akhir = $tanggal[count($tanggal) - 1];
        [$sudahAda, $sibuk] = $model->jadwalDalamRentang($awal, $akhir);

        return PiketBergilir::susun(
            $tanggal,
            $area,
            $model->penghuniBergilir($awal, $akhir),
            $model->terakhirPerArea($awal),
            $sudahAda,
            $sibuk
        ) + ['tanggal' => $tanggal];
    }

    /** POST /pemilik/piket/{id}/terima */
    public function terima(int $id): RedirectResponse
    {
        return $this->periksa(static function () use ($id): string {
            (new PiketPemeriksaan())->terima($id);

            return 'Foto diterima. Piket selesai.';
        });
    }

    /** POST /pemilik/piket/{id}/tolak : catatan wajib. */
    public function tolak(int $id): RedirectResponse
    {
        $catatan = trim((string) $this->request->getPost('catatan'));
        if (mb_strlen($catatan) > 200) {
            return redirect()->to('pemilik/piket')->with('gagal', 'Catatan maksimal 200 karakter.');
        }

        return $this->periksa(static fn (): string => (new PiketPemeriksaan())->tolak($id, $catatan)
            ? 'Foto ditolak. Penghuni bisa mengirim ulang hari ini.'
            : 'Foto ditolak. Hari piket sudah lewat, tagihan denda dibuat.');
    }

    private function periksa(callable $aksi): RedirectResponse
    {
        try {
            return redirect()->to('pemilik/piket')->with('sukses', $aksi());
        } catch (DomainException $e) {
            return redirect()->to('pemilik/piket')->with('gagal', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Periksa piket gagal: ' . $e->getMessage());

            return redirect()->to('pemilik/piket')->with('gagal', 'Gagal menyimpan. Tidak ada data yang berubah, coba lagi.');
        }
    }

    /** GET /pemilik/piket/{id}/foto: foto bukti, hanya untuk pemilik. */
    public function foto(int $id)
    {
        $piket = $this->cari($id);
        $path  = WRITEPATH . PiketAturan::FOLDER . basename((string) $piket['foto_piket']);
        if (empty($piket['foto_piket']) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('Foto piket tidak ditemukan.');
        }

        return $this->response
            ->setContentType((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path))
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($path));
    }

    /**
     * Validasi form jadwal.
     *
     * @return array{0: array, 1: string, 2: string}|string  [sewa aktif, area, tanggal] atau pesan galat
     */
    private function validasi(bool $baru, ?array $lama): array|string
    {
        $aturan = [
            'id_sewa'       => 'required|is_natural_no_zero',
            'area'          => 'required|min_length[' . PiketAturan::AREA_MIN . ']|max_length[' . PiketAturan::AREA_MAKS . ']',
            'tanggal_piket' => 'required|valid_date[Y-m-d]',
        ];
        $pesan = [
            'id_sewa'       => ['required' => 'Pilih penghuni.', 'is_natural_no_zero' => 'Penghuni tidak dikenali.'],
            'area'          => [
                'required'   => 'Area piket wajib diisi.',
                'min_length' => 'Area piket minimal ' . PiketAturan::AREA_MIN . ' karakter.',
                'max_length' => 'Area piket maksimal ' . PiketAturan::AREA_MAKS . ' karakter.',
            ],
            'tanggal_piket' => ['required' => 'Tanggal piket wajib diisi.', 'valid_date' => 'Tanggal piket tidak valid.'],
        ];
        if (! $this->validate($aturan, $pesan)) {
            return 'Data tidak valid.';
        }

        $tanggal = (string) $this->request->getPost('tanggal_piket');
        // Tanggal lampau hanya ditolak bila tanggalnya baru atau diubah (jadwal lama yang tidak diubah boleh disimpan ulang)
        if ($tanggal < PiketAturan::hariIni() && ($baru || $tanggal !== $lama['tanggal_piket'])) {
            $this->validator->setError('tanggal_piket', 'Tanggal piket tidak boleh sebelum hari ini.');

            return 'Tanggal tidak valid.';
        }

        $sewa = model(PiketModel::class)->cariSewaAktif((int) $this->request->getPost('id_sewa'));
        if ($sewa === null) {
            $this->validator->setError('id_sewa', 'Penghuni tidak ditemukan atau sewanya belum aktif.');

            return 'Penghuni tidak valid.';
        }

        return [$sewa, trim((string) $this->request->getPost('area')), $tanggal];
    }

    /** Notifikasi ke penghuni. Gagal kirim tidak boleh membatalkan jadwal yang sudah tersimpan. */
    private function beriTahuPenghuni(int $idPenghuni, string $area, string $tanggal): void
    {
        try {
            (new NotifikasiService())->piketDijadwalkan($idPenghuni, $area, $tanggal);
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi jadwal piket gagal: ' . $e->getMessage());
        }
    }

    /** @return array<string, mixed> */
    private function cari(int $id): array
    {
        $piket = model(PiketModel::class)->cariLengkap($id);
        if ($piket === null) {
            throw PageNotFoundException::forPageNotFound('Jadwal piket tidak ditemukan.');
        }

        return $piket;
    }
}
