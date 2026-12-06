<?= $this->extend('layouts/penghuni') ?>

<?= $this->section('content') ?>
<?php
/*
 * Aduan untuk penghuni (Kartu 7), hanya baca.
 * Data dari Penghuni\Aduan: $daftar, $mode ('bersama' = kerusakan semua penghuni tanpa pelapor,
 * 'saya' = semua aduan sendiri). Mode 'bersama' tidak pernah memuat id_pengguna maupun kamar.
 */
use App\Libraries\AduanAturan;

$bersama = $mode === 'bersama';
?>
<div class="header-halaman d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <h1 class="judul-halaman mb-1">Aduan</h1>
        <p class="mb-0">
            <?= $bersama
                ? 'Aduan kerusakan di kos, supaya kamu tahu apa yang sedang ditangani. Nama pelapor tidak ditampilkan.'
                : 'Aduan yang kamu kirim dan perkembangannya.' ?>
        </p>
    </div>
    <a href="<?= site_url('penghuni/aduan/baru') ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Buat Aduan
    </a>
</div>

<div class="card kartu-panel">
    <nav class="tab-status" aria-label="Pilih daftar">
        <a href="<?= site_url('penghuni/aduan/saya') ?>" class="<?= $bersama ? '' : 'aktif' ?>" <?= $bersama ? '' : 'aria-current="page"' ?>>Aduan saya</a>
        <a href="<?= site_url('penghuni/aduan') ?>" class="<?= $bersama ? 'aktif' : '' ?>" <?= $bersama ? 'aria-current="page"' : '' ?>>Kerusakan di kos</a>
    </nav>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-chat-left-text" aria-hidden="true"></i>
            <p class="mb-0"><?= $bersama ? 'Belum ada aduan kerusakan.' : 'Kamu belum membuat aduan.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Isi aduan</th>
                        <th>Status</th>
                        <th>Catatan pemilik</th>
                        <th>Foto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $a): ?>
                        <tr>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($a['tanggal_aduan'])) ?></td>
                            <td>
                                <?= esc(AduanAturan::JENIS[$a['jenis_aduan']] ?? $a['jenis_aduan']) ?>
                                <?php if (! empty($a['kategori'])): ?><br><span class="teks-kecil text-muted"><?= esc(AduanAturan::SUBKATEGORI[$a['kategori']] ?? $a['kategori']) ?></span><?php endif; ?>
                            </td>
                            <td style="white-space: pre-line;"><?= esc($a['deskripsi']) ?></td>
                            <td><span class="lencana <?= AduanAturan::LENCANA[$a['status_aduan']] ?? 'lencana-abu' ?>"><?= esc(AduanAturan::STATUS[$a['status_aduan']] ?? $a['status_aduan']) ?></span></td>
                            <td style="white-space: pre-line;"><?= ! empty($a['tanggapan']) ? esc($a['tanggapan']) : '<span class="text-muted">-</span>' ?></td>
                            <td>
                                <?php if (! empty($a['foto'])): ?>
                                    <a href="<?= site_url('penghuni/aduan/' . $a['id_aduan'] . '/foto') ?>" target="_blank" rel="noopener">Lihat foto</a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
