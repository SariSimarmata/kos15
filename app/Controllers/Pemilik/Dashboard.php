<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\LaporanPemilikModel;
use App\Models\PemesananModel;
use App\Models\TagihanModel;

/**
 * Dashboard pemilik (Kartu 10): ringkasan pemasukan bulan ini, tunggakan, okupansi, dan survei terdekat.
 * Route dilindungi filter 'peran:pemilik' di Routes.php.
 */
class Dashboard extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    public function index()
    {
        $hariIni = TagihanModel::hariIni();
        $bulan   = substr($hariIni, 0, 7);
        $laporan = model(LaporanPemilikModel::class);

        return view('pemilik/dashboard', [
            'judul'        => 'Dashboard',
            'hariIni'      => $hariIni,
            'bulan'        => $bulan,
            'pemasukan'    => $laporan->ringkasanPemasukan($bulan),
            'tunggakan'    => $laporan->ringkasanTunggakan($hariIni),
            'okupansi'     => $laporan->okupansi(),
            'pending'      => model(PemesananModel::class)->where('status_pengajuan', 'pending')->countAllResults(),
            'survei'       => $laporan->surveiTerdekat($hariIni, 5),
            'jumlahSurvei' => $laporan->jumlahSurvei($hariIni),
        ]);
    }
}
