<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\LaporanPemilikModel;
use App\Models\TagihanModel;

/**
 * Daftar pengajuan survei untuk pemilik (Kartu 10).
 * Beda dengan App\Controllers\Survei yang dipakai calon penghuni (form survei tanpa login).
 */
class Survei extends BaseController
{
    protected $helpers = ['tanggal', 'kos'];

    /** GET /pemilik/survei?filter=akan_datang|lewat|semua */
    public function index()
    {
        $filter = (string) $this->request->getGet('filter');
        if (! array_key_exists($filter, LaporanPemilikModel::FILTER_SURVEI)) {
            $filter = 'akan_datang';
        }

        $hariIni = TagihanModel::hariIni();
        $laporan = model(LaporanPemilikModel::class);

        return view('pemilik/survei/index', [
            'judul'  => 'Pengajuan Survei',
            'filter' => $filter,
            'jumlah' => $laporan->jumlahSurvei($hariIni),
            'daftar' => $laporan->daftarSurvei($filter, $hariIni),
        ]);
    }
}
