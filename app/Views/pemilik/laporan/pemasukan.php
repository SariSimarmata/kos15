<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Laporan pemasukan bulanan (Kartu 10).
 * Data dari Pemilik\Laporan::pemasukan(): $bulan, $sebelumnya, $berikutnya, $ringkasan, $perMetode, $perJenis, $daftar, $enamBulan.
 */
use App\Models\LaporanPemilikModel;
use App\Models\TagihanModel;

$terbesar = max(1, max($enamBulan));
?>
<div class="header-halaman d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1 class="judul-halaman mb-1">Pemasukan</h1>
        <p class="mb-0">Pembayaran berhasil (QRIS dan tunai) per bulan.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a class="btn-garis-kecil" href="<?= site_url('pemilik/pemasukan?bulan=' . $sebelumnya) ?>" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
        <span class="fw-semibold"><?= esc(LaporanPemilikModel::namaBulan($bulan)) ?></span>
        <?php if ($berikutnya !== null): ?>
            <a class="btn-garis-kecil" href="<?= site_url('pemilik/pemasukan?bulan=' . $berikutnya) ?>" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-4">
        <div class="kartu-statistik">
            <div class="label">Total pemasukan</div>
            <div class="angka"><?= esc(rupiah($ringkasan['total'])) ?></div>
            <div class="catatan"><?= (int) $ringkasan['jumlah'] ?> pembayaran</div>
        </div>
    </div>
    <?php foreach (LaporanPemilikModel::METODE as $kunci => $labelMetode): ?>
        <div class="col-6 col-lg-4">
            <div class="kartu-statistik">
                <div class="label"><?= esc($labelMetode) ?></div>
                <div class="angka"><?= esc(rupiah($perMetode[$kunci]['total'] ?? 0)) ?></div>
                <div class="catatan"><?= (int) ($perMetode[$kunci]['jumlah'] ?? 0) ?> pembayaran</div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card kartu-panel h-100">
            <h2 class="h6">Per jenis tagihan</h2>
            <?php if ($perJenis === []): ?>
                <p class="teks-kecil mb-0">Belum ada pemasukan pada bulan ini.</p>
            <?php else: ?>
                <table class="tabel-kos">
                    <thead><tr><th>Jenis</th><th class="text-end">Pembayaran</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($perJenis as $jenis => $r): ?>
                            <tr>
                                <td><?= esc(TagihanModel::JENIS[$jenis] ?? $jenis) ?></td>
                                <td class="text-end"><?= (int) $r['jumlah'] ?></td>
                                <td class="text-end text-nowrap"><?= esc(rupiah($r['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card kartu-panel h-100">
            <h2 class="h6">Enam bulan terakhir</h2>
            <?php foreach ($enamBulan as $b => $total): ?>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="teks-kecil" style="width: 110px;"><?= esc(LaporanPemilikModel::namaBulan($b)) ?></span>
                    <div class="flex-grow-1" style="background: var(--kos-latar); border-radius: 6px; height: 14px;">
                        <div style="width: <?= (int) round($total / $terbesar * 100) ?>%; height: 14px; border-radius: 6px; background: var(--kos-primer);"></div>
                    </div>
                    <span class="teks-kecil text-end text-nowrap" style="width: 110px;"><?= esc(rupiah($total)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card kartu-panel">
    <h2 class="h6">Rincian pembayaran <?= esc(LaporanPemilikModel::namaBulan($bulan)) ?></h2>
    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
            <p class="mb-0">Belum ada pembayaran berhasil pada bulan ini.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr><th>Tanggal</th><th>Penghuni</th><th>Kamar</th><th>Jenis</th><th>Metode</th><th class="text-end">Jumlah</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $d): ?>
                        <tr>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($d['tanggal_bayar'])) ?></td>
                            <td><?= esc($d['nama_penghuni']) ?></td>
                            <td><?= esc($d['nomor_kamar']) ?></td>
                            <td><?= esc(TagihanModel::JENIS[$d['jenis_tagihan']] ?? $d['jenis_tagihan']) ?></td>
                            <td><span class="lencana lencana-biru"><?= esc(LaporanPemilikModel::METODE[$d['metode']] ?? $d['metode']) ?></span></td>
                            <td class="text-end text-nowrap"><?= esc(rupiah($d['jumlah_bayar'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
