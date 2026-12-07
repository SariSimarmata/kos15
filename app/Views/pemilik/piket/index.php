<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Daftar jadwal piket untuk pemilik (Kartu 8).
 * Data dari Pemilik\Piket::index(): $daftar, $status (filter aktif), $jumlah (per status).
 */
use App\Libraries\PiketAturan;

$total = array_sum($jumlah);
?>
<div class="header-halaman d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <h1 class="judul-halaman mb-1">Piket</h1>
        <p class="mb-0">Jadwalkan piket penghuni secara bergilir dan periksa foto bukti yang dikirim dari kamera ponsel.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('pemilik/piket/tambah') ?>" class="btn btn-outline-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Satu Jadwal
        </a>
        <a href="<?= site_url('pemilik/piket/bergilir') ?>" class="btn btn-primary">
            <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Jadwal Bergilir
        </a>
    </div>
</div>

<div class="card kartu-panel">
    <nav class="tab-status" aria-label="Filter status">
        <a href="<?= site_url('pemilik/piket') ?>" class="<?= $status === '' ? 'aktif' : '' ?>" <?= $status === '' ? 'aria-current="page"' : '' ?>>
            Semua <span class="angka"><?= $total ?></span>
        </a>
        <?php foreach (PiketAturan::STATUS as $kunci => $label): ?>
            <a href="<?= site_url('pemilik/piket?status=' . $kunci) ?>" class="<?= $status === $kunci ? 'aktif' : '' ?>"
                <?= $status === $kunci ? 'aria-current="page"' : '' ?>>
                <?= esc($label) ?> <span class="angka"><?= (int) $jumlah[$kunci] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-clipboard-check" aria-hidden="true"></i>
            <p class="mb-0"><?= $status === '' ? 'Belum ada jadwal piket.' : 'Tidak ada piket berstatus ' . esc(mb_strtolower(PiketAturan::STATUS[$status])) . '.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Area</th>
                        <th>Tanggal piket</th>
                        <th>Status</th>
                        <th>Foto dikirim</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $p): ?>
                        <tr>
                            <td><?= esc($p['nama']) ?></td>
                            <td><?= esc($p['nomor_kamar']) ?></td>
                            <td><?= esc($p['area']) ?></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($p['tanggal_piket'])) ?></td>
                            <td><span class="lencana <?= PiketAturan::LENCANA[$p['status_piket']] ?? 'lencana-abu' ?>"><?= esc(PiketAturan::STATUS[$p['status_piket']] ?? $p['status_piket']) ?></span></td>
                            <td class="text-nowrap">
                                <?php if (! empty($p['waktu_piket'])): ?>
                                    <?= esc(date('d/m/Y H:i', strtotime($p['waktu_piket']))) ?> WIB
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (! empty($p['foto_piket'])): ?>
                                    <a href="<?= site_url('pemilik/piket/' . $p['id_piket'] . '/foto') ?>" target="_blank" rel="noopener"
                                        class="btn btn-sm btn-outline-primary">Lihat foto</a>
                                <?php endif; ?>
                                <?php if ($p['status_piket'] === 'menunggu_konfirmasi'): ?>
                                    <form action="<?= site_url('pemilik/piket/' . $p['id_piket'] . '/terima') ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-primary">Terima</button>
                                    </form>
                                    <form action="<?= site_url('pemilik/piket/' . $p['id_piket'] . '/tolak') ?>" method="post" class="d-flex gap-1 justify-content-end mt-1">
                                        <?= csrf_field() ?>
                                        <input type="text" name="catatan" class="form-control form-control-sm w-auto" maxlength="200" required
                                            placeholder="Alasan ditolak" aria-label="Alasan menolak foto <?= esc($p['nama']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($p['status_piket'] === 'terjadwal'): ?>
                                    <a href="<?= site_url('pemilik/piket/' . $p['id_piket'] . '/ubah') ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                                    <form action="<?= site_url('pemilik/piket/' . $p['id_piket'] . '/hapus') ?>" method="post" class="d-inline"
                                        onsubmit="return confirm('Hapus jadwal piket <?= esc($p['nama'], 'js') ?> tanggal <?= esc(tanggal_indonesia($p['tanggal_piket']), 'js') ?>?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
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
