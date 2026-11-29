<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Dashboard pemilik (Kartu 10).
 * Data dari Pemilik\Dashboard::index(): $pemasukan, $tunggakan, $okupansi, $pending, $survei, $jumlahSurvei, $bulan.
 */
use App\Models\LaporanPemilikModel;
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Dashboard</h1>
    <p class="mb-0">Ringkasan Kos 15 per <?= esc(tanggal_panjang($hariIni)) ?>.</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <a class="text-decoration-none" href="<?= site_url('pemilik/pemasukan') ?>">
            <div class="kartu-statistik">
                <div class="ikon-kotak"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></div>
                <div class="label">Pemasukan <?= esc(LaporanPemilikModel::namaBulan($bulan)) ?></div>
                <div class="angka"><?= esc(rupiah($pemasukan['total'])) ?></div>
                <div class="catatan"><?= (int) $pemasukan['jumlah'] ?> pembayaran berhasil</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a class="text-decoration-none" href="<?= site_url('pemilik/tunggakan') ?>">
            <div class="kartu-statistik">
                <div class="ikon-kotak"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></div>
                <div class="label">Tunggakan</div>
                <div class="angka <?= $tunggakan['jumlah'] > 0 ? 'teks-merah' : '' ?>"><?= esc(rupiah($tunggakan['total'])) ?></div>
                <div class="catatan"><?= (int) $tunggakan['jumlah'] ?> tagihan dari <?= (int) $tunggakan['penghuni'] ?> penghuni</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a class="text-decoration-none" href="<?= site_url('pemilik/okupansi') ?>">
            <div class="kartu-statistik">
                <div class="ikon-kotak"><i class="bi bi-door-closed" aria-hidden="true"></i></div>
                <div class="label">Okupansi kamar</div>
                <div class="angka"><?= (int) $okupansi['persen'] ?>%</div>
                <div class="catatan"><?= (int) $okupansi['terisi'] ?> terisi, <?= (int) $okupansi['kosong'] ?> kosong dari <?= (int) $okupansi['total'] ?> kamar</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a class="text-decoration-none" href="<?= site_url('pemilik/pemesanan') ?>">
            <div class="kartu-statistik">
                <div class="ikon-kotak"><i class="bi bi-key" aria-hidden="true"></i></div>
                <div class="label">Pemesanan menunggu</div>
                <div class="angka <?= $pending > 0 ? 'teks-kuning' : '' ?>"><?= (int) $pending ?></div>
                <div class="catatan">menunggu keputusan Anda</div>
            </div>
        </a>
    </div>
</div>

<div class="card kartu-panel">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 mb-0">Survei terdekat</h2>
        <a href="<?= site_url('pemilik/survei') ?>" class="btn-garis-kecil">Lihat semua (<?= (int) $jumlahSurvei['semua'] ?>)</a>
    </div>

    <?php if ($survei === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-eye" aria-hidden="true"></i>
            <p class="mb-0">Belum ada survei yang akan datang.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr><th>Calon penghuni</th><th>Kamar</th><th>Tanggal</th><th>Jam</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($survei as $s): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($s['nama_calon']) ?></div>
                                <div class="teks-kecil"><?= esc($s['no_hp']) ?></div>
                            </td>
                            <td><?= esc($s['nomor_kamar']) ?></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($s['tanggal_survei'])) ?></td>
                            <td><?= esc(substr((string) $s['waktu_survei'], 0, 5)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
