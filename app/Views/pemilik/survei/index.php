<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Daftar pengajuan survei untuk pemilik (Kartu 10).
 * Data dari Pemilik\Survei::index(): $daftar, $filter, $jumlah.
 */
use App\Models\LaporanPemilikModel;

$pesanKosong = [
    'akan_datang' => 'Belum ada survei yang akan datang.',
    'lewat'       => 'Belum ada survei yang sudah lewat.',
    'semua'       => 'Belum ada pengajuan survei.',
];
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Pengajuan Survei</h1>
    <p class="mb-0">Calon penghuni yang ingin melihat kamar. Hubungi lewat WhatsApp untuk mengonfirmasi jadwal.</p>
</div>

<div class="card kartu-panel">
    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter survei">
        <?php foreach (LaporanPemilikModel::FILTER_SURVEI as $kunci => $labelFilter): ?>
            <a href="<?= site_url('pemilik/survei') . ($kunci === 'akan_datang' ? '' : '?filter=' . $kunci) ?>"
                class="chip-filter <?= $filter === $kunci ? 'aktif' : '' ?>" <?= $filter === $kunci ? 'aria-current="true"' : '' ?>>
                <?= esc($labelFilter) ?> <span class="angka-filter"><?= (int) $jumlah[$kunci] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-eye" aria-hidden="true"></i>
            <p class="mb-0"><?= esc($pesanKosong[$filter]) ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr><th>Calon penghuni</th><th>Kamar</th><th>Tanggal survei</th><th>Jam</th><th>Diajukan</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $s): ?>
                        <?php
                        $jam   = substr((string) $s['waktu_survei'], 0, 5);
                        $pesan = 'Halo ' . $s['nama_calon'] . ', kami dari Kos 15. Kami mengonfirmasi jadwal survei Kamar '
                            . $s['nomor_kamar'] . ' pada ' . tanggal_panjang($s['tanggal_survei'], true) . ' pukul ' . $jam . '. Apakah jadwal ini sesuai?';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($s['nama_calon']) ?></div>
                                <div class="teks-kecil"><?= esc($s['no_hp']) ?></div>
                            </td>
                            <td><?= esc($s['nomor_kamar']) ?></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($s['tanggal_survei'])) ?></td>
                            <td><?= esc($jam) ?></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($s['tanggal_pengajuan'])) ?></td>
                            <td class="text-end">
                                <a class="btn-garis-kecil" target="_blank" rel="noopener" href="<?= esc(wa_link($s['no_hp'], $pesan), 'attr') ?>">WhatsApp</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
