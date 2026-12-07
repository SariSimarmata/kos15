<?php

namespace App\Libraries;

use App\Models\InfoKosModel;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Penjadwal WhatsApp otomatis. Satu "tik" (dipanggil tiap menit oleh `php spark wa:jalan`) melakukan:
 *
 *   1. Pada atau sesudah jam pengingat (info_kos.jam_pengingat, WIB) dan BELUM dijalankan hari ini,
 *      membuat pengingat tagihan H-n (NotifikasiService::pengingatTagihan).
 *      Bila komputer baru menyala sesudah jam itu, pengingat hari ini tetap dibuat pada tik pertama.
 *   2. Pada waktu yang sama, sekali sehari, menjalankan tugas piket harian (PiketHarian):
 *      denda piket yang terlewat dan pengingat piket hari ini serta besok.
 *   3. Mengirim antrean WhatsApp (WhatsappService::prosesAntrean).
 *
 * Dua berkas kecil di writable/ menyimpan keadaannya (tanpa tabel baru):
 *   wa_pengingat_terakhir.txt   tanggal (Y-m-d) terakhir pengingat berhasil dibuat
 *   piket_harian_terakhir.txt   tanggal (Y-m-d) terakhir tugas piket harian berhasil dijalankan
 *   wa_detak.txt                waktu tik terakhir, dipakai halaman WhatsApp untuk menunjukkan penjadwal hidup atau mati
 */
class PenjadwalWhatsapp
{
    public const ZONA_WAKTU = 'Asia/Jakarta';

    /** Penjadwal dianggap mati bila tidak ada tik selama sekian menit. */
    public const DETAK_AKTIF_MENIT = 5;

    private string $folder;

    public function __construct(?string $folder = null)
    {
        $this->folder = rtrim($folder ?? WRITEPATH, '/\\') . DIRECTORY_SEPARATOR;
    }

    public static function sekarang(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(self::ZONA_WAKTU));
    }

    /**
     * Sudah waktunya membuat pengingat hari ini?
     * Ya bila jam sekarang sudah mencapai jam pengingat dan hari ini belum pernah dijalankan.
     */
    public static function waktunyaPengingat(DateTimeImmutable $kini, string $jam, ?string $hariTerakhir): bool
    {
        if ($hariTerakhir === $kini->format('Y-m-d')) {
            return false;
        }

        // "HH:MM" bisa dibandingkan sebagai teks
        return $kini->format('H:i') >= $jam;
    }

    /**
     * @return array{jam: string, pengingat: array|null, galat_pengingat: string|null, piket: array|null, galat_piket: string|null, antrean: array}
     */
    public function tik(?DateTimeImmutable $kini = null): array
    {
        $kini = $kini ?? self::sekarang();
        $this->catatDetak($kini);

        $jam   = (string) model(InfoKosModel::class)->ambil()['jam_pengingat'];
        $hasil = ['jam' => $jam, 'pengingat' => null, 'galat_pengingat' => null, 'piket' => null, 'galat_piket' => null, 'antrean' => []];

        if (self::waktunyaPengingat($kini, $jam, $this->hariTerakhir())) {
            try {
                $hasil['pengingat'] = (new NotifikasiService())->pengingatTagihan($kini);
                $this->catatHariTerakhir($kini);
            } catch (Throwable $e) {
                // Tidak dicatat sebagai selesai, jadi dicoba lagi pada tik berikutnya. Antrean tetap diproses.
                log_message('error', 'Pengingat otomatis gagal: ' . $e->getMessage());
                $hasil['galat_pengingat'] = $e->getMessage();
            }
        }

        if (self::waktunyaPengingat($kini, $jam, $this->baca('piket_harian_terakhir.txt'))) {
            try {
                $hasil['piket'] = (new PiketHarian())->jalankan($kini);
                $this->tulis('piket_harian_terakhir.txt', $kini->format('Y-m-d'));
            } catch (Throwable $e) {
                log_message('error', 'Piket harian otomatis gagal: ' . $e->getMessage());
                $hasil['galat_piket'] = $e->getMessage();
            }
        }

        $hasil['antrean'] = (new WhatsappService())->prosesAntrean();

        return $hasil;
    }

    /** @return array{aktif: bool, terakhir: ?string, hari_pengingat: ?string, jam: string} */
    public function status(?DateTimeImmutable $kini = null): array
    {
        $kini     = $kini ?? self::sekarang();
        $terakhir = $this->baca('wa_detak.txt');
        $aktif    = false;

        if ($terakhir !== null) {
            $waktu = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $terakhir, new DateTimeZone(self::ZONA_WAKTU));
            $aktif = $waktu !== false && ($kini->getTimestamp() - $waktu->getTimestamp()) <= self::DETAK_AKTIF_MENIT * 60;
        }

        return [
            'aktif'          => $aktif,
            'terakhir'       => $terakhir,
            'hari_pengingat' => $this->hariTerakhir(),
            'jam'            => (string) model(InfoKosModel::class)->ambil()['jam_pengingat'],
        ];
    }

    public function hariTerakhir(): ?string
    {
        return $this->baca('wa_pengingat_terakhir.txt');
    }

    private function catatHariTerakhir(DateTimeImmutable $kini): void
    {
        $this->tulis('wa_pengingat_terakhir.txt', $kini->format('Y-m-d'));
    }

    private function catatDetak(DateTimeImmutable $kini): void
    {
        $this->tulis('wa_detak.txt', $kini->format('Y-m-d H:i:s'));
    }

    private function baca(string $nama): ?string
    {
        $isi = @file_get_contents($this->folder . $nama);

        return $isi === false || trim($isi) === '' ? null : trim($isi);
    }

    private function tulis(string $nama, string $isi): void
    {
        if (@file_put_contents($this->folder . $nama, $isi, LOCK_EX) === false) {
            log_message('error', 'Penjadwal WhatsApp: tidak bisa menulis ' . $nama);
        }
    }
}
