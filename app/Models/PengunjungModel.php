<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tabel `pengunjung`
 * Data tamu yang menginap.
 */
class PengunjungModel extends Model
{
    protected $table            = 'pengunjung';
    protected $primaryKey       = 'id_pengunjung';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nama_pengunjung',
        'no_identitas',
        'no_hp',
    ];

    // Tabel tidak memiliki kolom created_at / updated_at
    protected $useTimestamps = false;

    /**
     * Tamu dikenali dari nomor HP dan nama (huruf besar kecil diabaikan). Jika belum ada, dibuat baru.
     * Nomor identitas tidak diminta lagi. Kolom no_identitas di tabel NOT NULL, jadi diisi teks kosong.
     *
     * @return int id_pengunjung
     */
    public function cariAtauBuat(string $nama, string $noHp): int
    {
        foreach ($this->where('no_hp', $noHp)->orderBy('id_pengunjung', 'ASC')->findAll() as $ada) {
            if (mb_strtolower(trim($ada['nama_pengunjung'])) === mb_strtolower($nama)) {
                return (int) $ada['id_pengunjung'];
            }
        }

        $id = $this->insert(['nama_pengunjung' => $nama, 'no_identitas' => '', 'no_hp' => $noHp], true);
        if (! $id) {
            throw new \RuntimeException('Gagal menyimpan data tamu.');
        }

        return (int) $id;
    }
}
