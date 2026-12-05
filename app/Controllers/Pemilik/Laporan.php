<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\LaporanPemilikModel;
use App\Models\TagihanModel;

/**
 * Laporan pemilik (Kartu 10): pemasukan bulanan, tunggakan, dan okupansi kamar.
 * Route dilindungi filter 'peran:pemilik' di Routes.php.
 */
class Laporan extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    /** GET /pemilik/pemasukan?bulan=2026-11 */
    public function pemasukan()
    {
        $hariIni    = TagihanModel::hariIni();
        $bulanIni   = substr($hariIni, 0, 7);
        $bulan      = LaporanPemilikModel::bulanValid($this->request->getGet('bulan'), $hariIni);
        $laporan    = model(LaporanPemilikModel::class);
        $berikutnya = LaporanPemilikModel::geserBulan($bulan, 1);

        return view('pemilik/laporan/pemasukan', [
            'judul'      => 'Pemasukan',
            'bulan'      => $bulan,
            'bulanIni'   => $bulanIni,
            'sebelumnya' => LaporanPemilikModel::geserBulan($bulan, -1),
            'berikutnya' => $berikutnya <= $bulanIni ? $berikutnya : null,
            'ringkasan'  => $laporan->ringkasanPemasukan($bulan),
            'perMetode'  => $laporan->pemasukanPerMetode($bulan),
            'perJenis'   => $laporan->pemasukanPerJenis($bulan),
            'daftar'     => $laporan->daftarPemasukan($bulan),
            'enamBulan'  => $laporan->enamBulan($bulan),
        ]);
    }

    /** GET /pemilik/tunggakan */
    public function tunggakan()
    {
        $hariIni = TagihanModel::hariIni();
        $laporan = model(LaporanPemilikModel::class);
        $lantai  = TagihanModel::lantaiValid($this->request->getGet('lantai'));

        return view('pemilik/laporan/tunggakan', [
            'judul'     => 'Tunggakan',
            'hariIni'   => $hariIni,
            'lantai'    => $lantai,
            'perLantai' => $laporan->jumlahTunggakanPerLantai($hariIni),
            'daftar'    => $laporan->tunggakan($hariIni, $lantai),
            'ringkasan' => $laporan->ringkasanTunggakan($hariIni, $lantai),
        ]);
    }

    /** GET /pemilik/okupansi */
    public function okupansi()
    {
        $laporan = model(LaporanPemilikModel::class);

        return view('pemilik/laporan/okupansi', [
            'judul'     => 'Okupansi',
            'ringkasan' => $laporan->okupansi(),
            'kamar'     => $laporan->daftarKamarOkupansi(),
        ]);
    }
}
