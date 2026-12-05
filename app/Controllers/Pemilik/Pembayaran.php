<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\LaporanPemilikModel;
use App\Models\NotifikasiModel;
use App\Models\PembayaranModel;

/**
 * Pantau Pembayaran pemilik (menu sidebar "Pantau Pembayaran").
 *
 *   GET pemilik/pembayaran?status=&metode=&bulan=&cari=&page_pembayaran=
 *
 * Menampilkan semua pembayaran penghuni (QRIS dan tunai) beserta statusnya, lengkap dengan
 * ringkasan bulan berjalan. Hanya membaca data; konfirmasi tunai tetap di menu Konfirmasi Tunai.
 * Peran pemilik dijaga filter 'peran:pemilik' di Routes.php.
 */
class Pembayaran extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    private const PER_HALAMAN = 15;

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        if (! array_key_exists($status, PembayaranModel::FILTER_STATUS)) {
            $status = 'semua';
        }
        $metode = (string) $this->request->getGet('metode');
        if (! array_key_exists($metode, PembayaranModel::FILTER_METODE)) {
            $metode = 'semua';
        }

        $cari  = mb_substr(trim((string) $this->request->getGet('cari')), 0, 100);
        $bulan = (string) $this->request->getGet('bulan');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) !== 1) {
            $bulan = ''; // kosong = semua bulan
        }

        $sekarang = NotifikasiModel::sekarangWib();
        $bulanIni = substr($sekarang, 0, 7);
        $halaman  = max(1, (int) $this->request->getGet('page_pembayaran'));

        $model = model(PembayaranModel::class);
        [$daftar, $total] = $model->daftarPemilik($sekarang, $status, $metode, $cari, $bulan, self::PER_HALAMAN, $halaman);

        // Pilihan bulan: bulan berjalan dan bulan yang punya pembayaran
        $pilihanBulan = array_values(array_unique(array_merge([$bulanIni], $model->bulanTersedia())));
        rsort($pilihanBulan);
        if ($bulan !== '' && ! in_array($bulan, $pilihanBulan, true)) {
            $pilihanBulan[] = $bulan;
            rsort($pilihanBulan);
        }

        $pager = service('pager');
        $pager->store('pembayaran', $halaman, self::PER_HALAMAN, $total);

        return view('pemilik/pembayaran/index', [
            'judul'        => 'Pantau Pembayaran',
            'daftar'       => $daftar,
            'total'        => $total,
            'status'       => $status,
            'metode'       => $metode,
            'cari'         => $cari,
            'bulan'        => $bulan,
            'bulanIni'     => $bulanIni,
            'pilihanBulan' => $pilihanBulan,
            'sekarang'     => $sekarang,
            'ringkasan'    => $model->ringkasanPemilik($sekarang, $bulanIni),
            'perStatus'    => $model->jumlahPerStatus($sekarang, $metode, $cari, $bulan),
            'perMetode'    => $model->jumlahPerMetode($sekarang, $status, $cari, $bulan),
            'pager'        => $pager,
            'halaman'      => $halaman,
            'perHalaman'   => self::PER_HALAMAN,
        ]);
    }
}
