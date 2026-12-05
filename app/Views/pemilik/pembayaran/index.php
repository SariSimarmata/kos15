<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Pantau Pembayaran pemilik.
 * Data dari Pemilik\Pembayaran::index(): $daftar (halaman ini), $total, $status, $metode, $cari, $bulan,
 * $pilihanBulan, $ringkasan (bulan berjalan), $perStatus, $perMetode, $pager, $sekarang (Y-m-d H:i:s WIB).
 */
use App\Models\LaporanPemilikModel;
use App\Models\PembayaranModel;
use App\Models\TagihanModel;

$lencanaStatus = [
    'berhasil'    => ['lencana-hijau', 'Berhasil'],
    'menunggu'    => ['lencana-biru', 'Menunggu'],
    'kedaluwarsa' => ['lencana-abu', 'Kedaluwarsa'],
    'gagal'       => ['lencana-merah', 'Gagal'],
];

// Filter saling digabung lewat query string (status, metode, bulan, cari). Pindah filter kembali ke halaman 1.
$url = static function (array $ubah = []) use ($status, $metode, $bulan, $cari): string {
    $q = array_merge(['status' => $status, 'metode' => $metode, 'bulan' => $bulan, 'cari' => $cari], $ubah);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 'semua');

    return site_url('pemilik/pembayaran') . ($q === [] ? '' : '?' . http_build_query($q));
};

$adaFilter = $status !== 'semua' || $metode !== 'semua' || $bulan !== '' || $cari !== '';
$namaBulanIni = LaporanPemilikModel::namaBulan(substr($sekarang, 0, 7));
$g = $ringkasan['gagal'];
?>
<div class="header-halaman d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h1 class="judul-halaman mb-1">Pantau Pembayaran</h1>
        <p class="mb-0">
            Semua pembayaran penghuni, lewat QRIS maupun tunai.
            <?php if ($ringkasan['tunai_menunggu']['jumlah'] > 0): ?>
                <?= (int) $ringkasan['tunai_menunggu']['jumlah'] ?> pengajuan tunai menunggu konfirmasi Anda.
            <?php endif; ?>
        </p>
    </div>
    <a href="<?= site_url('pemilik/konfirmasi-tunai') ?>" class="btn btn-outline-primary">
        <i class="bi bi-cash me-1" aria-hidden="true"></i> Konfirmasi Tunai
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="kartu-statistik">
            <div class="ikon-kotak"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
            <div class="label">Diterima <?= esc($namaBulanIni) ?></div>
            <div class="angka teks-hijau"><?= esc(rupiah($ringkasan['diterima']['total'])) ?></div>
            <div class="catatan">
                <?= (int) $ringkasan['diterima']['jumlah'] ?> pembayaran
                (<?= (int) $ringkasan['diterima']['qris'] ?> QRIS, <?= (int) $ringkasan['diterima']['tunai'] ?> tunai)
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kartu-statistik">
            <div class="ikon-kotak"><i class="bi bi-qr-code" aria-hidden="true"></i></div>
            <div class="label">QRIS menunggu dibayar</div>
            <div class="angka"><?= esc(rupiah($ringkasan['qris_menunggu']['total'])) ?></div>
            <div class="catatan"><?= (int) $ringkasan['qris_menunggu']['jumlah'] ?> kode QRIS masih aktif</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <a class="text-decoration-none" href="<?= site_url('pemilik/konfirmasi-tunai') ?>">
            <div class="kartu-statistik">
                <div class="ikon-kotak"><i class="bi bi-cash" aria-hidden="true"></i></div>
                <div class="label">Tunai menunggu konfirmasi</div>
                <div class="angka <?= $ringkasan['tunai_menunggu']['jumlah'] > 0 ? 'teks-kuning' : '' ?>"><?= esc(rupiah($ringkasan['tunai_menunggu']['total'])) ?></div>
                <div class="catatan"><?= (int) $ringkasan['tunai_menunggu']['jumlah'] ?> pengajuan menunggu Anda</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kartu-statistik">
            <div class="ikon-kotak"><i class="bi bi-x-circle" aria-hidden="true"></i></div>
            <div class="label">Gagal <?= esc($namaBulanIni) ?></div>
            <div class="angka <?= $g['jumlah'] > 0 ? 'teks-merah' : '' ?>"><?= (int) $g['jumlah'] ?></div>
            <div class="catatan"><?= (int) $g['kedaluwarsa'] ?> QRIS kedaluwarsa, <?= (int) $g['ditolak'] ?> tunai ditolak</div>
        </div>
    </div>
</div>

<div class="card kartu-panel">
    <form action="<?= site_url('pemilik/pembayaran') ?>" method="get" class="form-cari" role="search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="cari" class="form-control" value="<?= esc($cari, 'attr') ?>" maxlength="100" autocomplete="off"
            placeholder="Cari nama, username, kamar, atau nomor transaksi" aria-label="Cari pembayaran">
        <?php if ($status !== 'semua'): ?><input type="hidden" name="status" value="<?= esc($status, 'attr') ?>"><?php endif; ?>
        <?php if ($metode !== 'semua'): ?><input type="hidden" name="metode" value="<?= esc($metode, 'attr') ?>"><?php endif; ?>
        <select name="bulan" class="form-select w-auto" aria-label="Filter bulan" onchange="this.form.submit()">
            <option value="">Semua bulan</option>
            <?php foreach ($pilihanBulan as $b): ?>
                <option value="<?= esc($b, 'attr') ?>" <?= $bulan === $b ? 'selected' : '' ?>><?= esc(LaporanPemilikModel::namaBulan($b)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-primary">Cari</button>
        <?php if ($adaFilter): ?>
            <a href="<?= site_url('pemilik/pembayaran') ?>" class="btn btn-link">Reset</a>
        <?php endif; ?>
    </form>

    <div class="d-flex flex-wrap gap-2 mt-3" role="group" aria-label="Filter status pembayaran">
        <?php foreach (PembayaranModel::FILTER_STATUS as $kunci => $labelStatus): ?>
            <a href="<?= $url(['status' => $kunci]) ?>" class="chip-filter <?= $status === $kunci ? 'aktif' : '' ?>"
                <?= $status === $kunci ? 'aria-current="true"' : '' ?>>
                <?= esc($labelStatus) ?> <span class="angka-filter"><?= (int) ($perStatus[$kunci] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-2" role="group" aria-label="Filter metode pembayaran">
        <?php foreach (PembayaranModel::FILTER_METODE as $kunci => $labelMetode): ?>
            <a href="<?= $url(['metode' => $kunci]) ?>" class="chip-filter <?= $metode === $kunci ? 'aktif' : '' ?>"
                <?= $metode === $kunci ? 'aria-current="true"' : '' ?>>
                <?= esc($labelMetode) ?> <span class="angka-filter"><?= (int) ($perMetode[$kunci] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-list-ul" aria-hidden="true"></i>
            <p class="mb-0"><?= $adaFilter ? 'Tidak ada pembayaran yang cocok dengan filter.' : 'Belum ada pembayaran. Pembayaran penghuni akan muncul di sini.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive mt-2">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Penghuni</th>
                        <th>Tagihan</th>
                        <th>Metode</th>
                        <th>No. Transaksi</th>
                        <th class="text-end">Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $d): ?>
                        <?php
                        $tunai = $d['metode'] === 'tunai';
                        $tampil = $d['status_tampil'];
                        [$kelas, $teks] = $lencanaStatus[$tampil] ?? ['lencana-abu', $tampil];
                        if ($tunai && $tampil === 'menunggu') {
                            $teks = 'Menunggu konfirmasi';
                        } elseif ($tunai && $tampil === 'gagal') {
                            $teks = 'Ditolak';
                        }
                        $waktu = $d['tanggal_bayar'] ?: $d['waktu_kedaluwarsa'];
                        if ($d['tanggal_bayar']) {
                            $awalan = $tampil === 'berhasil' ? '' : 'diajukan ';
                        } else {
                            $awalan = 'batas bayar ';
                        }
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <?= $waktu ? esc(tanggal_indonesia($waktu)) : '–' ?>
                                <?php if ($waktu): ?>
                                    <span class="sub"><?= esc($awalan) ?><?= esc(date('H.i', strtotime($waktu))) ?> WIB</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= esc($d['nama_penghuni']) ?></div>
                                <div class="teks-kecil">Kamar <?= esc($d['nomor_kamar']) ?> · @<?= esc($d['username']) ?></div>
                            </td>
                            <td>
                                <?= esc(TagihanModel::JENIS[$d['jenis_tagihan']] ?? $d['jenis_tagihan']) ?>
                                <span class="sub"><?= esc(TagihanModel::periode($d)) ?></span>
                            </td>
                            <td>
                                <?= $tunai ? 'Tunai' : 'QRIS' ?>
                                <?php if ($tunai && $tampil === 'berhasil' && ! empty($d['nama_konfirmator'])): ?>
                                    <span class="sub">dikonfirmasi <?= esc($d['nama_konfirmator']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="teks-kecil"><?= esc($d['order_id'] ?: '–') ?></td>
                            <td class="text-end nominal"><?= esc(rupiah($d['jumlah_bayar'])) ?></td>
                            <td>
                                <span class="lencana <?= $kelas ?>"><?= esc($teks) ?></span>
                                <?php if ($tunai && $tampil === 'menunggu'): ?>
                                    <a href="<?= site_url('pemilik/konfirmasi-tunai') ?>" class="sub">Proses di Konfirmasi Tunai</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <span class="teks-kecil">
                Menampilkan <?= (($halaman - 1) * $perHalaman) + 1 ?>–<?= (($halaman - 1) * $perHalaman) + count($daftar) ?> dari <?= (int) $total ?> pembayaran
            </span>
            <?php if ($pager->getPageCount('pembayaran') > 1): ?>
                <div><?= $pager->links('pembayaran') ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
