<?php

namespace App\Commands;

use App\Models\NotifikasiModel;
use App\Models\PenggunaModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Perintah terjadwal pembatalan otomatis sewa & tagihan DP/pelunasan yang melewati jatuh tempo.
 * Jalankan berkala (misal tiap 5-15 menit):
 *   php spark kos:pembatalan-otomatis
 */
class PembatalanOtomatis extends BaseCommand
{
    protected $group       = 'Kos 15';
    protected $name        = 'kos:pembatalan-otomatis';
    protected $description = 'Membatalkan tagihan sewa (DP/Pelunasan) dan sewa yang melewati jatuh tempo.';

    public function run(array $params)
    {
        $db       = \Config\Database::connect();
        $sekarang = NotifikasiModel::sekarangWib();
        $batal    = 0;

        // 1. Tagihan DP atau Pelunasan yang belum bayar dan sudah lewat tanggal_jatuh_tempo
        $tagihanTelat = $db->table('tagihan t')
            ->select('t.*, s.status_sewa, p.id_pengguna, p.id_kamar, k.nomor_kamar')
            ->join('sewa s', 's.id_sewa = t.id_sewa')
            ->join('pemesanan p', 'p.id_pemesanan = s.id_pemesanan')
            ->join('kamar k', 'k.id_kamar = p.id_kamar')
            ->whereIn('t.jenis_tagihan', ['dp', 'pelunasan'])
            ->where('t.status_tagihan', 'belum_bayar')
            ->where('t.tanggal_jatuh_tempo <', $sekarang)
            ->get()->getResultArray();

        foreach ($tagihanTelat as $t) {
            $db->transStart();

            // Jangan batalkan jika ada pembayaran tunai yang sedang menunggu konfirmasi pemilik
            $menungguTunai = $db->table('pembayaran')
                ->where('id_tagihan', $t['id_tagihan'])
                ->where('status_pembayaran', 'menunggu')
                ->where('metode', 'tunai')
                ->countAllResults();

            if ($menungguTunai > 0) {
                $db->transRollback();
                continue;
            }

            $idSewa = (int) $t['id_sewa'];

            // Batalkan semua tagihan DP/pelunasan yang belum dibayar pada sewa ini (DP yang sudah lunas tetap lunas/hangus)
            $db->table('tagihan')
                ->where('id_sewa', $idSewa)
                ->whereIn('jenis_tagihan', ['dp', 'pelunasan'])
                ->where('status_tagihan', 'belum_bayar')
                ->update(['status_tagihan' => 'batal']);

            // Batalkan sewa terkait
            $db->table('sewa')
                ->where('id_sewa', $idSewa)
                ->where('status_sewa', 'menunggu_pembayaran')
                ->update(['status_sewa' => 'batal']);

            // Gagalkan pembayaran QRIS yang masih menggantung
            $db->table('pembayaran')
                ->where('id_tagihan', $t['id_tagihan'])
                ->where('status_pembayaran', 'menunggu')
                ->update(['status_pembayaran' => 'gagal']);

            // Kosongkan kamar jika tidak ada sewa aktif lain (mis. pada perpanjangan, sewa lama tetap aktif)
            $masihAktif = (int) $db->table('sewa s')
                ->join('pemesanan p', 'p.id_pemesanan = s.id_pemesanan')
                ->where('p.id_kamar', (int) $t['id_kamar'])
                ->where('s.status_sewa', 'aktif')
                ->countAllResults();

            if ($masihAktif === 0) {
                $db->table('kamar')
                    ->where('id_kamar', (int) $t['id_kamar'])
                    ->update(['status_kamar' => 'kosong']);
            }

            $db->transComplete();

            if ($db->transStatus()) {
                $batal++;
                $this->kirimNotifikasiBatal((int) $t['id_pengguna'], (string) $t['nomor_kamar'], (int) $t['id_tagihan']);
            }
        }

        // 2. Pengaman: sewa menunggu_pembayaran yang belum dipilih skemanya sama sekali hingga melewati H-1 23:59:59
        $sewaTanpaSkema = $db->table('sewa s')
            ->select('s.id_sewa, s.tanggal_mulai, p.id_pengguna, p.id_kamar, k.nomor_kamar')
            ->join('pemesanan p', 'p.id_pemesanan = s.id_pemesanan')
            ->join('kamar k', 'k.id_kamar = p.id_kamar')
            ->where('s.status_sewa', 'menunggu_pembayaran')
            ->where("NOT EXISTS (SELECT 1 FROM tagihan t WHERE t.id_sewa = s.id_sewa AND t.jenis_tagihan IN ('dp','pelunasan'))", null, false)
            ->get()->getResultArray();

        $zona = new DateTimeZone('Asia/Jakarta');
        $dtSekarang = new DateTimeImmutable($sekarang, $zona);

        foreach ($sewaTanpaSkema as $s) {
            $batasHMin1 = (new DateTimeImmutable($s['tanggal_mulai'] . ' 00:00:00', $zona))
                ->modify('-1 day')
                ->setTime(23, 59, 59);

            if ($dtSekarang <= $batasHMin1) {
                continue;
            }

            $db->transStart();
            $idSewa = (int) $s['id_sewa'];

            $db->table('sewa')
                ->where('id_sewa', $idSewa)
                ->where('status_sewa', 'menunggu_pembayaran')
                ->update(['status_sewa' => 'batal']);

            $masihAktif = (int) $db->table('sewa s')
                ->join('pemesanan p', 'p.id_pemesanan = s.id_pemesanan')
                ->where('p.id_kamar', (int) $s['id_kamar'])
                ->where('s.status_sewa', 'aktif')
                ->countAllResults();

            if ($masihAktif === 0) {
                $db->table('kamar')
                    ->where('id_kamar', (int) $s['id_kamar'])
                    ->update(['status_kamar' => 'kosong']);
            }

            $db->transComplete();

            if ($db->transStatus()) {
                $batal++;
                $this->kirimNotifikasiBatal((int) $s['id_pengguna'], (string) $s['nomor_kamar'], null);
            }
        }

        CLI::write("Selesai. {$batal} sewa/tagihan melewati batas waktu otomatis dibatalkan.", 'green');
    }

    private function kirimNotifikasiBatal(int $idPengguna, string $nomorKamar, ?int $idTagihan): void
    {
        try {
            $notif = model(NotifikasiModel::class);
            $notif->kirim(
                $idPengguna,
                'tagihan',
                'Sewa kamar ' . $nomorKamar . ' dibatalkan otomatis karena melewati batas waktu pembayaran.',
                $idTagihan
            );

            foreach (model(PenggunaModel::class)->where('role', 'pemilik')->findAll() as $pemilik) {
                $notif->kirim(
                    (int) $pemilik['id_pengguna'],
                    'tagihan',
                    'Sewa kamar ' . $nomorKamar . ' dibatalkan otomatis oleh sistem karena pembayaran melewati jatuh tempo.',
                    $idTagihan
                );
            }
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi pembatalan otomatis gagal: ' . $e->getMessage());
        }
    }
}
