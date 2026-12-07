<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tabel `kunjungan_menginap`
 * Kunjungan tamu yang menginap.
 */
class KunjunganMenginapModel extends Model
{
    protected $table            = 'kunjungan_menginap';
    protected $primaryKey       = 'id_kunjungan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengunjung',
        'id_sewa',
        'id_tagih_bulanan',
        'tanggal_masuk',
        'tanggal_keluar',
    ];

    // Tabel tidak memiliki kolom created_at / updated_at
    protected $useTimestamps = false;

    /** Kunjungan + data tamu + penghuni + kamar + periode tagihan (jika sudah ditagih). */
    private function dasar()
    {
        return $this->db->table('kunjungan_menginap km')
            ->select('km.*, pg.nama_pengunjung, pg.no_hp AS hp_pengunjung, '
                . 'DATEDIFF(km.tanggal_keluar, km.tanggal_masuk) AS malam, '
                . 'g.id_pengguna, g.nama AS nama_penghuni, k.nomor_kamar, k.lantai, tb.periode AS periode_tagihan', false)
            ->join('pengunjung pg', 'pg.id_pengunjung = km.id_pengunjung')
            ->join('sewa s', 's.id_sewa = km.id_sewa')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna g', 'g.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->join('tagihan_bulanan tb', 'tb.id_tagih_bulanan = km.id_tagih_bulanan', 'left');
    }

    /** Semua kunjungan milik satu penghuni, terbaru di atas. */
    public function milikPengguna(int $idPengguna): array
    {
        return $this->dasar()
            ->where('g.id_pengguna', $idPengguna)
            ->orderBy('km.tanggal_masuk', 'DESC')
            ->orderBy('km.id_kunjungan', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Semua kunjungan untuk pemilik.
     *
     * @param string $filter '' | akan_datang | menginap | selesai | belum_ditagih
     */
    public function daftarPemilik(string $filter, string $hariIni): array
    {
        $b = $this->dasar();
        match ($filter) {
            'akan_datang'   => $b->where('km.tanggal_masuk >', $hariIni),
            'menginap'      => $b->where('km.tanggal_masuk <=', $hariIni)->where('km.tanggal_keluar >', $hariIni),
            'selesai'       => $b->where('km.tanggal_keluar <=', $hariIni),
            'belum_ditagih' => $b->where('km.id_tagih_bulanan', null),
            default         => null,
        };

        return $b->orderBy('km.tanggal_masuk', 'DESC')->orderBy('km.id_kunjungan', 'DESC')->get()->getResultArray();
    }

    /** @return array<string,int> jumlah per filter untuk tab pemilik */
    public function hitungPemilik(string $hariIni): array
    {
        $baris = $this->db->table('kunjungan_menginap')->select('tanggal_masuk, tanggal_keluar, id_tagih_bulanan')->get()->getResultArray();
        $hasil = ['' => count($baris), 'akan_datang' => 0, 'menginap' => 0, 'selesai' => 0, 'belum_ditagih' => 0];
        foreach ($baris as $r) {
            $hasil[\App\Libraries\PengunjungAturan::status($r['tanggal_masuk'], $r['tanggal_keluar'], $hariIni)]++;
            if ($r['id_tagih_bulanan'] === null) {
                $hasil['belum_ditagih']++;
            }
        }

        return $hasil;
    }

    public function cariLengkap(int $id): ?array
    {
        return $this->dasar()->where('km.id_kunjungan', $id)->get()->getRowArray() ?: null;
    }

    /** Satu kunjungan hanya jika milik penghuni ini. */
    public function cariMilik(int $id, int $idPengguna): ?array
    {
        return $this->dasar()->where('km.id_kunjungan', $id)->where('g.id_pengguna', $idPengguna)->get()->getRowArray() ?: null;
    }

    /** Kunjungan lain pada satu sewa (untuk cek batas per minggu). */
    public function milikSewa(int $idSewa): array
    {
        return $this->db->table('kunjungan_menginap')
            ->select('tanggal_masuk, tanggal_keluar')
            ->where('id_sewa', $idSewa)
            ->get()->getResultArray();
    }

    /** Kunjungan tamu dengan nomor HP ini di kamar mana pun (untuk cek tanggal bertabrakan). */
    public function milikHpTamu(string $noHp): array
    {
        return $this->db->table('kunjungan_menginap km')
            ->select('km.tanggal_masuk, km.tanggal_keluar')
            ->join('pengunjung pg', 'pg.id_pengunjung = km.id_pengunjung')
            ->where('pg.no_hp', $noHp)
            ->get()->getResultArray();
    }

    /** Sewa aktif milik penghuni beserta kamarnya, untuk form pendaftaran tamu. */
    public function sewaAktifMilik(int $idPengguna): array
    {
        return $this->db->table('sewa s')
            ->select('s.id_sewa, s.tanggal_mulai, s.tanggal_berakhir, k.nomor_kamar')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('m.id_pengguna', $idPengguna)
            ->where('s.status_sewa', 'aktif')
            ->orderBy('s.tanggal_mulai', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Hapus kunjungan yang belum masuk tagihan. Syarat ikut di WHERE,
     * jadi kunjungan yang baru saja ditagih tidak ikut terhapus.
     */
    public function hapusBelumDitagih(int $id): bool
    {
        $this->db->table('kunjungan_menginap')->where('id_kunjungan', $id)->where('id_tagih_bulanan', null)->delete();

        return $this->db->affectedRows() === 1;
    }

    // ------------------------------------------------------------------
    //  Untuk tagihan bulanan
    // ------------------------------------------------------------------

    /**
     * Kunjungan suatu sewa yang belum ditagih dan sudah berakhir paling lambat akhir bulan periode.
     * Tamu lintas bulan ditagih pada bulan tanggal keluar. Kunjungan bulan lalu yang terlewat ikut tertagih.
     *
     * @param list<int> $idSewa
     *
     * @return array<int, array{id: list<int>, malam: int}> id_sewa => kunjungan dan total malam
     */
    public function belumDitagih(array $idSewa, string $akhirBulan): array
    {
        if ($idSewa === []) {
            return [];
        }
        $baris = $this->db->table('kunjungan_menginap')
            ->select('id_kunjungan, id_sewa, tanggal_masuk, tanggal_keluar')
            ->whereIn('id_sewa', $idSewa)
            ->where('id_tagih_bulanan', null)
            ->where('tanggal_keluar <=', $akhirBulan)
            ->get()->getResultArray();

        $hasil = [];
        foreach ($baris as $r) {
            $s = (int) $r['id_sewa'];
            $hasil[$s] ??= ['id' => [], 'malam' => 0];
            $hasil[$s]['id'][]   = (int) $r['id_kunjungan'];
            $hasil[$s]['malam'] += \App\Libraries\PengunjungAturan::malam($r['tanggal_masuk'], $r['tanggal_keluar']);
        }

        return $hasil;
    }

    /**
     * Tautkan kunjungan ke rincian tagihan bulanan. Syarat id_tagih_bulanan IS NULL di WHERE
     * supaya kunjungan tidak pernah tertagih dua kali.
     *
     * @param list<int> $idKunjungan
     */
    public function tautkan(array $idKunjungan, int $idTagihBulanan): int
    {
        if ($idKunjungan === []) {
            return 0;
        }
        $this->db->table('kunjungan_menginap')
            ->whereIn('id_kunjungan', $idKunjungan)
            ->where('id_tagih_bulanan', null)
            ->update(['id_tagih_bulanan' => $idTagihBulanan]);

        return $this->db->affectedRows();
    }
}
