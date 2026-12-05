<?php

namespace App\Libraries;

use App\Models\NotifikasiModel;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Antrean WhatsApp otomatis, memakai tiga kolom di tabel notifikasi:
 *   status_wa      menunggu -> terkirim | gagal   (NULL = tidak dikirim lewat WhatsApp)
 *   waktu_kirim_wa waktu percobaan kirim (WIB)
 *   keterangan_wa  hasil atau alasan gagal
 *
 * Antrean diisi NotifikasiModel::kirim(). Pengiriman dilakukan di sini, di luar transaksi
 * pembayaran/pemesanan, jadi gangguan WhatsApp tidak pernah menggagalkan fitur lain.
 */
class WhatsappService
{
    public const ULANG_MANUAL = 'Dikirim ulang oleh pemilik.';

    /** Pesan yang sedang diproses tidak diambil proses lain selama sekian menit. */
    private const MENIT_KUNCI = 5;

    private WhatsappGateway $gateway;

    public function __construct(?WhatsappGateway $gateway = null)
    {
        $this->gateway = $gateway ?? new WhatsappGateway();
    }

    /**
     * Kirim pesan berstatus menunggu, paling lama dulu.
     *
     * @return array{siap: bool, terkirim: int, gagal: int, ditunda: int}
     */
    public function prosesAntrean(?int $batas = null): array
    {
        $hasil = ['siap' => $this->gateway->siap(), 'terkirim' => 0, 'gagal' => 0, 'ditunda' => 0];

        // Token belum diisi: biarkan tetap menunggu, jangan ditandai gagal
        if (! $hasil['siap']) {
            return $hasil;
        }

        $config  = config('Whatsapp');
        $db      = db_connect();
        $kunci   = $this->sekarang()->modify('-' . self::MENIT_KUNCI . ' minutes')->format('Y-m-d H:i:s');
        $antrean = $db->table('notifikasi n')
            ->select('n.id_notifikasi, n.id_tagihan, n.pesan, n.waktu_kirim, n.keterangan_wa, g.nama, g.no_hp, t.status_tagihan')
            ->join('pengguna g', 'g.id_pengguna = n.id_pengguna')
            ->join('tagihan t', 't.id_tagihan = n.id_tagihan', 'left')
            ->where('n.status_wa', 'menunggu')
            ->groupStart()
                ->where('n.waktu_kirim_wa', null)
                ->orWhere('n.waktu_kirim_wa <', $kunci)
            ->groupEnd()
            ->orderBy('n.id_notifikasi', 'ASC')
            ->limit($batas ?? $config->perProses)
            ->get()->getResultArray();

        foreach ($antrean as $n) {
            $id = (int) $n['id_notifikasi'];

            // Klaim dulu, supaya jadwal otomatis dan tombol di halaman tidak mengirim ganda
            $db->table('notifikasi')
                ->where('id_notifikasi', $id)
                ->where('status_wa', 'menunggu')
                ->groupStart()
                    ->where('waktu_kirim_wa', null)
                    ->orWhere('waktu_kirim_wa <', $kunci)
                ->groupEnd()
                ->update(['waktu_kirim_wa' => $this->sekarang()->format('Y-m-d H:i:s')]);
            if ($db->affectedRows() !== 1) {
                continue;
            }

            $alasan = self::alasanLewati($n, $this->sekarang(), $config->maksUmurHari);
            $nomor  = WhatsappGateway::normalisasiNomor((string) $n['no_hp']);

            if ($alasan === null && $nomor === null) {
                $alasan = 'Nomor HP penerima tidak valid.';
            }

            $kirim = $alasan !== null
                ? ['ok' => false, 'keterangan' => $alasan]
                : $this->gateway->kirim($nomor, self::susunPesan((string) $n['nama'], (string) $n['pesan']));

            // Perangkat Fonnte sedang putus: pesan belum terkirim dan tidak ditandai gagal. Tetap menunggu dan
            // dicoba lagi otomatis (setelah jeda kunci), sampai tersambung lagi atau umurnya lewat batas hari.
            // Sisa antrean tidak disentuh, karena semuanya pasti ditolak juga.
            if (! $kirim['ok'] && ($kirim['sementara'] ?? false)) {
                $awalan = str_starts_with((string) $n['keterangan_wa'], self::ULANG_MANUAL) ? self::ULANG_MANUAL . ' ' : '';
                $db->table('notifikasi')->where('id_notifikasi', $id)->update([
                    'status_wa'      => 'menunggu',
                    'waktu_kirim_wa' => $this->sekarang()->format('Y-m-d H:i:s'),
                    'keterangan_wa'  => $awalan . 'Ditunda, dicoba lagi otomatis: ' . $kirim['keterangan'],
                ]);
                $hasil['ditunda']++;

                break;
            }

            $db->table('notifikasi')->where('id_notifikasi', $id)->update([
                'status_wa'      => $kirim['ok'] ? 'terkirim' : 'gagal',
                'waktu_kirim_wa' => $this->sekarang()->format('Y-m-d H:i:s'),
                'keterangan_wa'  => $kirim['keterangan'],
            ]);

            $hasil[$kirim['ok'] ? 'terkirim' : 'gagal']++;
        }

        return $hasil;
    }

    /** Masukkan lagi pesan GAGAL ke antrean. false jika tidak ada atau statusnya bukan gagal. */
    public function kirimUlang(int $idNotifikasi): bool
    {
        $db = db_connect();
        $db->table('notifikasi')
            ->where('id_notifikasi', $idNotifikasi)
            ->where('status_wa', 'gagal')
            ->update(['status_wa' => 'menunggu', 'waktu_kirim_wa' => null, 'keterangan_wa' => self::ULANG_MANUAL]);

        return $db->affectedRows() === 1;
    }

    /** Alasan sebuah antrean tidak usah dikirim, atau null jika boleh dikirim. */
    public static function alasanLewati(array $n, DateTimeImmutable $sekarang, int $maksUmurHari): ?string
    {
        if (($n['status_tagihan'] ?? null) === 'lunas' && str_starts_with((string) $n['pesan'], 'Pengingat:')) {
            return 'Tidak dikirim: tagihan sudah lunas.';
        }

        $batas = $sekarang->modify('-' . $maksUmurHari . ' days')->format('Y-m-d H:i:s');
        if (! str_starts_with((string) ($n['keterangan_wa'] ?? ''), self::ULANG_MANUAL) && (string) $n['waktu_kirim'] < $batas) {
            return 'Tidak dikirim: antrean sudah lebih dari ' . $maksUmurHari . ' hari.';
        }

        return null;
    }

    public static function susunPesan(string $nama, string $pesan): string
    {
        return '*Kos 15*' . "\n" . 'Halo ' . trim($nama) . ",\n\n" . trim($pesan)
            . "\n\n" . '_Pesan otomatis, mohon tidak dibalas._';
    }

    private function sekarang(): DateTimeImmutable
    {
        return new DateTimeImmutable(NotifikasiModel::sekarangWib(), new DateTimeZone('Asia/Jakarta'));
    }
}
