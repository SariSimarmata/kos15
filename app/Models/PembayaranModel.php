<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tabel `pembayaran`
 * Pembayaran QRIS (gateway) atau tunai.
 */
class PembayaranModel extends Model
{
    protected $table            = 'pembayaran';
    protected $primaryKey       = 'id_pembayaran';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_tagihan',
        'id_konfirmator',
        'metode',
        'order_id',
        'id_transaksi_gateway',
        'qris_url',
        'waktu_kedaluwarsa',
        'tanggal_bayar',
        'jumlah_bayar',
        'status_pembayaran',
    ];

    // Tabel tidak memiliki kolom created_at / updated_at
    protected $useTimestamps = false;

    // ------------------------------------------------------------------
    //  Pembayaran QRIS (kartu pembayaran QRIS + callback)
    // ------------------------------------------------------------------

    /**
     * order_id unik untuk Midtrans (maks. 50 karakter), contoh: KOS-20261127-0005-A1B2C3
     * Bagian acak membuat order_id tetap unik walau satu tagihan dibuatkan QRIS berkali-kali.
     */
    public static function buatOrderId(int $idTagihan, string $tanggalYmd, string $awalan = 'KOS'): string
    {
        // Awalan menandai gateway pembuatnya: KOS = Midtrans, KOSD = Duitku (lihat PaymentGateway)
        return $awalan . '-' . $tanggalYmd . '-' . str_pad((string) $idTagihan, 4, '0', STR_PAD_LEFT)
            . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Pembayaran lengkap dengan tagihan dan pemilik tagihan (id_pengguna penghuni).
     * Untuk Kwitansi ikut: nama_konfirmator (null untuk QRIS) dan kolom periode (dipakai TagihanModel::periode()).
     */
    public function detailLengkap(int $idPembayaran): ?array
    {
        return $this->select('pembayaran.*, tagihan.jenis_tagihan, tagihan.jumlah_tagihan, '
                . 'tagihan.tanggal_jatuh_tempo, tagihan.status_tagihan, pemesanan.id_pengguna, kamar.nomor_kamar, '
                . 'sewa.tanggal_mulai, sewa.tanggal_berakhir, DATE_FORMAT(tagihan_bulanan.periode, \'%Y-%m\') AS periode, piket.tanggal_piket, '
                . 'konfirmator.nama AS nama_konfirmator')
            ->join('tagihan', 'tagihan.id_tagihan = pembayaran.id_tagihan')
            ->join('sewa', 'sewa.id_sewa = tagihan.id_sewa')
            ->join('pemesanan', 'pemesanan.id_pemesanan = sewa.id_pemesanan')
            ->join('kamar', 'kamar.id_kamar = pemesanan.id_kamar')
            ->join('tagihan_bulanan', 'tagihan_bulanan.id_tagihan = tagihan.id_tagihan', 'left')
            ->join('piket', 'piket.id_tagihan = tagihan.id_tagihan', 'left')
            ->join('pengguna konfirmator', 'konfirmator.id_pengguna = pembayaran.id_konfirmator', 'left')
            ->where('pembayaran.id_pembayaran', $idPembayaran)
            ->first();
    }

    // ------------------------------------------------------------------
    //  Pembayaran tunai (Kartu 6)
    // ------------------------------------------------------------------

    /** Pengajuan tunai yang masih menunggu konfirmasi untuk satu tagihan, atau null. */
    public function tunaiMenunggu(int $idTagihan): ?array
    {
        return $this->where('id_tagihan', $idTagihan)
            ->where('metode', 'tunai')
            ->where('status_pembayaran', 'menunggu')
            ->orderBy('id_pembayaran', 'DESC')
            ->first();
    }

    /**
     * Semua pengajuan tunai yang menunggu konfirmasi, yang paling lama di atas.
     * Kolom periode, tanggal_mulai, tanggal_berakhir, tanggal_piket dipakai TagihanModel::periode().
     */
    public function daftarTunaiMenunggu(): array
    {
        return $this->select('pembayaran.*, tagihan.jenis_tagihan, tagihan.tanggal_jatuh_tempo, kamar.nomor_kamar, '
                . 'penghuni.nama AS nama_penghuni, penghuni.username, '
                . 'sewa.tanggal_mulai, sewa.tanggal_berakhir, DATE_FORMAT(tagihan_bulanan.periode, \'%Y-%m\') AS periode, piket.tanggal_piket')
            ->join('tagihan', 'tagihan.id_tagihan = pembayaran.id_tagihan')
            ->join('sewa', 'sewa.id_sewa = tagihan.id_sewa')
            ->join('pemesanan', 'pemesanan.id_pemesanan = sewa.id_pemesanan')
            ->join('kamar', 'kamar.id_kamar = pemesanan.id_kamar')
            ->join('pengguna penghuni', 'penghuni.id_pengguna = pemesanan.id_pengguna')
            ->join('tagihan_bulanan', 'tagihan_bulanan.id_tagihan = tagihan.id_tagihan', 'left')
            ->join('piket', 'piket.id_tagihan = tagihan.id_tagihan', 'left')
            ->where('pembayaran.metode', 'tunai')
            ->where('pembayaran.status_pembayaran', 'menunggu')
            ->orderBy('pembayaran.tanggal_bayar', 'ASC')
            ->orderBy('pembayaran.id_pembayaran', 'ASC')
            ->findAll();
    }

    /** Jumlah pengajuan tunai yang menunggu, untuk angka di sidebar pemilik. */
    public function jumlahTunaiMenunggu(): int
    {
        return $this->where('metode', 'tunai')
            ->where('status_pembayaran', 'menunggu')
            ->countAllResults();
    }

    /**
     * QRIS yang masih bisa dipakai untuk satu tagihan (menunggu dan belum lewat waktu).
     * Dipakai supaya klik "Bayar" dua kali tidak membuat dua kode QRIS.
     */
    public function qrisAktif(int $idTagihan, string $sekarangWib): ?array
    {
        return $this->where('id_tagihan', $idTagihan)
            ->where('metode', 'qris')
            ->where('status_pembayaran', 'menunggu')
            ->where('waktu_kedaluwarsa >', $sekarangWib)
            ->orderBy('id_pembayaran', 'DESC')
            ->first();
    }

    /**
     * Status untuk ditampilkan. Database hanya punya menunggu | berhasil | gagal, jadi
     * "kedaluwarsa" = QRIS gagal yang batas waktunya sudah lewat.
     */
    public static function statusTampil(array $bayar, string $sekarangWib): string
    {
        $habis = ($bayar['metode'] ?? '') === 'qris' && ($bayar['status_pembayaran'] ?? '') === 'gagal'
            && ! empty($bayar['waktu_kedaluwarsa']) && $bayar['waktu_kedaluwarsa'] <= $sekarangWib;

        return $habis ? 'kedaluwarsa' : (string) $bayar['status_pembayaran'];
    }

    /**
     * Tandai QRIS yang sudah lewat waktu sebagai kedaluwarsa.
     * Hanya mengubah yang masih "menunggu", jadi aman jika callback datang bersamaan.
     *
     * @return bool true jika baris ini baru saja diubah
     */
    public function tandaiKedaluwarsa(int $idPembayaran, string $sekarangWib): bool
    {
        $this->builder()
            ->where('id_pembayaran', $idPembayaran)
            ->where('status_pembayaran', 'menunggu')
            ->where('waktu_kedaluwarsa <=', $sekarangWib)
            ->update(['status_pembayaran' => 'gagal']);

        return $this->db->affectedRows() === 1;
    }

    /**
     * id QRIS milik penghuni yang waktunya sudah habis tapi masih "menunggu" (halamannya tidak dibuka lagi).
     * Perubahan statusnya lewat PembayaranService::kedaluwarsakan() supaya notifikasinya ikut terkirim.
     *
     * @return list<int>
     */
    public function qrisBasiMilikPenghuni(int $idPengguna, string $sekarangWib): array
    {
        $baris = $this->db->query(
            'SELECT b.id_pembayaran
               FROM pembayaran b
               JOIN tagihan t   ON t.id_tagihan = b.id_tagihan
               JOIN sewa s      ON s.id_sewa = t.id_sewa
               JOIN pemesanan p ON p.id_pemesanan = s.id_pemesanan
              WHERE p.id_pengguna = ? AND b.metode = \'qris\'
                AND b.status_pembayaran = \'menunggu\' AND b.waktu_kedaluwarsa <= ?',
            [$idPengguna, $sekarangWib]
        )->getResultArray();

        return array_map('intval', array_column($baris, 'id_pembayaran'));
    }

    /**
     * Riwayat pembayaran milik penghuni (halaman Riwayat Bayar).
     *
     * @param string|null $cari   kata kunci: jenis tagihan, metode, atau nomor order
     * @param string|null $status berhasil | menunggu | kedaluwarsa | gagal
     */
    public function riwayatPenghuni(int $idPengguna, ?string $cari = null, ?string $status = null): array
    {
        $b = $this->select('pembayaran.*, tagihan.jenis_tagihan, tagihan.jumlah_tagihan, kamar.nomor_kamar')
            ->join('tagihan', 'tagihan.id_tagihan = pembayaran.id_tagihan')
            ->join('sewa', 'sewa.id_sewa = tagihan.id_sewa')
            ->join('pemesanan', 'pemesanan.id_pemesanan = sewa.id_pemesanan')
            ->join('kamar', 'kamar.id_kamar = pemesanan.id_kamar')
            ->where('pemesanan.id_pengguna', $idPengguna);

        if (in_array($status, ['berhasil', 'menunggu'], true)) {
            $b->where('pembayaran.status_pembayaran', $status);
        } elseif ($status === 'kedaluwarsa' || $status === 'gagal') {
            // Pisahkan "kedaluwarsa" dari "gagal" dengan aturan yang sama seperti statusTampil()
            $sekarang = $this->db->escape(NotifikasiModel::sekarangWib());
            $habis    = "(pembayaran.metode = 'qris' AND pembayaran.waktu_kedaluwarsa IS NOT NULL AND pembayaran.waktu_kedaluwarsa <= {$sekarang})";
            $b->where('pembayaran.status_pembayaran', 'gagal')
                ->where($status === 'kedaluwarsa' ? $habis : 'NOT ' . $habis, null, false);
        }

        $cari = trim((string) $cari);
        if ($cari !== '') {
            $jenis = [];
            foreach (TagihanModel::LABEL_JENIS as $kode => $label) {
                if (mb_stripos($label, $cari) !== false) {
                    $jenis[] = $kode;
                }
            }
            $b->groupStart()
                ->like('pembayaran.metode', $cari)
                ->orLike('pembayaran.order_id', $cari)
                ->orLike('tagihan.jenis_tagihan', $cari);
            if ($jenis !== []) {
                $b->orWhereIn('tagihan.jenis_tagihan', $jenis);
            }
            $b->groupEnd();
        }

        return $b->orderBy('COALESCE(pembayaran.tanggal_bayar, pembayaran.waktu_kedaluwarsa)', 'DESC', false)
            ->orderBy('pembayaran.id_pembayaran', 'DESC')
            ->findAll();
    }
}
