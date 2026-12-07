<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Daftar pengunjung menginap untuk pemilik.
 * Data dari Pemilik\Pengunjung::index(): $daftar, $filter, $jumlah (per filter), $hariIni, $tarif, $batas.
 */
use App\Controllers\Pemilik\Pengunjung;
use App\Libraries\PengunjungAturan;
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Pengunjung Menginap</h1>
    <p class="mb-0">Tamu yang didaftarkan penghuni. Tarif <?= esc(rupiah($tarif)) ?> per malam, batas <?= (int) $batas ?> malam per minggu per kamar
        (ubah di <a href="<?= site_url('pemilik/info-kos') ?>">Info Kos dan Tarif</a>). Biaya tamu otomatis ikut saat
        <a href="<?= site_url('pemilik/meteran') ?>">Input Meteran</a> bulan tamu pulang.</p>
</div>

<div class="card kartu-panel">
    <nav class="tab-status" aria-label="Filter pengunjung">
        <?php foreach (Pengunjung::FILTER as $kunci => $label): ?>
            <a href="<?= site_url('pemilik/pengunjung' . ($kunci === '' ? '' : '?filter=' . $kunci)) ?>" class="<?= $filter === $kunci ? 'aktif' : '' ?>"
                <?= $filter === $kunci ? 'aria-current="page"' : '' ?>>
                <?= esc($label) ?> <span class="angka"><?= (int) ($jumlah[$kunci] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-door-open" aria-hidden="true"></i>
            <p class="mb-0">Tidak ada data pengunjung.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Tamu</th>
                        <th>Penghuni</th>
                        <th>Tanggal</th>
                        <th>Malam</th>
                        <th>Status</th>
                        <th>Tagihan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $k): ?>
                        <?php $st = PengunjungAturan::status($k['tanggal_masuk'], $k['tanggal_keluar'], $hariIni); ?>
                        <tr>
                            <td><div class="fw-semibold"><?= esc($k['nama_pengunjung']) ?></div><div class="teks-kecil"><?= esc($k['hp_pengunjung']) ?></div></td>
                            <td><?= esc($k['nama_penghuni']) ?><div class="teks-kecil">Kamar <?= esc($k['nomor_kamar']) ?></div></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($k['tanggal_masuk'])) ?> – <?= esc(tanggal_indonesia($k['tanggal_keluar'])) ?></td>
                            <td><?= (int) $k['malam'] ?></td>
                            <td><span class="lencana <?= PengunjungAturan::LENCANA[$st] ?>"><?= PengunjungAturan::STATUS[$st] ?></span></td>
                            <td class="text-nowrap">
                                <?php if ($k['periode_tagihan'] !== null): ?>
                                    Ditagih <?= esc(preg_replace('/^\d+ /', '', tanggal_indonesia($k['periode_tagihan']))) ?>
                                <?php else: ?>
                                    <span class="teks-kecil">Belum (<?= esc(rupiah(PengunjungAturan::biaya((int) $k['malam'], $tarif))) ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($k['id_tagih_bulanan'] === null): ?>
                                    <form action="<?= site_url('pemilik/pengunjung/' . $k['id_kunjungan'] . '/hapus') ?>" method="post" class="d-flex gap-1 justify-content-end"
                                        onsubmit="return confirm('Hapus kunjungan <?= esc($k['nama_pengunjung'], 'js') ?>? Penghuni akan diberi tahu.');">
                                        <?= csrf_field() ?>
                                        <input type="text" name="alasan" class="form-control form-control-sm w-auto" maxlength="200" required
                                            placeholder="Alasan hapus" aria-label="Alasan menghapus kunjungan <?= esc($k['nama_pengunjung']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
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
