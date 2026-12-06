<?php

namespace App\Models;

use App\Libraries\AduanAturan;
use CodeIgniter\Model;

/**
 * Model tabel `aduan` (Kartu 7)
 * Aduan penghuni: kerusakan, kebisingan, ketidaknyamanan.
 *
 * Nama pelapor dan nomor kamar hanya boleh tampil di halaman pemilik. Method bersama()
 * sengaja tidak mengambil kolom id_pengguna dan id_kamar, dan hanya memuat jenis kerusakan.
 */
class AduanModel extends Model
{
    protected $table            = 'aduan';
    protected $primaryKey       = 'id_aduan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengguna',
        'id_kamar',
        'jenis_aduan',
        'kategori',
        'deskripsi',
        'foto',
        'tanggal_aduan',
        'status_aduan',
        'tanggapan',
        'foto_tanggapan',
        'tanggal_selesai',
    ];

    // Tabel tidak memiliki kolom created_at / updated_at
    protected $useTimestamps = false;

    /** Kolom yang aman ditampilkan ke semua penghuni (tanpa pelapor dan tanpa kamar). */
    private const KOLOM_PUBLIK = 'a.id_aduan, a.jenis_aduan, a.kategori, a.deskripsi, a.foto, a.tanggal_aduan, a.status_aduan, a.tanggapan, a.tanggal_selesai';

    /** Aduan kerusakan semua penghuni, TANPA pelapor. Yang terbaru di atas. */
    public function bersama(): array
    {
        return $this->db->table('aduan a')
            ->select(self::KOLOM_PUBLIK)
            ->where('a.jenis_aduan', AduanAturan::JENIS_UMUM)
            ->orderBy('a.tanggal_aduan', 'DESC')
            ->orderBy('a.id_aduan', 'DESC')
            ->get()->getResultArray();
    }

    /** Semua aduan milik satu penghuni (semua jenis). Yang terbaru di atas. */
    public function milikPengguna(int $idPengguna): array
    {
        return $this->db->table('aduan a')
            ->select(self::KOLOM_PUBLIK)
            ->where('a.id_pengguna', $idPengguna)
            ->orderBy('a.tanggal_aduan', 'DESC')
            ->orderBy('a.id_aduan', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Satu aduan jika boleh dilihat penghuni ini: jenis kerusakan, atau miliknya sendiri.
     * Aduan kebisingan dan ketidaknyamanan penghuni lain mengembalikan null.
     */
    public function cariUntukPenghuni(int $idAduan, int $idPengguna): ?array
    {
        $b = $this->db->table('aduan a')->select('a.id_aduan, a.id_pengguna, a.jenis_aduan, a.foto');
        $b->where('a.id_aduan', $idAduan);
        $b->groupStart()
            ->where('a.jenis_aduan', AduanAturan::JENIS_UMUM)
            ->orWhere('a.id_pengguna', $idPengguna)
            ->groupEnd();

        return $b->get()->getRowArray() ?: null;
    }

    /** Dasar query pemilik: aduan + nama pelapor + nomor kamar (boleh kosong untuk fasilitas umum). */
    private function dasarPemilik()
    {
        return $this->db->table('aduan a')
            ->select('a.*, g.nama, g.no_hp, k.nomor_kamar')
            ->join('pengguna g', 'g.id_pengguna = a.id_pengguna')
            ->join('kamar k', 'k.id_kamar = a.id_kamar', 'left');
    }

    /** Semua aduan untuk pemilik. $status atau $jenis kosong = semua. */
    public function daftarPemilik(string $status = '', string $jenis = ''): array
    {
        $b = $this->dasarPemilik();
        if (array_key_exists($status, AduanAturan::STATUS)) {
            $b->where('a.status_aduan', $status);
        }
        if (array_key_exists($jenis, AduanAturan::JENIS)) {
            $b->where('a.jenis_aduan', $jenis);
        }

        return $b->orderBy("FIELD(a.status_aduan, 'dilaporkan', 'diproses', 'selesai')", '', false)
            ->orderBy('a.tanggal_aduan', 'DESC')
            ->orderBy('a.id_aduan', 'DESC')
            ->get()->getResultArray();
    }

    /** @return array<string,int> jumlah aduan per status (semua status selalu ada) */
    public function hitungPerStatus(): array
    {
        $hasil = array_fill_keys(array_keys(AduanAturan::STATUS), 0);
        $baris = $this->db->table('aduan')->select('status_aduan, COUNT(*) AS n')->groupBy('status_aduan')->get()->getResultArray();
        foreach ($baris as $r) {
            $hasil[$r['status_aduan']] = (int) $r['n'];
        }

        return $hasil;
    }

    /** Satu aduan lengkap (untuk pemilik), atau null. */
    public function cariLengkap(int $idAduan): ?array
    {
        return $this->dasarPemilik()->where('a.id_aduan', $idAduan)->get()->getRowArray() ?: null;
    }

    /** Kamar dari sewa AKTIF penghuni (id_kamar, nomor_kamar), atau null jika tidak ada. */
    public function kamarAktif(int $idPengguna): ?array
    {
        return $this->db->table('sewa s')
            ->select('m.id_kamar, k.nomor_kamar')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('kamar k', 'k.id_kamar = m.id_kamar')
            ->where('m.id_pengguna', $idPengguna)
            ->where('s.status_sewa', 'aktif')
            ->orderBy('s.id_sewa', 'DESC')
            ->get(1)->getRowArray() ?: null;
    }

    /**
     * Ubah status satu langkah, atomik: hanya berhasil jika status sekarang masih $dari.
     * Jika dua orang menekan bersamaan, hanya satu yang berhasil.
     *
     * @return bool true jika baris berubah
     */
    public function ubahStatus(int $idAduan, string $dari, string $ke, ?string $tanggapan, ?string $waktuSelesai): bool
    {
        $data = ['status_aduan' => $ke, 'tanggapan' => $tanggapan];
        if ($ke === 'selesai') {
            $data['tanggal_selesai'] = $waktuSelesai;
        }

        $this->db->table('aduan')
            ->where('id_aduan', $idAduan)
            ->where('status_aduan', $dari)
            ->update($data);

        return $this->db->affectedRows() > 0;
    }
}
