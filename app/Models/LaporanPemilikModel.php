<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;

/**
 * Query laporan pemilik (Kartu 10): pemasukan bulanan, tunggakan, okupansi, dan daftar survei.
 * Tidak punya tabel sendiri dan hanya membaca data (SELECT), jadi aman dipakai bersama model lain.
 * Pemasukan = pembayaran berstatus `berhasil` (QRIS maupun tunai yang sudah dikonfirmasi pemilik).
 */
class LaporanPemilikModel extends Model
{
    protected $table         = 'pembayaran';
    protected $primaryKey    = 'id_pembayaran';
    protected $returnType    = 'array';
    protected $allowedFields = [];
    protected $useTimestamps = false;

    public const METODE = [
        'qris'  => 'QRIS',
        'tunai' => 'Tunai',
    ];

    public const FILTER_SURVEI = [
        'akan_datang' => 'Akan datang',
        'lewat'       => 'Sudah lewat',
        'semua'       => 'Semua',
    ];

    // ------------------------------------------------------------------
    //  Bantu bulan
    // ------------------------------------------------------------------

    /** Menerima "2026-11". Nilai lain (atau kosong) diganti bulan dari $hariIni. */
    public static function bulanValid(?string $bulan, string $hariIni): string
    {
        if ($bulan !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1) {
            return $bulan;
        }

        return substr($hariIni, 0, 7);
    }

    /** @return array{0: string, 1: string} awal bulan dan awal bulan berikutnya (eksklusif), format Y-m-d H:i:s */
    public static function rentang(string $bulan): array
    {
        $awal = new DateTimeImmutable($bulan . '-01 00:00:00');

        return [$awal->format('Y-m-d H:i:s'), $awal->modify('first day of next month')->format('Y-m-d H:i:s')];
    }

    public static function geserBulan(string $bulan, int $selisih): string
    {
        return (new DateTimeImmutable($bulan . '-01'))
            ->modify(($selisih >= 0 ? '+' : '') . $selisih . ' month')
            ->format('Y-m');
    }

    /** "2026-11" menjadi "November 2026". */
    public static function namaBulan(string $bulan): string
    {
        $nama = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
            'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $nama[(int) substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4);
    }

    // ------------------------------------------------------------------
    //  Pemasukan bulanan
    // ------------------------------------------------------------------

    private function dasarPemasukan(string $bulan)
    {
        [$awal, $akhir] = self::rentang($bulan);

        return $this->db->table('pembayaran b')
            ->join('tagihan t', 't.id_tagihan = b.id_tagihan')
            ->join('sewa s', 's.id_sewa = t.id_sewa')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna p', 'p.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('b.status_pembayaran', 'berhasil')
            ->where('b.tanggal_bayar >=', $awal)
            ->where('b.tanggal_bayar <', $akhir);
    }

    /** @return array{jumlah: int, total: int} */
    public function ringkasanPemasukan(string $bulan): array
    {
        $r = $this->dasarPemasukan($bulan)
            ->select('COUNT(*) AS jumlah, COALESCE(SUM(b.jumlah_bayar), 0) AS total', false)
            ->get()->getRowArray();

        return ['jumlah' => (int) $r['jumlah'], 'total' => (int) round((float) $r['total'])];
    }

    /** @return array<string, array{jumlah: int, total: int}> kunci = metode (qris, tunai) */
    public function pemasukanPerMetode(string $bulan): array
    {
        $baris = $this->dasarPemasukan($bulan)
            ->select('b.metode, COUNT(*) AS jumlah, COALESCE(SUM(b.jumlah_bayar), 0) AS total', false)
            ->groupBy('b.metode')
            ->get()->getResultArray();

        return $this->petakan($baris, 'metode');
    }

    /** @return array<string, array{jumlah: int, total: int}> kunci = jenis_tagihan */
    public function pemasukanPerJenis(string $bulan): array
    {
        $baris = $this->dasarPemasukan($bulan)
            ->select('t.jenis_tagihan, COUNT(*) AS jumlah, COALESCE(SUM(b.jumlah_bayar), 0) AS total', false)
            ->groupBy('t.jenis_tagihan')
            ->get()->getResultArray();

        return $this->petakan($baris, 'jenis_tagihan');
    }

    public function daftarPemasukan(string $bulan): array
    {
        return $this->dasarPemasukan($bulan)
            ->select('b.id_pembayaran, b.tanggal_bayar, b.metode, b.jumlah_bayar, t.jenis_tagihan, '
                . 'p.nama AS nama_penghuni, k.nomor_kamar')
            ->orderBy('b.tanggal_bayar', 'DESC')
            ->orderBy('b.id_pembayaran', 'DESC')
            ->get()->getResultArray();
    }

    /** Total pemasukan enam bulan berakhir di $bulanAkhir. @return array<string, int> kunci = "Y-m" */
    public function enamBulan(string $bulanAkhir): array
    {
        [$awal]   = self::rentang(self::geserBulan($bulanAkhir, -5));
        [, $akhir] = self::rentang($bulanAkhir);

        $baris = $this->db->table('pembayaran b')
            ->select("DATE_FORMAT(b.tanggal_bayar, '%Y-%m') AS bulan, COALESCE(SUM(b.jumlah_bayar), 0) AS total", false)
            ->where('b.status_pembayaran', 'berhasil')
            ->where('b.tanggal_bayar >=', $awal)
            ->where('b.tanggal_bayar <', $akhir)
            ->groupBy("DATE_FORMAT(b.tanggal_bayar, '%Y-%m')", false)
            ->get()->getResultArray();

        $peta  = array_column($baris, 'total', 'bulan');
        $hasil = [];
        for ($i = -5; $i <= 0; $i++) {
            $b         = self::geserBulan($bulanAkhir, $i);
            $hasil[$b] = (int) round((float) ($peta[$b] ?? 0));
        }

        return $hasil;
    }

    private function petakan(array $baris, string $kunci): array
    {
        $hasil = [];
        foreach ($baris as $r) {
            $hasil[$r[$kunci]] = ['jumlah' => (int) $r['jumlah'], 'total' => (int) round((float) $r['total'])];
        }

        return $hasil;
    }

    // ------------------------------------------------------------------
    //  Tunggakan
    // ------------------------------------------------------------------

    /** Tagihan belum bayar yang lewat jatuh tempo, paling lama terlambat di atas. */
    public function tunggakan(string $hariIni, string $lantai = 'semua'): array
    {
        $h = $this->db->escape($hariIni);

        $builder = $this->db->table('tagihan t')
            ->select("t.id_tagihan, t.jenis_tagihan, t.jumlah_tagihan, t.tanggal_jatuh_tempo, "
                . "p.nama AS nama_penghuni, p.username, p.no_hp, k.nomor_kamar, "
                . "DATEDIFF({$h}, t.tanggal_jatuh_tempo) AS hari_terlambat", false)
            ->join('sewa s', 's.id_sewa = t.id_sewa')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna p', 'p.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('t.status_tagihan', 'belum_bayar')
            ->where('t.tanggal_jatuh_tempo <', $hariIni);

        // Kartu 6: filter lantai kamar
        if ($lantai === '1' || $lantai === '2') {
            $builder->where('k.lantai', (int) $lantai);
        }

        return $builder
            ->orderBy('t.tanggal_jatuh_tempo', 'ASC')
            ->orderBy('t.id_tagihan', 'ASC')
            ->get()->getResultArray();
    }

    /** Jumlah tunggakan per lantai untuk tombol filter. @return array{semua: int, 1: int, 2: int} */
    public function jumlahTunggakanPerLantai(string $hariIni): array
    {
        $hasil = ['semua' => 0, 1 => 0, 2 => 0];
        foreach ($this->db->table('tagihan t')
            ->select('k.lantai, COUNT(*) AS n')
            ->join('sewa s', 's.id_sewa = t.id_sewa')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('t.status_tagihan', 'belum_bayar')
            ->where('t.tanggal_jatuh_tempo <', $hariIni)
            ->groupBy('k.lantai')
            ->get()->getResultArray() as $b) {
            $hasil[(int) $b['lantai']] = (int) $b['n'];
            $hasil['semua'] += (int) $b['n'];
        }

        return $hasil;
    }

    /** @return array{jumlah: int, total: int, penghuni: int} */
    public function ringkasanTunggakan(string $hariIni, string $lantai = 'semua'): array
    {
        $daftar = $this->tunggakan($hariIni, $lantai);
        $total  = 0;
        foreach ($daftar as $t) {
            $total += (int) round((float) $t['jumlah_tagihan']);
        }

        return [
            'jumlah'   => count($daftar),
            'total'    => $total,
            'penghuni' => count(array_unique(array_column($daftar, 'username'))),
        ];
    }

    // ------------------------------------------------------------------
    //  Okupansi
    // ------------------------------------------------------------------

    /** @return array{total: int, terisi: int, kosong: int, persen: int} */
    public function okupansi(): array
    {
        $r = $this->db->table('kamar')
            ->select("COUNT(*) AS total, COALESCE(SUM(status_kamar = 'terisi'), 0) AS terisi, "
                . "COALESCE(SUM(status_kamar = 'kosong'), 0) AS kosong", false)
            ->get()->getRowArray();

        $total  = (int) $r['total'];
        $terisi = (int) $r['terisi'];

        return [
            'total'  => $total,
            'terisi' => $terisi,
            'kosong' => (int) $r['kosong'],
            'persen' => $total > 0 ? (int) round($terisi / $total * 100) : 0,
        ];
    }

    /** Semua kamar beserta penghuni dengan sewa berjalan (menunggu pembayaran atau aktif). */
    public function daftarKamarOkupansi(): array
    {
        $sql = "SELECT k.id_kamar, k.nomor_kamar, k.status_kamar, k.harga_sewa_tahunan,
                       a.nama_penghuni, a.tanggal_mulai, a.tanggal_berakhir, a.status_sewa
                FROM kamar k
                LEFT JOIN (
                    SELECT m.id_kamar, p.nama AS nama_penghuni, s.tanggal_mulai, s.tanggal_berakhir, s.status_sewa
                    FROM sewa s
                    JOIN pemesanan m ON m.id_pemesanan = s.id_pemesanan
                    JOIN pengguna p  ON p.id_pengguna = m.id_pengguna
                    WHERE s.status_sewa IN ('menunggu_pembayaran', 'aktif')
                ) a ON a.id_kamar = k.id_kamar
                ORDER BY k.nomor_kamar ASC";

        return $this->db->query($sql)->getResultArray();
    }

    // ------------------------------------------------------------------
    //  Survei
    // ------------------------------------------------------------------

    public function daftarSurvei(string $filter, string $hariIni): array
    {
        $b = $this->db->table('survei_kamar v')
            ->select('v.*, k.nomor_kamar')
            ->join('kamar k', 'k.id_kamar = v.id_kamar');

        if ($filter === 'akan_datang') {
            $b->where('v.tanggal_survei >=', $hariIni)
                ->orderBy('v.tanggal_survei', 'ASC')->orderBy('v.waktu_survei', 'ASC');
        } elseif ($filter === 'lewat') {
            $b->where('v.tanggal_survei <', $hariIni)
                ->orderBy('v.tanggal_survei', 'DESC')->orderBy('v.waktu_survei', 'DESC');
        } else {
            $b->orderBy('v.tanggal_survei', 'DESC')->orderBy('v.waktu_survei', 'DESC');
        }

        return $b->orderBy('v.id_survei', 'DESC')->get()->getResultArray();
    }

    /** @return array{akan_datang: int, lewat: int, semua: int} */
    public function jumlahSurvei(string $hariIni): array
    {
        $h = $this->db->escape($hariIni);
        $r = $this->db->table('survei_kamar')
            ->select("COUNT(*) AS semua, COALESCE(SUM(tanggal_survei >= {$h}), 0) AS akan_datang, "
                . "COALESCE(SUM(tanggal_survei < {$h}), 0) AS lewat", false)
            ->get()->getRowArray();

        return ['akan_datang' => (int) $r['akan_datang'], 'lewat' => (int) $r['lewat'], 'semua' => (int) $r['semua']];
    }

    public function surveiTerdekat(string $hariIni, int $batas = 5): array
    {
        return array_slice($this->daftarSurvei('akan_datang', $hariIni), 0, $batas);
    }
}
