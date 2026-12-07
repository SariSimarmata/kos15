<?php

namespace App\Models;

use App\Libraries\PengunjungAturan;
use CodeIgniter\Model;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Model tabel `tagihan_bulanan`
 * Rincian tagihan listrik, air, sampah, dan pengunjung per bulan.
 *
 * Tagihan listrik_air (Kartu 9) HANYA dibuat lewat terbitkan(), supaya satu sewa tidak bisa
 * punya dua tagihan untuk bulan yang sama. Pengunci utamanya adalah UNIQUE (id_sewa, periode)
 * di database; pemeriksaan di PHP hanya untuk pesan yang jelas.
 * Semua nominal disimpan sebagai angka bulat rupiah. Aturan jatuh tempo ada di README bagian 13.
 */
class TagihanBulananModel extends Model
{
    protected $table            = 'tagihan_bulanan';
    protected $primaryKey       = 'id_tagih_bulanan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_sewa',
        'id_tagihan',
        'periode',
        'tagihan_listrik',
        'tagihan_air',
        'tagihan_sampah',
        'tagihan_pengunjung',
    ];

    // Tabel tidak memiliki kolom created_at / updated_at
    protected $useTimestamps = false;

    /** Tagihan listrik dan air jatuh tempo pada tanggal ini di bulan setelah periode pemakaian. */
    public const TANGGAL_JATUH_TEMPO = 25;

    /** Bila tanggal itu sudah terlewat saat tagihan dibuat, jatuh tempo = hari ini + sekian hari. */
    public const HARI_MINIMAL = 3;

    // ------------------------------------------------------------------
    //  Aturan hitung (murni, tanpa database)
    // ------------------------------------------------------------------

    /**
     * Angka meteran dari form menjadi bilangan bulat "per seratus" (maksimal 2 angka desimal),
     * supaya hitungan tidak terkena kesalahan pembulatan angka pecahan.
     * "1250" -> 125000, "1250,5" -> 125050. Mengembalikan null bila formatnya salah.
     */
    public static function keSeratus(?string $teks): ?int
    {
        $teks = str_replace(',', '.', trim((string) $teks));
        if (! preg_match('/^\d{1,8}(\.\d{1,2})?$/', $teks)) {
            return null;
        }

        return (int) round(((float) $teks) * 100);
    }

    /**
     * Biaya pemakaian = (meter akhir - meter awal) x tarif, dibulatkan ke rupiah terdekat
     * (setengah ke atas). Contoh: 60 kWh x Rp1.500 = Rp90.000.
     *
     * @param int       $awal100  meter awal, bilangan "per seratus" (lihat keSeratus)
     * @param int       $akhir100 meter akhir, bilangan "per seratus"
     * @param float|int|string $tarif tarif per satuan (kolom DECIMAL(12,2) dari info_kos)
     *
     * @return array{pemakaian100: int, biaya: int}
     *
     * @throws InvalidArgumentException bila meter akhir lebih kecil daripada meter awal
     */
    public static function hitungPemakaian(int $awal100, int $akhir100, $tarif): array
    {
        if ($akhir100 < $awal100) {
            throw new InvalidArgumentException('Meter akhir tidak boleh lebih kecil daripada meter awal.');
        }

        $pemakaian100 = $akhir100 - $awal100;
        $tarif100     = (int) round(((float) $tarif) * 100);
        // (pemakaian100/100) x (tarif100/100) = pemakaian100 x tarif100 / 10000, dibulatkan setengah ke atas
        $biaya = intdiv($pemakaian100 * $tarif100 * 2 + 10000, 20000);

        return ['pemakaian100' => $pemakaian100, 'biaya' => $biaya];
    }

    /**
     * Membagi $total rupiah ke $jumlah orang secara adil dan tepat: hasilnya bilangan bulat dan
     * jumlahnya selalu sama dengan $total. Sisa pembagian (1 rupiah per orang) diberikan ke orang
     * pertama dan seterusnya. Contoh: 20000 dibagi 7 = 2858, 2857, 2857, 2857, 2857, 2857, 2857.
     *
     * @return list<int>
     */
    public static function bagiRata(int $total, int $jumlah): array
    {
        if ($total < 0) {
            throw new InvalidArgumentException('Total yang dibagi tidak boleh negatif.');
        }
        if ($jumlah < 1) {
            throw new InvalidArgumentException('Jumlah penghuni minimal 1.');
        }

        $dasar = intdiv($total, $jumlah);
        $sisa  = $total % $jumlah;
        $hasil = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $hasil[] = $dasar + ($i < $sisa ? 1 : 0);
        }

        return $hasil;
    }

    /** Bilangan "per seratus" untuk tampilan: 6000 -> "60", 6050 -> "60,5", 6005 -> "60,05". */
    public static function tampilSatuan(int $seratus): string
    {
        $teks = number_format($seratus / 100, 2, ',', '.');

        return rtrim(rtrim($teks, '0'), ',');
    }

    /** Periode berformat YYYY-MM yang sah (bulan 01 sampai 12). */
    public static function periodeValid(?string $periode): bool
    {
        return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $periode);
    }

    /** Bulan sebelum $hariIni (Y-m-d), format YYYY-MM. Bawaan periode di form. */
    public static function periodeBulanLalu(string $hariIni): string
    {
        return (new DateTimeImmutable(substr($hariIni, 0, 7) . '-01'))->modify('-1 month')->format('Y-m');
    }

    /**
     * Jatuh tempo tagihan listrik dan air untuk satu periode pemakaian.
     *   dasar = tanggal 25 bulan setelah periode (contoh Okt 2026 -> 25 Nov 2026)
     *   paling cepat = hari ini + 3 hari, supaya penghuni tidak menerima tagihan yang sudah telat
     * Hasilnya yang lebih akhir dari keduanya.
     */
    public static function jatuhTempo(string $periode, string $hariIni): string
    {
        $bulanDepan = (new DateTimeImmutable($periode . '-01'))->modify('+1 month');
        $dasar      = $bulanDepan->format('Y-m-') . sprintf('%02d', self::TANGGAL_JATUH_TEMPO);
        $tercepat = (new DateTimeImmutable($hariIni))->modify('+' . self::HARI_MINIMAL . ' days')->format('Y-m-d');

        return max($dasar, $tercepat);
    }

    // ------------------------------------------------------------------
    //  Query halaman input bulanan
    // ------------------------------------------------------------------

    /**
     * Sewa aktif yang masa sewanya mencakup sebagian dari bulan $periode, lengkap dengan
     * rincian tagihan bulan itu bila sudah dibuat (kolom `id_tagih_bulanan` terisi).
     * `sampah_terakhir` = biaya sampah bulan terakhir yang pernah ditagihkan, dipakai sebagai isian awal form.
     */
    public function sewaUntukPeriode(string $periode): array
    {
        $awalBulan  = $periode . '-01';
        $akhirBulan = (new DateTimeImmutable($awalBulan))->format('Y-m-t');

        return $this->db->table('sewa s')
            ->select('s.id_sewa, s.tanggal_mulai, s.tanggal_berakhir, m.id_pengguna, p.nama AS nama_penghuni, '
                . 'k.nomor_kamar, k.lantai, tb.id_tagih_bulanan, tb.tagihan_listrik, tb.tagihan_air, tb.tagihan_sampah, tb.tagihan_pengunjung, '
                . 'tb.id_tagihan, '
                . '(SELECT x.tagihan_sampah FROM tagihan_bulanan x WHERE x.id_sewa = s.id_sewa '
                . 'ORDER BY x.periode DESC LIMIT 1) AS sampah_terakhir', false)
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna p', 'p.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->join('tagihan_bulanan tb', 'tb.id_sewa = s.id_sewa AND tb.periode = ' . $this->db->escape($periode . '-01'), 'left', false)
            ->where('s.status_sewa', 'aktif')
            ->where('s.tanggal_mulai <=', $akhirBulan)
            ->where('s.tanggal_berakhir >=', $awalBulan)
            ->orderBy('k.nomor_kamar', 'ASC')
            ->get()->getResultArray();
    }

    // ------------------------------------------------------------------
    //  Pembuat tagihan listrik_air
    // ------------------------------------------------------------------

    /**
     * Membuat tagihan jenis listrik_air beserta rinciannya (tagihan_bulanan) untuk satu sewa dan satu bulan.
     * Keduanya disimpan dalam satu transaksi: gagal salah satu, tidak ada yang tersimpan.
     *
     * Urutan: baris tagihan_bulanan dimasukkan DULU. Kunci UNIQUE (id_sewa, periode) langsung
     * menolak kalau bulan itu sudah ada (termasuk dua permintaan yang datang bersamaan).
     *
     * @return array{id_tagihan: int, jumlah_tagihan: int, tanggal_jatuh_tempo: string}
     *
     * @throws DomainException   aturan bisnis dilanggar (sewa tidak aktif, bulan sudah ditagih, total nol)
     * @throws RuntimeException  penyimpanan ke database gagal
     */
    public function terbitkan(int $idSewa, string $periode, int $listrik, int $air, int $sampah, ?string $hariIni = null): array
    {
        $hariIni ??= TagihanModel::hariIni();

        if (! self::periodeValid($periode)) {
            throw new DomainException('Periode harus berformat tahun-bulan, misalnya 2026-10.');
        }
        if ($listrik < 0 || $air < 0 || $sampah < 0) {
            throw new DomainException('Nominal tagihan tidak boleh negatif.');
        }
        $akhirBulan = (new DateTimeImmutable($periode . '-01'))->format('Y-m-t');
        $kunjungan  = model(KunjunganMenginapModel::class);
        $tamuSewa   = $kunjungan->belumDitagih([$idSewa], $akhirBulan)[$idSewa] ?? ['id' => [], 'malam' => 0];
        $biayaTamu  = PengunjungAturan::biaya($tamuSewa['malam'], (float) model(InfoKosModel::class)->ambil()['tarif_menginap_per_hari']);

        $total = $listrik + $air + $sampah + $biayaTamu;
        if ($total <= 0) {
            throw new DomainException('Total tagihan nol, tidak ada yang perlu ditagihkan.');
        }

        $db = $this->db;

        $sewa = $this->sewaUntukPeriodeSatu($idSewa, $periode);
        if ($sewa === null) {
            throw new DomainException('Sewa tidak ditemukan, belum aktif, atau masa sewanya tidak mencakup bulan ini.');
        }
        if ($this->sudahAda($idSewa, $periode)) {
            throw new DomainException('Tagihan listrik dan air bulan ini untuk penghuni tersebut sudah dibuat.');
        }

        $jatuhTempo = self::jatuhTempo($periode, $hariIni);
        $db->transStart();

        try {
            $idBulanan = $this->insert([
                'id_sewa'            => $idSewa,
                'id_tagihan'         => null,
                'periode'            => $periode . '-01', // kolom DATE, selalu tanggal 1
                'tagihan_listrik'    => $listrik,
                'tagihan_air'        => $air,
                'tagihan_sampah'     => $sampah,
                'tagihan_pengunjung' => $biayaTamu,
            ]);
            if ($idBulanan === false || (int) $idBulanan < 1) {
                throw new RuntimeException('Gagal menyimpan rincian tagihan bulanan.');
            }
            if ($kunjungan->tautkan($tamuSewa['id'], (int) $idBulanan) !== count($tamuSewa['id'])) {
                throw new RuntimeException('Kunjungan tamu berubah saat tagihan dibuat. Coba lagi.');
            }

            $tagihan  = model(TagihanModel::class);
            $idTagihan = $tagihan->insert([
                'id_sewa'             => $idSewa,
                'jenis_tagihan'       => 'listrik_air',
                'jumlah_tagihan'      => $total,
                'tanggal_jatuh_tempo' => $jatuhTempo,
                'status_tagihan'      => 'belum_bayar',
            ]);
            if ($idTagihan === false || (int) $idTagihan < 1) {
                throw new RuntimeException('Gagal menyimpan tagihan listrik dan air.');
            }

            $ok = $this->update((int) $idBulanan, ['id_tagihan' => (int) $idTagihan]);
            if ($ok === false) {
                throw new RuntimeException('Gagal menghubungkan rincian dengan tagihan.');
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pembuatan tagihan dibatalkan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            // Gagal karena bulan ini baru saja dibuat oleh permintaan lain: beri pesan yang jelas
            if ($this->sudahAda($idSewa, $periode)) {
                throw new DomainException('Tagihan listrik dan air bulan ini untuk penghuni tersebut sudah dibuat.');
            }

            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }

        return [
            'id_tagihan'          => (int) $idTagihan,
            'jumlah_tagihan'      => $total,
            'tanggal_jatuh_tempo' => $jatuhTempo,
            'id_pengguna'         => (int) $sewa['id_pengguna'],
        ];
    }

    /** Satu baris biaya_bersama untuk periode, jenis, dan cakupan tertentu, atau null bila belum dicatat. */
    private function biayaBersama(string $periode, string $jenis, string $cakupan): ?array
    {
        $baris = $this->db->table('biaya_bersama')
            ->where('periode', $periode . '-01')
            ->where('jenis', $jenis)
            ->where('cakupan', $cakupan)
            ->get()->getRowArray();

        return $baris ?: null;
    }

    /** Biaya air bulan itu untuk seluruh kos (cakupan 'semua'). Dicatat sekali, dipakai bersama kedua lantai. */
    public function biayaAir(string $periode): ?array
    {
        return $this->biayaBersama($periode, 'air', 'semua');
    }

    /** Biaya sampah bulan itu untuk seluruh kos (cakupan 'semua'). Dicatat sekali, dipakai bersama kedua lantai. */
    public function biayaSampah(string $periode): ?array
    {
        return $this->biayaBersama($periode, 'sampah', 'semua');
    }

    /**
     * Membuat tagihan listrik_air untuk SEMUA penghuni satu lantai sekaligus (Kartu 6).
     *
     *   listrik = (meter akhir - awal) x tarif, meteran PER LANTAI    dibagi jumlah penghuni lantai itu
     *   air     = (meter akhir - awal) x tarif, satu meteran SELURUH KOS dibagi jumlah SEMUA penghuni kos
     *   sampah  = tarif tetap per penghuni (info_kos.tarif_sampah_per_penghuni), tiap penghuni sama besar
     *
     * Air dan sampah dicatat sekali per bulan di biaya_bersama (cakupan 'semua'). Lantai yang ditagih
     * lebih dulu mencatatnya, lantai berikutnya memakai catatan yang sama supaya semua penghuni adil.
     * Karena itu $meter['air'] hanya wajib diisi bila air bulan itu belum tercatat (null bila sudah).
     *
     * Pembagian memakai bagiRata(), jadi jumlah tagihan semua penghuni persis sama dengan totalnya.
     * Semua tersimpan dalam satu transaksi: biaya_bersama (listrik lantai, serta air dan sampah bila belum ada),
     * tagihan_bulanan, tagihan, dan rincian_biaya. Kalau satu langkah gagal, tidak ada yang tersimpan.
     *
     * @param array{listrik: array{awal100: int, akhir100: int, biaya: int}, air: array{awal100: int, akhir100: int, biaya: int}|null} $meter
     * @param int $tarifSampah biaya sampah per penghuni (rupiah bulat)
     *
     * @return array{lantai: int, jumlah_penghuni: int, listrik: int, air_total: int, sampah_total: int, jumlah_semua: int, tagihan: list<array<string, mixed>>}
     *
     * @throws DomainException  aturan bisnis dilanggar (tidak ada penghuni, lantai bulan itu sudah ditagih, air belum diisi, total nol)
     * @throws RuntimeException penyimpanan gagal
     */
    public function terbitkanLantai(string $periode, int $lantai, array $meter, int $tarifSampah, ?string $hariIni = null): array
    {
        $hariIni ??= TagihanModel::hariIni();

        if (! self::periodeValid($periode)) {
            throw new DomainException('Periode harus berformat tahun-bulan, misalnya 2026-10.');
        }
        if (! in_array($lantai, [1, 2], true)) {
            throw new DomainException('Lantai harus 1 atau 2.');
        }
        if ($tarifSampah < 0) {
            throw new DomainException('Biaya sampah tidak boleh negatif.');
        }

        $semua       = $this->sewaUntukPeriode($periode);          // urut nomor kamar
        $penghuni    = array_values(array_filter($semua, static fn (array $b): bool => (int) $b['lantai'] === $lantai));
        $jumlahSemua = count($semua);
        if ($penghuni === []) {
            throw new DomainException('Tidak ada penghuni dengan sewa aktif di Lantai ' . $lantai . ' pada bulan ini.');
        }
        foreach ($penghuni as $b) {
            if ($b['id_tagih_bulanan'] !== null) {
                throw new DomainException('Tagihan Lantai ' . $lantai . ' bulan ini sudah dibuat dan tidak bisa dibuat dua kali.');
            }
        }

        $db        = $this->db;
        $awalBulan = $periode . '-01';
        $cakupan   = 'lantai_' . $lantai;
        $nLantai   = count($penghuni);

        $listrikBagi = self::bagiRata($meter['listrik']['biaya'], $nLantai);

        $jatuhTempo = self::jatuhTempo($periode, $hariIni);
        $hasil      = [];

        $db->transStart();

        try {
            // Listrik lantai ini sudah tercatat (mis. dua permintaan bersamaan): jangan dobel
            $sudah = $db->table('biaya_bersama')
                ->where('periode', $awalBulan)->where('cakupan', $cakupan)
                ->where('jenis', 'listrik')->countAllResults();
            if ($sudah > 0) {
                throw new DomainException('Tagihan Lantai ' . $lantai . ' bulan ini sudah dibuat dan tidak bisa dibuat dua kali.');
            }

            // Listrik: satu catatan per lantai, dibagi penghuni lantai itu
            $db->table('biaya_bersama')->insert([
                'periode'           => $awalBulan,
                'jenis'             => 'listrik',
                'cakupan'           => $cakupan,
                'meteran_awal'      => number_format($meter['listrik']['awal100'] / 100, 2, '.', ''),
                'meteran_akhir'     => number_format($meter['listrik']['akhir100'] / 100, 2, '.', ''),
                'total_biaya'       => $meter['listrik']['biaya'],
                'jumlah_penanggung' => $nLantai,
            ]);
            $idListrik = (int) $db->insertID();
            if ($idListrik < 1) {
                throw new RuntimeException('Gagal menyimpan biaya listrik lantai.');
            }

            // Air: satu meteran untuk seluruh kos. Lantai pertama yang ditagih mencatatnya,
            // lantai berikutnya memakai angka yang sama.
            $air = $this->biayaAir($periode);
            if ($air === null) {
                if ($meter['air'] === null) {
                    throw new DomainException('Meteran air bulan ini belum diisi.');
                }
                $db->table('biaya_bersama')->insert([
                    'periode'           => $awalBulan,
                    'jenis'             => 'air',
                    'cakupan'           => 'semua',
                    'meteran_awal'      => number_format($meter['air']['awal100'] / 100, 2, '.', ''),
                    'meteran_akhir'     => number_format($meter['air']['akhir100'] / 100, 2, '.', ''),
                    'total_biaya'       => $meter['air']['biaya'],
                    'jumlah_penanggung' => $jumlahSemua,
                ]);
                $air = [
                    'id_biaya'          => (int) $db->insertID(),
                    'total_biaya'       => $meter['air']['biaya'],
                    'jumlah_penanggung' => $jumlahSemua,
                ];
                if ($air['id_biaya'] < 1) {
                    throw new RuntimeException('Gagal menyimpan biaya air.');
                }
            }

            // Sampah: tarif tetap per penghuni, dicatat sekali per bulan dengan cara yang sama
            $sampah = $this->biayaSampah($periode);
            if ($sampah === null) {
                $totalSampah = $tarifSampah * $jumlahSemua;
                $db->table('biaya_bersama')->insert([
                    'periode'           => $awalBulan,
                    'jenis'             => 'sampah',
                    'cakupan'           => 'semua',
                    'meteran_awal'      => null,
                    'meteran_akhir'     => null,
                    'total_biaya'       => $totalSampah,
                    'jumlah_penanggung' => $jumlahSemua,
                ]);
                $sampah = [
                    'id_biaya'          => (int) $db->insertID(),
                    'total_biaya'       => $totalSampah,
                    'jumlah_penanggung' => $jumlahSemua,
                ];
                if ($sampah['id_biaya'] < 1) {
                    throw new RuntimeException('Gagal menyimpan biaya sampah.');
                }
            }

            $airTotal     = (int) round((float) $air['total_biaya']);
            $nAir         = max(1, (int) $air['jumlah_penanggung']);
            $airBagi      = self::bagiRata($airTotal, $nAir);
            $sampahTotal  = (int) round((float) $sampah['total_biaya']);
            $nSampah      = max(1, (int) $sampah['jumlah_penanggung']);
            $sampahBagi   = self::bagiRata($sampahTotal, $nSampah);
            $urutanGlobal = array_column($semua, 'id_sewa');      // posisi tiap penghuni di seluruh kos

            $tagihanModel = model(TagihanModel::class);

            // Tamu menginap yang belum ditagih dan sudah pulang paling lambat akhir bulan ini (bulan tanggal keluar)
            $kunjungan = model(KunjunganMenginapModel::class);
            $tamu      = $kunjungan->belumDitagih(array_map('intval', array_column($penghuni, 'id_sewa')), (new DateTimeImmutable($awalBulan))->format('Y-m-t'));
            $tarifTamu = (float) model(InfoKosModel::class)->ambil()['tarif_menginap_per_hari'];

            foreach ($penghuni as $i => $b) {
                $posisi       = array_search($b['id_sewa'], $urutanGlobal, false);
                $bagianAir    = $airBagi[$posisi] ?? intdiv($airTotal, $nAir);
                $bagianSampah = $sampahBagi[$posisi] ?? intdiv($sampahTotal, $nSampah);

                $listrik    = $listrikBagi[$i];
                $tamuSewa   = $tamu[(int) $b['id_sewa']] ?? ['id' => [], 'malam' => 0];
                $bagianTamu = PengunjungAturan::biaya($tamuSewa['malam'], $tarifTamu);
                $total      = $listrik + $bagianAir + $bagianSampah + $bagianTamu;
                if ($total <= 0) {
                    throw new DomainException('Total tagihan ' . $b['nama_penghuni'] . ' nol, tidak ada yang perlu ditagihkan.');
                }

                $idBulanan = $this->insert([
                    'id_sewa'            => (int) $b['id_sewa'],
                    'id_tagihan'         => null,
                    'periode'            => $awalBulan,
                    'tagihan_listrik'    => $listrik,
                    'tagihan_air'        => $bagianAir,
                    'tagihan_sampah'     => $bagianSampah,
                    'tagihan_pengunjung' => $bagianTamu,
                ]);
                if ($idBulanan === false || (int) $idBulanan < 1) {
                    throw new RuntimeException('Gagal menyimpan rincian tagihan bulanan.');
                }
                if ($kunjungan->tautkan($tamuSewa['id'], (int) $idBulanan) !== count($tamuSewa['id'])) {
                    throw new RuntimeException('Kunjungan tamu berubah saat tagihan dibuat. Coba lagi.');
                }

                $idTagihan = $tagihanModel->insert([
                    'id_sewa'             => (int) $b['id_sewa'],
                    'jenis_tagihan'       => 'listrik_air',
                    'jumlah_tagihan'      => $total,
                    'tanggal_jatuh_tempo' => $jatuhTempo,
                    'status_tagihan'      => 'belum_bayar',
                ]);
                if ($idTagihan === false || (int) $idTagihan < 1) {
                    throw new RuntimeException('Gagal menyimpan tagihan listrik dan air.');
                }
                if ($this->update((int) $idBulanan, ['id_tagihan' => (int) $idTagihan]) === false) {
                    throw new RuntimeException('Gagal menghubungkan rincian dengan tagihan.');
                }

                foreach ([$idListrik, (int) $air['id_biaya'], (int) $sampah['id_biaya']] as $idB) {
                    $db->table('rincian_biaya')->insert(['id_tagih_bulanan' => (int) $idBulanan, 'id_biaya' => $idB]);
                }

                $hasil[] = [
                    'id_tagihan'          => (int) $idTagihan,
                    'id_pengguna'         => (int) $b['id_pengguna'],
                    'nama'                => $b['nama_penghuni'],
                    'kamar'               => $b['nomor_kamar'],
                    'listrik'             => $listrik,
                    'air'                 => $bagianAir,
                    'sampah'              => $bagianSampah,
                    'pengunjung'          => $bagianTamu,
                    'malam_tamu'          => $tamuSewa['malam'],
                    'total'               => $total,
                    'jumlah_tagihan'      => $total,
                    'tanggal_jatuh_tempo' => $jatuhTempo,
                ];
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pembuatan tagihan dibatalkan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            if ($e instanceof DomainException) {
                throw $e;
            }
            // Gagal karena lantai ini baru saja dibuat oleh permintaan lain: beri pesan yang jelas
            $dobel = $db->table('biaya_bersama')->where('periode', $awalBulan)->where('cakupan', $cakupan)
                ->where('jenis', 'listrik')->countAllResults();
            if ($dobel > 0) {
                throw new DomainException('Tagihan Lantai ' . $lantai . ' bulan ini sudah dibuat dan tidak bisa dibuat dua kali.');
            }

            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }

        return [
            'lantai'          => $lantai,
            'jumlah_penghuni' => $nLantai,
            'listrik'         => $meter['listrik']['biaya'],
            'air_total'       => $airTotal,
            'sampah_total'    => $sampahTotal,
            'jumlah_semua'    => $nAir,
            'tagihan'         => $hasil,
        ];
    }

    /** Apakah sewa ini sudah punya rincian tagihan bulanan untuk periode tersebut. */
    public function sudahAda(int $idSewa, string $periode): bool
    {
        return $this->db->table('tagihan_bulanan')
            ->where('id_sewa', $idSewa)
            ->where('periode', $periode . '-01')
            ->countAllResults() > 0;
    }

    /** Sewa aktif yang masa sewanya mencakup bulan itu, dengan id penghuninya. Null bila tidak memenuhi. */
    private function sewaUntukPeriodeSatu(int $idSewa, string $periode): ?array
    {
        $awalBulan  = $periode . '-01';
        $akhirBulan = (new DateTimeImmutable($awalBulan))->format('Y-m-t');

        $baris = $this->db->table('sewa s')
            ->select('s.id_sewa, m.id_pengguna')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->where('s.id_sewa', $idSewa)
            ->where('s.status_sewa', 'aktif')
            ->where('s.tanggal_mulai <=', $akhirBulan)
            ->where('s.tanggal_berakhir >=', $awalBulan)
            ->get()->getRowArray();

        return $baris ?: null;
    }
}
