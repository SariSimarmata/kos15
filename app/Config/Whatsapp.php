<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Aturan WhatsApp otomatis. Kunci layanan TIDAK ditulis di sini, tetapi di .env:
 *
 *   WHATSAPP_AKTIF=true            false = notifikasi baru tidak masuk antrean WhatsApp
 *   WHATSAPP_GATEWAY=simulasi      simulasi (tidak mengirim apa pun) | fonnte
 *   FONNTE_TOKEN=                  token perangkat dari dashboard Fonnte
 */
class Whatsapp extends BaseConfig
{
    /**
     * Notifikasi mana saja yang JUGA dikirim lewat WhatsApp, per peran penerima.
     * Kuncinya = notifikasi.jenis_notifikasi. Tambah atau hapus baris di sini saja.
     * Dokumen perancangan belum menetapkan daftar ini, jadi sepakati dulu dengan kelompok.
     *
     * @var array<string, array<string, string>>
     */
    public array $kirim = [
        'penghuni' => [
            'tagihan'      => 'Tagihan baru dan pengingat jatuh tempo',
            'denda'        => 'Denda piket',
            'pembayaran'   => 'Pembayaran berhasil, gagal, atau ditolak',
            'pemesanan'    => 'Keputusan pemilik atas pemesanan',
            'perpanjangan' => 'Perpanjangan dan masa sewa',
        ],
        // Calon penghuni juga ditagih DP dan pelunasan sewa, jadi pengingat H-n dan hasil pembayarannya ikut dikirim
        'calon_penghuni' => [
            'pemesanan'  => 'Keputusan pemilik atas pemesanan',
            'tagihan'    => 'Tagihan DP/pelunasan dan pengingat jatuh tempo',
            'pembayaran' => 'Pembayaran berhasil, gagal, atau ditolak',
        ],
        'pemilik' => [
            'pemesanan'    => 'Pemesanan kamar baru',
            'perpanjangan' => 'Pengajuan perpanjangan sewa',
            'pembayaran'   => 'Pembayaran masuk dan tunai menunggu konfirmasi',
        ],
    ];

    /** Antrean yang lebih tua dari ini tidak dikirim otomatis (pesannya sudah basi). */
    public int $maksUmurHari = 3;

    /** Jumlah pesan per sekali proses. */
    public int $perProses = 20;

    public function perlu(string $peran, string $jenis): bool
    {
        return isset($this->kirim[$peran][$jenis]);
    }
}
