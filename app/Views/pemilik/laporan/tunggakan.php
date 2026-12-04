<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Laporan tunggakan (Kartu 10): tagihan belum bayar yang sudah lewat jatuh tempo.
 * Data dari Pemilik\Laporan::tunggakan(): $daftar, $ringkasan, $hariIni.
 */
use App\Models\TagihanModel;
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Tunggakan</h1>
    <p class="mb-0">
        <?= (int) $ringkasan['jumlah'] ?> tagihan dari <?= (int) $ringkasan['penghuni'] ?> penghuni lewat jatuh tempo,
        total <?= esc(rupiah($ringkasan['total'])) ?>.
    </p>
</div>

<div class="card kartu-panel">
    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter lantai">
        <?php foreach (TagihanModel::LANTAI as $kunci => $labelLantai): ?>
            <a href="<?= site_url('pemilik/tunggakan') . ($kunci === 'semua' ? '' : '?lantai=' . $kunci) ?>"
                class="chip-filter <?= $lantai === (string) $kunci ? 'aktif' : '' ?>" <?= $lantai === (string) $kunci ? 'aria-current="true"' : '' ?>>
                <?= esc($labelLantai) ?> <span class="angka-filter"><?= (int) $perLantai[$kunci] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-check-circle" aria-hidden="true"></i>
            <p class="mb-0"><?= $lantai === 'semua'
                ? 'Tidak ada tunggakan. Semua tagihan yang jatuh tempo sudah lunas.'
                : 'Tidak ada tunggakan di Lantai ' . esc($lantai) . '.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Penghuni</th><th>Kamar</th><th>Jenis</th>
                        <th class="text-end">Jumlah</th><th>Jatuh tempo</th><th>Terlambat</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $t): ?>
                        <?php
                        $pesan = 'Halo ' . $t['nama_penghuni'] . ', kami dari Kos 15. Tagihan ' . (TagihanModel::JENIS[$t['jenis_tagihan']] ?? $t['jenis_tagihan'])
                            . ' Kamar ' . $t['nomor_kamar'] . ' sebesar ' . rupiah($t['jumlah_tagihan'])
                            . ' sudah melewati jatuh tempo ' . tanggal_panjang($t['tanggal_jatuh_tempo']) . '. Mohon segera dibayar lewat aplikasi. Terima kasih.';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($t['nama_penghuni']) ?></div>
                                <div class="teks-kecil">@<?= esc($t['username']) ?></div>
                            </td>
                            <td><?= esc($t['nomor_kamar']) ?></td>
                            <td><?= esc(TagihanModel::JENIS[$t['jenis_tagihan']] ?? $t['jenis_tagihan']) ?></td>
                            <td class="text-end text-nowrap"><?= esc(rupiah($t['jumlah_tagihan'])) ?></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($t['tanggal_jatuh_tempo'])) ?></td>
                            <td><span class="lencana lencana-merah"><?= (int) $t['hari_terlambat'] ?> hari</span></td>
                            <td class="text-end">
                                <?php if (! empty($t['no_hp'])): ?>
                                    <a class="btn-garis-kecil" target="_blank" rel="noopener" href="<?= esc(wa_link($t['no_hp'], $pesan), 'attr') ?>">Ingatkan</a>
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
