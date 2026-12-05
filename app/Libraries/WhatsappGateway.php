<?php

namespace App\Libraries;

use Config\Services;
use Throwable;

/**
 * Pengirim WhatsApp. Dua mode (WHATSAPP_GATEWAY di .env):
 *   simulasi  tidak menghubungi siapa pun, untuk uji dan demo (bawaan)
 *   fonnte    POST https://api.fonnte.com/send  (header Authorization: token)
 *
 * "Berhasil" dari Fonnte berarti pesan DITERIMA layanan (masuk antrean mereka),
 * bukan jaminan sudah sampai di HP penerima.
 */
class WhatsappGateway
{
    public const AWALAN_SIMULASI = 'SIMULASI';

    public static function nama(): string
    {
        return strtolower(trim((string) env('WHATSAPP_GATEWAY', 'simulasi'))) === 'fonnte' ? 'fonnte' : 'simulasi';
    }

    public function siap(): bool
    {
        return self::nama() === 'simulasi' || trim((string) env('FONNTE_TOKEN', '')) !== '';
    }

    /**
     * "0812-3456-7890", "+62 812...", "812..." -> "62812...". Null jika bukan nomor HP Indonesia.
     */
    public static function normalisasiNomor(string $nomor): ?string
    {
        $angka = preg_replace('/[\s\-\.\(\)\+]+/', '', trim($nomor)) ?? '';

        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62' . $angka;
        }

        return preg_match('/^628[0-9]{7,12}$/', $angka) === 1 ? $angka : null;
    }

    /** @return array{ok: bool, keterangan: string} */
    public function kirim(string $nomor, string $pesan): array
    {
        if (self::nama() === 'simulasi') {
            return ['ok' => true, 'keterangan' => self::AWALAN_SIMULASI . ': pesan tidak benar-benar dikirim.'];
        }

        try {
            $http = Services::curlrequest([
                'timeout'         => 15,
                'connect_timeout' => 5,
                'http_errors'     => false,
            ], null, null, false);

            $respon = $http->post('https://api.fonnte.com/send', [
                'headers'     => ['Authorization' => trim((string) env('FONNTE_TOKEN', ''))],
                'form_params' => ['target' => $nomor, 'message' => $pesan, 'countryCode' => '62'],
            ]);
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp: gagal menghubungi Fonnte: ' . $e->getMessage());

            return ['ok' => false, 'keterangan' => 'Layanan WhatsApp tidak menjawab. Cek HP penerima sebelum kirim ulang.'];
        }

        return self::bacaJawaban((string) $respon->getBody(), $respon->getStatusCode());
    }

    /**
     * Jawaban Fonnte: {"status": true, ...} atau {"status": false, "reason": "..."}.
     * Sebagian jawaban gagal memakai "Status" (S besar), jadi nama kunci disamakan dulu.
     *
     * @return array{ok: bool, keterangan: string}
     */
    public static function bacaJawaban(string $badan, int $kodeHttp): array
    {
        $data = json_decode($badan, true);
        if (! is_array($data)) {
            return ['ok' => false, 'keterangan' => 'Jawaban layanan WhatsApp tidak terbaca (HTTP ' . $kodeHttp . ').'];
        }
        $data = array_change_key_case($data, CASE_LOWER);

        if (($data['status'] ?? false) === true) {
            return ['ok' => true, 'keterangan' => 'Diterima Fonnte.'];
        }

        return ['ok' => false, 'keterangan' => 'Ditolak Fonnte: ' . (string) ($data['reason'] ?? 'tanpa alasan')];
    }
}
