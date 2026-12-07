<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tabel `piket`
 * Jadwal dan bukti piket kebersihan (Kartu 8).
 */
class PiketModel extends Model
{
    protected $table            = 'piket';
    protected $primaryKey       = 'id_piket';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_sewa',
        'id_tagihan',
        'area',
        'tanggal_piket',
        'foto_piket',
        'waktu_piket',
        'status_piket',
        'catatan_admin',
    ];

    // Tabel tidak memiliki kolom created_at / updated_at
    protected $useTimestamps = false;

    /** Kolom umum untuk daftar: piket + nama penghuni + nomor kamar. */
    private function dasar()
    {
        return $this->db->table('piket pk')
            ->select('pk.*, g.id_pengguna, g.nama, k.nomor_kamar')
            ->join('sewa s', 's.id_sewa = pk.id_sewa')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna g', 'g.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar');
    }

    /** Semua jadwal untuk pemilik, opsional per status. Terdekat di atas, yang menunggu konfirmasi didahulukan. */
    public function daftarPemilik(string $status = ''): array
    {
        $b = $this->dasar();
        if ($status !== '') {
            $b->where('pk.status_piket', $status);
        }

        return $b->orderBy("FIELD(pk.status_piket, 'menunggu_konfirmasi', 'terjadwal', 'terlambat', 'selesai')", '', false)
            ->orderBy('pk.tanggal_piket', 'DESC')
            ->orderBy('pk.id_piket', 'DESC')
            ->get()->getResultArray();
    }

    /** @return array<string,int> jumlah piket per status (semua status selalu ada) */
    public function hitungPerStatus(): array
    {
        $hasil = array_fill_keys(array_keys(\App\Libraries\PiketAturan::STATUS), 0);
        $baris = $this->db->table('piket')->select('status_piket, COUNT(*) AS n')->groupBy('status_piket')->get()->getResultArray();
        foreach ($baris as $r) {
            $hasil[$r['status_piket']] = (int) $r['n'];
        }

        return $hasil;
    }

    /** Satu piket lengkap (untuk pemilik), atau null. */
    public function cariLengkap(int $idPiket): ?array
    {
        return $this->dasar()->where('pk.id_piket', $idPiket)->get()->getRowArray() ?: null;
    }

    /** Jadwal milik satu penghuni (semua sewanya). Yang paling dekat hari ini di atas. */
    public function milikPengguna(int $idPengguna): array
    {
        return $this->dasar()
            ->where('g.id_pengguna', $idPengguna)
            ->orderBy("FIELD(pk.status_piket, 'terjadwal', 'menunggu_konfirmasi', 'terlambat', 'selesai')", '', false)
            ->orderBy('pk.tanggal_piket', 'ASC')
            ->orderBy('pk.id_piket', 'ASC')
            ->get()->getResultArray();
    }

    /** Satu piket hanya jika milik pengguna ini. Penghuni lain mendapat null. */
    public function cariMilik(int $idPiket, int $idPengguna): ?array
    {
        return $this->dasar()
            ->where('pk.id_piket', $idPiket)
            ->where('g.id_pengguna', $idPengguna)
            ->get()->getRowArray() ?: null;
    }

    /**
     * Sewa AKTIF beserta nama penghuni dan kamar, untuk pilihan di form jadwal.
     * Hanya sewa aktif: penghuni yang belum lunas atau sudah selesai tidak diberi piket.
     */
    public function sewaAktif(): array
    {
        return $this->db->table('sewa s')
            ->select('s.id_sewa, g.id_pengguna, g.nama, k.nomor_kamar')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna g', 'g.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('s.status_sewa', 'aktif')
            ->orderBy('k.nomor_kamar', 'ASC')
            ->get()->getResultArray();
    }

    /** Satu sewa aktif (id_pengguna, nama, kamar) atau null jika tidak aktif/tidak ada. */
    public function cariSewaAktif(int $idSewa): ?array
    {
        foreach ($this->sewaAktif() as $s) {
            if ((int) $s['id_sewa'] === $idSewa) {
                return $s;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    //  Jadwal bergilir
    // ------------------------------------------------------------------

    /**
     * Penghuni yang sewanya aktif dan masih berjalan pada rentang tanggal, beserta lantai kamarnya.
     * Masa sewa per tanggal dicek lagi oleh PiketBergilir.
     */
    public function penghuniBergilir(string $mulai, string $akhir): array
    {
        return $this->db->table('sewa s')
            ->select('s.id_sewa, s.tanggal_mulai, s.tanggal_berakhir, g.id_pengguna, g.nama, k.nomor_kamar, k.lantai')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna g', 'g.id_pengguna = m.id_pengguna')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('s.status_sewa', 'aktif')
            ->where('s.tanggal_mulai <=', $akhir)
            ->where('s.tanggal_berakhir >', $mulai)
            ->orderBy('k.nomor_kamar', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Orang terakhir yang mendapat tiap area sebelum $sebelum, supaya putaran berlanjut.
     *
     * @return array<string, int> mb_strtolower(area) => id_sewa
     */
    public function terakhirPerArea(string $sebelum): array
    {
        $baris = $this->db->table('piket')
            ->select('id_sewa, area, tanggal_piket, id_piket')
            ->where('tanggal_piket <', $sebelum)
            ->orderBy('tanggal_piket', 'ASC')
            ->orderBy('id_piket', 'ASC')
            ->get()->getResultArray();

        $hasil = [];
        foreach ($baris as $r) {
            $hasil[mb_strtolower(trim($r['area']))] = (int) $r['id_sewa']; // baris terakhir menimpa yang lama
        }

        return $hasil;
    }

    /**
     * Jadwal yang sudah ada pada rentang tanggal.
     *
     * @return array{0: array<string, true>, 1: array<string, array<int, true>>}
     *   [kunci(area, tanggal) => true, tanggal => [id_sewa => true]]
     */
    public function jadwalDalamRentang(string $mulai, string $akhir): array
    {
        $baris = $this->db->table('piket')
            ->select('id_sewa, area, tanggal_piket')
            ->where('tanggal_piket >=', $mulai)
            ->where('tanggal_piket <=', $akhir)
            ->get()->getResultArray();

        $sudahAda = [];
        $sibuk    = [];
        foreach ($baris as $r) {
            $sudahAda[\App\Libraries\PiketBergilir::kunci($r['area'], $r['tanggal_piket'])] = true;
            $sibuk[substr($r['tanggal_piket'], 0, 10)][(int) $r['id_sewa']]               = true;
        }

        return [$sudahAda, $sibuk];
    }

    /**
     * Hapus jadwal yang belum dikerjakan. Syarat status ikut di WHERE,
     * jadi jadwal yang fotonya baru saja dikirim tidak ikut terhapus.
     */
    public function hapusTerjadwal(int $idPiket): bool
    {
        $this->db->table('piket')
            ->where('id_piket', $idPiket)
            ->where('status_piket', 'terjadwal')
            ->where('foto_piket', null)
            ->where('id_tagihan', null)
            ->delete();

        return $this->db->affectedRows() === 1;
    }

    /** Piket berstatus terjadwal pada satu tanggal (hanya sewa aktif), untuk pengingat harian. */
    public function terjadwalPada(string $tanggal): array
    {
        return $this->dasar()
            ->where('s.status_sewa', 'aktif')
            ->where('pk.status_piket', 'terjadwal')
            ->where('pk.tanggal_piket', $tanggal)
            ->orderBy('k.nomor_kamar', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Catat foto dan waktu kirim, ubah status ke menunggu_konfirmasi.
     * Syarat status 'terjadwal' ikut di klausa WHERE, jadi dua kiriman bersamaan
     * (klik ganda) hanya satu yang berhasil.
     *
     * @return bool true jika baris berubah
     */
    public function catatFoto(int $idPiket, string $namaFile, string $waktuKirim): bool
    {
        $this->db->table('piket')
            ->where('id_piket', $idPiket)
            ->where('status_piket', 'terjadwal')
            ->update([
                'foto_piket'   => $namaFile,
                'waktu_piket'  => $waktuKirim,
                'status_piket' => 'menunggu_konfirmasi',
            ]);

        return $this->db->affectedRows() === 1;
    }
}
