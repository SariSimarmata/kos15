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

    // ------------------------------------------------------------------
    //  Pantau Pembayaran pemilik
    // ------------------------------------------------------------------

    /** Filter status halaman Pantau Pembayaran (status tampil, bukan nilai ENUM mentah). */
    public const FILTER_STATUS = [
        'semua'       => 'Semua',
        'berhasil'    => 'Berhasil',
        'menunggu'    => 'Menunggu',
        'kedaluwarsa' => 'Kedaluwarsa',
        'gagal'       => 'Gagal / ditolak',
    ];

    /** Filter metode halaman Pantau Pembayaran. */
    public const FILTER_METODE = [
        'semua' => 'Semua metode',
        'qris'  => 'QRIS',
        'tunai' => 'Tunai',
    ];

    /**
     * Ekspresi SQL status tampil. Sama dengan statusTampil(), tetapi QRIS yang masih "menunggu"
     * dan sudah lewat waktu juga dihitung kedaluwarsa (belum sempat ditandai oleh penghuni/callback).
     */
    private function sqlStatusTampil(string $sekarangWib): string
    {
        $n = $this->db->escape($sekarangWib);

        return "CASE WHEN pembayaran.metode = 'qris' AND pembayaran.waktu_kedaluwarsa IS NOT NULL "
            . "AND pembayaran.waktu_kedaluwarsa <= {$n} AND pembayaran.status_pembayaran IN ('menunggu','gagal') "
            . "THEN 'kedaluwarsa' ELSE pembayaran.status_pembayaran END";
    }

    /** Waktu acuan sebuah pembayaran: waktu bayar, atau batas bayar jika belum dibayar. */
    private const SQL_WAKTU = 'COALESCE(pembayaran.tanggal_bayar, pembayaran.waktu_kedaluwarsa)';

    /**
     * Query dasar semua pembayaran beserta penghuni, kamar, dan tagihannya.
     *
     * @param string $kecuali 'status' atau 'metode': filter itu dilewati (untuk angka di chip filter)
     */
    private function dasarPemilik(string $sekarangWib, string $status, string $metode, string $cari, string $bulan, string $kecuali = '')
    {
        $b = $this->db->table('pembayaran')
            ->join('tagihan', 'tagihan.id_tagihan = pembayaran.id_tagihan')
            ->join('sewa', 'sewa.id_sewa = tagihan.id_sewa')
            ->join('pemesanan', 'pemesanan.id_pemesanan = sewa.id_pemesanan')
            ->join('kamar', 'kamar.id_kamar = pemesanan.id_kamar')
            ->join('pengguna penghuni', 'penghuni.id_pengguna = pemesanan.id_pengguna')
            ->join('pengguna konfirmator', 'konfirmator.id_pengguna = pembayaran.id_konfirmator', 'left')
            ->join('tagihan_bulanan', 'tagihan_bulanan.id_tagihan = tagihan.id_tagihan', 'left')
            ->join('piket', 'piket.id_tagihan = tagihan.id_tagihan', 'left');

        if ($kecuali !== 'status' && isset(self::FILTER_STATUS[$status]) && $status !== 'semua') {
            $b->where('(' . $this->sqlStatusTampil($sekarangWib) . ') = ' . $this->db->escape($status), null, false);
        }
        if ($kecuali !== 'metode' && in_array($metode, ['qris', 'tunai'], true)) {
            $b->where('pembayaran.metode', $metode);
        }
        if ($bulan !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1) {
            [$awal, $akhir] = LaporanPemilikModel::rentang($bulan);
            $b->where(self::SQL_WAKTU . ' >= ' . $this->db->escape($awal), null, false)
                ->where(self::SQL_WAKTU . ' < ' . $this->db->escape($akhir), null, false);
        }

        $cari = trim($cari);
        if ($cari !== '') {
            $b->groupStart()
                ->like('penghuni.nama', $cari)
                ->orLike('penghuni.username', $cari)
                ->orLike('kamar.nomor_kamar', $cari)
                ->orLike('pembayaran.order_id', $cari)
                ->orLike('pembayaran.id_transaksi_gateway', $cari)
                ->groupEnd();
        }

        return $b;
    }

    /**
     * Daftar pembayaran untuk halaman Pantau Pembayaran, terbaru di atas.
     *
     * @return array{0: list<array>, 1: int} [baris halaman ini, total baris sesuai filter]
     */
    public function daftarPemilik(string $sekarangWib, string $status, string $metode, string $cari, string $bulan, int $perHalaman, int $halaman): array
    {
        $b = $this->dasarPemilik($sekarangWib, $status, $metode, $cari, $bulan);

        $total = $b->countAllResults(false);

        $baris = $b->select('pembayaran.*, tagihan.jenis_tagihan, tagihan.jumlah_tagihan, tagihan.tanggal_jatuh_tempo, '
                . 'tagihan.status_tagihan, kamar.nomor_kamar, penghuni.nama AS nama_penghuni, penghuni.username, '
                . 'konfirmator.nama AS nama_konfirmator, sewa.tanggal_mulai, sewa.tanggal_berakhir, '
                . "DATE_FORMAT(tagihan_bulanan.periode, '%Y-%m') AS periode, piket.tanggal_piket, "
                . '(' . $this->sqlStatusTampil($sekarangWib) . ') AS status_tampil', false)
            ->orderBy(self::SQL_WAKTU, 'DESC', false)
            ->orderBy('pembayaran.id_pembayaran', 'DESC')
            ->limit($perHalaman, max(0, ($halaman - 1) * $perHalaman))
            ->get()
            ->getResultArray();

        return [$baris, $total];
    }

    /**
     * Jumlah pembayaran per status tampil (untuk chip), dengan filter lain tetap berlaku.
     *
     * @return array<string, int> kunci semua|berhasil|menunggu|kedaluwarsa|gagal
     */
    public function jumlahPerStatus(string $sekarangWib, string $metode, string $cari, string $bulan): array
    {
        $baris = $this->dasarPemilik($sekarangWib, 'semua', $metode, $cari, $bulan, 'status')
            ->select('(' . $this->sqlStatusTampil($sekarangWib) . ') AS s, COUNT(*) AS n', false)
            ->groupBy('s')
            ->get()->getResultArray();

        $hasil = array_fill_keys(array_keys(self::FILTER_STATUS), 0);
        foreach ($baris as $r) {
            if (isset($hasil[$r['s']])) {
                $hasil[$r['s']] = (int) $r['n'];
            }
            $hasil['semua'] += (int) $r['n'];
        }

        return $hasil;
    }

    /**
     * Jumlah pembayaran per metode (untuk chip), dengan filter lain tetap berlaku.
     *
     * @return array<string, int> kunci semua|qris|tunai
     */
    public function jumlahPerMetode(string $sekarangWib, string $status, string $cari, string $bulan): array
    {
        $baris = $this->dasarPemilik($sekarangWib, $status, 'semua', $cari, $bulan, 'metode')
            ->select('pembayaran.metode AS m, COUNT(*) AS n', false)
            ->groupBy('pembayaran.metode')
            ->get()->getResultArray();

        $hasil = ['semua' => 0, 'qris' => 0, 'tunai' => 0];
        foreach ($baris as $r) {
            $hasil[$r['m']] = (int) $r['n'];
            $hasil['semua'] += (int) $r['n'];
        }

        return $hasil;
    }

    /**
     * Bulan-bulan yang punya pembayaran (terbaru dulu), untuk pilihan bulan.
     *
     * @return list<string> format YYYY-MM
     */
    public function bulanTersedia(): array
    {
        $baris = $this->db->table('pembayaran')
            ->select("DATE_FORMAT(" . self::SQL_WAKTU . ", '%Y-%m') AS bulan", false)
            ->where(self::SQL_WAKTU . ' IS NOT NULL', null, false)
            ->groupBy('bulan')
            ->orderBy('bulan', 'DESC')
            ->get()->getResultArray();

        return array_column($baris, 'bulan');
    }

    /**
     * Angka ringkas di kartu atas halaman Pantau Pembayaran.
     *
     * @return array{
     *   diterima: array{total: int, jumlah: int, qris: int, tunai: int},
     *   qris_menunggu: array{total: int, jumlah: int},
     *   tunai_menunggu: array{total: int, jumlah: int},
     *   gagal: array{jumlah: int, kedaluwarsa: int, ditolak: int}
     * }
     */
    public function ringkasanPemilik(string $sekarangWib, string $bulan): array
    {
        [$awal, $akhir] = LaporanPemilikModel::rentang($bulan);

        // Diterima bulan ini: pembayaran berhasil, per metode
        $diterima = ['total' => 0, 'jumlah' => 0, 'qris' => 0, 'tunai' => 0];
        $baris = $this->db->table('pembayaran')
            ->select('metode, COUNT(*) AS n, COALESCE(SUM(jumlah_bayar), 0) AS total', false)
            ->where('status_pembayaran', 'berhasil')
            ->where('tanggal_bayar >=', $awal)
            ->where('tanggal_bayar <', $akhir)
            ->groupBy('metode')->get()->getResultArray();
        foreach ($baris as $r) {
            $diterima['jumlah']    += (int) $r['n'];
            $diterima['total']     += (int) round((float) $r['total']);
            $diterima[$r['metode']] = (int) $r['n'];
        }

        // Menunggu (semua waktu): QRIS yang belum lewat waktu, dan tunai yang belum dikonfirmasi
        $menunggu = ['qris' => ['total' => 0, 'jumlah' => 0], 'tunai' => ['total' => 0, 'jumlah' => 0]];
        $baris = $this->db->table('pembayaran')
            ->select('metode, COUNT(*) AS n, COALESCE(SUM(jumlah_bayar), 0) AS total', false)
            ->where('status_pembayaran', 'menunggu')
            ->groupStart()
                ->where('metode', 'tunai')
                ->orGroupStart()->where('metode', 'qris')->where('waktu_kedaluwarsa >', $sekarangWib)->groupEnd()
            ->groupEnd()
            ->groupBy('metode')->get()->getResultArray();
        foreach ($baris as $r) {
            $menunggu[$r['metode']] = ['total' => (int) round((float) $r['total']), 'jumlah' => (int) $r['n']];
        }

        // Gagal bulan ini: QRIS kedaluwarsa dan tunai ditolak
        $gagal = ['jumlah' => 0, 'kedaluwarsa' => 0, 'ditolak' => 0];
        $baris = $this->db->table('pembayaran')
            ->select("(" . $this->sqlStatusTampil($sekarangWib) . ") AS s, metode, COUNT(*) AS n", false)
            ->where(self::SQL_WAKTU . ' >= ' . $this->db->escape($awal), null, false)
            ->where(self::SQL_WAKTU . ' < ' . $this->db->escape($akhir), null, false)
            ->groupBy('s, metode')->get()->getResultArray();
        foreach ($baris as $r) {
            if ($r['s'] === 'kedaluwarsa') {
                $gagal['kedaluwarsa'] += (int) $r['n'];
                $gagal['jumlah']      += (int) $r['n'];
            } elseif ($r['s'] === 'gagal') {
                $gagal[$r['metode'] === 'tunai' ? 'ditolak' : 'kedaluwarsa'] += (int) $r['n'];
                $gagal['jumlah'] += (int) $r['n'];
            }
        }

        return [
            'diterima'       => $diterima,
            'qris_menunggu'  => $menunggu['qris'],
            'tunai_menunggu' => $menunggu['tunai'],
            'gagal'          => $gagal,
        ];
    }
}
