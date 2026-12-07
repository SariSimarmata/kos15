<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Aturan bisnis piket (Kartu 8). Murni PHP tanpa database, supaya mudah diuji.
 *
 * - Foto bukti hanya bisa dikirim pada hari piket (zona WIB) dan selama status masih 'terjadwal'.
 * - Waktu kirim selalu dari server (kos_now()), tidak pernah dari ponsel atau form.
 * - Setelah foto masuk, status menjadi 'menunggu_konfirmasi' sampai pemilik memeriksa.
 */
final class PiketAturan
{
    public const ZONA_WAKTU = 'Asia/Jakarta';

    public const STATUS = [
        'terjadwal'           => 'Terjadwal',
        'menunggu_konfirmasi' => 'Menunggu konfirmasi',
        'selesai'             => 'Selesai',
        'terlambat'           => 'Terlambat',
    ];

    /** Kelas lencana per status (lihat public/css/kos15.css). */
    public const LENCANA = [
        'terjadwal'           => 'lencana-biru',
        'menunggu_konfirmasi' => 'lencana-kuning',
        'selesai'             => 'lencana-hijau',
        'terlambat'           => 'lencana-merah',
    ];

    public const AREA_MIN = 3;
    public const AREA_MAKS = 50;

    /** Tipe foto yang diterima. Video, GIF, PDF, dan lainnya ditolak. */
    public const FOTO_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    /** 5 MB. Foto kamera ponsel biasanya 2-5 MB. */
    public const FOTO_MAKS_BYTE = 5 * 1024 * 1024;

    /** Folder foto, di luar public/ supaya hanya bisa dibuka lewat controller yang cek hak akses. */
    public const FOLDER = 'uploads/piket/';

    /** Tanggal hari ini di WIB, format Y-m-d. */
    public static function hariIni(?DateTimeImmutable $sekarang = null): string
    {
        $sekarang ??= new DateTimeImmutable('now', new DateTimeZone(self::ZONA_WAKTU));

        return $sekarang->setTimezone(new DateTimeZone(self::ZONA_WAKTU))->format('Y-m-d');
    }

    /** true jika $tanggalPiket (Y-m-d) adalah hari ini menurut WIB. */
    public static function hariPiket(string $tanggalPiket, ?DateTimeImmutable $sekarang = null): bool
    {
        return substr($tanggalPiket, 0, 10) === self::hariIni($sekarang);
    }

    /**
     * Alasan foto belum boleh dikirim, atau null jika boleh.
     */
    public static function alasanTidakBolehUnggah(string $tanggalPiket, string $status, ?DateTimeImmutable $sekarang = null): ?string
    {
        if ($status !== 'terjadwal') {
            return match ($status) {
                'menunggu_konfirmasi' => 'Foto piket ini sudah dikirim dan sedang menunggu konfirmasi pemilik.',
                'selesai'             => 'Piket ini sudah selesai.',
                default               => 'Piket ini sudah lewat dan tidak bisa dikirimi foto.',
            };
        }

        $tanggal = substr($tanggalPiket, 0, 10);
        $hariIni = self::hariIni($sekarang);

        if ($tanggal > $hariIni) {
            return 'Foto hanya bisa dikirim pada hari piket, yaitu ' . $tanggal . '.';
        }
        if ($tanggal < $hariIni) {
            return 'Hari piket sudah lewat, foto tidak bisa dikirim lagi.';
        }

        return null;
    }

    /**
     * Alasan file ditolak, atau null jika lolos.
     *
     * @param string|null $mime   Tipe file yang dideteksi SERVER (bukan yang diklaim browser)
     * @param int         $ukuran Ukuran dalam byte
     */
    public static function alasanFotoDitolak(?string $mime, int $ukuran): ?string
    {
        if ($mime === null || ! in_array($mime, self::FOTO_MIME, true)) {
            return 'File harus berupa foto JPG, PNG, atau WebP.';
        }
        if ($ukuran <= 0) {
            return 'File foto kosong.';
        }
        if ($ukuran > self::FOTO_MAKS_BYTE) {
            return 'Ukuran foto maksimal ' . (self::FOTO_MAKS_BYTE / 1024 / 1024) . ' MB.';
        }

        return null;
    }

    /** Jadwal dan penghuni hanya boleh diubah selama foto belum dikirim. */
    public static function bolehUbahJadwal(string $status): bool
    {
        return $status === 'terjadwal';
    }

    /** Pesan notifikasi untuk pemilik saat penghuni mengirim foto. */
    public static function pesanFotoMasuk(string $namaPenghuni, string $nomorKamar, string $area, string $waktuKirim): string
    {
        return $namaPenghuni . ' (Kamar ' . $nomorKamar . ') mengirim foto piket area ' . $area
            . ' pada ' . (new DateTimeImmutable($waktuKirim))->format('d/m/Y H:i') . ' WIB. Menunggu konfirmasi.';
    }

    /**
     * Pesan pengingat piket. Isinya tetap untuk piket yang sama, dipakai juga untuk cek supaya tidak dobel.
     *
     * @param string $h 'H' (hari ini) atau 'H-1' (besok)
     */
    public static function pesanPengingat(string $h, string $area, string $tanggalPiket): string
    {
        $tgl = (new DateTimeImmutable($tanggalPiket))->format('d/m/Y');

        return $h === 'H'
            ? 'Hari ini (' . $tgl . ') kamu piket area ' . $area . '. Kirim foto bukti dari kamera sebelum pukul 23.59 WIB supaya tidak kena denda.'
            : 'Besok (' . $tgl . ') kamu piket area ' . $area . '. Foto bukti dikirim dari kamera pada hari piket.';
    }

    /** Pesan notifikasi untuk penghuni saat dijadwalkan piket. */
    public static function pesanJadwal(string $area, string $tanggalPiket): string
    {
        return 'Kamu dijadwalkan piket area ' . $area . ' pada ' . (new DateTimeImmutable($tanggalPiket))->format('d/m/Y')
            . '. Foto bukti dikirim langsung dari kamera pada hari piket.';
    }
}
