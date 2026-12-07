<?php

namespace App\Libraries;

use DateTimeImmutable;

/**
 * Aturan pengunjung menginap (KF-26). Murni PHP tanpa database, supaya mudah diuji.
 *
 * Keputusan yang di SRS ditulis "ditentukan saat pembuatan kode":
 *  - Yang mencatat kunjungan adalah penghuni. Pemilik memantau dan bisa menghapus yang belum ditagih.
 *  - Batas menginap = jumlah MALAM TAMU per minggu (Senin-Minggu) untuk satu sewa,
 *    dijumlah dari semua tamu. Dua tamu menginap satu malam = 2 malam. Sama dengan cara biaya dihitung.
 *  - Malam dihitung pada tanggal malamnya. Menginap Sabtu-Selasa (3 malam) = 2 malam minggu ini + 1 malam minggu depan.
 *  - Tanggal masuk paling cepat kemarin (tamu datang malam, didaftarkan besok pagi) dan paling lambat 30 hari lagi.
 *  - Satu kunjungan paling lama 7 malam dan harus di dalam masa sewa.
 *  - Data tamu cukup nama dan nomor HP. Tamu yang sama dikenali dari nomor HP-nya.
 *  - Biaya = jumlah malam x tarif_menginap_per_hari, ditagih lewat tagihan listrik_air bulan tanggal keluar.
 */
final class PengunjungAturan
{
    public const NAMA_MIN       = 3;
    public const NAMA_MAKS      = 100;
    public const MALAM_MAKS     = 7;
    public const HARI_KE_DEPAN  = 30;
    public const MUNDUR_HARI    = 1;

    public const STATUS = [
        'akan_datang' => 'Akan datang',
        'menginap'    => 'Sedang menginap',
        'selesai'     => 'Selesai',
    ];

    public const LENCANA = [
        'akan_datang' => 'lencana-biru',
        'menginap'    => 'lencana-kuning',
        'selesai'     => 'lencana-abu',
    ];

    /** Jumlah malam: selisih tanggal keluar dan masuk. */
    public static function malam(string $masuk, string $keluar): int
    {
        $a = new DateTimeImmutable(substr($masuk, 0, 10));
        $b = new DateTimeImmutable(substr($keluar, 0, 10));

        return $b > $a ? (int) $a->diff($b)->days : 0;
    }

    /** Senin (Y-m-d) dari minggu tanggal ini. */
    public static function awalMinggu(string $tanggal): string
    {
        $t = new DateTimeImmutable(substr($tanggal, 0, 10));

        return $t->modify('-' . ((int) $t->format('N') - 1) . ' days')->format('Y-m-d');
    }

    /**
     * Jumlah malam per minggu dari daftar kunjungan.
     *
     * @param list<array{tanggal_masuk: string, tanggal_keluar: string}> $kunjungan
     *
     * @return array<string, int> Senin (Y-m-d) => malam
     */
    public static function malamPerMinggu(array $kunjungan): array
    {
        $hasil = [];
        foreach ($kunjungan as $k) {
            $t      = new DateTimeImmutable(substr($k['tanggal_masuk'], 0, 10));
            $keluar = substr($k['tanggal_keluar'], 0, 10);
            while ($t->format('Y-m-d') < $keluar) {
                $senin         = self::awalMinggu($t->format('Y-m-d'));
                $hasil[$senin] = ($hasil[$senin] ?? 0) + 1;
                $t             = $t->modify('+1 day');
            }
        }
        ksort($hasil);

        return $hasil;
    }

    /**
     * Alasan tanggal kunjungan ditolak, atau null jika boleh.
     *
     * @param array{tanggal_mulai: string, tanggal_berakhir: string} $sewa
     * @param list<array>                                            $lainSewa  kunjungan lain pada sewa yang sama
     * @param list<array>                                            $lainTamu  kunjungan lain dengan nomor HP tamu yang sama (semua sewa)
     */
    public static function alasanDitolak(
        string $masuk,
        string $keluar,
        string $hariIni,
        array $sewa,
        array $lainSewa,
        array $lainTamu,
        int $batasPerMinggu
    ): ?string {
        if (! self::tanggalValid($masuk) || ! self::tanggalValid($keluar)) {
            return 'Tanggal masuk dan keluar wajib diisi dengan benar.';
        }
        if ($keluar <= $masuk) {
            return 'Tanggal keluar harus sesudah tanggal masuk (minimal 1 malam).';
        }

        $hari     = new DateTimeImmutable($hariIni);
        $paling   = $hari->modify('-' . self::MUNDUR_HARI . ' day')->format('Y-m-d');
        $lambat   = $hari->modify('+' . self::HARI_KE_DEPAN . ' days')->format('Y-m-d');
        if ($masuk < $paling) {
            return 'Tanggal masuk paling cepat kemarin. Kunjungan yang sudah lewat tidak bisa didaftarkan.';
        }
        if ($masuk > $lambat) {
            return 'Tanggal masuk paling lambat ' . self::HARI_KE_DEPAN . ' hari dari hari ini.';
        }

        $malam = self::malam($masuk, $keluar);
        if ($malam > self::MALAM_MAKS) {
            return 'Satu kunjungan paling lama ' . self::MALAM_MAKS . ' malam.';
        }
        if ($masuk < substr($sewa['tanggal_mulai'], 0, 10) || $keluar > substr($sewa['tanggal_berakhir'], 0, 10)) {
            return 'Tanggal kunjungan harus di dalam masa sewa kamu.';
        }

        foreach ($lainTamu as $k) {
            if ($masuk < substr($k['tanggal_keluar'], 0, 10) && substr($k['tanggal_masuk'], 0, 10) < $keluar) {
                return 'Tamu dengan nomor HP ini sudah terdaftar menginap pada tanggal yang bertabrakan.';
            }
        }

        if ($batasPerMinggu > 0) {
            $baru  = self::malamPerMinggu([['tanggal_masuk' => $masuk, 'tanggal_keluar' => $keluar]]);
            $semua = self::malamPerMinggu(array_merge($lainSewa, [['tanggal_masuk' => $masuk, 'tanggal_keluar' => $keluar]]));
            foreach (array_keys($baru) as $senin) {
                if ($semua[$senin] > $batasPerMinggu) {
                    $sisa = max(0, $batasPerMinggu - ($semua[$senin] - $baru[$senin]));

                    return 'Melewati batas menginap ' . $batasPerMinggu . ' malam per minggu (minggu mulai Senin '
                        . (new DateTimeImmutable($senin))->format('d/m/Y') . '). Sisa minggu itu: ' . $sisa . ' malam.';
                }
            }
        }

        return null;
    }

    /** Status kunjungan menurut hari ini. */
    public static function status(string $masuk, string $keluar, string $hariIni): string
    {
        if ($hariIni < substr($masuk, 0, 10)) {
            return 'akan_datang';
        }

        return $hariIni < substr($keluar, 0, 10) ? 'menginap' : 'selesai';
    }

    /** Biaya kunjungan dalam rupiah bulat. */
    public static function biaya(int $malam, float $tarif): int
    {
        return (int) round($malam * $tarif);
    }

    /** Rapikan nomor HP: buang spasi, titik, strip; +62 menjadi 0. Null jika tidak valid. */
    public static function rapikanHp(string $hp): ?string
    {
        $hp = preg_replace('/[\s.\-()]/', '', trim($hp));
        if (str_starts_with($hp, '+62')) {
            $hp = '0' . substr($hp, 3);
        } elseif (str_starts_with($hp, '62')) {
            $hp = '0' . substr($hp, 2);
        }

        return preg_match('/^08\d{7,12}$/', $hp) ? $hp : null;
    }

    private static function tanggalValid(string $t): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $t);

        return $d !== false && $d->format('Y-m-d') === $t;
    }
}
