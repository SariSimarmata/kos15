<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Laporan okupansi kamar (Kartu 10).
 * Data dari Pemilik\Laporan::okupansi(): $ringkasan, $kamar (dengan penghuni sewa berjalan).
 */
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Okupansi</h1>
    <p class="mb-0"><?= (int) $ringkasan['terisi'] ?> dari <?= (int) $ringkasan['total'] ?> kamar terisi (<?= (int) $ringkasan['persen'] ?>%).</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="kartu-statistik"><div class="label">Terisi</div><div class="angka teks-hijau"><?= (int) $ringkasan['terisi'] ?></div></div>
    </div>
    <div class="col-4">
        <div class="kartu-statistik"><div class="label">Kosong</div><div class="angka"><?= (int) $ringkasan['kosong'] ?></div></div>
    </div>
    <div class="col-4">
        <div class="kartu-statistik"><div class="label">Tingkat hunian</div><div class="angka"><?= (int) $ringkasan['persen'] ?>%</div></div>
    </div>
</div>

<div class="card kartu-panel">
    <div style="background: var(--kos-latar); border-radius: 6px; height: 12px;" class="mb-3" role="img"
        aria-label="Tingkat hunian <?= (int) $ringkasan['persen'] ?> persen">
        <div style="width: <?= (int) $ringkasan['persen'] ?>%; height: 12px; border-radius: 6px; background: var(--kos-primer);"></div>
    </div>

    <?php if ($kamar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-door-closed" aria-hidden="true"></i>
            <p class="mb-0">Belum ada kamar. Tambahkan kamar di menu Katalog Kamar.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr><th>Kamar</th><th>Status</th><th>Penghuni</th><th>Masa sewa</th><th class="text-end">Harga sewa / tahun</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($kamar as $k): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($k['nomor_kamar']) ?></td>
                            <td>
                                <?php if ($k['status_kamar'] === 'terisi'): ?>
                                    <span class="lencana lencana-hijau">Terisi</span>
                                <?php else: ?>
                                    <span class="lencana lencana-abu">Kosong</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($k['nama_penghuni'] ?? '-') ?></td>
                            <td class="text-nowrap">
                                <?php if (! empty($k['tanggal_mulai'])): ?>
                                    <?= esc(tanggal_indonesia($k['tanggal_mulai'])) ?> sampai <?= esc(tanggal_indonesia($k['tanggal_berakhir'])) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap"><?= esc(rupiah($k['harga_sewa_tahunan'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
