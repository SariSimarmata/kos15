<?= $this->extend('layouts/penghuni') ?>

<?= $this->section('content') ?>
<?php
/*
 * Jadwal piket penghuni dan form kirim foto (Kartu 8).
 * Data dari Penghuni\Piket::index(): $daftar (piket milik penghuni), $hariIni (Y-m-d, WIB).
 * Foto dikirim lewat kamera ponsel: capture="environment" membuka kamera langsung.
 * Waktu kirim dicatat server, bukan dari ponsel.
 */
use App\Libraries\PiketAturan;

$maksMb = PiketAturan::FOTO_MAKS_BYTE / 1024 / 1024;
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Piket</h1>
    <p class="mb-0">Jadwal piket kamu. Foto bukti diambil langsung dari kamera dan hanya bisa dikirim pada hari piket.</p>
</div>

<?php if ($daftar === []): ?>
    <div class="card kartu-panel">
        <div class="kosong-panel">
            <i class="bi bi-list-check" aria-hidden="true"></i>
            <p class="mb-0">Belum ada jadwal piket untuk kamu.</p>
        </div>
    </div>
<?php else: ?>
    <div class="card kartu-panel">
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Tanggal piket</th>
                        <th>Area</th>
                        <th>Status</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $p): ?>
                        <?php
                        $hariIniPiket = substr($p['tanggal_piket'], 0, 10) === $hariIni;
                        $boleh        = PiketAturan::alasanTidakBolehUnggah($p['tanggal_piket'], $p['status_piket']) === null;
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <?= esc(tanggal_indonesia($p['tanggal_piket'])) ?>
                                <?php if ($hariIniPiket): ?><span class="lencana lencana-biru ms-1">Hari ini</span><?php endif; ?>
                            </td>
                            <td><?= esc($p['area']) ?></td>
                            <td><span class="lencana <?= PiketAturan::LENCANA[$p['status_piket']] ?? 'lencana-abu' ?>"><?= esc(PiketAturan::STATUS[$p['status_piket']] ?? $p['status_piket']) ?></span></td>
                            <td style="min-width: 240px;">
                                <?php if (! empty($p['catatan_admin']) && empty($p['foto_piket'])): ?>
                                    <div class="teks-kecil mb-1">Catatan: <?= esc($p['catatan_admin']) ?></div>
                                <?php endif; ?>
                                <?php if ($boleh): ?>
                                    <form action="<?= site_url('penghuni/piket/' . $p['id_piket'] . '/foto') ?>" method="post" enctype="multipart/form-data">
                                        <?= csrf_field() ?>
                                        <label for="foto-<?= (int) $p['id_piket'] ?>" class="visually-hidden">Foto piket area <?= esc($p['area']) ?></label>
                                        <input type="file" id="foto-<?= (int) $p['id_piket'] ?>" name="foto" class="form-control form-control-sm mb-2"
                                            accept="image/*" capture="environment" required>
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="bi bi-camera" aria-hidden="true"></i> Kirim foto
                                        </button>
                                        <div class="form-text">Ambil dengan kamera, maksimal <?= $maksMb ?> MB.</div>
                                    </form>
                                <?php elseif (! empty($p['foto_piket'])): ?>
                                    <a href="<?= site_url('penghuni/piket/' . $p['id_piket'] . '/foto') ?>" target="_blank" rel="noopener">Lihat foto</a><br>
                                    <span class="teks-kecil text-muted">Dikirim <?= esc(date('d/m/Y H:i', strtotime($p['waktu_piket']))) ?> WIB</span>
                                    <?php if (! empty($p['catatan_admin'])): ?><br><span class="teks-kecil">Catatan pemilik: <?= esc($p['catatan_admin']) ?></span><?php endif; ?>
                                <?php elseif ($p['status_piket'] === 'terjadwal'): ?>
                                    <span class="teks-kecil text-muted">
                                        <?= $p['tanggal_piket'] > $hariIni ? 'Foto bisa dikirim pada hari piket.' : 'Hari piket sudah lewat.' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
