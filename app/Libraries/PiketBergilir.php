<?php

namespace App\Libraries;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;

/**
 * Pembuat jadwal piket bergilir. Murni PHP tanpa database, supaya mudah diuji.
 *
 * Aturan Kos 15:
 *  - Area dikelompokkan menurut siapa yang membersihkannya:
 *      lantai_1 : hanya penghuni lantai 1 (mis. Lorong Lantai 1)
 *      lantai_2 : hanya penghuni lantai 2 (mis. Lorong Lantai 2)
 *      semua    : penghuni kedua lantai (kamar mandi hanya ada di lantai 1, dapur bersama)
 *  - Tiap area berputar sendiri menurut urutan nomor kamar. Putaran melanjutkan
 *    orang terakhir yang pernah mendapat area itu, jadi jadwal minggu depan
 *    tidak mengulang dari kamar paling awal.
 *  - Penghuni hanya dijadwalkan selama masa sewanya (tanggal_mulai <= tanggal < tanggal_berakhir).
 *  - Satu orang diusahakan hanya satu area per hari. Jika semua orang di kelompok itu
 *    sudah dapat tugas hari itu, putaran tetap jalan (lebih baik dobel daripada area kosong).
 *  - Area dan tanggal yang sudah punya jadwal dilewati, jadi aman dibuat ulang.
 */
final class PiketBergilir
{
    public const KELOMPOK = [
        'semua'    => 'Semua penghuni (lantai 1 dan 2)',
        'lantai_1' => 'Penghuni lantai 1',
        'lantai_2' => 'Penghuni lantai 2',
    ];

    /** Area bawaan sesuai denah Kos 15. Pemilik bisa mengubahnya di form. */
    public const AREA_BAWAAN = [
        'semua'    => ['Kamar Mandi Lantai 1', 'Dapur Bersama'],
        'lantai_1' => ['Lorong Lantai 1'],
        'lantai_2' => ['Lorong Lantai 2'],
    ];

    public const HARI_MAKS     = 31;
    public const AREA_MAKS_PER = 6;

    /** 1 = Senin ... 7 = Minggu (format N pada date()). */
    public const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /**
     * Daftar tanggal Y-m-d mulai $mulai sebanyak $jumlahHari, hanya pada hari yang dipilih.
     *
     * @param list<int> $hariDipilih 1..7
     *
     * @return list<string>
     */
    public static function tanggal(string $mulai, int $jumlahHari, array $hariDipilih): array
    {
        $awal    = new DateTimeImmutable($mulai);
        $periode = new DatePeriod($awal, new DateInterval('P1D'), max(0, $jumlahHari - 1));
        $hasil   = [];
        foreach ($periode as $t) {
            if (in_array((int) $t->format('N'), $hariDipilih, true)) {
                $hasil[] = $t->format('Y-m-d');
            }
        }

        return $hasil;
    }

    /**
     * Ubah teks area (satu per baris atau dipisah koma) menjadi daftar unik.
     *
     * @return list<string>
     */
    public static function uraiArea(string $teks): array
    {
        $hasil = [];
        foreach (preg_split('/[\r\n,]+/', $teks) ?: [] as $a) {
            $a = trim(preg_replace('/\s+/', ' ', $a));
            if ($a !== '' && ! isset($hasil[mb_strtolower($a)])) {
                $hasil[mb_strtolower($a)] = $a;
            }
        }

        return array_values($hasil);
    }

    /** Kunci pembanding area dan tanggal (huruf besar kecil diabaikan). */
    public static function kunci(string $area, string $tanggal): string
    {
        return mb_strtolower(trim($area)) . '|' . substr($tanggal, 0, 10);
    }

    /**
     * Susun jadwal.
     *
     * @param list<string>                     $tanggal   Y-m-d, urut
     * @param array<string, list<string>>      $area      kelompok => daftar area
     * @param list<array>                      $penghuni  tiap baris: id_sewa, id_pengguna, nama, nomor_kamar, lantai, tanggal_mulai, tanggal_berakhir
     * @param array<string, int>               $terakhir  mb_strtolower(area) => id_sewa terakhir yang mendapat area itu
     * @param array<string, true>              $sudahAda  kunci(area, tanggal) => true untuk jadwal yang sudah ada
     * @param array<string, array<int, true>>  $sibuk     tanggal => [id_sewa => true] untuk tugas yang sudah ada di hari itu
     *
     * @return array{jadwal: list<array>, dilewati: list<array>, kosong: list<array>}
     *   jadwal   : baris baru (tanggal, area, kelompok, id_sewa, id_pengguna, nama, nomor_kamar)
     *   dilewati : area+tanggal yang sudah punya jadwal
     *   kosong   : area+tanggal tanpa penghuni yang bisa ditugaskan
     */
    public static function susun(array $tanggal, array $area, array $penghuni, array $terakhir = [], array $sudahAda = [], array $sibuk = []): array
    {
        usort($penghuni, static fn ($a, $b) => strnatcmp((string) $a['nomor_kamar'], (string) $b['nomor_kamar']) ?: ((int) $a['id_sewa'] <=> (int) $b['id_sewa']));

        $hasil = ['jadwal' => [], 'dilewati' => [], 'kosong' => []];

        foreach ($tanggal as $tgl) {
            $sibukHariIni = $sibuk[$tgl] ?? [];

            foreach (self::KELOMPOK as $kelompok => $_) {
                $calon = array_values(array_filter($penghuni, static fn ($p) => self::masukKelompok($p, $kelompok) && self::sewaBerlaku($p, $tgl)));

                foreach ($area[$kelompok] ?? [] as $namaArea) {
                    $baris = ['tanggal' => $tgl, 'area' => $namaArea, 'kelompok' => $kelompok];

                    if (isset($sudahAda[self::kunci($namaArea, $tgl)])) {
                        $hasil['dilewati'][] = $baris;

                        continue;
                    }
                    if ($calon === []) {
                        $hasil['kosong'][] = $baris;

                        continue;
                    }

                    $kunciArea = mb_strtolower($namaArea);
                    $awal      = self::posisiSetelah($calon, $terakhir[$kunciArea] ?? null);
                    $pilih     = null;
                    $n         = count($calon);
                    for ($i = 0; $i < $n; $i++) {
                        $p = $calon[($awal + $i) % $n];
                        if (! isset($sibukHariIni[(int) $p['id_sewa']])) {
                            $pilih = $p;
                            break;
                        }
                    }
                    $pilih ??= $calon[$awal % $n];

                    $terakhir[$kunciArea]                    = (int) $pilih['id_sewa'];
                    $sibukHariIni[(int) $pilih['id_sewa']]   = true;
                    $hasil['jadwal'][] = $baris + [
                        'id_sewa'     => (int) $pilih['id_sewa'],
                        'id_pengguna' => (int) $pilih['id_pengguna'],
                        'nama'        => (string) $pilih['nama'],
                        'nomor_kamar' => (string) $pilih['nomor_kamar'],
                    ];
                }
            }
        }

        return $hasil;
    }

    /** Pesan ringkas untuk satu penghuni yang mendapat beberapa jadwal sekaligus. */
    public static function pesanRingkas(array $jadwalSatuOrang): string
    {
        $bagian = [];
        foreach ($jadwalSatuOrang as $j) {
            $t        = new DateTimeImmutable($j['tanggal']);
            $bagian[] = self::NAMA_HARI[(int) $t->format('N')] . ' ' . $t->format('d/m') . ' (' . $j['area'] . ')';
        }

        return 'Jadwal piket bergilir kamu: ' . implode(', ', $bagian)
            . '. Foto bukti dikirim langsung dari kamera pada hari piket.';
    }

    private static function masukKelompok(array $p, string $kelompok): bool
    {
        return match ($kelompok) {
            'lantai_1' => (int) $p['lantai'] === 1,
            'lantai_2' => (int) $p['lantai'] === 2,
            default    => true,
        };
    }

    private static function sewaBerlaku(array $p, string $tanggal): bool
    {
        return substr((string) $p['tanggal_mulai'], 0, 10) <= $tanggal
            && $tanggal < substr((string) $p['tanggal_berakhir'], 0, 10);
    }

    /** Indeks orang sesudah $idSewaTerakhir di daftar calon, atau 0 jika tidak ada. */
    private static function posisiSetelah(array $calon, ?int $idSewaTerakhir): int
    {
        if ($idSewaTerakhir === null) {
            return 0;
        }
        foreach ($calon as $i => $p) {
            if ((int) $p['id_sewa'] === $idSewaTerakhir) {
                return ($i + 1) % count($calon);
            }
        }

        return 0;
    }
}
