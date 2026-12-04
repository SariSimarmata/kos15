<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tabel `aduan`
 * Aduan kerusakan fasilitas dari penghuni.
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
}
