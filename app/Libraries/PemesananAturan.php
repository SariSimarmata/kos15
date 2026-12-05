<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Aturan bisnis pemesanan kamar (Kartu 3). Murni PHP tanpa database, supaya mudah diuji.
 *
 * - Tanggal mulai sewa paling cepat hari ini + MIN_HARI_SEBELUM_MULAI hari.
 * - "Hari ini" memakai zona WIB (kos_now() dari kos_helper), bukan zona server (UTC).
 * - Angka hari disimpan hanya di MIN_HARI_SEBELUM_MULAI. Form dan server sama-sama memakainya.
 */
final class PemesananAturan
{
    /** Jarak minimal dari hari pemesanan ke tanggal mulai sewa. Ubah angka ini saja jika aturan berubah. */
    public const MIN_HARI_SEBELUM_MULAI = 3;

    private const ZONA_WAKTU = 'Asia/Jakarta';

    /** Tanggal paling cepat yang boleh dipilih (WIB), format Y-m-d. Contoh: pesan 30 Nov, hasilnya 3 Des. */
    public static function tanggalPalingCepat(?DateTimeImmutable $sekarang = null): string
    {
        helper('kos');

        $sekarang ??= kos_now();

        return $sekarang
            ->setTimezone(new DateTimeZone(self::ZONA_WAKTU))
            ->setTime(0, 0)
            ->modify('+' . self::MIN_HARI_SEBELUM_MULAI . ' days')
            ->format('Y-m-d');
    }

    /** Pesan error untuk tanggal yang terlalu dekat, contoh: "Tanggal mulai sewa paling cepat 3 Des 2026." */
    public static function pesanPalingCepat(?DateTimeImmutable $sekarang = null): string
    {
        helper('tanggal');

        return 'Tanggal mulai sewa paling cepat ' . tanggal_indonesia(self::tanggalPalingCepat($sekarang)) . '.';
    }

    /** Pesan error jika $tanggal (Y-m-d) terlalu dekat atau sudah lewat; null jika boleh. */
    public static function alasanTanggalDitolak(string $tanggal, ?DateTimeImmutable $sekarang = null): ?string
    {
        // Format Y-m-d bisa dibandingkan sebagai teks
        if ($tanggal >= self::tanggalPalingCepat($sekarang)) {
            return null;
        }

        return self::pesanPalingCepat($sekarang);
    }
}
