<?php

namespace App\Libraries;

use App\Models\InfoKosModel;
use App\Models\NotifikasiModel;
use App\Models\PiketModel;
use App\Models\TagihanModel;
use DateTimeImmutable;
use DomainException;
use RuntimeException;
use Throwable;

/**
 * Pemeriksaan foto piket dan denda (Kartu 9).
 *
 * Aturan denda: SATU denda per piket yang terlewat, sebesar info_kos.denda_piket_per_hari.
 *  - Terlewat = status masih 'terjadwal', tidak ada foto, dan tanggal piket sudah lewat.
 *  - Piket 'menunggu_konfirmasi' tidak pernah didenda otomatis.
 *  - Ditolak pada hari piket: kembali 'terjadwal' supaya penghuni bisa kirim ulang.
 *  - Ditolak setelah hari piket: langsung 'terlambat' dan didenda.
 */
class PiketPemeriksaan
{
    /** Denda jatuh tempo sekian hari setelah dibuat, pukul 23.59 WIB. */
    public const HARI_JATUH_TEMPO = 3;

    /** Pemilik menerima foto: status menjadi selesai. */
    public function terima(int $idPiket): void
    {
        $piket = $this->ambil($idPiket);

        $db = db_connect();
        $db->table('piket')
            ->where('id_piket', $idPiket)->where('status_piket', 'menunggu_konfirmasi')
            ->update(['status_piket' => 'selesai', 'catatan_admin' => null]);
        if ($db->affectedRows() !== 1) {
            throw new DomainException('Piket ini tidak sedang menunggu konfirmasi.');
        }

        $this->beriTahu((int) $piket['id_pengguna'], 'piket', 'Foto piket area ' . $piket['area']
            . ' tanggal ' . tanggal_indonesia($piket['tanggal_piket']) . ' diterima.');
    }

    /**
     * Pemilik menolak foto. Catatan wajib.
     *
     * @return bool true jika penghuni masih bisa kirim ulang, false jika langsung didenda
     */
    public function tolak(int $idPiket, string $catatan): bool
    {
        $catatan = trim($catatan);
        if ($catatan === '') {
            throw new DomainException('Catatan wajib diisi saat menolak foto.');
        }
        $piket = $this->ambil($idPiket);
        if ($piket['status_piket'] !== 'menunggu_konfirmasi') {
            throw new DomainException('Piket ini tidak sedang menunggu konfirmasi.');
        }

        $hariIni    = PiketAturan::hariIni();
        $kirimUlang = $piket['tanggal_piket'] >= $hariIni;

        if ($kirimUlang) {
            $db = db_connect();
            $db->table('piket')
                ->where('id_piket', $idPiket)->where('status_piket', 'menunggu_konfirmasi')
                ->update(['status_piket' => 'terjadwal', 'catatan_admin' => $catatan, 'foto_piket' => null, 'waktu_piket' => null]);
            if ($db->affectedRows() !== 1) {
                throw new DomainException('Piket ini tidak sedang menunggu konfirmasi.');
            }
            if (! empty($piket['foto_piket'])) {
                @unlink(WRITEPATH . PiketAturan::FOLDER . basename($piket['foto_piket']));
            }
            $this->beriTahu((int) $piket['id_pengguna'], 'piket', 'Foto piket area ' . $piket['area']
                . ' ditolak: ' . $catatan . '. Kirim ulang foto hari ini.');

            return true;
        }

        if (! $this->denda($piket, 'menunggu_konfirmasi', $catatan, $this->tarif(), $hariIni)) {
            throw new DomainException('Piket ini sudah diproses.');
        }

        return false;
    }

    /**
     * Perintah harian: denda semua piket yang terlewat tanpa foto. Aman dijalankan berulang.
     *
     * @param string $hariIni  Y-m-d (WIB)
     * @param bool   $cobaSaja true = hanya menampilkan, tidak menyimpan
     *
     * @return list<array> piket yang didenda
     */
    public function dendaTerlewat(string $hariIni, bool $cobaSaja = false): array
    {
        $tarif  = $this->tarif();
        $daftar = db_connect()->table('piket pk')
            ->select('pk.*, g.id_pengguna, g.nama')
            ->join('sewa s', 's.id_sewa = pk.id_sewa')
            ->join('pemesanan m', 'm.id_pemesanan = s.id_pemesanan')
            ->join('pengguna g', 'g.id_pengguna = m.id_pengguna')
            ->where('s.status_sewa', 'aktif') // sewa yang belum lunas, selesai, atau batal tidak didenda
            ->where('pk.status_piket', 'terjadwal')
            ->where('pk.id_tagihan', null)
            ->where('pk.foto_piket', null)
            ->where('pk.tanggal_piket <', $hariIni)
            ->orderBy('pk.tanggal_piket', 'ASC')
            ->get()->getResultArray();

        $hasil = [];
        foreach ($daftar as $piket) {
            $catatan = $piket['catatan_admin'] ?: 'Tidak ada bukti piket sampai akhir hari.';
            if ($cobaSaja || $this->denda($piket, 'terjadwal', $catatan, $tarif, $hariIni)) {
                $hasil[] = $piket + ['denda' => $tarif];
            }
        }

        return $hasil;
    }

    private function tarif(): int
    {
        $tarif = (int) round(model(InfoKosModel::class)->ambil()['denda_piket_per_hari']);
        if ($tarif <= 0) {
            throw new DomainException('Denda piket per hari belum diisi di Info Kos.');
        }

        return $tarif;
    }

    /**
     * Tandai terlambat dan buat tagihan denda dalam satu transaksi.
     * Syarat status dan id_tagihan IS NULL ikut di WHERE, jadi tidak mungkin didenda dua kali.
     */
    private function denda(array $piket, string $statusAsal, string $catatan, int $tarif, string $hariIni): bool
    {
        $tempo = (new DateTimeImmutable($hariIni))->modify('+' . self::HARI_JATUH_TEMPO . ' days')->format('Y-m-d') . ' 23:59:59';
        $db    = db_connect();
        $db->transBegin();
        try {
            $db->table('piket')
                ->where('id_piket', $piket['id_piket'])->where('status_piket', $statusAsal)->where('id_tagihan', null)
                ->update(['status_piket' => 'terlambat', 'catatan_admin' => $catatan]);
            if ($db->affectedRows() !== 1) {
                $db->transRollback();

                return false;
            }

            $idTagihan = model(TagihanModel::class)->insert([
                'id_sewa'             => $piket['id_sewa'],
                'jenis_tagihan'       => 'denda_piket',
                'jumlah_tagihan'      => $tarif,
                'tanggal_jatuh_tempo' => $tempo,
                'status_tagihan'      => 'belum_bayar',
            ], true);
            if (! $idTagihan
                || ! $db->table('piket')->where('id_piket', $piket['id_piket'])->update(['id_tagihan' => $idTagihan])
                || $db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan denda piket ' . $piket['id_piket']);
            }
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        helper(['tanggal', 'kos']);
        $this->beriTahu((int) $piket['id_pengguna'], 'denda', 'Kamu dikenai denda piket ' . rupiah($tarif)
            . ' untuk jadwal ' . tanggal_indonesia($piket['tanggal_piket']) . ' (' . $piket['area'] . '). ' . $catatan
            . ' Jatuh tempo ' . tanggal_indonesia(substr($tempo, 0, 10)) . '.', (int) $idTagihan);

        return true;
    }

    private function ambil(int $idPiket): array
    {
        helper(['tanggal', 'kos']);
        $piket = model(PiketModel::class)->cariLengkap($idPiket);
        if ($piket === null) {
            throw new DomainException('Jadwal piket tidak ditemukan.');
        }

        return $piket;
    }

    /** Gagal kirim notifikasi tidak boleh membatalkan data yang sudah tersimpan. */
    private function beriTahu(int $idPengguna, string $jenis, string $pesan, ?int $idTagihan = null): void
    {
        try {
            model(NotifikasiModel::class)->kirim($idPengguna, $jenis, $pesan, $idTagihan);
        } catch (Throwable $e) {
            log_message('error', 'Notifikasi piket gagal: ' . $e->getMessage());
        }
    }
}
