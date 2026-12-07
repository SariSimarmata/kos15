<?php

namespace App\Libraries;

use DateTimeImmutable;
use Throwable;

/**
 * Tugas piket harian, dijalankan sekali sehari:
 *   1. Denda piket kemarin dan sebelumnya yang tidak dikirimi foto (PiketPemeriksaan::dendaTerlewat).
 *   2. Pengingat piket untuk hari ini (H) dan besok (H-1) (NotifikasiService::pengingatPiket).
 *
 * Dipakai oleh `php spark piket:harian` dan oleh penjadwal `php spark wa:jalan`.
 * Keduanya aman dijalankan berulang: denda tidak pernah dobel dan pengingat yang sama dilewati.
 */
class PiketHarian
{
    /**
     * @return array{tanggal: string, denda: list<array>, galat_denda: ?string, pengingat: array{dikirim: list<array>, dilewati: list<array>}}
     */
    public function jalankan(DateTimeImmutable $tanggal, bool $cobaSaja = false): array
    {
        $hasil = [
            'tanggal'     => $tanggal->format('Y-m-d'),
            'denda'       => [],
            'galat_denda' => null,
            'pengingat'   => ['dikirim' => [], 'dilewati' => []],
        ];

        // Denda gagal (mis. tarif denda belum diisi) tidak boleh menghentikan pengingat.
        try {
            $hasil['denda'] = (new PiketPemeriksaan())->dendaTerlewat($hasil['tanggal'], $cobaSaja);
        } catch (Throwable $e) {
            log_message('error', 'Denda piket harian gagal: ' . $e->getMessage());
            $hasil['galat_denda'] = $e->getMessage();
        }

        $hasil['pengingat'] = (new NotifikasiService())->pengingatPiket($tanggal, $cobaSaja);

        return $hasil;
    }
}
