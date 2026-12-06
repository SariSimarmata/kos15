<?php

namespace App\Libraries;

/**
 * Aturan bisnis aduan (Kartu 7). Murni PHP tanpa database, supaya mudah diuji.
 *
 * - Jenis aduan: kerusakan, kebisingan, ketidaknyamanan (kolom aduan.jenis_aduan).
 * - Hanya jenis 'kerusakan' yang terlihat semua penghuni, tanpa nama pelapor dan tanpa nomor kamar.
 *   Jenis lain hanya terlihat oleh pemilik dan pelapornya.
 * - Foto wajib untuk kerusakan, opsional untuk jenis lain.
 * - Status hanya maju satu langkah: dilaporkan -> diproses -> selesai.
 */
final class AduanAturan
{
    public const JENIS = [
        'kerusakan'       => 'Kerusakan',
        'kebisingan'      => 'Kebisingan',
        'ketidaknyamanan' => 'Ketidaknyamanan',
    ];

    /** Jenis yang terlihat oleh semua penghuni (tanpa pelapor). */
    public const JENIS_UMUM = 'kerusakan';

    /** Sub-kategori khusus jenis kerusakan (kolom aduan.kategori). */
    public const SUBKATEGORI = [
        'listrik'        => 'Listrik',
        'air'            => 'Air',
        'bangunan'       => 'Bangunan',
        'furnitur'       => 'Furnitur',
        'fasilitas umum' => 'Fasilitas umum',
        'lainnya'        => 'Lainnya',
    ];

    /** Kerusakan di fasilitas umum tidak terkait kamar (aduan.id_kamar dikosongkan). */
    public const SUB_FASILITAS_UMUM = 'fasilitas umum';

    public const STATUS = [
        'dilaporkan' => 'Dilaporkan',
        'diproses'   => 'Diproses',
        'selesai'    => 'Selesai',
    ];

    /** Kelas lencana per status. */
    public const LENCANA = [
        'dilaporkan' => 'lencana-kuning',
        'diproses'   => 'lencana-biru',
        'selesai'    => 'lencana-hijau',
    ];

    public const DESKRIPSI_MIN  = 10;
    public const DESKRIPSI_MAKS = 1000;
    public const TANGGAPAN_MAKS = 1000;

    /** Tipe foto yang diterima. Video, GIF, PDF, dan lainnya ditolak. */
    public const FOTO_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    /** 5 MB. */
    public const FOTO_MAKS_BYTE = 5 * 1024 * 1024;

    /** Folder foto, di luar public/ supaya hanya bisa dibuka lewat controller yang mengecek hak akses. */
    public const FOLDER = 'uploads/aduan/';

    /** true jika aduan jenis ini wajib menyertakan foto. */
    public static function fotoWajib(string $jenis): bool
    {
        return $jenis === self::JENIS_UMUM;
    }

    /** true jika aduan jenis ini terlihat semua penghuni (tanpa nama pelapor). */
    public static function terlihatUmum(string $jenis): bool
    {
        return $jenis === self::JENIS_UMUM;
    }

    /** Status sesudah $status, atau null jika sudah selesai atau tidak dikenal. */
    public static function statusBerikut(string $status): ?string
    {
        return match ($status) {
            'dilaporkan' => 'diproses',
            'diproses'   => 'selesai',
            default      => null,
        };
    }

    /** Alasan foto ditolak (tipe atau ukuran), atau null jika boleh. */
    public static function alasanFotoDitolak(string $mime, int $ukuranByte): ?string
    {
        if (! in_array($mime, self::FOTO_MIME, true)) {
            return 'Foto harus berupa JPG, PNG, atau WebP.';
        }
        if ($ukuranByte > self::FOTO_MAKS_BYTE) {
            return 'Ukuran foto maksimal ' . (self::FOTO_MAKS_BYTE / 1024 / 1024) . ' MB.';
        }

        return null;
    }

    /** Potong isi aduan untuk dipakai di pesan notifikasi. */
    public static function ringkas(string $isi, int $panjang = 80): string
    {
        return mb_strimwidth(trim(preg_replace('/\s+/', ' ', $isi) ?? $isi), 0, $panjang, '...');
    }
}
