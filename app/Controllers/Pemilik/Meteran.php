<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\InfoKosModel;
use App\Models\NotifikasiModel;
use App\Models\TagihanBulananModel;
use App\Models\TagihanModel;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Input meteran bulanan, dipisah per lantai (Kartu 6), diakses pemilik.
 *
 * Halaman: bulan dan tarif di atas, kartu air (satu meteran seluruh kos, diisi sekali), lalu tab lantai
 * yang berisi meteran listrik lantai itu dan detail tagihan per penghuni.
 * Listrik: tiap lantai punya meteran sendiri, biayanya dibagi penghuni lantai itu.
 * Air: biayanya dibagi seluruh penghuni. Air dicatat saat lantai pertama ditagih; sesudah itu kartu air terkunci.
 * Sampah: tarif tetap per penghuni dari Info Kos (bawaan Rp5.000), tidak diinput di sini.
 * Perhitungannya ada di TagihanBulananModel::terbitkanLantai().
 */
class Meteran extends BaseController
{
    protected $helpers = ['form', 'url', 'kos', 'tanggal'];

    /** GET /pemilik/meteran?periode=YYYY-MM&lantai=1|2 (bawaan: bulan lalu, lantai 1) */
    public function index()
    {
        $hariIni = TagihanModel::hariIni();
        $periode = (string) $this->request->getGet('periode');
        if (! TagihanBulananModel::periodeValid($periode) || $periode > substr($hariIni, 0, 7)) {
            $periode = TagihanBulananModel::periodeBulanLalu($hariIni);
        }
        $lantai = (string) $this->request->getGet('lantai') === '2' ? 2 : 1;

        $model     = model(TagihanBulananModel::class);
        $semua     = $model->sewaUntukPeriode($periode);
        $perLantai = [1 => [], 2 => []];
        foreach ($semua as $urutan => $b) {
            $b['posisi'] = $urutan;   // urutan di seluruh kos (nomor kamar), dipakai membagi sisa rupiah air
            $perLantai[(int) $b['lantai']][] = $b;
        }

        $info = model(InfoKosModel::class)->ambil();

        // Perkiraan biaya tamu menginap yang akan ikut tertagih bulan ini (yang belum punya tagihan)
        $tamu = model(\App\Models\KunjunganMenginapModel::class)->belumDitagih(
            array_map('intval', array_column($semua, 'id_sewa')),
            (new \DateTimeImmutable($periode . '-01'))->format('Y-m-t')
        );
        foreach ($perLantai as $l => $daftar) {
            foreach ($daftar as $i => $b) {
                $malam = $tamu[(int) $b['id_sewa']]['malam'] ?? 0;
                $perLantai[$l][$i]['malam_tamu'] = $malam;
                $perLantai[$l][$i]['biaya_tamu'] = \App\Libraries\PengunjungAturan::biaya($malam, (float) $info['tarif_menginap_per_hari']);
            }
        }

        return view('pemilik/meteran/form', [
            'judul'       => 'Input Meteran Bulanan',
            'periode'     => $periode,
            'periodeMaks' => substr($hariIni, 0, 7),
            'jatuhTempo'  => TagihanBulananModel::jatuhTempo($periode, $hariIni),
            'info'        => $info,
            'lantai'      => $lantai,
            'perLantai'   => $perLantai,
            'jumlahSemua' => count($semua),
            'airBulan'    => $model->biayaAir($periode),       // air seluruh kos bulan itu, atau null bila belum dicatat
            'sampahBulan' => $model->biayaSampah($periode),
            'tarifSampah' => (int) round($info['tarif_sampah_per_penghuni']),
        ]);
    }

    /**
     * POST /pemilik/meteran/simpan
     * Form berisi periode, lantai (dari tombol Buat Tagihan yang ditekan), listrik_awal_{lantai},
     * listrik_akhir_{lantai}, dan air_awal, air_akhir (air hanya dibaca bila air bulan itu belum tercatat). Satu kali simpan membuat tagihan semua penghuni di lantai itu,
     * atau tidak sama sekali.
     */
    public function simpan()
    {
        $hariIni = TagihanModel::hariIni();
        $periode = (string) $this->request->getPost('periode');
        if (! TagihanBulananModel::periodeValid($periode) || $periode > substr($hariIni, 0, 7)) {
            return redirect()->to('pemilik/meteran')->with('gagal', 'Bulan pemakaian tidak valid.');
        }

        $lantai = (int) $this->request->getPost('lantai');
        if (! in_array($lantai, [1, 2], true)) {
            return redirect()->to('pemilik/meteran?periode=' . $periode)->with('gagal', 'Lantai harus 1 atau 2.');
        }
        $kembali = 'pemilik/meteran?periode=' . $periode . '&lantai=' . $lantai;

        $model = model(TagihanBulananModel::class);
        $info  = model(InfoKosModel::class)->ambil();
        $air   = $model->biayaAir($periode);   // sudah tercatat oleh lantai lain: angka form diabaikan

        try {
            $meter = $this->bacaForm($info, $air === null, $lantai);

            $hasil = $model->terbitkanLantai($periode, $lantai, $meter, (int) round($info['tarif_sampah_per_penghuni']), $hariIni);
        } catch (DomainException | InvalidArgumentException $e) {
            return redirect()->to($kembali)->withInput()->with('gagal', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Input meteran lantai ' . $lantai . ' ' . $periode . ' gagal: ' . $e->getMessage());

            return redirect()->to($kembali)->withInput()
                ->with('gagal', 'Gagal menyimpan, tidak ada data yang berubah. Coba lagi.');
        }

        // Notifikasi dikirim setelah tagihan tersimpan. Kalau gagal, tagihan tetap sah dan hanya dicatat di log.
        $namaPeriode = TagihanModel::periode(['periode' => $periode, 'jenis_tagihan' => 'listrik_air']);
        foreach ($hasil['tagihan'] as $t) {
            try {
                model(NotifikasiModel::class)->kirim(
                    $t['id_pengguna'],
                    'tagihan',
                    'Tagihan listrik, air & sampah' . ($t['pengunjung'] > 0 ? ' + tamu menginap ' . $t['malam_tamu'] . ' malam' : '') . ' ' . $namaPeriode . ' kamar ' . $t['kamar'] . ' sebesar ' . rupiah($t['total'])
                    . ' jatuh tempo ' . tanggal_indonesia($t['tanggal_jatuh_tempo']) . '.',
                    $t['id_tagihan']
                );
            } catch (Throwable $e) {
                log_message('error', 'Notifikasi tagihan listrik_air ' . $t['id_tagihan'] . ' gagal: ' . $e->getMessage());
            }
        }

        $hasil['kwh'] = TagihanBulananModel::tampilSatuan($meter['listrik']['akhir100'] - $meter['listrik']['awal100']);
        $hasil['m3']  = $meter['air'] !== null
            ? TagihanBulananModel::tampilSatuan($meter['air']['akhir100'] - $meter['air']['awal100'])
            : TagihanBulananModel::tampilSatuan((int) round(((float) $air['meteran_akhir'] - (float) $air['meteran_awal']) * 100));
        $hasil['tarif_listrik'] = (float) $info['tarif_listrik_per_kwh'];
        $hasil['tarif_air']     = (float) $info['tarif_air_per_m3'];
        $hasil['tarif_sampah']  = (int) round($info['tarif_sampah_per_penghuni']);

        return redirect()->to($kembali)
            ->with('sukses', 'Tagihan Lantai ' . $lantai . ' dibuat untuk ' . count($hasil['tagihan']) . ' penghuni, total '
                . rupiah(array_sum(array_column($hasil['tagihan'], 'total'))) . '.')
            ->with('rincian_meteran', $hasil);
    }

    /**
     * Membaca dan memvalidasi isian form, lalu menghitung biaya listrik (dan air bila $bacaAir) satu bulan.
     * Meteran air tidak dibaca bila air bulan itu sudah tercatat oleh lantai lain.
     *
     * @return array{listrik: array, air: array|null} awal100, akhir100, dan biaya untuk tiap jenis
     *
     * @throws InvalidArgumentException bila ada isian yang salah
     */
    private function bacaForm(array $tarif, bool $bacaAir, int $lantai): array
    {
        $ambil = fn (string $kunci): string => trim((string) $this->request->getPost($kunci));

        $jenisDibaca = ['listrik' => ['tarif_listrik_per_kwh', 'Meter listrik']];
        if ($bacaAir) {
            $jenisDibaca['air'] = ['tarif_air_per_m3', 'Meter air'];
        }

        $meter = ['listrik' => null, 'air' => null];
        foreach ($jenisDibaca as $jenis => [$kolomTarif, $label]) {
            $angka = [];
            foreach (['awal' => $label . ' awal', 'akhir' => $label . ' akhir'] as $sisi => $nama) {
                // Listrik punya kolom per lantai (listrik_awal_1, listrik_akhir_2, ...), air satu untuk seluruh kos
                $kunci = $jenis === 'listrik' ? 'listrik_' . $sisi . '_' . $lantai : 'air_' . $sisi;
                $nilai = TagihanBulananModel::keSeratus($ambil($kunci));
                if ($nilai === null) {
                    throw new InvalidArgumentException($nama . ' harus berupa angka tidak negatif (maksimal 2 angka desimal).');
                }
                $angka[$sisi] = $nilai;
            }

            try {
                $hitung = TagihanBulananModel::hitungPemakaian($angka['awal'], $angka['akhir'], $tarif[$kolomTarif]);
            } catch (InvalidArgumentException) {
                throw new InvalidArgumentException($label . ' akhir tidak boleh lebih kecil daripada meter awal.');
            }
            $meter[$jenis] = [
                'awal100'  => $angka['awal'],
                'akhir100' => $angka['akhir'],
                'biaya'    => $hitung['biaya'],
            ];
        }

        return $meter;
    }
}
